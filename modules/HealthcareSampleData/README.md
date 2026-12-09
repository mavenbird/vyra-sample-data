# Mavenbird Healthcare Sample Data

Healthcare demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `healthcare` (reuses the Healthcare root from `CreateIndustryStores` if present)
- 96 catalog-visible products (7 configurable on `healthcare_size` – Size)
- Attribute set `Healthcare`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Medical Devices/Monitors | 6 |
| Medical Devices/Respiratory | 6 |
| First Aid/Kits & Dressings | 6 |
| First Aid/Hot & Cold Therapy | 6 |
| Mobility & Support/Braces & Supports | 6 |
| Mobility & Support/Mobility Aids | 6 |
| Daily Care/Hygiene | 6 |
| Daily Care/Oral & Personal Care | 6 |
| Medical Devices/Diagnostics | 6 |
| Medical Devices/Massagers & TENS | 6 |
| First Aid/Wound Care | 6 |
| First Aid/Emergency | 6 |
| Mobility & Support/Bed & Bath Safety | 6 |
| Mobility & Support/Pressure Care | 6 |
| Daily Care/Sleep & Comfort | 6 |
| Daily Care/Mother & Baby Care | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_HealthcareSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=healthcare`.

## Photos
Place `media/catalog/product/h/c/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallHealthcareCatalog';` then `bin/magento setup:upgrade`.
