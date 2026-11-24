<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Model;

use Magento\Catalog\Model\ResourceModel\Eav\AttributeFactory;
use Magento\Eav\Api\AttributeManagementInterface;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute\SetFactory;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Group\CollectionFactory as GroupCollectionFactory;
use Magento\Framework\Setup\SampleData\Context as SampleDataContext;

class Attribute
{
    /**
     * @var \Magento\Framework\Setup\SampleData\FixtureManager
     */
    private $fixtureManager;

    /**
     * @var \Magento\Framework\File\Csv
     */
    private $csvReader;

    /**
     * @var AttributeFactory
     */
    private $attributeFactory;

    /**
     * @var Config
     */
    private $eavConfig;

    /**
     * @var SetFactory
     */
    private $attributeSetFactory;

    /**
     * @var AttributeManagementInterface
     */
    private $attributeManagement;

    /**
     * @var GroupCollectionFactory
     */
    private $groupCollectionFactory;

    /**
     * @var int
     */
    private $attributeSortOrder = 1000;

    /**
     * @param SampleDataContext $sampleDataContext
     * @param AttributeFactory $attributeFactory
     * @param Config $eavConfig
     * @param SetFactory $attributeSetFactory
     * @param AttributeManagementInterface $attributeManagement
     * @param GroupCollectionFactory $groupCollectionFactory
     */
    public function __construct(
        SampleDataContext $sampleDataContext,
        AttributeFactory $attributeFactory,
        Config $eavConfig,
        SetFactory $attributeSetFactory,
        AttributeManagementInterface $attributeManagement,
        GroupCollectionFactory $groupCollectionFactory
    ) {
        $this->fixtureManager = $sampleDataContext->getFixtureManager();
        $this->csvReader = $sampleDataContext->getCsvReader();
        $this->attributeFactory = $attributeFactory;
        $this->eavConfig = $eavConfig;
        $this->attributeSetFactory = $attributeSetFactory;
        $this->attributeManagement = $attributeManagement;
        $this->groupCollectionFactory = $groupCollectionFactory;
    }

    /**
     * Install sample data attributes
     *
     * @param array $fixtures
     * @return void
     */
    public function install(array $fixtures)
    {
        foreach ($fixtures as $fileName) {
            $fileName = $this->fixtureManager->getFixture($fileName);
            if (!file_exists($fileName)) {
                continue;
            }

            $rows = $this->csvReader->getData($fileName);
            $header = array_shift($rows);

            foreach ($rows as $row) {
                $data = [];
                foreach ($row as $key => $value) {
                    $data[$header[$key]] = $value;
                }
                $this->createAttribute($data);
            }
        }
    }

    /**
     * Create attribute from data
     *
     * @param array $data
     * @return void
     */
    private function createAttribute(array $data)
    {
        $attribute = $this->eavConfig->getAttribute('catalog_product', $data['attribute_code']);

        if ($attribute->getId()) {
            // Heal the user-defined flag on attributes created by earlier releases,
            // which left it at the default 0. That made them read as system
            // attributes: the reset's is_user_defined = 1 delete never removed
            // them, and Hyva_LinkedProducts refuses them as link attributes.
            if (!(int) $attribute->getIsUserDefined()) {
                $attribute->setIsUserDefined(1);
                $attribute->save();
            }
            // Attribute exists - add any missing options
            if (!empty($data['option'])) {
                $this->addMissingOptions($attribute, $data['option']);
            }
            // Assign to attribute sets if needed
            if (!empty($data['attribute_set'])) {
                $attributeSets = explode("\n", $data['attribute_set']);
                foreach ($attributeSets as $setName) {
                    $setName = trim($setName);
                    if (empty($setName)) {
                        continue;
                    }
                    $this->assignToAttributeSet($attribute, $setName);
                }
            }
            return;
        }

        /** @var \Magento\Catalog\Model\ResourceModel\Eav\Attribute $attribute */
        $attribute = $this->attributeFactory->create();
        $attribute->setData([
            'attribute_code' => $data['attribute_code'],
            'entity_type_id' => $this->eavConfig->getEntityType('catalog_product')->getId(),
            // These are custom merchant attributes, not Magento system attributes.
            // Without the flag they default to 0 and read as system attributes,
            // which e.g. excludes them from Hyva_LinkedProducts' link-attribute
            // picker and group import (both require user-defined selects).
            'is_user_defined' => 1,
            'is_global' => $data['is_global'] ?? 1,
            'frontend_input' => $data['frontend_input'],
            'frontend_label' => $data['frontend_label'],
            'is_filterable' => $data['is_filterable'] ?? 0,
            'is_filterable_in_search' => $data['is_filterable_in_search'] ?? 0,
            'is_searchable' => $data['is_searchable'] ?? 0,
            'is_comparable' => $data['is_comparable'] ?? 0,
            'is_visible_in_advanced_search' => $data['is_visible_in_advanced_search'] ?? 0,
            'is_html_allowed_on_front' => $data['is_html_allowed_on_front'] ?? 0,
            'is_used_for_price_rules' => $data['is_used_for_price_rules'] ?? 0,
            'is_visible_on_front' => $data['is_visible_on_front'] ?? 1,
            'used_in_product_listing' => $data['used_in_product_listing'] ?? 0,
            'used_for_sort_by' => $data['used_for_sort_by'] ?? 0,
            'backend_type' => $this->getBackendType($data['frontend_input']),
        ]);

        if (!empty($data['option'])) {
            $options = explode("\n", $data['option']);
            $optionData = ['option' => ['value' => []]];
            foreach ($options as $option) {
                $optionData['option']['value']['option_' . md5($option)] = [$option];
            }
            $attribute->addData($optionData);
        }

        $attribute->save();

        // Assign to attribute sets
        if (!empty($data['attribute_set'])) {
            $attributeSets = explode("\n", $data['attribute_set']);
            foreach ($attributeSets as $setName) {
                $setName = trim($setName);
                if (empty($setName)) {
                    continue;
                }
                $this->assignToAttributeSet($attribute, $setName);
            }
        }
    }

    /**
     * Add missing options to an existing attribute
     *
     * @param \Magento\Eav\Model\Entity\Attribute\AbstractAttribute $attribute
     * @param string $optionString
     * @return void
     */
    private function addMissingOptions($attribute, string $optionString)
    {
        $existingOptions = [];
        $source = $attribute->getSource();
        if ($source) {
            foreach ($source->getAllOptions(false) as $option) {
                $existingOptions[strtolower(trim($option['label']))] = $option['value'];
            }
        }

        $newOptions = explode("\n", $optionString);
        $optionsToAdd = [];

        foreach ($newOptions as $option) {
            $option = trim($option);
            if (empty($option)) {
                continue;
            }
            if (!isset($existingOptions[strtolower($option)])) {
                $optionsToAdd[] = $option;
            }
        }

        if (!empty($optionsToAdd)) {
            $optionData = ['option' => ['value' => []]];
            foreach ($optionsToAdd as $option) {
                $optionData['option']['value']['option_' . md5($option)] = [$option];
            }
            $attribute->addData($optionData);
            $attribute->save();
        }
    }

    /**
     * Get backend type from frontend input
     *
     * @param string $frontendInput
     * @return string
     */
    private function getBackendType(string $frontendInput): string
    {
        $types = [
            'text' => 'varchar',
            'textarea' => 'text',
            'select' => 'int',
            'multiselect' => 'varchar',
            'boolean' => 'int',
            'date' => 'datetime',
            'price' => 'decimal',
            'weight' => 'decimal',
        ];
        return $types[$frontendInput] ?? 'varchar';
    }

    /**
     * Assign attribute to attribute set using the proper Magento API
     *
     * @param \Magento\Eav\Model\Entity\Attribute\AbstractAttribute $attribute
     * @param string $setName
     * @return void
     */
    private function assignToAttributeSet($attribute, string $setName)
    {
        $attributeSetId = $this->getAttributeSetIdByName($setName);
        if (!$attributeSetId) {
            return;
        }

        // Check if attribute is already assigned to this set
        if ($this->isAttributeInSet($attribute->getAttributeCode(), $attributeSetId)) {
            return;
        }

        $attributeGroupId = $this->getDefaultGroupId($attributeSetId);
        if (!$attributeGroupId) {
            return;
        }

        $this->attributeSortOrder++;

        try {
            $this->attributeManagement->assign(
                'catalog_product',
                $attributeSetId,
                $attributeGroupId,
                $attribute->getAttributeCode(),
                $this->attributeSortOrder
            );
        } catch (\Exception $e) {
            // Attribute may already be assigned, ignore
        }
    }

    /**
     * Get or create attribute set by name
     *
     * If the attribute set doesn't exist, creates it by cloning from the Default set.
     *
     * @param string $setName
     * @return int|null
     */
    private function getAttributeSetIdByName(string $setName): ?int
    {
        $entityTypeId = $this->eavConfig->getEntityType('catalog_product')->getId();

        $setCollection = $this->attributeSetFactory->create()->getResourceCollection()
            ->addFieldToFilter('entity_type_id', $entityTypeId)
            ->addFieldToFilter('attribute_set_name', $setName)
            ->setPageSize(1);

        $attributeSet = $setCollection->getFirstItem();

        if (!$attributeSet || !$attributeSet->getId()) {
            // Create the attribute set by cloning from Default
            $attributeSet = $this->attributeSetFactory->create();
            $attributeSet->setEntityTypeId($entityTypeId);
            $attributeSet->setAttributeSetName($setName);
            $attributeSet->save();

            // Clone structure from the default attribute set
            $defaultSetId = $this->eavConfig->getEntityType('catalog_product')
                ->getDefaultAttributeSetId();
            $attributeSet->initFromSkeleton($defaultSetId);
            $attributeSet->save();
        }

        return (int) $attributeSet->getId();
    }

    /**
     * Get default group ID for an attribute set
     *
     * @param int $attributeSetId
     * @return int|null
     */
    private function getDefaultGroupId(int $attributeSetId): ?int
    {
        $groupCollection = $this->groupCollectionFactory->create()
            ->addFieldToFilter('attribute_set_id', $attributeSetId)
            ->addFieldToFilter('default_id', 1)
            ->setPageSize(1);

        $defaultGroup = $groupCollection->getFirstItem();

        if ($defaultGroup && $defaultGroup->getId()) {
            return (int) $defaultGroup->getId();
        }

        // Fallback: get first group if no default is set
        $groupCollection = $this->groupCollectionFactory->create()
            ->addFieldToFilter('attribute_set_id', $attributeSetId)
            ->setOrder('sort_order', 'ASC')
            ->setPageSize(1);

        $firstGroup = $groupCollection->getFirstItem();

        return $firstGroup && $firstGroup->getId() ? (int) $firstGroup->getId() : null;
    }

    /**
     * Check if attribute is already assigned to attribute set
     *
     * @param string $attributeCode
     * @param int $attributeSetId
     * @return bool
     */
    private function isAttributeInSet(string $attributeCode, int $attributeSetId): bool
    {
        try {
            $attributes = $this->attributeManagement->getAttributes('catalog_product', $attributeSetId);
            foreach ($attributes as $attr) {
                if ($attr->getAttributeCode() === $attributeCode) {
                    return true;
                }
            }
        } catch (\Exception $e) {
            // If we can't check, assume not assigned
        }
        return false;
    }
}
