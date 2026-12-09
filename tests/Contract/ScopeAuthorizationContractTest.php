<?php

declare(strict_types=1);

// Contract-Drift-Test: Jede in flzroom/lib referenzierte Konstante
// ScopeAuthorizationQueryEvent::X muss in der REALEN Provider-Klasse von
// flz_data_protection definiert sein. Der Test-Stub darf den Stand nicht
// maskieren, deshalb wird die echte Datei statisch gelesen.

$flzroomRoot = dirname(__DIR__, 2);
$providerClass = dirname($flzroomRoot) . '/flz_data_protection/lib/PublicApi/V1/ScopeAuthorizationQueryEvent.php';
if (!is_file($providerClass))
{
    throw new RuntimeException('Provider-Klasse fehlt: ' . $providerClass);
}
$providerSource = (string)file_get_contents($providerClass);
preg_match_all('/public const (\w+)\s*=/', $providerSource, $constMatches);
$defined = $constMatches[1];

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($flzroomRoot . '/lib', FilesystemIterator::SKIP_DOTS));
$referenced = [];
foreach ($iterator as $file)
{
    if ($file->getExtension() !== 'php') continue;
    $source = (string)file_get_contents($file->getPathname());
    if (preg_match_all('/ScopeAuthorizationQueryEvent::(\w+)/', $source, $matches))
    {
        foreach ($matches[1] as $name)
        {
            if ($name === 'class') continue;
            $referenced[$name] = $file->getPathname();
        }
    }
}
if ($referenced === [])
{
    throw new RuntimeException('Keine ScopeAuthorizationQueryEvent-Konstanten in lib/ referenziert.');
}
foreach ($referenced as $name => $file)
{
    if (!in_array($name, $defined, true))
    {
        throw new RuntimeException("Vertragsbruch: {$file} referenziert ScopeAuthorizationQueryEvent::{$name}, die in der Provider-Klasse nicht definiert ist (definiert: " . implode(', ', $defined) . ').');
    }
}
echo 'ScopeAuthorization contract (provider constants) OK: ' . implode(', ', array_keys($referenced)) . "\n";
