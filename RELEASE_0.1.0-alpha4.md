# BlackBrix RSS Enclosures 0.1.0-alpha4

Pre-release for Joomla 5.4.x and 6.2.x test sites.

## Upgrade notes

Install `plg_system_blackbrixrssenclosures-0.1.0-alpha4.zip` over alpha3 on a backed-up test site. The former removal switch is now a list. No maps to **Leave unchanged** and Yes maps to **Remove**. Choose **Insert as a plain HTML image** to place one verified original in the description. The optional reader cleanup runs last. See [Configuration](docs/CONFIGURATION.md).

## Verification

The standalone suite passed 367 checks on PHP 8.5.14 CLI. Offline tests used selected Joomla 5.4.12 and 6.2.2 classes with simulated services. Installation and upgrade tests on complete Joomla sites are pending. Review the actual RSS as a guest. Ambiguous input can be skipped.

GPL-3.0-or-later. See [LICENSE](LICENSE), [SECURITY.md](SECURITY.md) and [Disclaimer](DISCLAIMER.md).
