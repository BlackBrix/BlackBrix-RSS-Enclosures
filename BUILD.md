# Build from source

Version: 1.0.1

Requires Python 3.9 or later (standard library only). On Windows, run `py -3 build.py`; on Linux, run `python3 build.py`. The script can be invoked via its absolute or relative path from any working directory. It reads the version from the Joomla manifest and writes `dist/plg_system_blackbrixrssenclosures-<version>.zip`. Fixed timestamps, explicit file selection and stable ordering make repeated builds deterministic with the same Python/zlib implementation. Source files are not changed. The installer contains only the manifest, plugin code, language files and GPL license. No test fixtures or repository docs are installed.

Run `php -d error_reporting=-1 -d display_errors=1 tests/regression.php` in the source directory outside the web root on PHP 8.5.x with DOM (including `Dom\HTMLDocument`), libxml and Fileinfo. On a system that supports the two symlink checks, the expected final line is `954 checks passed.`. Check for skipped sections, failed assertions and PHP diagnostics. A missing DOM module skips the integration section. Full Joomla installation, upgrade and access tests are separate.
