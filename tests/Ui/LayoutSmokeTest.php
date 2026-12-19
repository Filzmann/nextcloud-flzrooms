<?php

declare(strict_types=1);

$template=flzroom_template_source(dirname(__DIR__,2)); $admin=file_get_contents(__DIR__.'/../../templates/admin.php'); $css=file_get_contents(__DIR__.'/../../css/style.css'); $appShell=file_get_contents(__DIR__.'/../../js/shared/app-shell.js'); $components=file_get_contents(__DIR__.'/../../js/shared/components.js'); $info=file_get_contents(__DIR__.'/../../appinfo/info.xml');
if($template===false||$admin===false||$css===false||$appShell===false||$info===false) throw new RuntimeException('UI-Vertragsdatei fehlt.');
foreach (['data-orgsuite data-suite="flz" data-current-app="flzrooms"','id="flz-room-calendar-view"','<caption>Raumbuchungen','id="flz-room-booking-dialog"','id="flz-room-booking-error"','role="alert"','name="title"','value="SV"','value="HB"','value="LG"','step="300"','aria-live="polite"',"\\OCP\\Util::addScript('flzrooms','shared/repository')","\\OCP\\Util::addScript('flzrooms','modules/booking-timeline')","\\OCP\\Util::addScript('flzrooms','modules/booking-workflow')"] as $contract) if(!str_contains($template,$contract)) throw new RuntimeException("UI-Vertrag fehlt: {$contract}");
foreach (['min="06:00"','max="21:00"','step="900"'] as $obsolete) if(str_contains($template,$obsolete)) throw new RuntimeException("Alte Zeitgrenze ist noch im Dialog aktiv: {$obsolete}");
foreach (['id="flz-room-permission-settings-form"', 'data-permission-matrix-body', 'Berechtigungen nach Organigrammrolle'] as $contract)
{
    if (!str_contains($admin, $contract))
    {
        throw new RuntimeException("Rechtematrix im Adminbereich fehlt: {$contract}");
    }
}
foreach (['<textarea name="organizationGroupIds"', 'name="organizationGroupIds"'] as $obsolete)
{
    if (str_contains($admin . $template, $obsolete))
    {
        throw new RuntimeException('Organisationsgruppen sind weiterhin als Freitext konfigurierbar.');
    }
}
if(!str_contains($template,'Begründung des organisatorischen Fremdeingriffs')||str_contains($template,'Begründung des Sekretariatseingriffs')) throw new RuntimeException('Die Eingriffsbegründung bildet die rollenübergreifende Berechtigung nicht verständlich ab.');
if(str_contains($template,'Für geschützte Raumverwaltung und Fremdbuchungen fehlt')||!str_contains($template,'Es fehlt eine aktive app-lokale Freigabe.')) throw new RuntimeException('Der Adminhinweis stellt die eigenständig erlaubte Raumverwaltung fälschlich als gesperrt dar.');
foreach(['id="flzrooms-admin"','id="flz-room-admin-room-body"','id="flz-room-admin-room-form"','p($l->t(\'Filzmann Rooms\'))','data-widget-id="rooms"','data-widget-id="demo"',"\\OCP\\Util::addScript('flzrooms', 'shared/repository')","\\OCP\\Util::addScript('flzrooms', 'modules/room-workflow')"] as $contract) if(!str_contains($admin,$contract)) throw new RuntimeException("Raum-Adminvertrag fehlt: {$contract}");
foreach (['name="interventionAuditDurationPeriod"', 'name="failedNotificationDurationPeriod"', 'id="flz-room-intervention-retention-warning"', 'auch für vorhandene Eingriffsaudits', 'aria-describedby="flz-room-intervention-audit-retention-hint flz-room-intervention-retention-warning"'] as $contract) {
    if (!str_contains($admin, $contract))
    {
        throw new RuntimeException("Zugängliche Eingriffs-Retention fehlt: {$contract}");
    }
}
foreach ([$template, $admin] as $assetTemplate) if (preg_match('/^\\s*(?:script|style)\\s*\\(/m', $assetTemplate) === 1) throw new RuntimeException('Veralteter globaler Templatehelfer gefunden.');
foreach (['overflow-y: visible','overscroll-behavior-x: contain','width:max-content','position:sticky','focus','.flz-room-day-schedule { display:grid','.flz-room-room-lane','isolation:isolate','repeating-linear-gradient'] as $contract) if(!str_contains($css,$contract)) throw new RuntimeException("Layoutvertrag fehlt: {$contract}");
foreach (['.flz-app-shell{','width:100%','max-width:none','height:100%','min-height:0','overflow-y:auto','overflow-x:hidden','background:var(--color-main-background)','.flz-app-shell [hidden]','.flz-app-shell :focus-visible'] as $contract) if(!str_contains($appShell,$contract)) throw new RuntimeException("App-Shell-Basisvertrag fehlt in shared/app-shell.js: {$contract}");
if(!str_contains($css,'overflow-x: auto') && !str_contains($components,'overflow-x:auto')) throw new RuntimeException('Layoutvertrag fehlt: overflow-x: auto (weder app-lokal noch in shared/components.js)');
if(!str_contains($template,'class="flz-room-app flz-app-shell"')||!str_contains($template,"addScript('flzrooms','shared/app-shell')")) throw new RuntimeException('Der App-Root nutzt nicht die gemeinsame App-Shell-Basis (flz-app-shell/shared/app-shell).');
if(str_contains($info,'<app>')||!str_contains($info,'<admin>OCA\FlzRooms\Settings\Admin</admin>')||str_contains($info,'<navigations>')) throw new RuntimeException('Standalone-Appvertrag fehlt.');
if(str_contains($template,"addScript('orgsuite'")||str_contains($template,"addStyle('orgsuite'")) throw new RuntimeException('Direkte OrgSuite-Assetkopplung vorhanden.');
echo "Filzmann Rooms layout smoke test passed\n";
