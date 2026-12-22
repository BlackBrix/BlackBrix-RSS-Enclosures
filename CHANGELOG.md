# Changelog

## [1.0.1] - 2026-12-22

### Fixed

- Continue image selection around unrelated Joomla directives, including PDF links before or after a legacy Modal image.
- Skip images within unknown paired tags, metadata and protected content across HTML nodes. Keep looking outside those ranges and preserve the existing source priorities.
- Exclude protected duplicates from gallery occurrence counting, image placement and alternative text lookup.
- Keep reader cleanup active when a slider starts inside another pair in the same paragraph.

## [1.0.0] - 2026-12-21

### First stable release

- Add verified local image enclosures to Joomla Category and Featured RSS feeds.
- Configure image selection, duplicate image handling and optional cleanup of HTML and Joomla tags independently.
- Upgrade directly from 1.0.0-rc3. Only the version and date in the installation manifest changed since RC3. All plugin code and settings are unchanged.

## [1.0.0-rc3] - 2026-12-20

### Changed

- Recognize standalone BlackBrix Forms tags such as `{bbform contact}` in reader cleanup without a custom list entry.
- Remove excess blank lines between HTML blocks and at the edges of cleaned descriptions. Preserve inline spacing, explicit breaks, intentional empty paragraphs and code examples.

## [1.0.0-rc2] - 2026-12-19

### Added

- Two optional tag name lists and an expandable view of built-in names in English and German.
- Direct links for verified local PDF documents and static headings for slider titles.
- 91 further standalone checks for reader directives and their interaction with image handling.

### Changed

- Strip matching extension tags while preserving ordinary content. Continue to suppress protected blocks and leave code examples intact.
- Remove PDF embeds, sitemap markers and complete OpenGraph metadata blocks from cleaned descriptions.
- Document the effect of public directory approvals on PDF links. Reader cleanup still defaults to off.

## [1.0.0-rc1] - 2026-12-19

### Fixed

- Preserve the Featured description wrapper during plain image insertion and cleanup when its class list includes extra spaces or additional classes.
- Keep look-alike class names outside this special case.

### Changed

- Reuse the validated Intro Image result within the same item to avoid a second lookup.
- Add 20 regression checks and document the upgrade from 0.1.0-alpha5. No configuration or default changes.

## [0.1.0-alpha5] - 2026-12-19

### Changed

- Convert a plain div containing only a single image to a paragraph at the end of optional reader cleanup. Keep inline text, retained attributes and the Joomla Featured wrapper intact.

### Tests

- Add 33 regression checks for image paragraphs, surrounding content, cleanup order and unchanged enclosure selection.

## [0.1.0-alpha4] - 2026-12-19

### Added

- Insert one plain original image at the first matching position or at the beginning of the RSS description.
- Retain unambiguous alternative text and keep unrelated images, galleries, captions and ordinary link text.
- Add 111 regression checks for all six combinations, verified existing enclosures, repeated processing and ambiguous input.

### Changed

- Replace the removal switch with a three-option list. Keep the existing key, values 0 and 1, and default 0.
- Update German and English labels and inline help. The optional reader cleanup still runs last.

## [0.1.0-alpha3] - 2026-12-18

### Added

- Independent reader cleanup with a conservative HTML allowlist and recognition of Joomla directives.
- Internal source tracking for the contributing gallery and German and English help for both cleanup switches.

### Changed

- Extend verified image removal to image tags, legacy modals, linked and responsive images and JCE previews.
- Accept simple standalone Joomla module inserts alongside image candidates. Source priority and directory rules are unchanged.

### Tests

- Add 112 synthetic checks, including all four switch configurations, repeated processing, captions and restricted content.

## [0.1.0-alpha2.1] - 2026-12-18

### Fixed

- Handle the single outer element added by the Joomla Featured feed when checking the automatic Intro Image. This restores duplicate URL correction, empty Intro Image repair, matching image removal and selection of eligible fallback images.
- Skip images with absent or empty `src` during matching image removal to prevent PHP deprecation messages.

### Tests

- Added 17 regression checks for Featured descriptions, wrapper mismatches, category isolation and image placeholders. The full standalone suite now contains 144 checks on systems with symlink support.

## [0.1.0-alpha2] - 2026-12-12

### Added

- Fixed-priority Image-Popup, Image-Gallery, legacy Modal image/gallery, JCE and HTML image detection with independent source-group settings.
- Natural, deterministic, non-recursive gallery selection from explicitly approved local directories.
- More specific directory status and warning codes, and new synthetic regression cases.

### Changed

- Text image candidates must be evidenced in both captured and final RSS descriptions; no article-body query is made.
- Dedicated log format omits client IP addresses; existing log files are not modified.
- Existing alpha1 parameters remain unchanged; new source switches default to enabled.

### Fixed

- Removes a proven empty-source Joomla Intro Image paragraph when its approved file is missing, without treating disallowed files as missing.
- Prevents reclassifying the automatic Intro Image as a normal HTML image when Intro Image detection is disabled.
- Recognises known legacy dimension-only image query parameters without accepting arbitrary query URLs.

### Security

- Bounded HTML parsing and gallery scans, explicit hidden/code context exclusion, conservative handling of unknown directives, and ambiguity checks for URL provenance.

### Known limitations

- General removal of image tags and JCE popup markup is deferred; tag-component feeds remain unsupported.
- DOM-dependent alpha2 integration tests and live Joomla upgrade/runtime testing remain pending.

## [0.1.0-alpha1] - 2026-12-12

### Added

- Initial system plugin, passive route observer and batched public article lookup.
- Joomla Intro and Full Article Image fields with three priority modes.
- Image validation, RSS enclosure creation, targeted intro-image URL correction and optional matching image removal.
- English and German backend translations, directory status and dedicated warning log.
- Deterministic installer build and synthetic regression tests.

### Security

- Explicit public image roots, traversal and symlink protection, guest/current ACL intersection, no external requests, and DTD rejection.
- Fail-closed handling of unavailable or ambiguous route mappings.

### Known limitations

- Article-text image sources and tag cleanup are deferred. Tag component feeds are not supported yet.
- Joomla router cache hits may bypass observation. Full Joomla runtime tests and DOM integration tests remain pending.
