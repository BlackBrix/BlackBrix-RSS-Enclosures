# BlackBrix RSS Enclosures 1.0.0

First stable release · `v1.0.0` · 21 December 2026

BlackBrix RSS Enclosures adds a local image to eligible items in Joomla's native Category and Featured RSS 2.0 feeds. It works independently of other BlackBrix extensions and leaves article records unchanged.

## Highlights

- Select images from Joomla article fields, supported popup and gallery tags, JCE or ordinary HTML images. Existing enclosures are preserved.
- Keep the matching image in the description, remove it or show the original once as a plain image.
- Optionally adapt HTML and Joomla tags for feed readers. The built-in rules handle PDF links, sliders, OpenGraph metadata and standalone BlackBrix Forms tags. Custom tag lists are supported.
- Configure the plugin in English or German.

## Installation and upgrade

Use Joomla 5.4.x or 6.2.x with PHP 8.4.x or 8.5.x and HTML5 DOM support. Test on a copy of your site and create a backup before deployment.

1. Install **`plg_system_blackbrixrssenclosures-1.0.0.zip`** with Joomla's extension installer. Install directly over 1.0.0-rc3 to retain your settings. Only the manifest version and date changed in the installer since RC3.
2. On a new installation, enable the plugin and approve only directories containing publicly accessible files. Reader cleanup is off by default.
3. Disable overlapping RSS processing, clear caches and inspect the feed as a guest.

## Verification

The stable package passed 548 standalone checks on PHP 8.5.14. Local Joomla 5.4.12 and 6.2.2 tests on the same PHP version covered the direct upgrade from RC3, fresh installation, removal, backend configuration and guest feeds with and without SEF.

Installer SHA-256 `4d63056e720d0f896a7ed90f8196a615d753803ed678810fbf240d4c2eaed19e`

GPL-3.0-or-later. Provided as is, without warranty.
