# Configuration

Version: 1.0.1

| Tab | Setting | Default | Behavior |
|---|---|---|---|
| Enclosures | Generate enclosures | Yes | Adds at most one enclosure to an eligible item without an existing RSS enclosure. |
| Image Sources | Full Article Image usage | Never (0) | 0 = never; 1 = only as a fallback for a missing Intro Image; 2 = prefer over the Intro Image. |
| Image Sources | Detect Intro Image | Yes | An unavailable, invalid or disabled Intro Image is treated as missing for candidate selection. |
| Image Sources | Detect Image-Popup tags | Yes | Uses a valid original image from a new single-image tag. |
| Image Sources | Detect Image-Gallery tags | Yes | Selects the first valid original in natural alphabetical order. |
| Image Sources | Detect legacy Modal tags | Yes | Recognises legacy single-image and gallery tags; single images take precedence. |
| Image Sources | Detect JCE popups | Yes | Uses a valid original image linked in `href`. |
| Image Sources | Detect HTML images | Yes | Uses eligible `img` elements in published article text, excluding Joomla’s automatic Intro Image. |
| Description Cleanup | Correct malformed Joomla image URLs | Yes | Repairs the proven duplicated installation prefix and removes a proven empty-source Intro Image if its approved local file is missing. Independent of enclosure generation. |
| Description Cleanup | Enclosure image in the RSS description | Leave unchanged (0) | Leave unchanged (0), remove (1) or insert as a plain HTML image (2). |
| Description Cleanup | Clean up HTML and Joomla tags in the RSS description | No | Simplifies remaining HTML and recognizable directives. Works independently of enclosure generation and the first pass. |
| Description Cleanup | Additional tags to remove while keeping their content | Empty | One name per line. Strip markers and keep visible content. |
| Description Cleanup | Additional tags to remove with their content | Empty | Discard the whole matching block. A standalone marker disappears on its own. |
| Description Cleanup | Built-in tag rules | Read-only | Expand the two lists generated from the current PHP definitions. |
| Advanced | Allowed public image directories | `images` | One literal Joomla-relative directory per line. Also used for PDF links. |
| Advanced | Directory status | Automatic | Local directory checks for saved settings; not an HTTP reachability test. |
| Advanced | Error logging | Yes | Aggregated warnings in Joomla's configured log directory, `blackbrixrssenclosures.php`, with an explicit format without client IPs. |

## Two independent description options

| Enclosure image | Clean up HTML and Joomla tags | Result |
|---|---|---|
| Leave unchanged | No | Neither pass changes the description. URL repair is independent. |
| Leave unchanged | Yes | Simplify markup, remove recognized directives and retain ordinary images including JCE previews. |
| Remove | No | Remove verified matches and the contributing gallery. |
| Remove | Yes | Remove verified matches first, then simplify the rest. |
| Insert | No | Replace matching markup with one ordinary image. Other galleries stay. |
| Insert | Yes | Insert the original once, then simplify the remaining markup and remove recognized directives. |

The stored parameter `remove` uses 0 to leave the image unchanged and 1 to remove it. Value 2 uses the verified enclosure URL directly, without a second selection. The first matching position is preferred. The new image sits outside links and responsive pictures. Inline images stay inline. When no position exists, a paragraph is prepended inside the Featured wrapper if present, or at the start of the description. An empty or missing item description can receive that paragraph. Duplicate descriptions and descriptions containing XML elements are skipped.

```html
<p><img src="https://example.org/images/photo.jpg" alt="View of the river"></p>
```

The selected Joomla field's alternative text takes priority. Otherwise a matching image, JCE preview or supported tag can supply an unambiguous alternative. Missing or conflicting text yields an empty alt attribute. Attribute order can change during reader cleanup. The new image has no thumbnail, popup link, CSS, scripts, dimensions, lazy loading or source set. Existing enclosure attributes stay unchanged. Multiple previews in a matching popup or uncertain restricted content can cause insertion to be skipped. A reader may independently display the enclosure in its own interface.

The first pass requires one verified local image enclosure. It leaves audio, video, multiple or unverified enclosures alone. It uses the full normalized path. An ordinary link containing other text keeps that text. A matched JCE original also removes its one preview, even when the preview uses another file. A responsive image is removed as a unit when the fallback image matches. Separate captions remain. Containers emptied by these edits can be pruned. The gallery rule uses the exact tag occurrence that supplied the enclosure. A directory match alone is insufficient. Existing enclosures carry no gallery provenance.

The second pass works without an enclosure, including when both generation and URL repair are off. It retains common paragraphs, headings, lists, tables, links, images, captions, quotations and code. It reduces pictures to their fallback images and media embeds to ordinary links where possible. Controls, executable elements, comments, styles, explicitly hidden markup and event attributes are discarded. Unknown formatting wrappers can be unwrapped. It does not expand shortcodes into new images.

At the end of reader cleanup, a `<div>` without remaining attributes becomes a `<p>` if it contains exactly one direct `<img>` and only optional whitespace around it. The filtered image itself is reused. The `feed-description` class identifies a protected `div` even when other classes or extra whitespace are present. Reader cleanup retains the marker and drops presentation classes. With cleanup off, original classes are preserved. Containers with text, other elements or retained attributes stay unchanged. This rule applies to any qualifying image in the description, even without an enclosure. Turning off reader cleanup disables the conversion in every image mode.

### Reader rules

The three tag fields appear when reader cleanup is active. Both custom lists are optional. Enter one exact tag name per line without braces, a closing slash or parameters. Start with an ASCII letter, then use up to 80 ASCII letters, digits, dots, underscores, colons or hyphens. Case and duplicate lines are ignored. Invalid lines have no effect. Removing a block takes priority over keeping its content. Built-in protected names and protection patterns cannot be overridden. Use the expandable lists to inspect the built-in names. Automatic pattern checks are additional.

For example, enter `my-widget` in the first field to strip `{my-widget}` while retaining surrounding text. Enter `my-form` in the second to remove `{my-form}internal ID{/my-form}` in full. Without an end marker, a custom name alone removes only the marker. Never use these fields as access control.

| Source in the RSS description | Reader result |
|---|---|
| `{bbform contact}` | Remove the standalone form marker and prune a newly empty paragraph. Following content stays in the feed. No closing marker or custom rule is required. |
| `{slider=News}<p>Article</p>{/slider}` | `<h3>News</h3><p>Article</p>`. The alias `slide` also works. A title in a purely inline context uses emphasis. |
| `{pdf-link images/documents/report.pdf}Report{/pdf-link}` | Direct absolute link to the approved PDF, with the original inline label. The equals sign form is also accepted. |
| `{pdf-viewer images/example.pdf}`, `{pdf-viewer-q images/example.pdf}`, `{menuleafsitemap}` | Remove the marker and prune a newly empty paragraph. |
| `{opengraph_text}Summary{/opengraph_text}`, `{opengraph_pic}images/banner.jpg{/opengraph_pic}` | Remove the entire block. Neither tag supplies an enclosure. |
| `{my-plugin=123}<em>Body</em>{/my-plugin}` | Keep `<em>Body</em>` for this balanced pair. |
| `{private}Internal{/private}`, `{source}code{/source}` | Remove the protected block, even if its name appears on the keep list. |

After pruning newly empty containers, cleanup reduces runs of blank lines between block elements to a single newline and removes blank lines at description boundaries, including inside the Featured wrapper. It leaves intentional empty paragraphs, explicit line breaks, inline text spacing and the contents of `pre`, `code`, `kbd` and `samp` alone. This pass only runs when reader cleanup is enabled. It does not reformat the surrounding RSS XML.

Recognizable matching pairs are processed across HTML elements. Unknown isolated words such as `{placeholder}`, JSON, mathematical sets and samples inside HTML `pre`, `code`, `kbd` and `samp` are preserved. Distinctive parameterized standalone directives can also be removed. Code, media identifiers and recognized restricted blocks are discarded. No content plugin is executed by these rules. Review every third-party access extension separately.

PDF paths are relative to the Joomla root. A leading parent directory requires an approved sibling directory in the matching public layout. Fragments such as `#page=2` are supported. The plugin checks the local path, extension, readability and PDF header. External, missing, disallowed or unverifiable targets keep the label without generating a link. Use plain text or inline formatting for labels. Do not span paragraphs or nest anchors. No viewer or PDF.js installation is required for the feed link. Check public availability as a guest. An existing HTML link produced before this pass is handled as HTML.

Limits include 128 levels, 50,000 nodes, 1,024 reader directives and 2 MiB per cleanup fragment. On a parser error, a limit violation or an unbalanced protected block the affected pass is skipped. With logging enabled, look for `CLEANUP_SKIPPED`. A successful earlier pass remains effective. HTML serialization can normalize attribute order and entities.

## Selection order

An existing RSS enclosure always wins. Then Joomla image fields: mode 0 = Intro only; mode 1 = Intro then Full Article Image; mode 2 = Full Article Image then Intro. After those fields, text candidates are tried in this fixed order: Image-Popup, Image-Gallery, legacy Modal single image, legacy Modal gallery, JCE popup original, normal HTML image. Within a source type, the first suitable image in final description order wins. Disabled, invalid, missing, unreadable or disallowed candidates are skipped. No site-wide fallback image is used. Description handling is independent of selection. An explicitly disabled Intro Image is not reclassified as an ordinary HTML candidate merely because Joomla includes it in the RSS description.

See [Joomla tag boundaries](ARTICLE_TAGS.md#joomla-tag-boundaries) for image selection inside and around extension tags. The two optional reader lists do not change source priority or enable images inside unknown pairs.

## Path conventions

For standard Joomla installations, `images` is the default. Example configuration:

```text
images
../photos
```

The latter permits a sibling of the Joomla directory only if the physical directory hierarchy matches the public URL hierarchy. The entire Joomla directory, its ancestors, and system directories are rejected. Absolute filesystem paths are not accepted. Image fields and HTML sources may use Joomla-relative paths, allowed domain-root-relative URLs or absolute same-origin URLs. New BlackBrix tags use literal Joomla-relative paths, not URL-encoded paths. Legacy Modal tags use URL-form paths. Explicit leading `../` is permitted within the mapped web root only; encoded separators, dot segments, nested encodings, symlinks, hidden paths and known system/thumbnail directories are rejected. Query URLs, non-Joomla fragments and external domains are not supported. Joomla media metadata is removed. File names with spaces and Unicode are URL-encoded once. Ambiguous percent-encoded literal names are rejected conservatively. Do not configure protected directories even if they contain legitimate images.

A standard static URL-to-filesystem mapping is assumed. Split public/private Joomla layouts, URL aliases and unrelated filesystem mount mappings are not inferred. No HTTP request is made to confirm availability. The status field only validates the saved local directories.

Limits: 100 configured roots, 2,048-byte image paths, 80 MiB per image, 60 megapixels, 1,000 mapped items and 16 MiB RSS XML. HTML fragments are limited to 2 MiB, 50,000 traversed nodes, 1,024 directive markers and 256 eligible candidates per scan. Tag parameter blocks are limited to 4,096 bytes. Gallery scans are limited to 10,000 directory entries per gallery and 50,000 across one request; over-limit galleries are skipped rather than partially sorted. Fileinfo, when installed, must agree with the image header and file extension. This is not a full pixel-decode integrity check.

## Known Joomla URL defect

In the inspected Joomla 5.4.12 and 6.2.2 core implementations, the helper adds a domain-root-relative installation prefix to the Intro Image. The RSS renderer's `_relToAbs()` then adds the full Joomla base to that path again. The plugin compares the original article field, the pre-render description and the final first image paragraph, and replaces only the exact duplicated URL. If the source cannot be proven or the local image cannot be validated, the prefix is not changed. A second targeted repair removes the exact leading core image paragraph when the pre-render source is empty, the final source is empty or the installation base URL, and the original approved image file is proven missing under an existing, accessible physical parent. Disallowed, unverified and existing files do not trigger this removal. Other content is preserved. This targeted repair leaves correct URLs and unrelated normal HTML images unchanged. The separate reader pass may resolve relative links against the site URL. Future fixed core output is left alone. See Joomla issue tracker #46131 and #48578 for related discussions.

## Featured descriptions and placeholders

The Featured view encloses each item description in `<div class="feed-description">…</div>`. With an Intro Image configured, the plugin checks for this exact outer element in both the captured and final descriptions. It inspects the leading image paragraph inside it and retains the wrapper. A matching element authored in a category article does not trigger this special case. A disabled or missing Intro Image can still allow a different eligible image in the visible text.

When removing the matching enclosure image, the plugin skips any other `img` with a missing or empty `src`. This is independent of the separate repair for a proven missing automatic Joomla Intro Image.

## Integration

Disable overlapping image-related ReReplacer rules during testing. Other RSS modifiers may run after this plugin and are not controlled by it. Keep feeds outside the page cache for initial testing. If a page cache serves an earlier body before dispatch, the plugin cannot enrich that request. Clear caches after changing images or plugin settings. BlackBrix Image-Popup and BlackBrix OpenGraph are independent and are not required. Archive older logs before testing if they use a different header format. Warnings distinguish missing, unreadable, invalid and unsupported directory layouts; valid allowlist entries remain usable alongside invalid ones. Other Joomla loggers and already stored IPs are not changed.
