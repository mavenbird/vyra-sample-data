# Mavenbird Fitness Sample Data

Fitness demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `fitness` (reuses the Fitness root from `CreateIndustryStores` if present)
- 96 catalog-visible products (12 configurable on `fitness_size` – Size / Weight)
- Attribute set `Fitness`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Strength/Weights | 6 |
| Strength/Benches & Racks | 6 |
| Cardio/Machines | 6 |
| Cardio/Accessories | 6 |
| Yoga & Recovery/Yoga | 6 |
| Yoga & Recovery/Recovery | 6 |
| Apparel & Nutrition/Activewear | 6 |
| Apparel & Nutrition/Nutrition & Bottles | 6 |
| Strength/Functional Training | 6 |
| Strength/Grips & Accessories | 6 |
| Cardio/Outdoor Cycling | 6 |
| Yoga & Recovery/Pilates | 6 |
| Apparel & Nutrition/Footwear & Socks | 6 |
| Apparel & Nutrition/Bags & Gear | 6 |
| Apparel & Nutrition/Snacks & Energy | 6 |
| Cardio/Boxing | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_FitnessSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=fitness`.

## Photos
Place `media/catalog/product/f/i/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallFitnessCatalog';` then `bin/magento setup:upgrade`.
