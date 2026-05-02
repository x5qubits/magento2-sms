# Shipping the Magento Module to Packagist

## GitHub Repository Layout

The root of the GitHub repository must be this folder (`RCSZilla/Sms/`), not the parent `Magento/` folder.

```text
github.com/rcszilla/magento2-sms
|-- registration.php
|-- composer.json
|-- etc/
|-- Helper/
|-- Observer/
|-- Model/
|-- README.md
|-- LICENSE
```

## Steps

1. Create a new public GitHub repository, for example `rcszilla/magento2-sms`.
2. Push this folder as the repository root.
3. Create a release tag:

```bash
git tag v1.0.0
git push origin main --tags
```

4. Submit the repository URL at <https://packagist.org/packages/submit>.
5. Packagist will read `composer.json` and publish the package as `rcszilla/module-sms`.

## Merchant Install Command

```bash
composer require rcszilla/module-sms
bin/magento module:enable RCSZilla_Sms
bin/magento setup:upgrade
bin/magento cache:flush
```
