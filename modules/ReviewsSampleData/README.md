# Mavenbird Reviews Sample Data

Adds 2–4 approved dummy reviews (3–5 stars, mostly 4–5) to every catalog-visible product in each
industry store: Fashion, Footwear, Jewelry, Healthcare, Medicare, Electronics, Groceries, Organic,
Auto Parts, Cosmetics, Fitness, Furniture, Wine. Each review also shows in the Retail store.

The default **Rating** rating is activated for those stores and each review gets a star vote.
Reviews are generic, fictional texts with first-name nicknames. Products that already have a
review in a store are skipped, so it is safe to run again.

```bash
bin/magento module:enable Mavenbird_ReviewsSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
To add reviews for products installed later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallSampleReviews';` then `bin/magento setup:upgrade`.
