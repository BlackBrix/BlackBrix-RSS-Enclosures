# BlackBrix RSS Enclosures 0.1.0-alpha3

Pre-release for Joomla 5.4.x and 6.2.x test sites running PHP 8.4 or 8.5.

## Upgrade notes

Install `plg_system_blackbrixrssenclosures-0.1.0-alpha3.zip` over alpha2.1 on a backed-up test site. Check the existing removal setting. An enabled setting now applies to the contributing gallery, popup structures and associated previews. The additional reader cleanup starts off and can run by itself. With both enabled the reader cleanup always runs last. See [Configuration](docs/CONFIGURATION.md).

## Verification

The standalone suite passed 256 checks on each of PHP 8.4.29 and 8.5.14. Selected Joomla 5.4.12 and 6.2.2 classes were exercised offline with simulated application services. A real Joomla installation and upgrade check is pending.

## Limits

The reader pass handles common HTML and recognized directives. Ambiguous markup may remain. Keep existing access controls in place and inspect the RSS output as a guest. See [Security](SECURITY.md).

GPL-3.0-or-later. See [LICENSE](LICENSE) and [Disclaimer](DISCLAIMER.md).
