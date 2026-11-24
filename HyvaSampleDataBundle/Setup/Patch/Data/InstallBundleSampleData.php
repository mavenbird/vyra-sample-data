<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataBundle\Setup\Patch\Data;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchVersionInterface;
use Mavenbird\HyvaSampleDataBundle\Setup\Installer;

/**
 * Install sample data for Mavenbird bundle products.
 *
 * Note: We don't use SampleData\Executor because it wraps the installer in emulateAreaCode()
 * which ends BEFORE the transaction commits. The ImageResizeAfterProductSave observer runs
 * during commit callbacks and requires an area code. By setting the area code directly here,
 * it persists through the entire DataPatch execution including the commit phase.
 */
class InstallBundleSampleData implements DataPatchInterface, PatchVersionInterface
{
    /**
     * @var Installer
     */
    private $installer;

    /**
     * @var State
     */
    private $appState;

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
            \Mavenbird\HyvaSampleDataCatalog\Setup\Patch\Data\InstallCatalogSampleData::class,
            \Mavenbird\HyvaSampleDataConfigurable\Setup\Patch\Data\InstallConfigurableSampleData::class,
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
