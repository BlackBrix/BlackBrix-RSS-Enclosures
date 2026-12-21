# BlackBrix RSS Enclosures 1.0.0-rc3

Pre-release · `v1.0.0-rc3` · 20 December 2026

## Changes since RC2

Both changes apply when reader cleanup is enabled.

- Standalone BlackBrix Forms tags such as `{bbform contact}` are removed automatically. The surrounding article content stays in place.
- Excess blank lines between HTML blocks and at description boundaries are removed. Explicit breaks, empty paragraphs, inline spacing and code examples are preserved.

## Upgrade

Back up a test site. Install `plg_system_blackbrixrssenclosures-1.0.0-rc3.zip` directly over 1.0.0-rc2. Existing settings are preserved. A custom `bbform` entry is now optional. Clear caches and inspect the category and Featured RSS as a guest. Reader cleanup still defaults to off for new installations.

## Verification

548 standalone checks passed on PHP 8.5.14. Local Joomla 5.4.12 and 6.2.2 tests covered upgrade, fresh installation, removal, HTTP feeds and backend configuration with synthetic data. PHP 8.4.x remains a target outside this test run.

GPL-3.0-or-later. Provided as is, without warranty. Test with backups before deployment.
