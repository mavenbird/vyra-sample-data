# Mavenbird Vyra Sample Data (`mavenbird/vyra-sample-data`)

One composer package that contains **all** Vyra sample-data modules, their images and the generators.
It is **optional**: the Vyra theme works without it. Install it only when you want the demo stores.

## What is inside

| Path | Contents |
|---|---|
| `modules/<Industry>SampleData/` | One Magento module per industry (Wine, Organic, Furniture, …) with fixtures, setup patch and its own product photos in `media/` |
| `modules/HyvaSampleData*/` | Jewelry store split into catalog / configurable / swatches / grouped / downloadable / bundle |
| `modules/RetailSampleData/`, `modules/ReviewsSampleData/` | The combined **Retail** store and dummy reviews |
| `media/hyva/catalog/` | Jewelry photos, copied to `pub/media/catalog` automatically on install |
| `tools/` | Python generators used to build the fixtures |

See [README.industries.md](README.industries.md) for the full industry/store-view table.

## Install order (what happens)

1. **Luma** sample data - installed automatically: this package `require`s the Magento `*-sample-data` modules and `sample-data-media`.
2. **Hyvä Koti** sample data - added by `bin/magento hyva:sampledata:deploy --keep-luma` (needs the Hyvä theme module). Its package names are private to Hyvä, so this package does not hard-require them.
3. **Mavenbird** jewelry set, then the industries, **one by one** (each in its own `setup:upgrade`), then Retail and Reviews.

Steps 2-3 are done by the installer script, so nothing runs in the wrong order.

## Install

```bash
# 1. Add the repository once and require the package (this also pulls Luma sample data)
composer config repositories.vyra-sample-data vcs git@github.com:mavenbird/vyra-sample-data.git
composer require mavenbird/vyra-sample-data:^1.0

# 2. Install everything in order (Luma -> Koti -> jewelry -> industries one by one -> Retail/Reviews)
vendor/mavenbird/vyra-sample-data/bin/install-sample-data.sh

# or only some industries, or without Koti
vendor/mavenbird/vyra-sample-data/bin/install-sample-data.sh --industries=wine,organic
vendor/mavenbird/vyra-sample-data/bin/install-sample-data.sh --skip-koti
```

WARNING: adding Koti uses `hyva:sampledata:deploy --reinstall`, which resets sample catalog data. Use it on a new demo/dev store.
Inside Warden: `--magento="warden env exec -T php-fpm bin/magento"`.

## Update

```bash
composer update mavenbird/vyra-sample-data
bin/magento setup:upgrade && bin/magento cache:flush
```

## Remove

```bash
bin/magento module:disable $(bin/magento module:status | grep SampleData | grep -v -i 'disabled\|List' | tr '\n' ' ')
composer remove mavenbird/vyra-sample-data
```
(Products already imported stay in the database; remove them from the admin or reset the DB.)

## Maintaining the images

* Product photos live inside each module: `modules/<Name>/media/catalog/product/...`.
* They are tracked with **Git LFS** (`.gitattributes`). Never commit them as plain files.
* If you re-process images (e.g. white background), replace the files and commit; tag a new release.

## Releasing

```bash
git tag v1.0.0 && git push origin main --tags
```
