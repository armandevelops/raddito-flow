// The Kit package screen: reads an Elementor Website Template ZIP, writes a README for it
// and packs both into one ZIP to share. Everything happens in this browser.
const KIT_ENTRY_LIMIT = 64 * 1024 * 1024,
  KIT_READ_LIMIT = 256 * 1024 * 1024
let kit = null // { file, info }

// Known plugins: where buyers get them, and how to tell from the content that the kit uses them.
const kitPlugins = {
  elementor: { link: 'https://wordpress.org/plugins/elementor/' },
  'elementor-pro': { link: 'https://elementor.com/pro/', paid: true },
  'elementskit-lite': { widgets: /^(elementskit-|ekit-)/, types: ['elementskit_template'] },
  'jeg-elementor-kit': { widgets: /^jkit_/, types: ['jkit-header', 'jkit-footer', 'jkit-template'] },
  metform: { widgets: /^(mf-|metform)/, types: ['metform-form'] },
  'marquee-addons-for-elementor': { widgets: /^deensimc-/ },
}

// The wanted entries of a ZIP, as bytes. Nothing is written anywhere.
async function readKitZip(file, wanted) {
  if (file.size > MAX_ZIP_BYTES) throw Error('ZIP is larger than the 512 MB limit.')
  const u = new Uint8Array(await file.arrayBuffer()),
    v = new DataView(u.buffer)
  let e = -1
  for (let i = u.length - 22; i >= Math.max(0, u.length - 65557); i--) {
    if (v.getUint32(i, true) === 0x06054b50 && i + 22 + v.getUint16(i + 20, true) === u.length) {
      e = i
      break
    }
  }
  if (e < 0) throw Error('This is not a valid ZIP file.')
  const count = v.getUint16(e + 10, true),
    start = v.getUint32(e + 16, true),
    length = v.getUint32(e + 12, true)
  if (count === 65535 || start === 0xffffffff) throw Error('ZIP64 archives are not supported.')
  if (count > 20000 || start + length > e) throw Error('Invalid ZIP directory.')
  const names = [],
    entries = new Map()
  let off = start,
    total = 0
  for (let i = 0; i < count; i++) {
    if (off + 46 > e || v.getUint32(off, true) !== 0x02014b50) throw Error('Invalid ZIP directory.')
    const flags = v.getUint16(off + 8, true),
      method = v.getUint16(off + 10, true),
      crc = v.getUint32(off + 16, true),
      compressed = v.getUint32(off + 20, true),
      size = v.getUint32(off + 24, true),
      n = v.getUint16(off + 28, true),
      local = v.getUint32(off + 42, true)
    const path = dec.decode(u.subarray(off + 46, off + 46 + n)).replace(/\\/g, '/')
    off += 46 + n + v.getUint16(off + 30, true) + v.getUint16(off + 32, true)
    if (path.endsWith('/') || path.startsWith('__MACOSX/')) continue
    names.push(path)
    if (!wanted(path)) continue
    if (flags & 1) throw Error(path + ' is encrypted.')
    if (method !== 0 && method !== 8) throw Error(path + ' uses an unsupported compression.')
    if (size > KIT_ENTRY_LIMIT || (total += size) > KIT_READ_LIMIT) throw Error('The kit is too large to read.')
    if (local + 30 > start || v.getUint32(local, true) !== 0x04034b50) throw Error('Invalid ZIP entry.')
    const dataStart = local + 30 + v.getUint16(local + 26, true) + v.getUint16(local + 28, true)
    if (dataStart + compressed > start) throw Error('Invalid ZIP entry.')
    const packed = u.subarray(dataStart, dataStart + compressed)
    const data = method === 0 ? packed : await transform(packed, 'decompress', 'deflate-raw', size)
    if (data.length !== size || crc32(data) !== crc) throw Error(path + ' is damaged.')
    entries.set(path, data)
    if (i % 20 === 0) await pause()
  }
  return { names, entries }
}

// Plain punctuation, so the README looks the same in every text editor.
const plain = (s) =>
  String(s ?? '')
    .replace(/[\u2018\u2019\u201a\u2032]/g, "'")
    .replace(/[\u201c\u201d\u201e\u2033]/g, '"')
    .replace(/[\u2013\u2014\u2212]/g, '-')
    .replace(/\u2026/g, '...')
    .replace(/[\u00a0\u2007\u202f]/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/\s+/g, ' ')
    .trim()
const fileSafe = (s) =>
  plain(s)
    .replace(/[\\/:*?"<>|\x00-\x1f]+/g, ' ')
    .replace(/\s+/g, ' ')
    .replace(/^[ .]+|[ .]+$/g, '')
const titleCase = (s) => s.replace(/[-_]+/g, ' ').replace(/\b\p{L}/gu, (c) => c.toUpperCase())

// The brand: the demo site's folder (preview.example.com/nailora), its domain, or the first word of the file name.
function kitBrand(m, fileName) {
  try {
    const url = new URL(m.site)
    const last = url.pathname.split('/').filter(Boolean).pop()
    if (last) return titleCase(decodeURIComponent(last))
    const host = url.hostname.replace(/^www\./, '').split('.')[0]
    if (host && !['localhost', 'preview', 'demo'].includes(host)) return titleCase(host)
  } catch {}
  const fromFile = fileSafe(String(fileName || '').replace(/\.zip$/i, '')).split(/[ _-]+/)[0]
  return titleCase(fromFile || plain(m.title).split(' ')[0] || 'Template')
}

function titlesOf(group) {
  if (!group || typeof group !== 'object') return []
  return Object.values(group).map((x) => ({ title: plain(x?.title), front: !!x?.show_on_front })).filter((x) => x.title)
}

async function inspectKit(file) {
  const { names, entries } = await readKitZip(
    file,
    (p) => p === 'manifest.json' || /^content\/.+\.json$/.test(p) || /^wp-content\/.+\.xml$/.test(p),
  )
  const manifest = entries.get('manifest.json')
  if (!manifest) {
    if (names.some((p) => /\.zip$/i.test(p)))
      throw Error('This looks like a finished package. Drop the Elementor export ZIP that is inside it.')
    throw Error('No manifest.json found. Export the site from Elementor > Tools > Website Templates, then drop that ZIP.')
  }
  let m
  try {
    m = JSON.parse(dec.decode(manifest))
  } catch {
    throw Error('manifest.json cannot be read.')
  }
  const content = m.content || {}
  const widgets = new Map()
  const emails = new Set()
  for (const [path, data] of entries) {
    const text = dec.decode(data)
    if (path.startsWith('content/')) {
      for (const hit of text.matchAll(/"widgetType":"([^"]+)"/g)) widgets.set(hit[1], (widgets.get(hit[1]) || 0) + 1)
    } else if (path.startsWith('wp-content/')) {
      for (const hit of text.matchAll(/<wp:author_email><!\[CDATA\[([^\]]+)\]\]>/g)) emails.add(hit[1].trim().toLowerCase())
    }
  }
  const xmlEmails = emails.size
  const plugins = (Array.isArray(m.plugins) ? m.plugins : []).map((p) => {
    const slug = String(p.plugin || '').split('/')[0],
      known = kitPlugins[slug] || {}
    let uses = 0
    if (known.widgets) for (const [w, c] of widgets) if (known.widgets.test(w)) uses += c
    for (const type of known.types || []) uses += titlesOf(content[type]).length
    return {
      slug,
      name: plain(p.name) || slug,
      link: known.link || (slug ? 'https://wordpress.org/plugins/' + slug + '/' : ''),
      paid: !!known.paid,
      checked: !!(known.widgets || known.types),
      uses,
    }
  })
  const has = (slug) => plugins.some((p) => p.slug === slug)
  const warnings = []
  for (const p of plugins)
    if (p.checked && !p.uses)
      warnings.push(p.name + ' is in the export, but no widget, header, footer or form in the kit uses it. Buyers will still be asked to install it.')
  for (const [slug, known] of Object.entries(kitPlugins)) {
    if (!known.widgets || has(slug)) continue
    if ([...widgets.keys()].some((w) => known.widgets.test(w)))
      warnings.push('The kit uses widgets of the plugin "' + slug + '", but that plugin is not in the export.')
  }
  if (has('elementor-pro')) warnings.push('The kit needs Elementor Pro, a paid plugin. ThemeForest kits usually must work with the free Elementor.')
  if (xmlEmails)
    warnings.push(
      'The XML files inside the kit hold ' + xmlEmails + ' WordPress author email address(es). Buyers can read them. Export with a user whose email you can share.',
    )
  const pages = titlesOf(content.page).sort((a, b) => b.front - a.front)
  const header = titlesOf(content.elementskit_template).length
    ? 'ElementsKit'
    : titlesOf(content['jkit-header']).length || titlesOf(content['jkit-footer']).length
      ? 'Jeg Kit'
      : ''
  return {
    title: plain(m.title) || 'Template',
    brand: kitBrand(m, file.name),
    theme: { name: plain(m.theme?.name) || 'Hello Elementor', slug: String(m.theme?.slug || 'hello-elementor') },
    plugins,
    pages,
    posts: titlesOf(content.post).length,
    forms: titlesOf(content['metform-form']).map((x) => x.title),
    header,
    elementskit: has('elementskit-lite'),
    elementor: plain(m.elementor_version),
    warnings,
  }
}

// The README, with Windows line ends so Notepad shows it right.
function kitReadme(info, o) {
  const L = []
  const add = (...lines) => L.push(...lines)
  const email = o.email || 'support@raddito.com'
  add(
    'Thank you for choosing our template! We greatly appreciate your interest in our work. If you require further customization or assistance in implementing this template for your project, we offer professional services to meet your needs. Please feel free to contact us at "' +
      email +
      '".',
    '',
  )
  if (o.disclaimer) add('***Disclaimer***', 'All images are placeholders, and the content has been AI-generated.', '', '')
  const name = !o.title
    ? o.brand
    : o.title.toLowerCase().startsWith(o.brand.toLowerCase())
      ? o.title
      : o.brand + ' - ' + o.title
  add('### Template Name -', '', name, 'Kit File: ' + o.kitName, '', '')
  if (info.pages.length || info.forms.length || info.header) {
    add('### Included Pages -', '')
    if (info.pages.length) add(info.pages.map((p) => p.title).join(', '))
    const extra = []
    if (info.header) extra.push('Header and Footer (' + info.header + ')')
    if (info.forms.length) extra.push(info.forms.join(' and ') + ' (MetForm)')
    if (info.posts) extra.push(info.posts + ' demo blog post' + (info.posts === 1 ? '' : 's'))
    if (extra.length) add(extra.join(', '))
    add('', '')
  }
  add('### Required Theme -', '', info.theme.name, 'Link: https://wordpress.org/themes/' + info.theme.slug + '/', '', '')
  add('### Required Plugins -', '')
  info.plugins.forEach((p, i) => add(i + 1 + '. ' + p.name + (p.paid ? ' (premium)' : ''), 'Link: ' + p.link, ''))
  add('', '### Installation Process -', '')
  let n = 1
  add(n++ + '. Install and Activate "' + info.theme.name + '" theme.', '')
  add(n++ + '. Install and Activate all Required Plugins.', '')
  add(
    n++ + '. Go to Dashboard > Elementor > Settings',
    '',
    '    # General #',
    '      - Disable Default Colors',
    '      - Disable Default Fonts',
    '',
    '    # Advanced #',
    '      - Enable Unfiltered File Uploads: Enable',
    '',
    '    # Features #',
    '      - Container: Active',
    '      - Nested Elements: Active',
    '',
    '    ! Save Changes !',
    '',
  )
  if (info.elementskit)
    add(n++ + '. Go to Dashboard > ElementsKit > User Settings > Inline SVG', '', '      - Enable SVG Icon: OFF (Toggle Off)', '      - Save Changes', '')
  add(
    n++ + '. Go to Dashboard > Elementor > Tools > Website Templates > Apply a Website Template',
    '',
    '      - Import (Upload .zip file)',
    '      - Click to upload or drag and drop',
    '      - Select File: "' + o.kitName + '"',
    '      - Import and Apply',
    '',
    '----- Done -----',
    '',
    '',
    '***Additional***',
    '',
  )
  if (info.header === 'ElementsKit')
    add(
      '  - The Header and Footer are imported as ElementsKit templates and are set to display on the entire site.',
      '    You can edit them from Dashboard > ElementsKit > Header Footer.',
      '',
    )
  else if (info.header === 'Jeg Kit')
    add('  - The Header and Footer are imported as Jeg Kit templates.', '    You can edit them from the Jeg Kit menu in the Dashboard.', '')
  add(
    '  - If any icon style looks broken after importing, go to',
    '    Dashboard > Elementor > Tools > General > Elementor Cache : Clear Files & Data',
    '',
    '  - If the menu does not appear in the header, go to',
    '    Dashboard > Appearance > Menus, select the imported menu and save it.',
    '',
    '',
    '### Customization ###',
    '',
    'Feel free to customize this template according to your needs.',
    '',
    'For Further Assistance Please Feel Free To Contact at "' + email + '"',
  )
  if (o.hosting)
    add(
      '',
      '',
      '### Need Hosting Service? ###',
      '',
      'Use these links to open an account and enjoy the best discount.',
      '',
      'Hostinger Hosting - https://hostinger.com/?REFERRALCODE=2DCMSRAZU6GY',
      '',
      'Elementor Hosting - https://be.elementor.com/visit/?bta=215403&nci=5486',
    )
  return L.join('\r\n') + '\r\n'
}

function kitOptions() {
  const brand = fileSafe($('kitBrand').value) || 'Template',
    title = fileSafe($('kitTitle').value),
    version = $('kitVersion').value.trim()
  return {
    brand,
    title,
    version: /^\d+(\.\d+){0,3}$/.test(version) ? version : '1.0.0',
    email: plain($('kitEmail').value),
    disclaimer: $('kitDisclaimer').checked,
    hosting: $('kitHosting').checked,
    kitName: (title || brand) + '.zip',
  }
}
const kitFolder = (o) => o.brand.replace(/ /g, '-') + '-Elementor-' + o.version

function kitRefresh(rewrite = true) {
  const ready = !!kit
  $('kitSave').disabled = $('kitReadmeOnly').disabled = !ready || busy
  if (!ready) return
  const o = kitOptions()
  if (rewrite) $('kitReadme').value = kitReadme(kit.info, o)
  $('kitNameTip').textContent = 'You get ' + kitFolder(o) + '.zip with ' + o.kitName + ' and README.txt inside a folder of the same name.'
}

function kitRow(label, value) {
  const row = node('div', 'kitRow')
  row.append(node('small', '', label))
  if (typeof value === 'string') row.append(node('b', '', value))
  else row.append(value)
  return row
}

function kitShow() {
  const box = $('kitSummary')
  $('kit').classList.toggle('loaded', !!kit)
  $('kitBrowse').querySelector('span').textContent = kit ? 'Choose another' : 'Choose ZIP'
  box.hidden = $('kitPreview').hidden = !kit
  for (const n of all('.kitAutoField')) n.disabled = !kit
  $('kitAutoTip').textContent = kit
    ? 'Filled in from ' + kit.file.name + '. Change them only if you want to.'
    : 'Upload the ZIP. The names below fill in from it by themselves.'
  if (!kit) return kitRefresh()
  const i = kit.info
  const list = node('ul', 'kitPlugins')
  for (const p of i.plugins) {
    const li = node('li', '')
    li.append(node('b', '', p.name))
    if (p.checked) li.append(node('span', p.uses ? 'success' : 'error', p.uses ? 'used ' + p.uses + 'x' : 'not used'))
    list.append(li)
  }
  const warn = node('ul', 'kitWarnings')
  for (const w of i.warnings) {
    const li = node('li', '')
    li.append(icon('circle-alert'), node('span', '', w))
    warn.append(li)
  }
  box.replaceChildren(
    node('h2', '', kit.file.name),
    kitRow('Template', i.title + (i.elementor ? ' · Elementor ' + i.elementor : '')),
    kitRow('Theme', i.theme.name),
    kitRow('Plugins (' + i.plugins.length + ')', list),
    kitRow('Pages (' + i.pages.length + ')', i.pages.map((p) => p.title + (p.front ? ' (home)' : '')).join(', ') || '—'),
    kitRow('Header and footer', i.header || 'Not found'),
    kitRow('Forms', i.forms.join(', ') || '—'),
    ...(i.warnings.length ? [kitRow('Check before you share', warn)] : []),
  )
  kitRefresh()
}

async function kitIntake(list) {
  const file = [...list].find((f) => /\.zip$/i.test(f.name))
  if (!file) return notice('Drop the ZIP file that Elementor exported.', true)
  await task(async () => {
    progress('Reading ' + file.name)
    const info = await inspectKit(file)
    kit = { file, info }
    $('kitBrand').value = info.brand
    $('kitTitle').value = info.title
    kitShow()
    if (info.warnings.length) notice(info.warnings.length + ' thing(s) to check. See the list under the kit.', true)
  })
  kitRefresh(false)
}

$('kitPicker').onchange = (e) => {
  const list = [...e.target.files]
  e.target.value = ''
  if (list.length) kitIntake(list)
}
$('kitBrowse').onclick = () => $('kitPicker').click()
$('kitDrop').onclick = (e) => {
  if (!e.target.closest('button') && !busy) $('kitPicker').click()
}
for (const id of ['kitBrand', 'kitTitle', 'kitVersion', 'kitEmail']) $(id).oninput = () => kitRefresh()
for (const id of ['kitDisclaimer', 'kitHosting']) $(id).onchange = () => kitRefresh()
$('kitRebuild').onclick = () => kitRefresh()

const readmeBlob = () => new Blob(['\ufeff' + $('kitReadme').value.replace(/\r?\n/g, '\r\n')], { type: 'text/plain' })
$('kitReadmeOnly').onclick = () => {
  if (!kit) return
  download(readmeBlob(), 'README.txt')
  notice('Download requested · README.txt')
}
$('kitSave').onclick = () =>
  kit &&
  task(async () => {
    const o = kitOptions(),
      folder = kitFolder(o)
    const items = [
      { outPath: folder + '/' + o.kitName, output: kit.file },
      { outPath: folder + '/README.txt', output: readmeBlob() },
    ]
    if (items.some((x) => !safePath(x.outPath))) throw Error('Use a shorter or simpler brand or template name.')
    progress('Creating ' + folder + '.zip')
    download(await makeZip(items), folder + '.zip')
    notice('Download requested · ' + folder + '.zip')
  }).then(() => kitRefresh(false))
kitShow()
