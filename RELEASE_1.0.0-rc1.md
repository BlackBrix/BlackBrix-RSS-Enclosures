# BlackBrix RSS Enclosures 1.0.0-rc1

Pre-release · `v1.0.0-rc1` · 19 December 2026

This first release candidate adds verified local image enclosures to native Joomla category and Featured RSS 2.0 feeds. It supports Joomla image fields, Image-Popup, Image-Gallery, legacy Modal tags, JCE popups and regular HTML images. You can leave the matching image in place, remove it or show the original once. Reader cleanup is optional and independent.

## Changes since 0.1.0-alpha5

- Preserve the Featured wrapper when `feed-description` appears alongside other classes or extra whitespace.
- Reuse the verified Intro Image within each item.
- Keep all settings, defaults and source priorities unchanged.

## Installation and upgrade

Back up a test site and record the plugin settings. Install `plg_system_blackbrixrssenclosures-1.0.0-rc1.zip` through Joomla, either directly over 0.1.0-alpha5 or as a new installation. Enable the plugin after a fresh installation. Approve only public image directories, disable overlapping RSS rules, clear caches and check the raw RSS as a guest. Review the configuration and security notes in the source package.

## Verification and limits

420 standalone checks passed on PHP 8.5.14. Local Joomla 5.4.12 and 6.2.2 installations passed upgrade, installation, removal and 108 RSS combinations each on PHP 8.5.14 with MariaDB 11.8.9. PHP 8.4.x remains a target outside this RC test run. Site-specific routing, access extensions, caching and feed reader presentation require separate verification.

GPL-3.0-or-later. Provided as is, without warranty. Use on test sites with backups.
