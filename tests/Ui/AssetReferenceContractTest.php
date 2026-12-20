<?php

declare(strict_types=1);

// Contract-Test: Jedes in Templates/Settings via addScript/addStyle referenzierte
// App-Asset muss als Datei existieren (js/<name>.js bzw. css/<name>.css).

$root = dirname(__DIR__, 2);
$sources = array_merge(
    glob($root . '/templates/*.php') ?: [],
    glob($root . '/lib/Settings/*.php') ?: [],
);
if ($sources === []) {
    throw new RuntimeException('Keine Template-/Settings-Quellen gefunden.');
}

$checked = 0;
foreach ($sources as $file) {
    $source = (string)file_get_contents($file);
    if (preg_match_all('/add(?:Script|Style)\(\s*[\'"]flzrooms[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]/', $source, $matches) === false) {
        throw new RuntimeException("Asset-Referenzen konnten nicht gelesen werden: {$file}");
    }
    foreach ($matches[1] as $i => $name) {
        $kind = str_contains($matches[0][$i], 'addScript') ? 'js' : 'css';
        $target = $root . '/' . $kind . '/' . $name . '.' . $kind;
        if (!is_file($target)) {
            throw new RuntimeException("Asset fehlt: {$file} referenziert {$kind}/{$name}.{$kind}");
        }
        $checked++;
    }
}
if ($checked === 0) {
    throw new RuntimeException('Keine Asset-Referenzen gefunden — Prüfung lief leer.');
}

echo "AssetReferenceContractTest: OK ({$checked} Referenzen)\n";
