# Article tags and image sources

Version: 1.0.0

## Supported sources

After existing enclosures and the configured Joomla image-field priority, the following types are considered in this order:

1. `{image-popup ...}`
2. `{image-gallery ...}`
3. Legacy `{modal image=...}...{/modal}`
4. Legacy `{modal gallery=...}...{/modal}`
5. JCE popup links (`a` with the `jcepopup` class, original image in `href`)
6. Ordinary `img` elements (`src`)

Examples:

```text
{image-popup image="images/example.jpg" width="160" group="event"}
{image-popup width='160' image='images/Frühling &amp; Sommer.jpg'}
{image-gallery path="../photos/event" group="event" output="random_all"}
{modal image="images/example.jpg"}{/modal}
{modal gallery="../photos/event" thumbnails="random"}{/modal}
```

```html
<a class="jcepopup" href="images/original.jpg"><img src="images/preview.jpg" alt="Preview"></a>
<img src="images/example.jpg" alt="Example">
```

New tag parameters follow the BlackBrix Image-Popup syntax: single or double quotes, arbitrary parameter order, quoted values, and standard HTML entities. Popup keys: `image` (required), `width`, `group`, `alt`, `caption`, `lazy`. Gallery keys: `path` and `group` (required), `output` (`all`, `random`, `random_all`, default `all`), `width`, `lazy`. Duplicate and unknown new parameters are rejected. Width accepts 1–5 decimal digits; lazy accepts `yes` or `no`. New paths are literal Joomla-relative filesystem paths; approved leading `../` is supported. Do not percent-encode these literal paths. Ambiguous percent-encoded literal names, query/fragment delimiters, encoded traversal and disallowed directories are rejected. Legacy Modal permits additional quoted presentation parameters, but must specify exactly one of `image` or `gallery`. Empty or plain-text Modal bodies are supported; tags split across HTML nodes, nested directives and malformed or ambiguous markup are skipped conservatively.

## Galleries

The first valid original image in case-insensitive natural alphabetical order (with a case-sensitive tie-breaker) is selected. Invalid files, non-images, symlinks, hidden paths, known thumbnail/metadata directories and subdirectories are skipped. No recursive search or random selection. The result is independent of the gallery display mode. Only JPEG, PNG, GIF and WebP files within approved local directories are considered. No thumbnails are generated. Custom thumbnail folders should not be approved as sources; their names cannot be inferred automatically.

## Published text and access restrictions

The source must be present in both Joomla's captured feed description and the final RSS description. No `introtext` or `fulltext` is fetched from the database for this purpose; Joomla decides what text to publish, including Readmore and `show_intro` handling. Explicitly hidden HTML, code samples, comments, raw-text and certain non-content elements are excluded. Unknown or unbalanced brace directives cause text selection to be skipped for the whole item; this is intentional protection against unrecognised access-control or executable tags. Arbitrary third-party access rules and CSS visibility cannot be inferred. Existing guest/current Joomla ACL checks still apply to all enrichment.

HTML and JCE URLs are matched to the same original source before and after rendering; exact known core URL rewriting can be recognised, but ambiguous candidates are skipped. This does not rewrite ordinary HTML URLs. For JCE, the original `href` takes precedence over the contained `img` when valid; if unavailable or disabled, the normal HTML image source may be considered separately. No remote URL fetches or arbitrary query-based image endpoints are supported.

## Description handling

The plugin determines the enclosure before either description pass runs. The selected source kind, path and occurrence stay internal. Simple standalone Joomla module inserts such as `{loadposition news}` do not disqualify an otherwise valid image. Unrecognized brace directives still prevent text selection.

The description setting can leave markup unchanged, remove verified matches or replace them with one plain image. A plain text label inside a supported legacy pair stays. Only the exact gallery tag that supplied the enclosure is affected, even when a second tag uses the same folder. A matching JCE original replaces its preview and popup link in HTML mode. The general reader cleanup can independently remove other recognized tags. It keeps ordinary images, including any remaining JCE previews. Neither pass runs content plugins or edits article records. The Intro Image repair remains separate. See [Configuration](CONFIGURATION.md) for limits and examples.

## Reader-only directives

See [Reader rules](CONFIGURATION.md#reader-rules) for PDF links, sliders, OpenGraph metadata, standalone BlackBrix Forms tags, sitemap markers and the two administrator lists. These directives change description output only. They do not add image sources.
