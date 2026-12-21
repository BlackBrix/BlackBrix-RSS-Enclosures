# BlackBrix RSS Enclosures 1.0.0-rc2

Pre-release · `v1.0.0-rc2` · 19 December 2026

## Changes since RC1

- Reader cleanup now keeps article content inside matching extension tags and preserves typical slider titles as headings.
- PDF link labels become direct links when a PDF can be verified in an approved public directory. Otherwise the label remains. PDF embeds, sitemap markers and OpenGraph metadata are removed.
- Two optional lists let administrators remove extra tags with or without their contents. Expand the built-in lists to review existing names. Complete removal takes precedence.

## Upgrade and verification

Back up a test site. Install `plg_system_blackbrixrssenclosures-1.0.0-rc2.zip` over 1.0.0-rc1 or enable it after a fresh installation. Existing options retain their values. Both new lists start empty. Reader cleanup defaults to off. Clear caches and inspect the RSS as a guest. Verify that every approved directory contains only public files, including PDF documents. Review third-party access rules independently.

511 standalone checks passed on PHP 8.5.14. Local Joomla 5.4.12 and 6.2.2 tests included installation, upgrade, removal, backend configuration and HTTP feeds with synthetic content. The PHP 8.4.x target was outside the RC2 test run.

GPL-3.0-or-later. Provided as is, without warranty. Test with backups before deployment.
