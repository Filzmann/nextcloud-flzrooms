<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$adminTemplate = (string)file_get_contents($root . '/templates/admin.php');
$template = flzroom_template_source($root);
// Das Admin-Access-Overlay wird als shared UI-Element (flz_shared) gerendert;
// die Overlay-internen Marker werden am gerenderten Partial geprueft.
require_once $root . '/vendor/flz-shared/php/vendor/autoload.php';
$l = new class
{
    public function t(string $text, array $parameters = []): string
    {
        return $text;
    }
};
$_['showMissingAdminGrant'] = true;
$_['adminAccessUrl'] = '/cloud/settings/admin/flzrooms#flz-room-open-admin-access';
ob_start();
require $root . '/templates/partials/frontend/admin-access-overlay.php';
$overlayHtml = (string)ob_get_clean();
$script = is_file($root . '/js/admin-access.js') ? (string)file_get_contents($root . '/js/admin-access.js') : '';
$bundleOverlay = is_file($root . '/js/shared/overlay.js') ? (string)file_get_contents($root . '/js/shared/overlay.js') : '';
$routes = (string)file_get_contents($root . '/appinfo/routes.php');
$accessController = (string)file_get_contents($root . '/lib/Controller/TemporaryAdminAccessController.php');
// Die Vollzugriffs-API liegt im Kategorie-A-Bundle (ADR 0004); der lokale Controller ist nur der dünne DI-Adapter.
$sharedAccessController = (string)file_get_contents($root . '/vendor/flz-shared/php/src/AdminAccess/TemporaryAdminAccessController.php');

foreach (['flz-room-full-access-form','flz-room-full-access-enabled','flz-room-full-access-history','Maximal 24 Stunden'] as $contract) {
    if (!str_contains($adminTemplate, $contract)) throw new RuntimeException("App-lokale DPO-Freigabesteuerung fehlt: {$contract}");
}
foreach (['/api/admin/full-access','durationMinutes','targetUid'] as $contract) {
    if (!str_contains($script . $routes, $contract)) throw new RuntimeException("Vollzugriffs-UI/API-Vertrag fehlt: {$contract}");
}
if (!str_contains($routes, "'verb' => 'DELETE'")) throw new RuntimeException('Widerrufroute fehlt.');
if (str_contains($template, 'flz-room-full-access-form') || str_contains($template, 'data-open-admin-access'))
{
    throw new RuntimeException('Der Raumkalender enthält eine Freigabesteuerung.');
}
if (str_contains($accessController . $sharedAccessController, 'PublicPage')) throw new RuntimeException('Freigaberouten dürfen nicht öffentlich erreichbar sein.');
if (!str_contains($accessController, 'extends SharedTemporaryAdminAccessController')) throw new RuntimeException('Der lokale Controller muss die dünne Subklasse des geteilten AdminAccess-Controllers bleiben.');

// Overlay-Vertrag: Das Warn-Icon am App-Titel ist ein Button, der ein modales Overlay öffnet.
$overlayId = 'flz-room-admin-access-overlay';
foreach ([
    'id="flz-room-admin-grant-warning"',
    'aria-haspopup="dialog"',
    'aria-controls="' . $overlayId . '"',
    'aria-expanded',
] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("Overlay-Vertrag fehlt in der Vorlage: {$contract}");
}
foreach ([
    'id="' . $overlayId . '"',
    'role="dialog"',
    'aria-modal="true"',
    'flz-room-admin-access-overlay-close',
    'class="flz-shared-overlay"',
] as $contract) {
    if (!str_contains($overlayHtml, $contract)) throw new RuntimeException("Overlay-Vertrag fehlt im gerenderten Overlay: {$contract}");
}
$overlayPartial = (string)file_get_contents($root . '/templates/partials/frontend/admin-access-overlay.php');
if (!str_contains($overlayPartial, 'AdminAccessOverlay::render')) throw new RuntimeException('Das Overlay-Partial muss an das shared UI-Element delegieren.');
if (str_contains($template, '<details class="flz-room-admin-grant-warning"')) throw new RuntimeException('Warn-Icon ist noch als aufklappbares details-Element umgesetzt.');
if (str_contains($template, 'href="#flz-room-full-access"')) throw new RuntimeException('Veralteter Anchor-Verweis auf die Freigabesteuerung ist noch vorhanden.');
$overlayPos = strpos($overlayHtml, 'id="' . $overlayId . '"');
$warningPos = strpos($overlayHtml, 'Kein fachlicher Admin-Vollzugriff.');
if ($overlayPos === false || $warningPos === false || $overlayPos >= $warningPos)
{
    throw new RuntimeException('Warnung fehlt im Kalender-Overlay.');
}
foreach (['data-open-admin-access', 'aria-controls="flz-room-admin-access-overlay"', 'role="dialog"', 'aria-modal="true"', 'flz-room-admin-access-overlay-close'] as $contract)
{
    if (!str_contains($adminTemplate, $contract))
    {
        throw new RuntimeException("Admin-Overlay fehlt: {$contract}");
    }
}
if (!str_contains($script, $overlayId) || !str_contains($script, 'AdminAccessOverlay')) throw new RuntimeException("Overlay-Steuerung fehlt im JS: {$overlayId}");
foreach (['Overlay','AdminAccessOverlay','Escape','aria-expanded','data-open-admin-access','flz-shared-overlay','flz-shared-warn-trigger','Widerrufen','hidden'] as $contract) {
    if (!str_contains($bundleOverlay, $contract)) throw new RuntimeException("Geteiltes Overlay-Bundle fehlt: {$contract}");
}
foreach (["addScript('flzrooms','shared/overlay')", 'class="flz-shared-warn-trigger"'] as $contract) {
    if (!str_contains($template, $contract)) throw new RuntimeException("Overlay-Vertrag fehlt in der Vorlage: {$contract}");
}
foreach (['status','activate','revoke'] as $method) {
    if (!preg_match('/#\[NoAdminRequired\](?:\s+#\[NoCSRFRequired\])?\s+public function '.$method.'\(/',$sharedAccessController)) throw new RuntimeException("DPO-Nichtadmins erreichen {$method} nicht.");
}
if (!preg_match('/#\[NoAdminRequired\]\s+#\[NoCSRFRequired\]\s+public function status\(\)/',$sharedAccessController)) throw new RuntimeException('Read-only Statusvertrag fehlt.');
if (preg_match('/#\[NoCSRFRequired\]\s+public function (activate|revoke)\(/',$sharedAccessController)) throw new RuntimeException('Schreibende Freigabe umgeht CSRF.');

echo "Filzmann Rooms admin full access UI contract tests passed\n";
