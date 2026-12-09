<?php
declare(strict_types=1);
namespace Mavenbird\ReviewsSampleData\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;
use Mavenbird\ReviewsSampleData\Setup\Installer;

/** Reviews products added after the first run (e.g. bundles and grouped products). Reviewed products are skipped. */
class AddReviewsForNewProducts implements DataPatchInterface, NonTransactionableInterface
{
    public function __construct(private Installer $installer) {}
    public function apply() { $this->installer->install(); return $this; }
    public static function getDependencies(): array { return [InstallSampleReviews::class]; }
    public function getAliases(): array { return []; }
}
