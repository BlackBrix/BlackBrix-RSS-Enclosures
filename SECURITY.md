# Security

## Supported Versions

Version 1.0.1 is the current maintenance release for Joomla 5.4.x and 6.2.x.

## Security Measures

- Passive, request-local observation of Joomla article route builds. No reverse parsing or extraction of article IDs from public SEF path segments. Missing or conflicting mappings and duplicate item links are skipped.
- The current identity and guest viewing access levels must both allow the article and its category ancestry. Published state, publication window and active language filter are checked. Only the image fields and basic identity metadata of matched articles are queried; full text is never loaded.
- Article-text candidates must be present in both the captured Joomla feed description and the final RSS description. Exact known core URL transformations may be matched to the original source; ambiguous matches are skipped. The automatic Intro Image paragraph is excluded from HTML-source detection. The exact outer Featured element is handled only in the Featured view when it is present in both descriptions. Only one layer is considered. No database article text is loaded.
- The HTML parser ignores code, comments, raw-text and explicitly hidden elements. Images inside unknown matching pairs, metadata and recognized protected blocks are excluded at both render stages. An unclosed protected block excludes the remainder. An unpaired unknown marker does not establish an access boundary. Enforce all third-party restrictions before generating the feed. No execution of content plugins or PHP.
- Explicit public-directory allowlist, normalized paths, rejection of disallowed roots, symlinks, hidden paths, encoded traversal and known system/thumbnail directories.
- Header, extension, size, dimension and optional Fileinfo validation; no HTTP requests or dynamic endpoints.
- RSS DOM processing without DTDs or external entities. No PHP execution from content. Exceptions leave the original response intact where possible.
- Bounded input sizes, bounded non-recursive gallery scans and deterministic sorting. No writes to article tables. Dedicated log records contain fixed categories and counts, not private server paths, article URLs or client IPs. Other Joomla loggers remain outside this plugin’s control.

- Both cleanup passes operate on isolated HTML fragments after article authorization. Only a verified image can authorize the first pass. The new image uses DOM attributes for the original URL and alternative text. Ambiguous previews and unsafe placements abort insertion. The second pass discards explicitly hidden elements, active markup, event attributes and recognized restricted blocks. Unknown balanced tags can lose their delimiters while keeping their contents. An unrecognized extension may use a tag to control access. Enforce access before the feed is generated and review any such extensions before enabling cleanup.
- The reader option is a presentation feature. Continue to enforce content access and filtering at the source. It cannot recognize every third-party access syntax, undo disclosure by an earlier renderer or guarantee a particular reader's output. Local and external links may remain in descriptions. A reader can load external images. This plugin makes no such requests.

- Local PDF links use the same public directory allowlist as images. The file must have a PDF extension, a readable local path without symlinks and a PDF header. This check does not validate the document or verify HTTP permissions. No remote resource is fetched. Keep private documents outside every approved directory.
- Custom names use exact case-insensitive matches. Built-in protected blocks take priority. Neither list accepts executable rules or regular expressions. The removal option is a presentation setting, not a way to make published data private.

## Deployment Recommendations

Use a test installation. Disable overlapping RSS processing and page caching during verification. Only configure public static image directories that do not contain restricted media. Use ordinary Joomla access levels; do not rely on this plugin to implement third-party access policies. Review your RSS and image responses as a guest. Re-test after Joomla updates or changes to routing, caching, proxying, or web-server directory mappings.

## Reporting a Vulnerability

Use the repository's private vulnerability reporting facility if available. Do not disclose private paths, credentials, data exports or unpublished exploit details in public issues. No commitment to maintenance or support is implied.

## Security Limitations

The plugin is not an access-control layer for media. It cannot verify HTTP availability or the absence of web-server restrictions without network requests; administrator-approved roots must genuinely be public. File header checks are not complete image decoding. Third-party routing or access-control behavior, unusual public/private directory layouts and cache short-circuiting may cause entries to be skipped or require additional integration review. The optional HTML cleanup may normalise markup during HTML5 serialization; ambiguous or parser-error fragments remain untouched. XML processing can normalise lexical XML representation without intentionally changing other nodes. The standalone HTML and XML tests have run. Local Joomla 5.4.12 and 6.2.2 tests covered installation, upgrade and guest feeds with registered-only, unpublished, future and expired articles. Review site-specific access rules separately. Arbitrary access-control extensions, custom CSS visibility rules and custom thumbnail folders cannot be inferred. Approve only truly public originals; use separate directories for custom thumbnail storage. The plugin skips ambiguous or malformed fragments rather than treating every possible tag or HTML construct as supported.
