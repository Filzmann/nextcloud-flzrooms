<?php

declare(strict_types=1);

namespace OCP { interface IRequest {} }
namespace OCP\AppFramework { class Controller { public function __construct(string $appName,\OCP\IRequest $request){} } final class Http { public const STATUS_FORBIDDEN=403; } }
namespace OCP\AppFramework\Http {
    class TemplateResponse { public function __construct(public string $appName,public string $templateName,public array $params=[]){} }
    class JSONResponse { public function __construct(private array $data=[],private int $status=200){} public function getStatus():int{return $this->status;} }
}
namespace OCP\AppFramework\Http\Attribute { #[\Attribute(\Attribute::TARGET_METHOD)] final class NoAdminRequired {} #[\Attribute(\Attribute::TARGET_METHOD)] final class NoCSRFRequired {} }
namespace OC { class CapabilitiesManager { public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; } } }
namespace OCP {
    class Server {
        private static array $services = [];
        public static function setService(string $name, $service): void { self::$services[$name] = $service; }
        public static function get(string $name) {
            if (isset(self::$services[$name]) && self::$services[$name] !== null) return self::$services[$name];
            throw new \RuntimeException("Service $name not found");
        }
    }
}
namespace OCA\FlzRooms\AppInfo { final class Application { public const APP_ID='flzrooms'; } }
namespace OCA\FlzRooms\Service {
    final class TemporaryAdminAccessService implements \OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager {
        public bool $needsGrant=false;
        public function state():array{return ['maxDurationMinutes'=>1440,'history'=>[]];}
        public function activate(string $targetUid,int $durationMinutes):array{return [];}
        public function revoke(string $targetUid):bool{return true;}
        public function canManageGrants():bool{return false;}
        public function currentAdminNeedsGrant():bool{return $this->needsGrant;}
    }
    final class RoomRetentionPolicyService { public function canConfigure():bool{return false;} }
    final class RoomAccessService { public bool $allowed=false; public bool $manageRooms=false; public function canView():bool{return $this->allowed;} public function canManageRooms():bool{return $this->manageRooms;} }
    final class RoomPermissionPolicyService { public bool $configurator=false; public function canConfigure():bool{return $this->configurator;} }
}
namespace {
    use OCA\FlzRooms\Controller\PageController;
    use OCA\FlzRooms\Service\RoomPermissionPolicyService;
    use OCA\FlzRooms\Service\RoomAccessService;
    use OCA\FlzRooms\Service\RoomRetentionPolicyService;
    use OCA\FlzRooms\Service\TemporaryAdminAccessService;
    use OCP\AppFramework\Http;

    $access=new RoomAccessService();
    $permissions=new RoomPermissionPolicyService();
    $controller=new PageController(new class implements OCP\IRequest{},new TemporaryAdminAccessService(),new RoomRetentionPolicyService(),$access,$permissions);
    $denied=$controller->index();
    if(!$denied instanceof OCP\AppFramework\Http\JSONResponse||$denied->getStatus()!==Http::STATUS_FORBIDDEN)throw new RuntimeException('Direkter Seitenzugriff bleibt für gewöhnliche Konten offen.');
    $permissions->configurator=true;
    $configurationPage=$controller->index();
    if(!$configurationPage instanceof OCP\AppFramework\Http\TemplateResponse||($configurationPage->params['canViewRoomPlan']??true)!==false||($configurationPage->params['canConfigurePermissions']??false)!==true)throw new RuntimeException('Datenschutzbeauftragte erreichen die Rechtesteuerung nicht getrennt von Raumdaten.');
    $permissions->configurator=false;
    $access->manageRooms=true;
    $roomSettingsPage=$controller->index();
    if(!$roomSettingsPage instanceof OCP\AppFramework\Http\TemplateResponse||($roomSettingsPage->params['canManageRooms']??false)!==true||($roomSettingsPage->params['canViewRoomPlan']??true)!==false)throw new RuntimeException('Sekretariat oder native Administration erreicht die Raumverwaltung nicht getrennt von Buchungsdaten.');
    $access->manageRooms=false;
    $access->allowed=true;
    $roomPage=$controller->index();
    if(!$roomPage instanceof OCP\AppFramework\Http\TemplateResponse||($roomPage->params['canViewRoomPlan']??false)!==true)throw new RuntimeException('Konfigurierte Organisationskräfte erreichen den Raumplan nicht.');

    // Overlay-Gating: showMissingAdminGrant nur bei bestätigter Datenschutz-Capability
    $adminAccess=new TemporaryAdminAccessService();
    $adminAccess->needsGrant=true;
    $gatedController=new PageController(new class implements OCP\IRequest{},$adminAccess,new RoomRetentionPolicyService(),$access,$permissions);

    // Positiv: flz_data_protection available=true + dpo_configured=true, Grant fehlt -> Overlay anzeigen
    \OCP\Server::setService('\\OC\\CapabilitiesManager',new class extends \OC\CapabilitiesManager {
        public function getCapabilities(bool $public = false, bool $initialState = false): array { return ['flz_data_protection'=>['available'=>true,'dpo_configured'=>true]]; }
    });
    $gatedPage=$gatedController->index();
    if(!$gatedPage instanceof OCP\AppFramework\Http\TemplateResponse||($gatedPage->params['showMissingAdminGrant']??false)!==true)throw new RuntimeException('Positiv: Overlay muss bei bestätigter Datenschutz-Capability und fehlendem Grant angezeigt werden.');

    // Negativ 1: dpo_configured=false, Grant fehlt -> kein Overlay
    \OCP\Server::setService('\\OC\\CapabilitiesManager',new class extends \OC\CapabilitiesManager {
        public function getCapabilities(bool $public = false, bool $initialState = false): array { return ['flz_data_protection'=>['available'=>true,'dpo_configured'=>false]]; }
    });
    $ungatedPage=$gatedController->index();
    if(!$ungatedPage instanceof OCP\AppFramework\Http\TemplateResponse||($ungatedPage->params['showMissingAdminGrant']??true)!==false)throw new RuntimeException('Negativ: Ohne bestätigte Datenschutzrolle darf das Overlay trotz fehlendem Grant nicht erscheinen.');

    // Negativ 2: Capability fehlt vollständig, Grant fehlt -> kein Overlay
    \OCP\Server::setService('\\OC\\CapabilitiesManager',new class extends \OC\CapabilitiesManager {
        public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
    });
    $noCapPage=$gatedController->index();
    if(!$noCapPage instanceof OCP\AppFramework\Http\TemplateResponse||($noCapPage->params['showMissingAdminGrant']??true)!==false)throw new RuntimeException('Negativ: Fehlende flz_data_protection-Capability darf das Overlay trotz fehlendem Grant nicht erscheinen.');

    // Negativ 3: Capability-Zugriff schlägt fehl (kein Service), Grant fehlt -> kein Overlay
    \OCP\Server::setService('\\OC\\CapabilitiesManager',null);
    $throwPage=$gatedController->index();
    if(!$throwPage instanceof OCP\AppFramework\Http\TemplateResponse||($throwPage->params['showMissingAdminGrant']??true)!==false)throw new RuntimeException('Negativ: Fehler beim Capability-Zugriff darf das Overlay trotz fehlendem Grant nicht erscheinen.');

    echo "Filzmann Rooms page access tests passed\n";
}
