<?php

declare(strict_types=1);

return ['routes' => [
    ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
    ['name' => 'api#month', 'url' => '/api/month/{month}', 'verb' => 'GET'],
    ['name' => 'api#rooms', 'url' => '/api/rooms', 'verb' => 'GET'],
    ['name' => 'api#export', 'url' => '/api/export/{format}', 'verb' => 'GET', 'requirements' => ['format' => 'json|csv']],
    ['name' => 'api#createBooking', 'url' => '/api/bookings', 'verb' => 'POST'],
    ['name' => 'api#updateBooking', 'url' => '/api/bookings/{id}', 'verb' => 'PUT'],
    ['name' => 'api#deleteBooking', 'url' => '/api/bookings/{id}', 'verb' => 'DELETE'],
    ['name' => 'api#createRoom', 'url' => '/api/rooms', 'verb' => 'POST'],
    ['name' => 'api#updateRoom', 'url' => '/api/rooms/{id}', 'verb' => 'PUT'],
    ['name' => 'api#deleteRoom', 'url' => '/api/rooms/{id}', 'verb' => 'DELETE'],
    ['name' => 'demo_admin#install', 'url' => '/api/admin/demo-pack/install', 'verb' => 'POST'],
    ['name' => 'demo_admin#cleanup', 'url' => '/api/admin/demo-pack/cleanup', 'verb' => 'POST'],
    ['name' => 'retention_admin#settings', 'url' => '/api/admin/settings', 'verb' => 'GET'],
    ['name' => 'retention_admin#policy', 'url' => '/api/privacy/retention-policy', 'verb' => 'GET'],
    ['name' => 'retention_admin#savePolicy', 'url' => '/api/privacy/retention-policy', 'verb' => 'PUT'],
    ['name' => 'retention_admin#reviewPolicy', 'url' => '/api/privacy/retention-policy/review', 'verb' => 'POST'],
    ['name' => 'retention_hold#place', 'url' => '/api/privacy/retention-holds', 'verb' => 'POST'],
    ['name' => 'retention_hold#release', 'url' => '/api/privacy/retention-holds', 'verb' => 'DELETE'],
    ['name' => 'permission_settings#configuration', 'url' => '/api/privacy/permission-settings', 'verb' => 'GET'],
    ['name' => 'permission_settings#save', 'url' => '/api/privacy/permission-settings', 'verb' => 'PUT'],
    ['name' => 'intervention_audit#index', 'url' => '/api/privacy/intervention-audit', 'verb' => 'GET'],
    ['name' => 'retention_admin#saveLayout', 'url' => '/api/admin/layout', 'verb' => 'PUT'],
    ['name' => 'retention_admin#resetLayout', 'url' => '/api/admin/layout', 'verb' => 'DELETE'], 
    ['name' => 'temporary_admin_access#status', 'url' => '/api/admin/full-access', 'verb' => 'GET'],
    ['name' => 'temporary_admin_access#activate', 'url' => '/api/admin/full-access', 'verb' => 'POST'],
    ['name' => 'temporary_admin_access#revoke', 'url' => '/api/admin/full-access/{targetUid}', 'verb' => 'DELETE'],
]];
