<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Capability;

use OCA\FlzRooms\AppInfo\AppId;
use OCA\FlzRooms\ProductFamily\ProductFamily;
use OCP\Capabilities\ICapability;

/**
 * Veröffentlicht die app-lokale Produktfamilie als Capability (ProductFamily-V1-Vertrag).
 * Payload: ['<appId>' => ['product_family' => ['family' => string, 'navigationLabel' => string,
 * 'order' => int, 'route' => string, 'menu' => bool]]]. OrgSuite liest nur aus.
 */
final class ProductFamilyCapability implements ICapability {
    public function getCapabilities(): array {
        return [
            AppId::VALUE => [
                'product_family' => [
                    'family' => ProductFamily::FAMILY,
                    'navigationLabel' => ProductFamily::NAVIGATION_LABEL,
                    'order' => ProductFamily::ORDER,
                    'route' => ProductFamily::ROUTE,
                    'menu' => ProductFamily::MENU,
                ],
            ],
        ];
    }
}
