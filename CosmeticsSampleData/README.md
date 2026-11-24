# Mavenbird Cosmetics Sample Data

Cosmetics demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `cosmetics` (reuses the Cosmetics root from `CreateIndustryStores` if present)
- 96 catalog-visible products (7 configurable on `cosmetics_shade` – Shade)
- Attribute set `Cosmetics`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Makeup/Face | 6 |
| Makeup/Eyes | 6 |
| Makeup/Lips | 6 |
| Skincare/Cleansers & Toners | 6 |
| Skincare/Serums & Moisturisers | 6 |
| Haircare/Hair | 6 |
| Fragrance & Bath/Fragrance | 6 |
| Fragrance & Bath/Bath & Body | 6 |
| Makeup/Nails | 6 |
| Makeup/Tools | 6 |
| Skincare/Sun Care | 6 |
| Skincare/Men's Grooming | 6 |
| Haircare/Styling | 6 |
| Haircare/Hair Tools | 6 |
| Fragrance & Bath/Gift Sets | 6 |
| Fragrance & Bath/Wellness | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_CosmeticsSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=cosmetics`.

## Photos
Place `media/catalog/product/c/o/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallCosmeticsCatalog';` then `bin/magento setup:upgrade`.
