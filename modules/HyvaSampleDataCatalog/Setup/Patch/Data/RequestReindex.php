<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Setup\Patch\Data;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Create a flag file that triggers a full reindex in RecurringData.
 *
 * DataPatches run exactly once (tracked in patch_list), so the flag is written
 * once per install. RecurringData runs on every setup:upgrade and consumes the
 * flag, ensuring the reindex happens exactly once after data import.
 */
class RequestReindex implements DataPatchInterface
{
    private const FLAG_FILE = '.mavenbird-sample-data-reindex.flag';

    private Filesystem $filesystem;

    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    public function apply(): self
    {
        $varDir = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $varDir->writeFile(self::FLAG_FILE, (string) time());

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
