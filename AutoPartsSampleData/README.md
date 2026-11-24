# Mavenbird Auto Parts Sample Data

Auto Parts demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `auto_parts` (reuses the Auto Parts root from `CreateIndustryStores` if present)
- 96 catalog-visible products (12 configurable on `auto_fitment` – Fitment)
- Attribute set `Auto Parts`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Engine/Filters | 6 |
| Engine/Ignition & Belts | 6 |
| Brakes & Suspension/Brakes | 6 |
| Brakes & Suspension/Suspension | 6 |
| Electrical & Lighting/Batteries & Electrical | 6 |
| Electrical & Lighting/Lighting | 6 |
| Care & Accessories/Fluids & Care | 6 |
| Care & Accessories/Interior & Tools | 6 |
| Engine/Cooling | 6 |
| Engine/Exhaust | 6 |
| Brakes & Suspension/Steering | 6 |
| Wheels & Tyres/Tyres | 6 |
| Wheels & Tyres/Wheels | 6 |
| Electrical & Lighting/Sensors | 6 |
| Body & Exterior/Body Parts | 6 |
| Care & Accessories/Emergency & Travel | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_AutoPartsSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=auto_parts`.

## Photos
Place `media/catalog/product/a/p/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallAutoPartsCatalog';` then `bin/magento setup:upgrade`.
