<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataSwatches\Model;

use Magento\Eav\Model\Config;

/**
 * Convert the jewelry attributes to swatches.
 *
 * Swatches are configured at the attribute level, not the product level:
 * - color becomes a visual (colour chip) swatch
 * - ring_size, chain_length and bangle_size become text swatches
 */
class Swatches
{
    private Config $eavConfig;

    /**
     * @var array<string, string>
     */
    private array $colorMap = [
        'Gold' => '#D4AF37',
        'Rose Gold' => '#D99A8A',
        'Silver' => '#C3C7CC',
        'Antique Gold' => '#A67C2E',
        'Oxidised Silver' => '#5E6166',
        'Gunmetal' => '#4B4F56',
        'Black' => '#1A1A1A',
        'White' => '#FFFFFF',
        'Blush Pink' => '#F2C4CE',
        'Emerald Green' => '#2F8F5B',
        'Multicolour' => '#B07CC6',
    ];

    private const TEXT_SWATCH_ATTRIBUTES = ['ring_size', 'chain_length', 'bangle_size'];

    public function __construct(Config $eavConfig)
    {
        $this->eavConfig = $eavConfig;
    }

    public function install(): void
    {
        $this->convertColorToSwatches();
        foreach (self::TEXT_SWATCH_ATTRIBUTES as $code) {
            $this->convertToTextSwatches($code);
        }
    }

    private function convertColorToSwatches(): void
    {
        $attribute = $this->eavConfig->getAttribute('catalog_product', 'color');
        if (!$attribute->getId()) {
            return;
        }

        $optionVisual = ['value' => []];
        $swatchVisual = ['value' => []];

        foreach ($attribute->getSource()->getAllOptions(false) as $option) {
            $label = $option['label'];
            if (isset($this->colorMap[$label])) {
                $optionVisual['value'][$option['value']] = [$label];
                $swatchVisual['value'][$option['value']] = $this->colorMap[$label];
            }
        }

        $attribute->addData([
            'swatch_input_type' => 'visual',
            'update_product_preview_image' => 1,
            'use_product_image_for_swatch' => 0,
            // The attribute must be loaded into the listing collection for its swatches
            // to render on category and search pages, not just on the product page.
            'used_in_product_listing' => 1,
            'optionvisual' => $optionVisual,
            'swatchvisual' => $swatchVisual,
        ]);
        $attribute->save();
    }

    private function convertToTextSwatches(string $code): void
    {
        $attribute = $this->eavConfig->getAttribute('catalog_product', $code);
        if (!$attribute->getId()) {
            return;
        }

        $optionText = ['value' => []];
        $swatchText = ['value' => []];

        foreach ($attribute->getSource()->getAllOptions(false) as $option) {
            $optionText['value'][$option['value']] = [$option['label']];
            $swatchText['value'][$option['value']] = [$option['label']];
        }

        $attribute->addData([
            'swatch_input_type' => 'text',
            'optiontext' => $optionText,
            'swatchtext' => $swatchText,
        ]);
        $attribute->save();
    }
}
