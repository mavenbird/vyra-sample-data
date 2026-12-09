# Mavenbird Organic Sample Data

Organic demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `organic` (reuses the Organic root from `CreateIndustryStores` if present)
- 96 catalog-visible products (8 configurable on `organic_pack_size` – Pack Size)
- Attribute set `Organic`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Organic Fresh/Fruit & Veg | 6 |
| Organic Fresh/Dairy & Eggs | 6 |
| Organic Pantry/Grains & Pulses | 6 |
| Organic Pantry/Oils & Sweeteners | 6 |
| Organic Pantry/Spices & Herbs | 6 |
| Snacks & Drinks/Snacks | 6 |
| Snacks & Drinks/Drinks | 6 |
| Natural Home & Body/Natural Care | 6 |
| Organic Fresh/Herbs & Greens | 6 |
| Organic Fresh/Bakery | 6 |
| Organic Pantry/Flours & Baking | 6 |
| Organic Pantry/Superfoods | 6 |
| Organic Pantry/Spreads & Condiments | 6 |
| Snacks & Drinks/Breakfast | 6 |
| Natural Home & Body/Eco Home | 6 |
| Natural Home & Body/Baby & Kids Organic | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_OrganicSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=organic`.

## Photos
Place `media/catalog/product/o/g/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallOrganicCatalog';` then `bin/magento setup:upgrade`.
