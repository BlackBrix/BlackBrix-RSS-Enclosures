# BlackBrix RSS Enclosures 0.1.0-alpha5

Pre-release for Joomla 5.4.x and 6.2.x test sites.

## Change

When reader cleanup is enabled, a div containing one direct image and only optional whitespace becomes a paragraph if no attributes remain on the div. Inline images stay with their text. The Featured wrapper is preserved. No new settings or changes to enclosure selection.

## Upgrade

Back up a test site, install the alpha5 plugin ZIP over alpha4 and clear caches. See [Configuration](docs/CONFIGURATION.md) for examples and the interaction with image handling.

## Verification

The standalone suite passed 400 checks on PHP 8.5.14 CLI. Offline tests used selected Joomla 5.4.12 and 6.2.2 classes with simulated dependencies. Installation and upgrade checks on complete Joomla sites are pending.

GPL-3.0-or-later. See [LICENSE](LICENSE), [SECURITY.md](SECURITY.md) and [Disclaimer](DISCLAIMER.md).
