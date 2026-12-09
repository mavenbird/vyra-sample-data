<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Setup;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\State;
use Magento\Framework\Filesystem;
use Magento\Indexer\Model\Indexer\CollectionFactory;
use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;

/**
 * Reindex all indexers and flush backend caches once after sample data installation.
 *
 * The RequestReindex DataPatch creates the reindex flag file during install.
 * This RecurringData runs on every setup:upgrade — if the flag exists it
 * triggers a full reindex, flushes backend caches populated during the
 * setup:upgrade (config / eav / collections), and deletes the flag. The flag
 * is deleted only after both reindex and cache flush complete so a crash
 * mid-flow retries on the next run.
 *
 * This class also opportunistically deletes the `.mavenbird-sample-data-reset` and
 * `mavenbird-sample-data-config.json` files, which are consumed earlier in the same
 * setup:upgrade by the schema-recurring Recurring.php. Those deletions are
 * idempotent cleanup — only the reindex flag's deletion is load-bearing for
 * the retry-on-crash contract.
 */
class RecurringData implements InstallDataInterface
{
    private const FLAG_FILE = '.mavenbird-sample-data-reindex.flag';

    /**
     * Backend caches populated during setup:upgrade that must be flushed
     * after sample-data install so subsequent frontend requests read fresh
     * values instead of pre-install state.
     *
     * Frontend rendering caches (full_page, block_html, layout) are NOT
     * populated by a CLI setup:upgrade and don't need flushing here.
     *
     * - config: scoped config paths changed by Recurring.php (e.g.
     *   catalog/price/scope, currency/options/*) and by patches; the suspected
     *   root cause of the intermittent stale-wishlist-price symptom in
     *   scenario `--replace-luma` on a fresh install.
     * - eav: EAV attribute metadata warmed as patches create/modify attributes.
     * - collections: collection result sets warmed by any patch that loads via
     *   a collection.
     */
    private const CACHE_TYPES_TO_FLUSH = [
        'config',
        'eav',
        'collections',
    ];

    private CollectionFactory $indexerCollectionFactory;
    private Filesystem $filesystem;
    private State $appState;
    private TypeListInterface $cacheTypeList;

    public function __construct(
        CollectionFactory $indexerCollectionFactory,
        Filesystem $filesystem,
        State $appState,
        TypeListInterface $cacheTypeList
    ) {
        $this->indexerCollectionFactory = $indexerCollectionFactory;
        $this->filesystem = $filesystem;
        $this->appState = $appState;
        $this->cacheTypeList = $cacheTypeList;
    }

    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context): void
    {
        $varDir = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);

        // Remove the reset flag after all schema-recurring (cleanup) and data patches
        // (reinstall) have completed, so subsequent setup:upgrade calls don't re-apply
        // the destructive reset.
        if ($varDir->isExist('.mavenbird-sample-data-reset')) {
            $varDir->delete('.mavenbird-sample-data-reset');
        }

        // Remove the keep-luma config file — it's ephemeral, only needed during
        // the setup:upgrade run that creates the Mavenbird website and imports data.
        if ($varDir->isExist('mavenbird-sample-data-config.json')) {
            $varDir->delete('mavenbird-sample-data-config.json');
        }

        if (!$varDir->isExist(self::FLAG_FILE)) {
            return;
        }

        // Emulate crontab area so indexers that depend on area code work correctly
        $this->appState->emulateAreaCode(
            \Magento\Framework\App\Area::AREA_CRONTAB,
            function () {
                $indexers = $this->indexerCollectionFactory->create()->getItems();
                foreach ($indexers as $indexer) {
                    $indexer->reindexAll();
                }
            }
        );

        foreach (self::CACHE_TYPES_TO_FLUSH as $type) {
            $this->cacheTypeList->cleanType($type);
        }

        $varDir->delete(self::FLAG_FILE);
    }
}
