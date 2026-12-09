<?php
declare(strict_types=1);
namespace Mavenbird\ReviewsSampleData\Setup;

use Magento\Framework\App\State;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Review\Model\RatingFactory;
use Magento\Review\Model\Review;
use Magento\Review\Model\ReviewFactory;
use Magento\Review\Model\ResourceModel\Rating\CollectionFactory as RatingCollectionFactory;
use Magento\Store\Model\GroupFactory;
use Magento\Store\Model\StoreFactory;

/**
 * Adds 2-4 approved dummy reviews (with a star rating) to every catalog-visible product of each
 * industry store. Reviews are visible in the industry store and in the Retail store.
 * Products that already have a review in that store are skipped, so it is safe to run again.
 * Output is deterministic (seeded by product ID).
 */
class Installer
{
    private const STORES = ['fashion', 'footwear', 'jewelry', 'healthcare', 'medicare', 'electronics',
        'groceries', 'organic', 'auto_parts', 'cosmetics', 'fitness', 'furniture', 'wine'];

    private const NAMES = ['Aarav', 'Priya', 'Emma', 'Liam', 'Sofia', 'Noah', 'Ananya', 'Oliver', 'Mia',
        'Rohan', 'Chloe', 'Arjun', 'Isla', 'Kabir', 'Grace', 'Lucas', 'Meera', 'Ethan', 'Zara', 'Daniel',
        'Nisha', 'Jack', 'Leah', 'Vikram', 'Hannah', 'Sam', 'Ava', 'Ishaan', 'Ruby', 'Omar'];

    private const REVIEWS = [
        5 => [['Absolutely love it', 'The %s exceeded my expectations. Great quality and exactly as described.'],
              ['Five stars', 'Really happy with the %s. Arrived quickly and well packaged.'],
              ['Excellent value', 'Great quality for the price. I would happily buy the %s again.'],
              ['Highly recommend', 'Bought the %s as a gift and they loved it. Recommended!'],
              ['Perfect', 'The %s is just what I was looking for. No complaints at all.']],
        4 => [['Very good', 'Solid product. The %s works well, just a small detail could be better.'],
              ['Happy with it', 'Good quality %s. Delivery took a day longer than expected.'],
              ['Nice purchase', 'The %s looks great. Would give five stars if the price were a bit lower.'],
              ['Good buy', 'Does the job nicely. Pleased with the %s overall.']],
        3 => [['It is okay', 'The %s is decent but not exceptional. Fine for everyday use.'],
              ['Average', 'Does what it says. The %s is a little different from the photos.']],
    ];

    public function __construct(
        private ReviewFactory $reviews,
        private RatingFactory $ratings,
        private RatingCollectionFactory $ratingCollection,
        private StoreFactory $stores,
        private GroupFactory $groups,
        private ModuleDataSetupInterface $setup,
        private State $state
    ) {}

    public function install(): void
    {
        try { $this->state->getAreaCode(); }
        catch (\Magento\Framework\Exception\LocalizedException $e) { $this->state->setAreaCode('adminhtml'); }

        $storeIds = [];
        foreach (array_merge(self::STORES, ['retail']) as $code) {
            $store = $this->stores->create()->load($code, 'code');
            if ($store->getId()) $storeIds[$code] = (int) $store->getId();
        }
        if (!$storeIds) return;
        $retailId = $storeIds['retail'] ?? null;
        [$ratingId, $optionIds] = $this->prepareRating(array_values($storeIds));
        $entityId = (int) $this->reviews->create()->getEntityIdByCode(Review::ENTITY_PRODUCT_CODE);

        foreach (self::STORES as $code) {
            if (!isset($storeIds[$code])) continue;
            $storeId = $storeIds[$code];
            $visibleIn = array_values(array_unique(array_filter([$storeId, $retailId])));
            foreach ($this->products($storeId) as $productId => $name) {
                if ($this->hasReview($productId, $storeId)) continue;
                mt_srand($productId);
                $count = mt_rand(2, 4);
                for ($i = 0; $i < $count; $i++) {
                    $stars = [5, 5, 5, 4, 4, 4, 3][mt_rand(0, 6)];
                    [$title, $detail] = self::REVIEWS[$stars][mt_rand(0, count(self::REVIEWS[$stars]) - 1)];
                    $review = $this->reviews->create()
                        ->setEntityId($entityId)->setEntityPkValue($productId)
                        ->setStatusId(Review::STATUS_APPROVED)
                        ->setTitle($title)->setDetail(sprintf($detail, $name))
                        ->setNickname(self::NAMES[mt_rand(0, count(self::NAMES) - 1)])
                        ->setStoreId($storeId)->setStores($visibleIn);
                    $review->save();
                    if ($ratingId && isset($optionIds[$stars])) {
                        $this->ratings->create()->setRatingId($ratingId)->setReviewId($review->getId())
                            ->addOptionVote($optionIds[$stars], $productId);
                    }
                    $review->aggregate();
                }
            }
        }
    }

    /** Activates the default "Rating" rating for the given stores; returns [ratingId, [stars => optionId]]. */
    private function prepareRating(array $storeIds): array
    {
        $rating = $this->ratingCollection->create()->addFieldToFilter('rating_code', 'Rating')->getFirstItem();
        if (!$rating->getId()) {
            $rating = $this->ratingCollection->create()->setPageSize(1)->getFirstItem();
        }
        if (!$rating->getId()) return [0, []];
        $rating = $this->ratings->create()->load($rating->getId());
        $stores = array_values(array_unique(array_merge([0], array_map('intval', (array) $rating->getStores()), $storeIds)));
        $rating->setStores($stores)->setIsActive(1)->save();
        $options = [];
        foreach ($rating->getOptions() as $option) {
            $options[(int) $option->getValue()] = (int) $option->getId();
        }
        return [(int) $rating->getId(), $options];
    }

    /** @return array<int, string> product id => name, for catalog-visible products under the store's root */
    private function products(int $storeId): array
    {
        $c = $this->setup->getConnection();
        $store = $this->stores->create()->load($storeId);
        $rootId = (int) $this->groups->create()->load($store->getGroupId())->getRootCategoryId();
        if (!$rootId) return [];
        $nameAttr = (int) $c->fetchOne($c->select()->from($this->setup->getTable('eav_attribute'), ['attribute_id'])
            ->join(['t' => $this->setup->getTable('eav_entity_type')], 't.entity_type_id = eav_attribute.entity_type_id', [])
            ->where('t.entity_type_code = ?', 'catalog_product')->where('attribute_code = ?', 'name'));
        $visAttr = (int) $c->fetchOne($c->select()->from($this->setup->getTable('eav_attribute'), ['attribute_id'])
            ->join(['t' => $this->setup->getTable('eav_entity_type')], 't.entity_type_id = eav_attribute.entity_type_id', [])
            ->where('t.entity_type_code = ?', 'catalog_product')->where('attribute_code = ?', 'visibility'));
        $link = $c->tableColumnExists($this->setup->getTable('catalog_product_entity'), 'row_id') ? 'row_id' : 'entity_id';
        $select = $c->select()->distinct()
            ->from(['ccp' => $this->setup->getTable('catalog_category_product')], [])
            ->join(['cat' => $this->setup->getTable('catalog_category_entity')], 'cat.entity_id = ccp.category_id', [])
            ->join(['p' => $this->setup->getTable('catalog_product_entity')], 'p.entity_id = ccp.product_id', ['entity_id'])
            ->join(['n' => $this->setup->getTable('catalog_product_entity_varchar')],
                "n.$link = p.$link AND n.store_id = 0 AND n.attribute_id = $nameAttr", ['value'])
            ->join(['v' => $this->setup->getTable('catalog_product_entity_int')],
                "v.$link = p.$link AND v.store_id = 0 AND v.attribute_id = $visAttr", [])
            ->where('cat.path LIKE ?', "1/$rootId/%")->where('v.value <> 1');
        return array_map('strval', $c->fetchPairs($select));
    }

    private function hasReview(int $productId, int $storeId): bool
    {
        $c = $this->setup->getConnection();
        return (bool) $c->fetchOne($c->select()->from(['r' => $this->setup->getTable('review')], ['review_id'])
            ->join(['s' => $this->setup->getTable('review_store')], 's.review_id = r.review_id', [])
            ->where('r.entity_pk_value = ?', $productId)->where('s.store_id = ?', $storeId)->limit(1));
    }
}
