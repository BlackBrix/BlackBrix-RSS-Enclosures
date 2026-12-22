#!/usr/bin/env python3
"""Build a Joomla installation package from an explicit file allowlist."""
from pathlib import Path
import re
import sys
import xml.etree.ElementTree as ET
import zipfile

ROOT = Path(__file__).resolve().parent
PLUGIN = ROOT / 'plugin'
MANIFEST = 'blackbrixrssenclosures.xml'
FILES = [MANIFEST, 'services/provider.php', 'src/Extension/RssEnclosures.php', 'src/Field/BbrrssstatusField.php',
         'src/Field/BbrrsstagsField.php',
         'src/Service/Settings.php', 'src/Service/Url.php', 'src/Service/RouteObserver.php',
         'src/Service/ImagePaths.php', 'src/Service/ImageTags.php', 'src/Service/ImageScopes.php', 'src/Service/ImageCandidates.php', 'src/Service/ArticleRepository.php', 'src/Service/Description.php', 'src/Service/RssProcessor.php',
         'src/Service/PlainImage.php', 'src/Service/FeedCleanup.php', 'src/Service/ReaderMarkup.php', 'src/Service/Directives.php']
for lang in ('de-DE', 'en-GB'):
    for suffix in ('.ini', '.sys.ini'):
        FILES.append(f'language/{lang}/plg_system_blackbrixrssenclosures{suffix}')

def build():
    tree = ET.parse(PLUGIN / MANIFEST)
    version = tree.findtext('version', '')
    if not re.fullmatch(r'\d+\.\d+\.\d+(?:-[a-zA-Z0-9.]+)?', version):
        raise ValueError('Invalid or missing manifest version')
    entries = {name: PLUGIN / name for name in FILES}
    entries['LICENSE'] = ROOT / 'LICENSE'
    for name, file in entries.items():
        if not file.is_file() or file.is_symlink() or not file.resolve().is_relative_to(ROOT):
            raise ValueError(f'Missing or unsafe build input: {name}')
    dist = ROOT / 'dist'
    dist.mkdir(exist_ok=True)
    path = dist / f'plg_system_blackbrixrssenclosures-{version}.zip'
    tmp = path.with_suffix('.tmp')
    try:
        with zipfile.ZipFile(tmp, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as z:
            for name in sorted(entries):
                info = zipfile.ZipInfo(name, (1980, 1, 1, 0, 0, 0))
                info.create_system = 3
                info.external_attr = 0o100644 << 16
                info.compress_type = zipfile.ZIP_DEFLATED
                z.writestr(info, entries[name].read_bytes(), compresslevel=9)
        tmp.replace(path)
    finally:
        if tmp.exists(): tmp.unlink()
    print(path)

if __name__ == '__main__':
    try: build()
    except (OSError, ValueError, ET.ParseError, zipfile.BadZipFile) as e:
        print(f'Build failed: {e}', file=sys.stderr)
        sys.exit(1)
