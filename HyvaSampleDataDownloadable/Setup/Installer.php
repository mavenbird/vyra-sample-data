<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataDownloadable\Setup;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup;
use Magento\Framework\Setup\SampleData\Context as SampleDataContext;

class Installer implements Setup\SampleData\InstallerInterface
{
    /**
     * @var \Mavenbird\HyvaSampleDataDownloadable\Model\Product
     */
    private $productSetup;

    /**
     * @var \Magento\Framework\Setup\SampleData\FixtureManager
     */
    private $fixtureManager;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @param \Mavenbird\HyvaSampleDataDownloadable\Model\Product $productSetup
     * @param SampleDataContext $sampleDataContext
     * @param Filesystem $filesystem
     */
    public function __construct(
        \Mavenbird\HyvaSampleDataDownloadable\Model\Product $productSetup,
        SampleDataContext $sampleDataContext,
        Filesystem $filesystem
    ) {
        $this->productSetup = $productSetup;
        $this->fixtureManager = $sampleDataContext->getFixtureManager();
        $this->filesystem = $filesystem;
    }

    /**
     * {@inheritdoc}
     */
    public function install()
    {
        // Copy downloadable files to media directory first
        $this->copyDownloadableFiles();

        // Then install products via Import API, with links and gallery
        $this->productSetup->install(
            ['Mavenbird_HyvaSampleDataDownloadable::fixtures/products.csv'],
            ['Mavenbird_HyvaSampleDataDownloadable::fixtures/images.csv'],
            ['Mavenbird_HyvaSampleDataDownloadable::fixtures/links.csv']
        );
    }

    /**
     * Copy downloadable files from fixtures to media directory
     *
     * Paid links and free samples live in separate media directories — Magento
     * resolves a stored path such as /m/b/mb-3d-wall-hooks.zip relative to
     * downloadable/files/links or downloadable/files/samples depending on which
     * table references it, so a sample cannot be served out of the links tree.
     *
     * @return void
     */
    private function copyDownloadableFiles()
    {
        $this->copyFixtureDirectory('downloads', 'downloadable/files/links/m/b');
        $this->copyFixtureDirectory('samples', 'downloadable/files/samples/m/b');
    }

    /**
     * Copy one fixture directory into the media directory
     *
     * The m/b leaf is Magento's two-character hash of the file name, so every
     * fixture file has to be named mb-* for these paths to resolve.
     *
     * @param string $fixtureDirectory
     * @param string $targetDir
     * @return void
     */
    private function copyFixtureDirectory(string $fixtureDirectory, string $targetDir)
    {
        $sourceDir = $this->fixtureManager->getFixture(
            'Mavenbird_HyvaSampleDataDownloadable::fixtures/' . $fixtureDirectory
        );

        if (!is_dir($sourceDir)) {
            return;
        }

        $mediaDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $mediaDirectory->create($targetDir);

        $files = scandir($sourceDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $sourcePath = $sourceDir . '/' . $file;
            $targetPath = $targetDir . '/' . $file;

            if (is_file($sourcePath) && !$mediaDirectory->isExist($targetPath)) {
                $content = file_get_contents($sourcePath);
                $mediaDirectory->writeFile($targetPath, $content);
            }
        }
    }
}
