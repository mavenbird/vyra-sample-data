<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataSwatches\Setup\Patch\Data;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchVersionInterface;
use Mavenbird\HyvaSampleDataSwatches\Setup\Installer;
use Mavenbird\HyvaSampleDataCatalog\Setup\Patch\Data\InstallCatalogSampleData;
use Mavenbird\HyvaSampleDataConfigurable\Setup\Patch\Data\InstallConfigurableSampleData;

/**
 * Install swatches for Mavenbird sample data.
 *
 * Converts the color and size attributes to visual and text swatches respectively.
 * This patch must run after the catalog and configurable product patches have created
 * the attributes and products.
 */
class InstallSwatchesSampleData implements DataPatchInterface, PatchVersionInterface
{
    /**
     * @var Installer
     */
    private Installer $installer;

    /**
     * @var State
     */
    private State $appState;

    /**
     * @param Installer $installer
     * @param State $appState
     */
    public function __construct(
        Installer $installer,
        State $appState
    ) {
        $this->installer = $installer;
        $this->appState = $appState;
    }

    /**
     * {@inheritdoc}
     */
    public function apply()
    {
        // Set area code if not already set - this persists through the transaction commit
        try {
            $this->appState->getAreaCode();
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->appState->setAreaCode(Area::AREA_ADMINHTML);
        }

        $this->installer->install();
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies()
    {
        return [
            InstallCatalogSampleData::class,
            InstallConfigurableSampleData::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function getVersion()
    {
        return '1.0.0';
    }

    /**
     * {@inheritdoc}
     */
    public function getAliases()
    {
        return [];
    }
}
