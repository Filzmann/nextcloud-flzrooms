<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventListener { public function handle(Event $event): void; }
}

namespace {
    use OCA\FlzRooms\Privacy\RoomProcessingMetadataProvider;
    use OCA\FlzRooms\Privacy\RoomProcessingMetadataProviderListener;
    use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
    use OCP\EventDispatcher\Event;

    $provider = new RoomProcessingMetadataProvider();
    $catalog = $provider->catalog();
    if ($provider->descriptor()->appId() !== 'flzrooms' || $catalog->appId() !== 'flzrooms') {
        throw new RuntimeException('Processing-Metadata-Provider und Katalog verwenden nicht die kanonische App-ID.');
    }
    if ($catalog->processingIds() !== ['room_booking_management', 'secretariat_foreign_booking_intervention', 'temporary_admin_full_access', 'personal_admin_layout']) {
        throw new RuntimeException('Der app-lokale Processing-Katalog ist unvollständig.');
    }
    if (array_key_exists('personal_runtime_data', $catalog->toArray())) {
        throw new RuntimeException('Der Processing-Katalog enthält personenbezogene Laufzeitdaten.');
    }
    $serializedCatalog = json_encode($catalog->toArray(), JSON_THROW_ON_ERROR);
    foreach (['Eingriff ausschließlich flz-Sekretariat', 'Freititel ausschließlich für buchende Person und flz-Sekretariat', 'Mitglieder der durch Datenschutzbeauftragte konfigurierten Nextcloud-Organisationsgruppen'] as $obsolete) {
        if (str_contains($serializedCatalog, $obsolete)) throw new RuntimeException("Veralteter Gruppen-/Berechtigungsvertrag im Processing-Katalog: {$obsolete}");
    }
    foreach (['app-lokale Einzelrechte', 'zugewiesene Organigrammrollen', 'Organisatorischer Fremdeingriff'] as $contract) {
        if (!str_contains($serializedCatalog, $contract)) throw new RuntimeException("Aktueller Berechtigungsvertrag fehlt im Processing-Katalog: {$contract}");
    }

    $registration = new RegisterProcessingMetadataProvidersEvent();
    $listener = new RoomProcessingMetadataProviderListener($provider);
    $listener->handle(new Event());
    if ($registration->providers() !== []) {
        throw new RuntimeException('Ein fremdes Event registriert den Processing-Metadata-Provider.');
    }
    $listener->handle($registration);
    if (($registration->providers()['flzrooms'] ?? null) !== $provider) {
        throw new RuntimeException('Der Processing-Metadata-Provider wird nicht lazy registriert.');
    }

    echo "Filzmann Rooms processing metadata provider test passed\n";
}
