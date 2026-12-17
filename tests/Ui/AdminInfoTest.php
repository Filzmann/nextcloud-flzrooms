<?php

declare(strict_types=1);

/**
 * Contract test for the Filzmann vendor info section in admin template.
 * Proves: vendor info section exists, contains vendor link, uses l10n keys.
 */

$root = dirname(__DIR__, 2);

// Load admin template
$templatePath = $root . '/templates/admin.php';
if (!is_file($templatePath)) {
    throw new RuntimeException("Admin template not found: {$templatePath}");
}
$template = (string)file_get_contents($templatePath);

// Check for vendor info section heading
if (strpos($template, '$l->t(\'Filzmann Software\')') === false) {
    throw new RuntimeException('Missing vendor info section heading: Filzmann Software');
}

// Check for vendor description text
if (strpos($template, '$l->t(\'Offene Nextcloud-Apps, Dienstleistungen und Unterstützung über unsere Website.\')') === false) {
    throw new RuntimeException('Missing vendor description text');
}

// Check for vendor link
if (strpos($template, 'https://simonbeyer.de/filzmann/') === false) {
    throw new RuntimeException('Missing vendor link: https://simonbeyer.de/filzmann/');
}

// Check for target="_blank" and rel="noopener"
if (strpos($template, 'target="_blank"') === false) {
    throw new RuntimeException('Missing target="_blank" on vendor link');
}
if (strpos($template, 'rel="noopener"') === false) {
    throw new RuntimeException('Missing rel="noopener" on vendor link');
}

// Check for semantic HTML - section with aria-labelledby
if (strpos($template, 'aria-labelledby="flz-room-vendor-info-heading"') === false) {
    throw new RuntimeException('Missing aria-labelledby for vendor info section');
}

// Check for collapsible section structure (should be a separate collapsible panel)
if (strpos($template, 'flz-room-vendor-info') === false) {
    throw new RuntimeException('Missing vendor info section identifier');
}

// Verify it's at the END of admin section (not inline in booking/admin flow)
$vendorPos = strpos($template, 'flz-room-vendor-info');
$demoPos = strpos($template, 'flz-room-demo');
if ($demoPos !== false && $vendorPos !== false && $vendorPos < $demoPos) {
    throw new RuntimeException('Vendor info section should be after demo section (at the end of admin)');
}

echo 'AdminInfoTest: OK (vendor info section structure verified)\n';

// L10n catalog check
foreach (['en', 'en_GB'] as $locale) {
    $file = "{$root}/l10n/{$locale}.json";
    if (!is_file($file)) {
        throw new RuntimeException("L10N catalog missing: l10n/{$locale}.json");
    }
    $decoded = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $translations = $decoded['translations'] ?? [];
    
    // Check required l10n keys
    $requiredKeys = [
        'Filzmann Software',
        'Offene Nextcloud-Apps, Dienstleistungen und Unterstützung über unsere Website.',
        'Mehr erfahren'
    ];
    
    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $translations)) {
            throw new RuntimeException("Missing l10n key in {$locale}: {$key}");
        }
    }
}

echo 'AdminInfoTest: OK (l10n catalogs contain required keys)\n';
