# Mavenbird Groceries Sample Data

Groceries demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `groceries` (reuses the Groceries root from `CreateIndustryStores` if present)
- 96 catalog-visible products (12 configurable on `grocery_pack_size` – Pack Size)
- Attribute set `Groceries`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Fresh/Fruits | 6 |
| Fresh/Vegetables | 6 |
| Dairy & Eggs/Milk & Yogurt | 6 |
| Bakery/Bread & Bakes | 6 |
| Pantry/Rice, Flour & Grains | 6 |
| Pantry/Oils, Spices & Sauces | 6 |
| Snacks & Beverages/Snacks | 6 |
| Snacks & Beverages/Beverages | 6 |
| Fresh/Meat & Seafood | 6 |
| Frozen/Frozen Foods | 6 |
| Pantry/Breakfast | 6 |
| Pantry/Pasta & Noodles | 6 |
| Pantry/Canned & Jarred | 6 |
| Household/Cleaning | 6 |
| Household/Personal Care | 6 |
| Snacks & Beverages/Baby & Kids | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_GroceriesSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=groceries`.

## Photos
Place `media/catalog/product/g/r/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallGroceriesCatalog';` then `bin/magento setup:upgrade`.
