# BlackBrix RSS Enclosures

Version: 1.0.0

## Overview

A standalone Joomla system plugin that adds image enclosures to native RSS 2.0 feeds. The plugin supports Joomla image fields and image sources in published RSS descriptions, with safe article identification and targeted repairs of Joomla Intro Image defects. It does not generate its own feeds.

## Features

- Category and Featured RSS feeds, including category blogs and lists.
- Observes Joomla's route-building rules. It does not parse IDs from SEF paths or change active menu items.
- Preserves existing enclosures and adds at most one new image enclosure per eligible item.
- Uses actual local file size and image MIME type (JPEG, PNG, GIF, WebP).
- Three Full Article Image modes and optional Intro Image detection.
- Fixed-priority detection of Image-Popup, Image-Gallery, legacy Modal images and galleries, JCE popup originals and normal HTML images.
- Deterministic non-recursive gallery selection; each source group can be disabled.
- Targeted correction of duplicated installation prefixes in automatically inserted Intro Images and removal of proven empty-source Intro Images whose approved file is missing.
- Leave the enclosure image alone, remove matching markup or show the verified original once as a plain HTML image.
- Independent cleanup of RSS description HTML and Joomla directives, including conversion of plain image-only divs to paragraphs.
- Custom reader rules for extension tags, static slider headings and direct links to verified local PDF files.
- Automatic removal of standalone BlackBrix Forms markers and excess blank lines between blocks when reader cleanup is enabled.
- English and German backend labels, descriptions and directory status.
- No external requests, thumbnails or changes to article records.

## Requirements

Target platforms are Joomla 5.4.x and 6.2.x on PHP 8.4.x or 8.5.x. Enable DOM (including `Dom\HTMLDocument`), libxml and ctype. Fileinfo is recommended. The plugin uses Joomla's database API and the existing content and category tables. No additional database engine, image processing library, third-party plugin or backward compatibility plugin is required by the implementation.

Use the standard Joomla public directory layout with local static image directories. Configure only directories whose files are intended for public access.

## Tested Environments

Version 1.0.0 passed 548 standalone checks on PHP 8.5.14 CLI with libxml 2.9.14, HTML5 DOM and Fileinfo. Local Joomla 5.4.12 and 6.2.2 installations used the PHP 8.5.14 built-in server, MariaDB 11.8.9, synthetic articles and disabled backward compatibility plugins. Tests covered a fresh installation, direct upgrade from 1.0.0-rc3, removal, 108 existing RSS combinations and 24 cleanup scenarios per Joomla version. Additional local tests included BlackBrix PDF Viewer 1.0.0, BlackBrix Content Sliders 1.0.3 and BlackBrix Forms 0.1.0-alpha4. Category and Featured feeds were requested over HTTP as a guest with SEF on (with and without IDs) and off.

Separate manual tests of the preceding 1.0.0-rc3 build covered Joomla 5.4.12 on PHP 8.4.29 and Joomla 6.2.2 on PHP 8.5.14 with Backward Compatibility 6 disabled. All internal checks of the stable package used PHP 8.5.14. Verify custom routing, caching, access rules, public paths and reader behavior on a test copy before deployment.

## Installation

Test on a copy of your site and make a backup before installation. Install `plg_system_blackbrixrssenclosures-1.0.0.zip` using Joomla's extension installer. Enable **BlackBrix RSS Enclosures** in the Plugins manager. Configure the public image directories, save, and clear caches. Disable other image-enclosure generation or description-cleanup rules for testing; keep unrelated rules as needed. Place the plugin after Joomla SEF and any relevant RSS output modifiers. Late modifiers can still alter the result. Inspect the RSS source, not only the feed reader.

## Configuration

See [Configuration](docs/CONFIGURATION.md) for all settings and defaults. Under **Description Cleanup**, enable **Clean up HTML and Joomla tags in the RSS description** to reveal two optional lists and the built-in rules. Enter one tag name per line. Complete removal wins when lists overlap. Verify the raw feed before deployment, especially when using third-party access extensions.

## Usage

Use Joomla's native RSS link, for example `?format=feed&type=rss`. The plugin processes category and Featured RSS 2.0 feeds. Atom and regular HTML responses are outside its scope. It skips ambiguous links. Joomla's router cache can bypass the route observer.

Under **Description Cleanup**, choose **Insert as a plain HTML image** to display the verified enclosure in the RSS description. The image is unlinked and retains only its absolute source and alternative text. The independent reader cleanup runs afterwards if enabled. Both settings default to leaving content alone. See [Article Tags](docs/ARTICLE_TAGS.md) and [Configuration](docs/CONFIGURATION.md) for all six combinations.

## Updating

Back up your site and record the plugin settings. Install the 1.0.0 plugin ZIP directly over 1.0.0-rc3. Existing settings are preserved. If you previously added `bbform` to a custom list, you may remove that entry. Reader cleanup handles standalone Forms markers by default when enabled. Clear caches and inspect the RSS after upgrading. Confirm that all approved directories contain only public files, including PDFs. See [Configuration](docs/CONFIGURATION.md).

## Uninstallation

Disable it in Plugins or uninstall it in Manage Extensions. Record the settings first. Uninstallation removes them. No article records or extra database tables are created. Existing Joomla log files and externally cached feeds may remain.

## Build from Source

See [BUILD.md](BUILD.md). Run the synthetic regression tests with `php tests/regression.php`.

## Security

See [SECURITY.md](SECURITY.md). Only explicitly approved, publicly served image directories may be configured. Public reachability is an administrator responsibility; no HTTP probes are made. The plugin cannot infer arbitrary server aliases, authentication rules or third-party access restrictions.

## Support

Reports should include Joomla/PHP versions and reproducible, anonymised information, never private URLs, logs with credentials, or database exports.

## License

GPL-3.0-or-later. See [LICENSE](LICENSE).

## Disclaimer
This software is provided **"AS IS"**, without warranty of any kind.
Use at your own risk. This software is not intended for use in mission-critical, business-critical, or safety-critical environments.
Always test the software in a suitable test environment and create adequate backups before installing or updating it on a production system.
For further details, please refer to [DISCLAIMER.md](DISCLAIMER.md) and [LICENSE](LICENSE).
