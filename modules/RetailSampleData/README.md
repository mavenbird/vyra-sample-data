# Mavenbird Retail Sample Data

Creates store view `retail` with root category **Retail**, containing one top-level category per
industry store (Fashion, Footwear, Jewelry, Healthcare, Medicare, Electronics, Groceries, Organic,
Auto Parts, Cosmetics, Fitness; Furniture and Wine once they have categories). Each industry's
category tree is copied and the same products are assigned, so no products are duplicated.

Enable it last (after the industry modules):

```bash
bin/magento module:enable Mavenbird_RetailSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=retail`. To refresh after adding industries:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallRetailCatalog';` then `bin/magento setup:upgrade`.
