# Mavenbird Medicare Sample Data

Medicare demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `medicare` (reuses the Medicare root from `CreateIndustryStores` if present)
- 96 catalog-visible products (10 configurable on `medicare_pack` – Pack Size)
- Attribute set `Medicare`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Pain & Fever/Pain Relief | 6 |
| Pain & Fever/Children's Medicine | 6 |
| Cold, Cough & Allergy/Cold & Flu | 6 |
| Cold, Cough & Allergy/Allergy | 6 |
| Digestive Health/Digestive | 6 |
| Vitamins & Supplements/Vitamins | 6 |
| Vitamins & Supplements/Supplements | 6 |
| Skin & Wound Care/Skin & Wound | 6 |
| Pain & Fever/Muscle & Joint | 6 |
| Cold, Cough & Allergy/Eye & Ear | 6 |
| Digestive Health/Oral Care | 6 |
| Vitamins & Supplements/Herbal & Ayurveda | 6 |
| Skin & Wound Care/Dermatology | 6 |
| Diabetes & Heart/Diabetes Care | 6 |
| Diabetes & Heart/Heart & BP | 6 |
| Family Planning & Tests/Tests | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_MedicareSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=medicare`.

## Photos
Place `media/catalog/product/m/c/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallMedicareCatalog';` then `bin/magento setup:upgrade`.
