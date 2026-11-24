<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Model\Import;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

/**
 * Rewrite product CSV files for multi-website installation (--keep-luma mode).
 *
 * When var/mavenbird-sample-data-config.json exists, this class creates a temporary
 * copy of each product CSV with:
 * - product_websites: "base" → configured website code (e.g., "mavenbird_web")
 * - categories: "Default Category/..." → configured root category name (e.g., "Mavenbird/...")
 *
 * Uses raw string replacement on CSV lines to preserve the original formatting
 * exactly as Magento's Import API expects it. fgetcsv/fputcsv would alter quoting.
 *
 * When the config file is absent, rewriteIfNeeded() returns the original path unchanged.
 */
class CsvRewriter
{
    private const CONFIG_FILE = 'mavenbird-sample-data-config.json';

    private Filesystem $filesystem;
    private ?array $config = null;
    private bool $configLoaded = false;

    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    /**
     * Return the config array, or null if not in --keep-luma mode.
     */
    public function getConfig(): ?array
    {
        if (!$this->configLoaded) {
            $this->configLoaded = true;
            $varDir = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR);
            if ($varDir->isExist(self::CONFIG_FILE)) {
                $json = $varDir->readFile(self::CONFIG_FILE);
                $decoded = json_decode($json, true);
                $this->config = is_array($decoded) ? $decoded : null;
            }
        }
        return $this->config;
    }

    /**
     * If in --keep-luma mode, create a temp CSV with rewritten columns.
     * Returns the original path if no rewrite is needed.
     */
    public function rewriteIfNeeded(string $csvPath): string
    {
        $config = $this->getConfig();
        if ($config === null) {
            return $csvPath;
        }

        $websiteCode = $config['website_code'] ?? 'mavenbird_web';
        $rootCategoryName = $config['root_category_name'] ?? 'Mavenbird';

        $content = file_get_contents($csvPath);
        if ($content === false) {
            return $csvPath;
        }

        // Simple string replacements that are safe for the known CSV structure:
        // - "product_websites" column always contains the unquoted literal "base"
        // - "categories" column always starts with "Default Category/"
        $content = str_replace(',base,', ',' . $websiteCode . ',', $content);
        $content = str_replace('Default Category/', $rootCategoryName . '/', $content);

        // Write temp file under Magento's var/ directory — the Import API's
        // CsvFactory requires paths relative to the Magento root.
        $varDir = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $varDir->create('mavenbird_csv_tmp');
        $tmpName = 'mavenbird_csv_tmp/' . uniqid('csv_', true) . '.csv';
        $tmpPath = $varDir->getAbsolutePath($tmpName);

        file_put_contents($tmpPath, $content);

        return $tmpPath;
    }
}
