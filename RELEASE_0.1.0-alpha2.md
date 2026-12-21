# BlackBrix RSS Enclosures 0.1.0-alpha2

Development pre-release, 2026-12-12. For test installations only.

Adds fixed-priority article-text image selection, BlackBrix Image-Popup and Image-Gallery syntax, legacy Modal image/gallery tags, JCE popup original images and ordinary HTML images. Gallery selection is deterministic and non-recursive. Each source group has an English/German backend switch. Existing alpha1 settings and router observation are retained. The plugin reads only captured and final RSS descriptions, not hidden article text from the database.

Adds targeted removal of an automatically generated empty-source Intro Image when its approved local file is proven missing, more specific directory diagnostics, and a dedicated log format without client IP addresses. Existing alpha1 log files are not changed. General image-tag and JCE description cleanup and tag-component feeds are deferred.

Non-DOM standalone checks were executed; DOM-dependent integration and live Joomla upgrade/runtime tests are pending for this build. See README, configuration and security documentation before installing.
