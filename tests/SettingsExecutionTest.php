<?php

declare(strict_types=1);

namespace OCP {
    interface IGroupManager
    {
        public function isAdmin(string $uid): bool;
    }

    final class Util
    {
        public static array $scripts = [];

        public static function addScript(string $app, string $file): void
        {
            self::$scripts[] = $file;
        }

        public static function addStyle(string $app, string $file): void
        {
        }
    }

    interface IURLGenerator { public function imagePath($app, $file); }
}

namespace OCP\Settings {
    interface IIconSection {
        public function getIcon();
        public function getID();
        public function getName();
        public function getPriority();
    }
    interface ISettings {
        public function getForm();
        public function getSection();
        public function getPriority();
    }
}

namespace OCP\AppFramework\Http {
    final class TemplateResponse {
        public function __construct(public string $appName, public string $templateName, public array $params = []) {}
    }
}

namespace OCA\FlzRooms\AppInfo {
    final class Application { public const APP_ID = 'flzrooms'; }
}

namespace OCA\FlzRooms\Service
{
    final class RoomAccessService
    {
        public function currentUid(): string
        {
            return 'test-account';
        }
    }

    final class RoomPermissionPolicyService
    {
        public bool $allowed = false;

        public function canConfigure(): bool
        {
            return $this->allowed;
        }
    }

    final class RoomRetentionPolicyService
    {
        public bool $allowed = false;

        public function canConfigure(): bool
        {
            return $this->allowed;
        }
    }

    final class RoomDemoPackService
    {
        public bool $active = false;

        public function isActive(): bool
        {
            return $this->active;
        }
    }
}

namespace {
    use OCA\FlzRooms\Settings\Admin;
    use OCA\FlzRooms\Settings\AdminSection;
    use OCP\IURLGenerator;

    $assert = static function (bool $condition, string $message): void {
        if (!$condition) throw new RuntimeException($message);
    };

    function p(string $text): void
    {
        echo htmlspecialchars($text, ENT_QUOTES);
    }

    $render = static function (string $template, array $_): string
    {
        $l = new class
        {
            public function t(string $text): string
            {
                return $text;
            }
        };
        OCP\Util::$scripts = [];
        ob_start();
        include dirname(__DIR__) . '/templates/' . $template . '.php';
        return trim(ob_get_clean());
    };

    $groups = new class implements OCP\IGroupManager
    {
        public bool $admin = true;

        public function isAdmin(string $uid): bool
        {
            return $this->admin && $uid === 'test-account';
        }
    };
    $permissions = new OCA\FlzRooms\Service\RoomPermissionPolicyService();
    $retention = new OCA\FlzRooms\Service\RoomRetentionPolicyService();
    $grants = new class implements OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager
    {
        public bool $allowed = false;

        public function canManageGrants(): bool
        {
            return $this->allowed;
        }

        public function currentAdminNeedsGrant(): bool
        {
            return false;
        }

        public function activate(string $targetUid, int $durationMinutes): array
        {
            throw new LogicException('Rendering must never activate grants.');
        }

        public function revoke(string $targetUid): bool
        {
            throw new LogicException('Rendering must never revoke grants.');
        }

        public function state(): array
        {
            throw new LogicException('Rendering must never load grant history.');
        }
    };
    $demoPack = new OCA\FlzRooms\Service\RoomDemoPackService();
    $admin = new Admin(new OCA\FlzRooms\Service\RoomAccessService(), $groups, $permissions, $retention, $grants, $demoPack);
    $form = $admin->getForm();
    $assert($form->appName === 'flzrooms' && $form->templateName === 'admin', 'The admin form points to the wrong template.');
    $assert(($form->params['demoContentActive'] ?? null) === false, 'Der Demo-Content-Status fehlt in den Admin-Parametern.');
    $assert($admin->getSection() === 'flzrooms', 'The admin form points to the wrong section.');
    $assert($admin->getPriority() === 30, 'The admin form priority changed unexpectedly.');

    $controls = [
        'flz-room-permission-settings-form' => 'permission-settings',
        'flz-room-retention-policy-form' => 'retention-policy',
        'flz-room-full-access-form' => 'admin-access',
    ];
    $technical = $render($form->templateName, $form->params);
    $assert(str_contains($technical, 'flz-room-admin-room-form'), 'Raumverwaltung fehlt für native Admins.');
    foreach ($controls as $id => $script)
    {
        $assert(!str_contains($technical, $id), "Datenschutzformular ohne Fachrecht: {$id}");
        $assert(!in_array($script, OCP\Util::$scripts, true), "Datenschutzskript ohne Fachrecht: {$script}");
    }

    $permissions->allowed = $retention->allowed = $grants->allowed = true;
    $privacy = $render('admin', $admin->getForm()->params);
    foreach ($controls as $id => $script)
    {
        $assert(str_contains($privacy, $id), "Formular für Admin mit Datenschutzrolle fehlt: {$id}");
        $assert(in_array($script, OCP\Util::$scripts, true), "Skript für Admin mit Datenschutzrolle fehlt: {$script}");
    }
    $assert(str_contains($privacy, 'data-open-admin-access'), 'Freigabesteuerung hat keinen Auslöser.');
    $permissions->allowed = false;
    $limited = $render('admin', $admin->getForm()->params);
    $assert(!str_contains($limited, 'flz-room-permission-settings-form'), 'Andere Datenschutzrechte ersetzen die Matrixfreigabe.');
    $assert(str_contains($limited, 'flz-room-retention-policy-form'), 'Unabhängige Retention-Freigabe fehlt.');

    $groups->admin = false;
    $permissions->allowed = true;
    $denied = $admin->getForm();
    $assert($denied->params === [], 'Fremder Aufruf erhält Parameter des Adminbereichs.');
    $assert($render('admin', $denied->params) === '', 'Datenschutzrolle allein öffnet den Adminbereich.');
    $assert(OCP\Util::$scripts === [], 'Fremder Aufruf lädt Adminskripte.');

    $calendar = $render('index', [
        'canViewRoomPlan' => true,
        'canManageRooms' => true,
        'canConfigurePermissions' => true,
        'canConfigureRetention' => true,
        'canManageAdminAccess' => true,
        'showMissingAdminGrant' => true,
    ]);
    $assert(str_contains($calendar, 'flz-room-booking-form'), 'Buchungsdialog fehlt im Kalender.');
    $assert(str_contains($calendar, 'flz-room-admin-grant-warning'), 'Hinweis auf fehlende Freigabe fehlt.');
    foreach ([...array_keys($controls), 'flz-room-settings-room-form', 'role="tablist"', 'data-open-admin-access'] as $id)
    {
        $assert(!str_contains($calendar, $id), "Verwaltungsfunktion im Kalender: {$id}");
    }
    foreach (['settings-tabs', 'room-management-settings', 'permission-settings', 'retention-policy'] as $script)
    {
        $assert(!in_array($script, OCP\Util::$scripts, true), "Verwaltungsskript im Kalender: {$script}");
    }

    $assert(!str_contains($calendar, 'href='), 'Hinweis enthält einen Freigabelink ohne Berechtigung.');
    $warning = $render('index', [
        'showMissingAdminGrant' => true,
        'adminAccessUrl' => '/cloud/settings/admin/flzrooms#flz-room-open-admin-access',
    ]);
    $assert(str_contains($warning, 'href="/cloud/settings/admin/flzrooms#flz-room-open-admin-access"'), 'Freigabelink im Hinweis fehlt.');
    $assert(str_contains($privacy, 'id="flz-room-open-admin-access"'), 'Sprungziel fehlt.');
    $assert(!str_contains($warning, 'flz-room-full-access-form'), 'Warnung enthält Freigabeformular.');

    $url = new class implements IURLGenerator {
        public function imagePath($app, $file): string { return "{$app}/img/{$file}"; }
    };
    $section = new AdminSection($url);
    $assert($section->getIcon() === 'flzrooms/img/app.svg', 'The admin section points to the wrong icon.');
    $assert($section->getID() === 'flzrooms', 'The admin section exposes the wrong id.');
    $assert($section->getName() === 'Filzmann Rooms', 'The admin section exposes the wrong name.');
    $assert($section->getPriority() === 65, 'The admin section priority changed unexpectedly.');

    echo "Filzmann Rooms settings execution tests passed\n";
}
