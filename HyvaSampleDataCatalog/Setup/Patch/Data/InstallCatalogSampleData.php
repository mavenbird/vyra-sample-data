<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Setup\Patch\Data;

use Magento\Framework\App\Area;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\State;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchVersionInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mavenbird\HyvaSampleDataCatalog\Setup\Installer;

/**
 * Install sample data for Mavenbird catalog.
 *
 * Note: We don't use SampleData\Executor because it wraps the installer in emulateAreaCode()
 * which ends BEFORE the transaction commits. The ImageResizeAfterProductSave observer runs
 * during commit callbacks and requires an area code. By setting the area code directly here,
 * it persists through the entire DataPatch execution including the commit phase.
 *
 * When var/mavenbird-sample-data-config.json exists (--keep-luma mode), this patch also
 * sets the current store to the Mavenbird store view. This persists across all subsequent
 * DataPatches in the same setup:upgrade run, ensuring all Mavenbird modules install into
 * the correct website/store.
 */
class InstallCatalogSampleData implements DataPatchInterface, PatchVersionInterface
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
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @param Installer $installer
     * @param State $appState
     * @param StoreManagerInterface $storeManager
     * @param Filesystem $filesystem
     */
    public function __construct(
        Installer $installer,
        State $appState,
        StoreManagerInterface $storeManager,
        Filesystem $filesystem
    ) {
        $this->installer = $installer;
        $this->appState = $appState;
        $this->storeManager = $storeManager;
        $this->filesystem = $filesystem;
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

        // In --keep-luma mode, set the current store to Mavenbird so all data
        // (categories, products, customers, etc.) is created on the Mavenbird website.
        // setCurrentStore() was called in schema Recurring, but Magento resets
        // the store manager between the schema-recurring and data-patch phases.
        $this->applyStoreEmulation();

        $this->installer->install();
    }

    /**
     * Read the keep-luma config and set the current store if present.
     */
    private function applyStoreEmulation(): void
    {
        $varDir = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR);
        if (!$varDir->isExist('mavenbird-sample-data-config.json')) {
            return;
        }
        $json = $varDir->readFile('mavenbird-sample-data-config.json');
        $config = json_decode($json, true);
        if (!is_array($config) || empty($config['store_view_code'])) {
            return;
        }
        $this->storeManager->setCurrentStore($config['store_view_code']);
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies()
    {
        return [];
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
