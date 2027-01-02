<?php

declare(strict_types=1);

namespace OCA\FlzRooms\AppInfo;

use OCA\FlzRooms\Listener\SuiteViewProviderListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;

use OCA\FlzRooms\Listener\DemoContentStateChangedListener;
use OCA\FlzRooms\Listener\IntegrationCapabilityQueryListener;
use OCA\FlzRooms\Listener\RoomBookingRequestListener;
use OCA\FlzRooms\Listener\StandaloneNavigationListener;use OCA\FlzRooms\Listener\UserDeletedLayoutListener;
use OCA\FlzRooms\PublicApi\V1\RoomBookingRequestEvent;

use OCA\FlzRooms\Notification\Notifier;
use OCA\FlzRooms\Privacy\RoomPrivacyProviderListener;
use OCA\FlzRooms\Privacy\RoomRetentionExecutionProviderListener;
use OCA\FlzRooms\Privacy\RoomPersonalDataProviderListener;
use OCA\FlzRooms\Privacy\RoomProcessingMetadataProviderListener;
use OCA\FlzRooms\Permission\RoomPermissionChangeHandlerListener;
use OCA\FlzRooms\Permission\RoomPermissionProviderListener;
use OCA\FlzRooms\Repository\RoomAdminAccessHistoryRepository;
use OCA\FlzRooms\Repository\RoomAdminAccessHistoryRepositoryInterface;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\DbTemporaryAdminAccessRepository;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\GroupTemporaryAdminAccessManagerPolicy;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessService;
use OCA\FlzRooms\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterRetentionProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V2\RegisterRetentionExecutionProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilityQueryEvent;
use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
use OCA\FlzRooms\Listener\OrganizationRoleUsageQueryListener;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\IDBConnection;
use OCP\Lock\ILockingProvider;
use OCP\IGroupManager;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use OCP\User\Events\UserDeletedEvent;

/** Zweck: Registriert Raumfähigkeiten und Standalone-Navigation im Nextcloud-Bootstrap. */
final class Application extends App implements IBootstrap
{
    public const APP_ID = AppId::VALUE;

    public function __construct(array $urlParams = [])
    {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewProviderListener::class);
        $context->registerCapability(\OCA\FlzRooms\Capability\ProductFamilyCapability::class);
        // App-Praesenz statt class_exists auf die Fremdklasse (Autoload-Fehlschlag wuerde im
        // Composer-Loader gecacht und die Event-Klasse prozessweit unladbar machen).
        $appManager = \OC::$server->get(\OCP\App\IAppManager::class);
        if ($appManager->isEnabledForUser('flz_organization')) {
            $context->registerEventListener(
                IntegrationCapabilityQueryEvent::class,
                IntegrationCapabilityQueryListener::class
            );
        }
        // Unbedingt registrieren (kein class_exists-Guard): Beim App-Boot ist der flz_organization-
        // Autoloader je nach Ladereihenfolge noch nicht aktiv, ein Guard würde den Listener
        // dauerhaft verlieren. Standalone (flz_organization fehlt) schadet die Registrierung
        // nicht — das Event wird dann nie dispatcht, der Listener prüft per instanceof.
        $context->registerEventListener(
            OrganizationRoleUsageQueryEvent::class,
            OrganizationRoleUsageQueryListener::class
        );

        $context->registerEventListener(
            RoomBookingRequestEvent::class,
            RoomBookingRequestListener::class
        );

        $context->registerEventListener(
            RoomCatalogQueryEvent::class,
            RoomCatalogQueryListener::class
        );

        $context->registerEventListener(
            RegisterPersonalDataProvidersEvent::class,
            RoomPersonalDataProviderListener::class
        );
        $context->registerEventListener(
            RegisterProcessingMetadataProvidersEvent::class,
            RoomProcessingMetadataProviderListener::class
        );
        $context->registerEventListener(
            RegisterPermissionProvidersEvent::class,
            RoomPermissionProviderListener::class
        );
        $context->registerEventListener(
            RegisterPermissionChangeHandlersEvent::class,
            RoomPermissionChangeHandlerListener::class
        );
        $context->registerEventListener(RegisterRetentionProvidersEvent::class, RoomPrivacyProviderListener::class);
        $context->registerEventListener(
            RegisterRetentionExecutionProvidersEvent::class,
            RoomRetentionExecutionProviderListener::class
        );
        $context->registerEventListener(
            LoadAdditionalEntriesEvent::class,
            StandaloneNavigationListener::class
        );
        $context->registerEventListener(UserDeletedEvent::class, UserDeletedLayoutListener::class);
        // Demo-Content-Vertrag V1 (DC-01): serverweiter Status-Wechsel setzt nur den app-eigenen Demo-Status.
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
        $context->registerNotifierService(Notifier::class);
        // App-lokaler Admin-Vollzugriff (ADR 0004) kommt aus dem Kategorie-A-Bundle;
        // Tabelle und Manager-Gruppe bleiben app-lokal konfiguriert.
        $context->registerService(DbTemporaryAdminAccessRepository::class, static fn($c): DbTemporaryAdminAccessRepository => new DbTemporaryAdminAccessRepository($c->get(IDBConnection::class), 'flz_room_admin_access', $c->get(ILockingProvider::class)));
        $context->registerServiceAlias(TemporaryAdminAccessRepositoryInterface::class, DbTemporaryAdminAccessRepository::class);
        $context->registerService(GroupTemporaryAdminAccessManagerPolicy::class, static fn($c): GroupTemporaryAdminAccessManagerPolicy => new GroupTemporaryAdminAccessManagerPolicy($c->get(IGroupManager::class), 'Datenschutzbeauftragte'));
        $context->registerServiceAlias(TemporaryAdminAccessManagerPolicy::class, GroupTemporaryAdminAccessManagerPolicy::class);
        $context->registerServiceAlias(TemporaryAdminAccessChecker::class, TemporaryAdminAccessService::class);
        $context->registerServiceAlias(TemporaryAdminAccessManager::class, TemporaryAdminAccessService::class);
        // App-lokale Retention-Historie der Adminfreigaben auf derselben Tabelle.
        $context->registerService(RoomAdminAccessHistoryRepository::class, static fn($c): RoomAdminAccessHistoryRepository => new RoomAdminAccessHistoryRepository($c->get(IDBConnection::class), $c->get(ILockingProvider::class)));
        $context->registerServiceAlias(RoomAdminAccessHistoryRepositoryInterface::class, RoomAdminAccessHistoryRepository::class);
    }

    public function boot(IBootContext $context): void
    {
    }
}
