#!/usr/bin/env python3
"""Builds docs/ (the published site) from src/ and plugin/. Run: python3 build.py"""
import base64, hashlib, io, json, re, sys, zipfile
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
    info = zipfile.ZipInfo(f'{SLUG}/{SLUG}.php', (2026, 1, 1, 0, 0, 0))
    info.compress_type = zipfile.ZIP_DEFLATED
    info.external_attr = 0o644 << 16
    z.writestr(info, php)
package = buffer.getvalue()

out = ROOT / 'docs' / 'guard'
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

(out / 'update.json').write_text(json.dumps({
    'version': version,
    'sha256': hashlib.sha256(package).hexdigest(),
    'requires': header('Requires at least'),
    'requires_php': header('Requires PHP'),
    'tested': (ROOT / 'plugin' / 'tested.txt').read_text().strip(),
    'changes': (ROOT / 'plugin' / 'changes.txt').read_text().strip(),
}, indent=2) + '\n')

html = (ROOT / 'src' / 'app.html').read_text()
html = html.replace('{{GUARD_ZIP}}', base64.b64encode(package).decode())
scripts = re.findall(r'<script>(.*?)</script>', html, re.S)
if len(scripts) != 1:
    sys.exit('Expected exactly one script in src/app.html.')
digest = base64.b64encode(hashlib.sha256(scripts[0].encode()).digest()).decode()
html = html.replace('{{SCRIPT_HASH}}', f'sha256-{digest}')
if '{{' in html:
    sys.exit('A placeholder was not filled in.')
(ROOT / 'docs' / 'index.html').write_text(html)
(ROOT / 'docs' / '.nojekyll').write_text('')
print(f'Built Guard {version} and docs/index.html')
