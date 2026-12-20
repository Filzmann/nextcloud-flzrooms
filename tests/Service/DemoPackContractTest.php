<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$service = file_get_contents($root . '/lib/Service/RoomDemoPackService.php');
$command = file_get_contents($root . '/lib/Command/SeedDemoCommand.php');
$controller = file_get_contents($root . '/lib/Controller/DemoAdminController.php');
$routes = file_get_contents($root . '/appinfo/routes.php');
$cleanupCommand = file_get_contents($root . '/lib/Command/CleanupDemoCommand.php');
$application = file_get_contents($root . '/lib/AppInfo/Application.php');
$listener = file_get_contents($root . '/lib/Listener/DemoContentStateChangedListener.php');
$info = file_get_contents($root . '/appinfo/info.xml');
$template = file_get_contents($root . '/templates/admin.php');
$script = file_get_contents($root . '/js/admin.js');
if (in_array(false, [$service, $command, $controller, $routes, $cleanupCommand, $application, $listener, $info, $template, $script], true)) throw new RuntimeException('Raum-Demo-Pack ist unvollständig.');
foreach (['DemoAccountProvisioningService', "'flzrooms-demo'", '->provision(', 'flz-demo-room', 'Besprechungsraum Nord', 'BookingConflictException'] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("Raum-Demo-Vertrag fehlt: {$contract}");
foreach (['RoomDemoPackService', '->install()'] as $contract) if (!str_contains($command, $contract)) throw new RuntimeException("Demo-Command delegiert nicht: {$contract}");
foreach (['IUserManager', "addOption('user'", "getOption('user'"] as $unsafe) if (str_contains($command, $unsafe)) throw new RuntimeException("Raum-Demo verwendet ein reales Konto: {$unsafe}");
foreach (['/api/admin/demo-pack/install', "'verb' => 'POST'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Demo-Route fehlt: {$contract}");
foreach (['RoomAccessService', '$this->access->canManageAllBookings()', 'Http::STATUS_FORBIDDEN'] as $contract) if (!str_contains($controller, $contract)) throw new RuntimeException("Zeitbegrenzter app-lokaler Adminschutz fehlt: {$contract}");
if (str_contains($controller, '$this->groups->isAdmin(')) throw new RuntimeException('Demo-Installation darf nativen Adminstatus nicht als Vollzugriff verwenden.');
if (str_contains($controller, 'NoCSRFRequired')) throw new RuntimeException('Demo-Installation umgeht CSRF.');
foreach (['id="flz-room-demo-confirm"', 'id="flz-room-demo-install"', 'nicht automatisch'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Demo-Adminoberfläche fehlt: {$contract}");
foreach (['flz-room-demo-confirm', 'flz-room-demo-install', "/api/admin/demo-pack/install"] as $contract) if (!str_contains($script, $contract)) throw new RuntimeException("Demo-Admininteraktion fehlt: {$contract}");
foreach (['implements DemoContentPackInterface', 'function packId(', 'function cleanup(', 'function isActive(', 'function setActive(', 'accounts->cleanup('] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("Demo-Pack-Vertrag fehlt: {$contract}");
foreach (['/api/admin/demo-pack/cleanup', "'name' => 'demo_admin#cleanup'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Demo-Cleanup-Route fehlt: {$contract}");
foreach (['function cleanup(', 'canManageAllBookings()', 'STATUS_FORBIDDEN', 'STATUS_BAD_REQUEST', '$confirm'] as $contract) if (!str_contains($controller, $contract)) throw new RuntimeException("Demo-Cleanup-Controller fehlt: {$contract}");
if (str_contains($controller, 'NoCSRFRequired')) throw new RuntimeException('Demo-Cleanup umgeht CSRF.');
foreach (['flzrooms:demo:cleanup', '->cleanup()'] as $contract) if (!str_contains($cleanupCommand, $contract)) throw new RuntimeException("Demo-Cleanup-Command fehlt: {$contract}");
if (!str_contains($info, 'OCA\\FlzRooms\\Command\\CleanupDemoCommand')) throw new RuntimeException('Demo-Cleanup-Command ist nicht in info.xml registriert.');
foreach (['DemoContentStateChangedEvent', 'DemoContentStateChangedListener', 'registerEventListener'] as $contract) if (!str_contains($application, $contract)) throw new RuntimeException("Demo-Event-Registrierung fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'setActive('] as $contract) if (!str_contains($listener, $contract)) throw new RuntimeException("Demo-Event-Listener fehlt: {$contract}");
foreach (['id="flz-room-demo-status"', 'id="flz-room-demo-cleanup-confirm"', 'id="flz-room-demo-cleanup"'] as $contract) if (!str_contains($template, $contract)) throw new RuntimeException("Demo-Cleanup-Adminoberfläche fehlt: {$contract}");
foreach (['flz-room-demo-cleanup-confirm', 'flz-room-demo-cleanup', 'flz-room-demo-status', "/api/admin/demo-pack/cleanup", 'confirm: true'] as $contract) if (!str_contains($script, $contract)) throw new RuntimeException("Demo-Cleanup-Admininteraktion fehlt: {$contract}");

echo "DemoPackContractTest: OK\n";
