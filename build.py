#!/usr/bin/env python3
"""Builds the plugin ZIP and its update notice in docs/plugin/. Run: python3 build.py"""
import hashlib, io, json, re, sys, zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
SLUG = 'raddito-flow-guard'
php = (ROOT / 'plugin' / SLUG / f'{SLUG}.php').read_bytes()


def header(name):
    return re.search(rf'^ \* {name}: (.+)$', php.decode(), re.M).group(1).strip()


version = header('Version')

# A fixed date keeps the ZIP identical when the plugin has not changed.
buffer = io.BytesIO()
with zipfile.ZipFile(buffer, 'w') as z:
    # The main file comes first, then the other parts of the plugin.
    names = sorted(p.name for p in (ROOT / 'plugin' / SLUG).iterdir() if p.suffix in ('.php', '.html') and p.stem != SLUG)
    for name in [f'{SLUG}.php', *names]:
        info = zipfile.ZipInfo(f'{SLUG}/{name}', (2026, 1, 1, 0, 0, 0))
        info.compress_type = zipfile.ZIP_DEFLATED
        info.external_attr = 0o644 << 16
        z.writestr(info, (ROOT / 'plugin' / SLUG / name).read_bytes())
package = buffer.getvalue()

out = ROOT / 'docs' / 'plugin'
out.mkdir(parents=True, exist_ok=True)
target = out / f'{SLUG}-{version}.zip'


def contents(data):
    with zipfile.ZipFile(io.BytesIO(data)) as z:
        return {name: z.read(name) for name in z.namelist()}


if target.exists():
    # Sites check the ZIP against its checksum, so a published version never changes.
    if contents(target.read_bytes()) != contents(package):
        sys.exit(f'Version {version} is already published. Raise "Version" in the plugin first.')
    package = target.read_bytes()
target.write_bytes(package)
# The same file under a fixed name, for download links that always give the latest version.
(out / f'{SLUG}.zip').write_bytes(package)
# The download link from before 1.0.0. Nothing else in docs/guard/ changes: sites with 2.x still read it.
(ROOT / 'docs' / 'guard' / f'{SLUG}.zip').write_bytes(package)

(out / 'update.json').write_text(json.dumps({
    'version': version,
    'sha256': hashlib.sha256(package).hexdigest(),
    'requires': header('Requires at least'),
    'requires_php': header('Requires PHP'),
    'tested': (ROOT / 'plugin' / 'tested.txt').read_text().strip(),
    'changes': (ROOT / 'plugin' / 'changes.txt').read_text().strip(),
}, indent=2) + '\n')

print(f'Built Raddito Flow {version}')
