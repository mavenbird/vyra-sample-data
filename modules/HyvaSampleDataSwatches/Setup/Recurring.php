<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataSwatches\Setup;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

/**
 * Reset cleanup for the swatches module.
 *
 * Removes the attribute swatch media this module stages, so a reinstall starts
 * from nothing. Runs in the schema-recurring phase, before any data patch, and
 * only when the reset flag is present.
 *
 * The attribute options and their swatch values are NOT cleaned here: they hang
 * off the `fabric` attribute, which the catalog module's Recurring deletes from
 * eav_attribute, cascading through eav_attribute_option to
 * eav_attribute_option_swatch.
 */
class Recurring implements InstallSchemaInterface
{
    /**
     * Media paths owned by this module, relative to pub/media.
     *
     * The originals are re-copied by Installer::copySwatchImages() on install.
     * The two derived caches must go as well: Magento only regenerates a
     * resized variant when it is absent, so a cache built from earlier (or
     * missing) originals is served indefinitely — including undecodable
     * WebP files produced while the source was absent.
     */
    private const MEDIA_PATHS = [
        'attribute/swatch',
        'converted/attribute',
    ];

    private Filesystem $filesystem;

    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    public function install(SchemaSetupInterface $setup, ModuleContextInterface $context): void
    {
        $varDir = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR);
        if (!$varDir->isExist('.mavenbird-sample-data-reset')) {
            return;
        }

        $mediaDir = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        foreach (self::MEDIA_PATHS as $path) {
            if ($mediaDir->isExist($path)) {
                $mediaDir->delete($path);
            }
        }
    }
}
