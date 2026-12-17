<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCA\FlzRooms\AppInfo\AppId;
use OCA\FlzRooms\Vendor\Filzmann\Shared\SuiteNavigation\StandaloneNavigationListener as SuiteNavigationListener;
use OCA\FlzRooms\Vendor\Filzmann\Shared\SuiteNavigation\SuiteMenuReader;
use OCP\App\IAppManager;
use OC\CapabilitiesManager;
use OCP\EventDispatcher\IEventListener;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Dünne app-spezifische Hülle um das Kategorie-A-Modul SuiteNavigation aus
 * flz_shared 0.5.0: Die orgsuite-SuiteMenuCapability-Consumer-Regel
 * (verbindlich Simon 2026-12-01) liegt im Vendor-Bundle; app-lokal bleiben
 * nur App-ID, Suite und der eigene Navigationseintrag.
 *
 * @template-implements IEventListener<LoadAdditionalEntriesEvent>
 */
final class StandaloneNavigationListener extends SuiteNavigationListener {
    private const ORDER = 83;

    public function __construct(
        IUserSession $userSession,
        IAppManager $appManager,
        INavigationManager $navigation,
        ?CapabilitiesManager $capabilitiesManager,
        private IURLGenerator $url,
        private IL10N $l10n,
    ) {
        parent::__construct(
            $userSession,
            $appManager,
            $navigation,
            new SuiteMenuReader($capabilitiesManager),
            AppId::VALUE,
            \OCA\FlzRooms\ProductFamily\ProductFamily::FAMILY,
            fn (): array => [
                'id' => AppId::VALUE,
                'type' => INavigationManager::TYPE_APPS,
                'app' => AppId::VALUE,
                'href' => $this->url->linkToRoute('flzrooms.page.index'),
                'icon' => $this->url->imagePath('flzrooms', 'app.svg'),
                'name' => $this->l10n->t('Räume'),
                'order' => self::ORDER,
            ],
        );
    }

}
