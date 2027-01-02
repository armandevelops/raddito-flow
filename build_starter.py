"""Build the public, portable project files from a reviewed clean starter directory."""
import json
import re
import sys
from pathlib import Path


START = """# Start your website

1. Extract the ZIP. Open the folder containing this file, AGENTS.md and PROGRESS.md.
2. Choose one starting point:
   - Figma: save a local .fig copy in design/ and add desktop and mobile screenshots if available.
   - Screenshots or HTML: put the files and their assets in design/.
   - Niche or idea: write a few lines in notes/order.md. No design file is required.
3. Put original photos in images/ and usage information in notes/free-photos.md.
4. In OpenCode or Claude Code open this folder and start a new session. Paste:

```text
Read AGENTS.md, PROGRESS.md and LESSONS.md. Review design/ and notes/order.md. Use the folder
name as my project name. Summarize the brief and proposed pages. If I only gave a niche or
idea, propose a design for approval. Ask only for missing essentials. Do not edit a website yet.
```

For another session in this folder:

```text
Read AGENTS.md and PROGRESS.md and continue with the next safe step for this project.
```

This folder is a planning and development workspace. The JSON files describe layout structure
for AI reference. They are not an Elementor import package. No local launcher, global rules
directory, saved login or existing WordPress connection is needed to start.

To work on WordPress later, install Raddito Flow on your own site and use its AI connection
screen to authorize your app for that site. Confirm the exact address before making changes.
Never share credentials in a chat or project file.
"""

GROUPS = ('header', 'hero', 'form', 'footer')
LAYOUT = re.compile(
    r'_?(?:width|height|min_height|content_width|padding|margin|gap|align|element_width|element_custom_width|'
    r'hide_desktop|hide_tablet|hide_mobile|flex_(?:direction|wrap|gap|grow|shrink|align_items|align_self|'
    r'align_content|justify_content|order|order_custom|size)|grid_(?:columns_grid|rows_grid|row|column|'
    r'column_custom|row_custom|gaps|auto_flow|align_items|justify_items|align_content|justify_content))'
    r'(?:_tablet|_mobile)?'
)
DIMENSIONS = {'unit', 'size', 'sizes', 'top', 'right', 'bottom', 'left', 'row', 'column', 'isLinked'}


def dimension(value):
    if isinstance(value, dict):
        return {k: dimension(v) for k, v in value.items() if k in DIMENSIONS}
    if isinstance(value, (int, float)) or isinstance(value, str) and re.fullmatch(r'[-\w.%]{0,36}', value):
        return value
    return None


def layout(node, outline, depth=0):
    """Allow only node types, nesting and responsive layout controls. No saved HTML or content."""
    kind = node.get('widgetType') or node['elType']
    if not re.fullmatch(r'[a-zA-Z0-9_-]+', kind):
        raise ValueError('Unexpected node type')
    result = {'type': kind}
    settings = node.get('settings')
    if isinstance(settings, dict):
        values = {k: dimension(v) for k, v in settings.items() if LAYOUT.fullmatch(k)}
        values = {k: v for k, v in values.items() if v is not None and v != {} and v != ''}
        if values:
            result['layout'] = values
    outline.append('  ' * depth + kind)
    if node.get('elements'):
        result['children'] = [layout(child, outline, depth + 1) for child in node['elements']]
    return result


def references(root, files):
    index = ['# Layout references', '', 'Use these outlines and layout trees for structure only. Rebuild with classic widgets.',
             'The ranges refer to lines in the matching outline. These files are not for direct import.']
    folder = root / 'json'
    groups = [folder / name for name in GROUPS] + sorted((folder / 'section').iterdir())
    for group in groups:
        if not re.fullmatch('[a-z0-9-]+', group.name) or group.is_symlink():
            raise ValueError('Unexpected reference directory')
        outline = []
        listing = f'json/outline/{group.name}.txt'
        index.extend(['', f'## {group.name}', f'Outline: `{listing}`', ''])
        for number, source in enumerate(sorted(group.glob('*.json')), 1):
            doc = json.loads(source.read_text(encoding='utf-8-sig'))
            start = len(outline) + 1
            name = f'{group.name}-{number:02d}'
            filename = f'{group.relative_to(root).as_posix()}/{name}.json'
            outline.append('=== ' + name)
            tree = [layout(node, outline) for node in doc['content']]
            summary = ', '.join(dict.fromkeys(s.strip() for s in outline[start:] if s.strip() != 'container'))
            files[filename] = json.dumps({'layoutReference': tree}, separators=(',', ':')) + '\n'
            index.append(f'- `{filename}` ({start}-{len(outline)}): {summary}')
        files[listing] = '\n'.join(outline) + '\n'
    files['json/INDEX.md'] = '\n'.join(index) + '\n'


def public_files(root):
    # Deliberately never copy a working directory, its notes, progress, media or app config.
    def read(name):
        path = root / name
        if not path.resolve().is_relative_to(root) or path.is_symlink():
            raise ValueError('Unexpected link')
        return path.read_text(encoding='utf-8-sig')

    agents = read('AGENTS.md')
    agents = re.sub(r'^The reusable master .*$', 'Work only in the current project folder. Read rules/11-Master-Automation.md for the workflow.', agents, flags=re.M)
    agents = re.sub(r'^- On this PC .*\n- For a real named project, .*?Keep this folder', '- Keep this folder', agents, flags=re.M)
    agents = agents.replace('Speak simple Bangla with English technical terms', 'Use the owner’s language with English technical terms')
    agents = agents.replace('Follow the installed animation policy only within assigned scope.', 'Use motion only where approved.')
    files = {
        'START.md': START, 'AGENTS.md': agents, 'CLAUDE.md': '@AGENTS.md\n',
        'LESSONS.md': read('LESSONS.md'),
        'PROGRESS.md': '# Project progress\n\nProject: use the extracted folder name.\nSite: not connected\n\n## Done\n\n## Next\n\nReview design/ and notes/order.md with the owner.\n\n## Decisions\n\n## Open problems\n',
        'design/README.txt': 'Place your Figma file, desktop and mobile screenshots or HTML with assets here. A niche in notes/order.md also works.\n',
        'images/README.txt': 'Add your original images here. Record licenses and credits in notes/free-photos.md.\n',
        'notes/order.md': '# Project brief\n\n- Website name:\n- Niche or idea:\n- Audience:\n- Client site or template kit:\n- Pages and features:\n- Design preferences:\n',
        'notes/notes.md': '# Project notes\n\n## Content\n\n## Preferences\n\n## Questions\n',
        'notes/free-photos.md': '# Photo sources\n\nActive photos: 0\n\n| File | Placement | Photographer | Source | License |\n|---|---|---|---|---|\n',
        'notes/our-websites.md': '# Optional design references\n\nList public examples you have permission to share here. Do not copy their content.\n',
    }
    for key in [f'{i:02d}-' for i in range(13)] + ['Page-to-Template']:
        source, = (root / 'rules').glob(key + '*.md')
        name = source.relative_to(root).as_posix()
        text = read(name).replace('tell Arman', 'tell the owner')
        text = re.sub(r'^\| (White|Black) 30% .*?\n', '', text, flags=re.M)
        text = text.replace("Use the controller's utility palette", 'Use the following utility palette')
        text = re.sub(r'^Local Flow checklist\..*$', 'Use this local checklist with AGENTS.md. Read only the current step.', text, flags=re.M)
        text = re.sub(r' Examples: `carde-hero`, `scudive-process`\.', '', text)
        text = re.sub(r'^- Files in `form` that end with .*$', '- Build forms for this project. Never reuse a form ID from a reference.', text, flags=re.M)
        text = re.sub(r'^- V4 elements .*$', '- Rebuild V4 layout references with classic Elementor containers and widgets.', text, flags=re.M)
        files[name] = text
    references(root, files)
    if len(files) != 389 or sum(p.endswith('.json') for p in files) != 333:
        raise ValueError('Unexpected starter inventory; review the source before updating this snapshot.')
    for name, text in files.items():
        if not re.fullmatch(r'[\w/-]+\.(md|txt|json)', name) or re.search(
            r'(?i)[A-Z]:\\|/Users/|/home/|[\w.-]+@[\w.-]+\.\w+|wp-content|htmlCache|BEGIN PRIVATE|'
            r'Bearer\s+\S+|raddito-elementor-automation|11-R13|https?://(?!(?:help\.(?:author|elements)\.envato\.com|unsplash\.com|www\.magnific\.com)/)', text
        ):
            raise ValueError(f'Review public file: {name}')
    return files


if __name__ == '__main__':
    source = Path(sys.argv[1]).resolve()
    files = public_files(source)
    output = Path(__file__).parent / 'docs/js/starter-data.js'
    output.write_text('// Generated by build_starter.py. Public templates only.\nwindow.websiteStarterFiles = ' +
                      json.dumps(files, ensure_ascii=False, sort_keys=True, indent=2) + '\n', encoding='utf-8', newline='\n')
    print(f'{len(files)} project files, {output.stat().st_size:,} bytes')
