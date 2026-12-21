# BlackBrix RSS Enclosures 0.1.0-alpha2.1

Development pre-release, 18 December 2026. For test installations only.

## Corrections

- Featured RSS descriptions now retain their outer `feed-description` element while the plugin checks the automatic Intro Image. The repair, optional removal and fallback selection also work inside the recognised Joomla wrapper.
- Optional image removal skips placeholders without a `src` and images with an empty `src`. This prevents null arguments to PHP string functions.

## Updating

Install `plg_system_blackbrixrssenclosures-0.1.0-alpha2.1.zip` over alpha1 or alpha2 on a backed-up test site. Review the saved settings and clear caches. No new settings or database migrations are included. The image priority order, route observation and access checks remain unchanged. General cleanup of image tags and JCE links remains deferred.

## Verification

The 127 previous and 17 additional standalone regression checks passed on PHP 8.4.29 and 8.5.14 CLI. Simulated feed processing used selected Joomla 5.4.12 and 6.2.2 classes. Installation, upgrade, backend and database access checks still require full Joomla test sites. See [README.md](README.md) and [SECURITY.md](SECURITY.md).
