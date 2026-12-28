// The Website audit screen: the bookmark, the report that comes back from the website, and the list for the eye.
// The checks themselves run on the website, in audit-run.js. This page cannot read another website.
const auditKey = 'raddito.audit.v1'
const auditHandKey = 'raddito.audit.hand.v1'

// "fix" is wrong in every kit. The others can be meant that way, so a person decides.
// in: R our rules, E Envato rules, C content. A place on tablet or phone goes to that tab by itself.
const auditChecks = {
  // Tablet, phone and desktop
  overflow: {
    fix: true,
    title: 'No sideways scrolling',
    how: 'This element is wider than the screen. Give it a width in % for this device, or let the row wrap. Do not just hide what sticks out.',
  },
  cut: {
    fix: true,
    title: 'No text is cut off',
    how: 'Give the box more room, a smaller font for this device, or let the text wrap.',
  },
  overlap: {
    fix: true,
    title: 'No texts lie on top of each other',
    how: 'Look at this place on the website. Often a fixed height, a negative margin or an absolute position is the reason.',
  },
  hidden: {
    fix: true,
    title: 'Everything becomes visible',
    how: 'This part has an entrance animation that did not start. Take the animation off or put it on a smaller element.',
  },
  distorted: {
    fix: true,
    title: 'No stretched images',
    how: 'Set Object Fit to Cover, or leave the height of the image empty.',
  },
  edge: {
    fix: true,
    title: 'Text keeps its distance from the edge',
    how: 'Text stands closer than 8 px to the edge of the screen. The side padding of a section is 1.25rem on tablet and phone.',
  },
  menu: {
    fix: true,
    title: 'The menu opens and shows its items',
    how: 'Open the website on this size and click the menu button. Check the menu widget and its breakpoint.',
  },
  bighead: {
    fix: true,
    title: 'Big headings get smaller on phone',
    how: 'The heading has the same size on desktop and on phone. Use the global font with clamp().',
  },
  edges: {
    title: 'The left edges of the sections line up',
    how: 'Give these sections the same side padding as the others, if the design does not show it differently.',
  },
  space: {
    title: 'Inner pages use the spacing of Home',
    how: 'Top and bottom padding differ from the sections of Home. Fine for a banner or a call to action.',
  },
  small: { title: 'No text under 12 px', how: 'Make this text a little larger on this device.' },
  gap: {
    title: 'No large empty space',
    how: 'Look for a min height from desktop, an empty container or a double padding.',
  },
  parts: {
    title: 'No content is hidden on this size',
    how: 'Do not hide content to solve a layout problem, and do not build the same section twice for two devices.',
  },
  alone: {
    title: 'No card stands alone in the last row',
    how: 'Let the last card fill the row, or choose another number of columns for tablet.',
  },
  tap: {
    title: 'Links and buttons are large enough for a finger',
    how: 'They are lower or narrower than 24 px and stand close to the next one. Give them more padding or more space on phone.',
  },
  narrow: { title: 'No column is too narrow', how: 'Put the columns below each other on phone.' },
  zoom: {
    title: 'Form fields do not zoom in on iPhones',
    how: 'An iPhone zooms into fields with a font under 16 px. Set 1rem for the field text on phone.',
  },
  row: {
    fix: true,
    in: 'R',
    title: 'The header menu stays in one line',
    how: 'Make the gap in the header smaller for small desktops. Look at 1025 to 1280 px.',
  },

  // Envato and our rules
  theme: {
    fix: true,
    in: 'ER',
    title: 'The website runs on Hello Elementor',
    how: 'Envato wants the demo and the kit on the Hello theme.',
  },
  ten: {
    fix: true,
    in: 'E',
    title: 'At least 10 designed pages',
    how: 'Envato wants at least 10 templates of different kinds. Header, footer and forms count too, but this check only sees pages.',
  },
  paid: {
    fix: true,
    in: 'E',
    title: 'No paid add-ons',
    how: 'Envato only allows free plugins from WordPress.org. Elementor Pro is the only paid one.',
  },
  css: { fix: true, in: 'ER', title: 'No custom CSS', how: 'Take it out and use the normal settings of Elementor.' },
  code: { fix: true, in: 'ER', title: 'No HTML or shortcode widget', how: 'Use a normal widget instead.' },
  classes: {
    in: 'ER',
    title: 'No own CSS classes or IDs',
    how: 'Empty the fields CSS ID and CSS Classes under Advanced. A name from a widget itself can stay.',
  },
  inline: {
    fix: true,
    in: 'E',
    title: 'No inline styles in texts',
    how: 'The Envato exporter refuses them. Open the Text tab of the editor and take out style="…", then use the style settings of the widget.',
  },
  heavyfile: {
    fix: true,
    in: 'ER',
    title: 'No image over 250 KB',
    how: 'The Envato exporter refuses it. Compress the image on the Compressor screen and replace it.',
  },
  bigimage: {
    in: 'E',
    title: 'Images are not larger than needed',
    how: 'The image is more than three times as large as it is shown. Envato can reject a kit for that. Make it smaller and replace it.',
  },
  posts: {
    fix: true,
    in: 'ER',
    title: 'The blog shows real posts',
    how: 'Envato wants lists that show the real content of the buyer. Use the Post Block widget and publish posts.',
  },
  foreignimg: {
    fix: true,
    in: 'ER',
    title: 'All images are in the own media library',
    how: 'Upload the image and choose it again. An image from another website or the Elementor placeholder breaks the kit.',
  },
  fonts: {
    in: 'E',
    title: 'Not more than two fonts',
    how: 'The Envato author guide advises not to use more than two fonts. Often a widget brings its own font: link the global font there.',
  },
  v4: {
    fix: true,
    in: 'R',
    title: 'No Elementor V4 elements',
    how: 'Build this part again with classic containers and widgets.',
  },
  pro: {
    fix: true,
    in: 'R',
    title: 'Only free Elementor widgets',
    how: 'Use a widget of Elementor, ElementsKit, Jeg Elementor Kit or MetForm.',
  },
  plugins: {
    in: 'R',
    title: 'Only our four plugins',
    how: 'We use Elementor, ElementsKit Lite, Jeg Elementor Kit and MetForm. Delete the others if the design does not need them.',
  },
  needed: {
    fix: true,
    in: 'R',
    title: 'Testimonials, FAQ, Blog, Blog Details and 404 are there',
    how: 'These pages belong to every kit.',
  },
  identity: {
    fix: true,
    in: 'R',
    title: 'Title, tagline, logo and site icon are set',
    how: 'Set them under Settings, General and in the Elementor Site Settings. The logo in the header links to Home.',
  },
  layout: {
    in: 'R',
    title: 'Pages use Elementor Full Width',
    how: 'Set the Page Layout to Elementor Full Width in the page settings.',
  },
  title: {
    fix: true,
    in: 'R',
    title: 'The page title of the theme is hidden',
    how: 'Turn on Hide Title in the page settings.',
  },
  header: {
    fix: true,
    in: 'R',
    title: 'One header and one footer on each page',
    how: 'Look for a second template in ElementsKit, Jeg Elementor Kit or the theme.',
  },
  jkitheader: {
    fix: true,
    in: 'R',
    title: 'No Jeg Elementor Kit in the header',
    how: 'Use the ElementsKit widget instead.',
  },
  h1: {
    fix: true,
    in: 'RC',
    title: 'One H1 on each page',
    how: 'The hero title is the H1. All other headings are H2 or lower.',
  },
  headings: {
    in: 'R',
    title: 'Headings are in order',
    how: 'After an H2 comes an H3, not an H4. A small label is a p, div or span.',
  },
  px: { fix: true, in: 'R', title: 'Spacing is in rem, not in px', how: 'Set padding, margin and gap in rem.' },
  clamp: {
    fix: true,
    in: 'R',
    title: 'No clamp() in spacing',
    how: 'clamp() is only for font sizes. Use one rem value each for desktop, tablet and phone.',
  },
  formula: {
    in: 'R',
    title: 'Widths are plain numbers',
    how: 'No min(), max() or calc() in a width, because a buyer cannot change it easily.',
  },
  width: {
    in: 'R',
    title: 'Sections follow the global content width',
    how: 'Empty the Width field of the section, so that it follows the Site Settings.',
  },
  color: {
    in: 'R',
    title: 'Colors come from the Global Colors',
    how: 'Link the global color. Some values can be the default of a widget.',
  },
  font: {
    in: 'R',
    title: 'Fonts come from the Global Fonts',
    how: 'Link the global font instead of setting a font or a size on the element.',
  },
  defaults: {
    fix: true,
    in: 'R',
    title: 'Global colors and fonts are set',
    how: 'These are still the values that Elementor starts with.',
  },
  opacity: { fix: true, in: 'R', title: 'No 30% opacity colors', how: 'We only use 10%, 20%, 50% and 70%.' },
  samecolor: { in: 'R', title: 'No global color twice', how: 'Keep one of them and link it everywhere.' },
  fontsize: {
    fix: true,
    in: 'R',
    title: 'Global font sizes are clamp() or rem',
    how: 'No px. When phone and desktop have the same size, write a plain rem value instead of clamp().',
  },
  webp: {
    fix: true,
    in: 'R',
    title: 'All photos are WebP',
    how: 'Convert the image on the Compressor screen and replace it.',
  },
  alt: {
    fix: true,
    in: 'R',
    title: 'Every image has an alt text',
    how: 'Write in the media library what the photo shows, then choose the image again in the widget.',
  },
  altname: {
    in: 'R',
    title: 'Alt texts describe the photo',
    how: 'This looks like a file name. Write what the photo shows.',
  },
  heavy: { in: 'R', title: 'The images of a page stay under 2 MB', how: 'Compress the largest images of this page.' },
  contrast: {
    fix: true,
    in: 'R',
    title: 'Text is easy to read on its background',
    how: 'Choose a darker or lighter color. Text on photos is not measured, look at it yourself.',
  },
  iconname: {
    fix: true,
    in: 'R',
    title: 'Icon links and buttons have a name',
    how: 'A screen reader has nothing to read here. Use a widget with a label field.',
  },
  labels: {
    in: 'R',
    title: 'Form fields have a label',
    how: 'Show the label of the field, or set one that only screen readers read.',
  },
  real: {
    fix: true,
    in: 'R',
    title: 'Phone, email and social links are #',
    how: 'The buyer puts in the own ones. The visible number and address stay as demo text.',
  },
  hashnew: { in: 'R', title: 'A # link does not open a new tab', how: 'Turn off Open in new window.' },
  twocolor: {
    in: 'R',
    title: 'Two-color headings are made with Jeg Kit Heading',
    how: 'The ElementsKit Heading with {{ }} is hard to edit for a buyer.',
  },
  breaks: { in: 'R', title: 'No forced line breaks in headings', how: 'Set the width of the heading instead.' },
  category: { in: 'R', title: 'Blog cards show no category', how: 'Turn off Category in the Post Block.' },
  https: { fix: true, in: 'R', title: 'Everything loads over https', how: 'Change the address from http to https.' },
  errors: {
    fix: true,
    in: 'R',
    title: 'No JavaScript errors while loading',
    how: 'Open the page, press F12 and look at the Console. Often a plugin is the reason.',
  },

  // Content
  filler: { fix: true, in: 'C', title: 'No filler text', how: 'Write a real text for the niche.' },
  empty: {
    fix: true,
    in: 'C',
    title: 'No empty page',
    how: 'Build the page, or take it out of the menu and set it to draft.',
  },
  dead: { fix: true, in: 'C', title: 'Every link works', how: 'Correct the link or publish the page.' },
  broken: {
    fix: true,
    in: 'CE',
    title: 'No missing image or file',
    how: 'Upload the file again and choose it in the widget. For a style file, regenerate the Elementor files under Elementor, Tools.',
  },
  notices: {
    fix: true,
    in: 'C',
    title: 'No PHP message on a page',
    how: 'A plugin or the theme writes an error into the page. Update it or turn off WP_DEBUG_DISPLAY.',
  },
  starter: { fix: true, in: 'C', title: 'No WordPress starter content, no page twice', how: 'Move it to the Trash.' },
  hash: {
    in: 'C',
    title: 'Buttons and links lead somewhere',
    how: 'Link a real page. # is right only for phone, email, social media, privacy, terms and menu titles.',
  },
  foreign: {
    in: 'CR',
    title: 'No links to other websites',
    how: 'Is this link meant? A kit should not lead to another website.',
  },
  orphan: {
    in: 'C',
    title: 'Every page can be reached',
    how: 'No link leads to this page. Put it into the menu or link it.',
  },
  double: { in: 'C', title: 'No text stands twice on a page', how: 'Often a copied card that still has its old text.' },
  spelling: {
    in: 'C',
    title: 'No common spelling mistakes',
    how: 'This only finds frequent mistakes. For the rest, copy the texts for your AI app.',
  },
  british: {
    in: 'C',
    title: 'American English and dates',
    how: 'Right for a company in the USA. When the demo address is in another country, use the English of that country everywhere.',
  },
  contact: { in: 'C', title: 'Email and copyright line fit the brand', how: 'Often left over from another project.' },
  sample: {
    in: 'C',
    title: 'No "sample" labels on the page',
    how: 'Take the label away. The documentation says that the texts are demo texts.',
  },
}

// What no program can see on the website.
const auditByHand = {
  'Our rules': [
    ['design', 'Every section looks like the design on desktop and on phone.'],
    ['own', 'No section is the same as on another of our websites.'],
    ['photos', 'Every photo is clear, fits the niche and is not hidden by text or a dark overlay.'],
    ['hover', 'Buttons, links, cards and form fields have a hover and a focus style.'],
    ['plugin', 'Design check in the Raddito Flow plugin has no open points (names in the structure, saved units).'],
    ['form', 'The form shows its messages for empty, wrong and right input.'],
    ['parts', 'Accordion, tabs, slider and dropdown menus open and close.'],
  ],
  'Real devices': [
    ['phone', 'The website was opened on a real phone.'],
    ['browsers', 'The website was opened in Safari and Firefox.'],
    ['console', 'The browser console (F12) shows no red lines on the main pages.'],
  ],
  'Before the upload to ThemeForest': [
    ['people', 'Photos with people or property come from Envato Elements, and each photo has a link to its source.'],
    ['brands', 'No real brands and no real logos.'],
    ['name', 'The kit name starts with an own brand name. No other author uses it, and it is not our author name.'],
    ['different', 'The templates are different from each other, and the kit is not an old one with other colors.'],
    ['export', 'The ZIP was made with the Template Kit Export plugin of Envato.'],
    ['import', 'Exactly this ZIP was imported on a clean site with Hello Elementor, and every template was looked at.'],
    ['guide', 'The documentation names the plugins, the import steps and the # links.'],
    ['images', 'Preview image, thumbnail and screenshots have the size that the upload page asks for.'],
    ['demo', 'The demo is online without a login and stays online.'],
    ['rules', 'The Envato page about template kits was read again. The rules can change.'],
  ],
}
const auditTabs = {
  all: 'All',
  R: 'Our rules',
  E: 'Envato',
  tablet: 'Tablet',
  phone: 'Phone',
  C: 'Content',
  hand: 'By hand',
}
const auditSizes = { desktop: 'Desktop', tablet: 'Tablet', phone: 'Phone' }
// These run on every size, so each tab can say that they passed.
const auditFit = ['overflow', 'cut', 'overlap', 'hidden', 'distorted', 'edge', 'edges', 'space']
const auditSmall = {
  tablet: [...auditFit, 'menu', 'small', 'gap', 'parts', 'alone'],
  phone: [...auditFit, 'menu', 'bighead', 'small', 'gap', 'parts', 'tap', 'narrow', 'zoom'],
}

let audit = null
let auditTab = 'all'
let auditWindow = null

// A link as people write it: "example.com/kit" is enough. Local sites have no https.
function webAddress(text) {
  const t = text.trim()
  const start = /^[a-z]+:\/\//i.test(t) ? '' : /^(localhost|127\.|[\w-]+\.local\b)/i.test(t) ? 'http://' : 'https://'
  try {
    const u = new URL(start + t)
    return /^https?:$/.test(u.protocol) && /^localhost$|\./.test(u.hostname) ? u.href : ''
  } catch {
    return ''
  }
}

// ---- The bookmark ----
// Online it loads the newest checks each time. In a saved copy of this page the checks are inside the bookmark.
const auditOnline = location.protocol.startsWith('http')
$('auditMark').href = auditOnline
  ? 'javascript:' +
    encodeURIComponent(
      `(()=>{const s=document.createElement('script');s.src=${JSON.stringify(new URL('js/audit-run.js', location.href).href)}+'?run='+Date.now();s.onerror=()=>alert('The website did not let the check start.');document.head.append(s)})()`,
    )
  : 'javascript:' + encodeURIComponent(`(${radditoAudit})('')`)
$('auditMark').onclick = (e) => {
  e.preventDefault()
  notice(
    'Drag this button to your bookmarks bar with the mouse. Then click it there, on the website that you want to check.',
    true,
  )
}

$('auditOpen').onclick = () => {
  const url = webAddress($('auditUrl').value)
  if (!url) return notice('Write the link of the website, for example https://example.com/my-kit', true)
  notice()
  auditWindow = window.open(url, '_blank')
  if (!auditWindow) return notice('The browser blocked the new tab. Allow pop-ups for this page and click again.', true)
  $('auditState').textContent = 'The website is open in a new tab. Click Raddito Audit in the bookmarks bar there.'
}
$('auditUrl').onkeydown = (e) => {
  if (e.key === 'Enter') $('auditOpen').click()
}

// The website reports back to the tab that opened it.
window.addEventListener('message', (e) => {
  const from = e.source
  if (!from || (from !== auditWindow && from !== window.opener)) return
  const say = e.data?.raddito
  if (say === 'hello') from.postMessage({ raddito: 'ready' }, e.origin === 'null' ? '*' : e.origin)
  else if (say === 'progress') $('auditState').textContent = String(e.data.note || '').slice(0, 200)
  else if (say === 'report') {
    const report = readAudit(e.data.report)
    if (!report) return notice('The report could not be read. Reload the website and check it again.', true)
    audit = report
    auditTab = 'all'
    try {
      localStorage.setItem(auditKey, JSON.stringify(audit))
    } catch {}
    $('auditState').textContent = ''
    $('auditUrl').value = audit.url
    showPage('audit')
    showAudit()
  }
})
if (window.opener && location.hash === '#audit') window.opener.postMessage({ raddito: 'ready' }, '*')

// A report comes from a website, so only texts, numbers and web links are taken from it.
function readAudit(r) {
  if (!r || r.v !== 1 || !webAddress(String(r.url)) || !Array.isArray(r.pages) || typeof r.hits !== 'object')
    return null
  const text = (v, max = 200) => (v == null ? '' : String(v).slice(0, max))
  const link = (v) => (v && /^https?:/i.test(v) ? webAddress(text(v, 2000)) : '')
  const hits = {}
  for (const id of Object.keys(auditChecks)) {
    const h = r.hits[id]
    if (!h || !Array.isArray(h.places) || !h.places.length) continue
    hits[id] = {
      n: Number(h.n) || h.places.length,
      places: h.places.slice(0, 100).map((p) => ({
        page: Number.isInteger(p.page) ? p.page : -1,
        size: auditSizes[p.size] ? p.size : '',
        w: Number(p.w) || 0,
        part: text(p.part, 20),
        kind: text(p.kind, 40),
        id: /^[0-9a-f]{5,8}$/.test(p.id) ? p.id : '',
        text: text(p.text),
        note: text(p.note),
        url: link(p.url),
      })),
    }
  }
  return {
    v: 1,
    url: webAddress(String(r.url)),
    name: text(r.name, 100),
    time: Number(r.time) || Date.now(),
    wordpress: !!r.wordpress,
    signedIn: !!r.signedIn,
    more: Number(r.more) || 0,
    pages: r.pages.slice(0, 60).map((p) => ({ url: link(p?.url), title: text(p?.title, 100) })),
    ran: Array.isArray(r.ran) ? r.ran.filter((id) => auditChecks[id]) : [],
    texts: Array.isArray(r.texts) ? r.texts.slice(0, 60).map((t) => text(t, 9000)) : [],
    hits,
  }
}

// ---- The report ----
// The checks of one tab: what was found, and what is fine.
function auditList(tab) {
  const found = []
  const passed = []
  for (const [id, check] of Object.entries(auditChecks)) {
    const small = tab === 'tablet' || tab === 'phone'
    const belongs = tab === 'all' || (small ? auditSmall[tab].includes(id) : (check.in || 'R').includes(tab))
    if (!belongs || !audit.ran.includes(id)) continue
    const places = (audit.hits[id]?.places || []).filter((p) =>
      tab === 'all' ? true : small ? p.size === tab : !['tablet', 'phone'].includes(p.size),
    )
    if (places.length) found.push({ id, check, places })
    else passed.push({ id, check })
  }
  // Wrong things first, then the ones to look at.
  found.sort((a, b) => !!b.check.fix - !!a.check.fix)
  return { found, passed }
}
const auditPage = (p) => audit.pages[p.page]
const auditWhere = (p) =>
  [
    p.part === 'Header' || p.part === 'Footer' ? p.part : auditPage(p)?.title,
    p.part === 'Form' ? 'Form' : '',
    p.size && p.size !== 'desktop' ? auditSizes[p.size] + ' ' + p.w + ' px' : p.w > 0 ? p.w + ' px' : '',
  ]
    .filter(Boolean)
    .join(' · ')

// Opens the page at this place. Tablet and phone open in a window of that size.
function auditGoTo(p) {
  const page = auditPage(p)
  if (!page?.url) return
  const words = p.text.split(' / ')[0].replace(/…$/, '').trim().split(' ').slice(0, 7).join(' ')
  const mark = words ? '#:~:text=' + encodeURIComponent(words).replace(/-/g, '%2D') : ''
  const small = p.size === 'tablet' || p.size === 'phone'
  window.open(
    page.url.split('#')[0] + mark,
    '_blank',
    small ? 'noopener,popup,width=' + p.w + ',height=' + (p.size === 'phone' ? 844 : 1000) : 'noopener',
  )
}
function auditPlace(p) {
  const li = node('li', '')
  const head = node('div', 'auditWhere')
  if (auditPage(p)?.url) {
    const go = button('text', '', auditWhere(p), () => auditGoTo(p))
    go.title = 'Open this place on the website'
    head.append(go)
  } else if (auditWhere(p)) head.append(node('b', '', auditWhere(p)))
  if (p.id) head.append(node('code', '', (p.kind ? p.kind + ' ' : '') + p.id))
  if (head.childNodes.length) li.append(head)
  if (p.text) li.append(node('span', 'auditText', '“' + p.text + '”'))
  if (p.note) li.append(node('span', '', p.note))
  if (p.url) {
    const a = node(
      'a',
      '',
      p.url.replace(/^https?:\/\/[^/]+/, (host) => (audit.url.startsWith(host) ? '' : host)) || '/',
    )
    a.href = p.url
    a.target = '_blank'
    a.rel = 'noopener noreferrer'
    li.append(a)
  }
  return li
}
function auditCard({ check, places }, total) {
  const card = node('details', 'auditItem')
  const head = node('summary', '')
  const mark = node('span', 'auditLevel ' + (check.fix ? 'fix' : 'look'), check.fix ? 'Fix' : 'Look')
  head.append(mark, node('b', '', check.title), node('span', 'auditCount', String(total)))
  const list = node('ul', '')
  const body = node('div', 'auditBody')
  body.append(node('p', '', check.how), list)
  // The places are drawn when they are needed, because a report can hold a few thousand.
  card.ontoggle = () => {
    if (!card.open || list.childNodes.length) return
    list.append(...places.slice(0, 8).map(auditPlace))
    if (places.length > 8) {
      const more = button('text', '', 'Show ' + (places.length - 8) + ' more', () => {
        more.remove()
        list.append(...places.slice(8).map(auditPlace))
      })
      body.append(more)
    }
    if (total > places.length)
      body.append(
        node('p', 'hint', total - places.length + ' more places are not listed. Fix these first, then check again.'),
      )
  }
  card.append(head, body)
  return card
}

function auditHand() {
  const key = audit.url
  let all = {}
  try {
    all = JSON.parse(localStorage.getItem(auditHandKey)) || {}
  } catch {}
  const done = new Set(Array.isArray(all[key]) ? all[key] : [])
  const out = [
    node(
      'p',
      'auditLead',
      'No program can see these points. Tick what you looked at yourself. The ticks stay in this browser.',
    ),
  ]
  for (const [title, items] of Object.entries(auditByHand)) {
    out.push(node('h3', '', title))
    for (const [id, text] of items) {
      const label = node('label', 'option')
      const box = node('input', '')
      box.type = 'checkbox'
      box.checked = done.has(id)
      box.onchange = () => {
        if (box.checked) done.add(id)
        else done.delete(id)
        all[key] = [...done]
        try {
          localStorage.setItem(auditHandKey, JSON.stringify(all))
        } catch {}
      }
      label.append(box, node('span', '', text))
      out.push(label)
    }
  }
  return out
}

function auditTotal(id, tab) {
  // Without a tab the number is the real one, also when not every place came along.
  return tab === 'all' ? audit.hits[id].n : auditList(tab).found.find((f) => f.id === id).places.length
}
function showAudit() {
  const has = !!audit
  $('auditReport').hidden = $('auditResult').hidden = !has
  $('auditAbout').hidden = has
  $('auditHow').open = !has
  if (!has) return
  const { found, passed } = auditList('all')
  const fix = found.filter((f) => f.check.fix).length
  $('auditName').textContent = audit.name || audit.url
  $('auditMeta').textContent =
    audit.pages.length +
    (audit.pages.length === 1 ? ' page' : ' pages') +
    ' · ' +
    new Date(audit.time).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })
  $('auditFix').textContent = fix
  $('auditLook').textContent = found.length - fix
  $('auditPassed').textContent = passed.length
  const notes = []
  if (audit.signedIn)
    notes.push(
      'You were signed in on the website. Check it once more in a private window, so that you see what a visitor sees.',
    )
  if (audit.more) notes.push(audit.more + ' more pages were not checked.')
  if (!audit.wordpress)
    notes.push('This is not a WordPress website, so the checks for theme, plugins and Elementor say little here.')
  $('auditNotes').textContent = notes.join(' ')
  $('auditNotes').hidden = !notes.length

  $('auditTabs').replaceChildren(
    ...Object.entries(auditTabs).map(([id, label]) => {
      const n = id === 'hand' ? '' : auditList(id).found.length
      const tab = button('', '', label, () => {
        auditTab = id
        showAudit()
      })
      if (n !== '') tab.append(node('small', '', String(n)))
      tab.classList.toggle('active', id === auditTab)
      tab.setAttribute('aria-pressed', id === auditTab)
      return tab
    }),
  )
  const box = $('auditItems')
  if (auditTab === 'hand') return box.replaceChildren(...auditHand())
  const now = auditList(auditTab)
  const parts = []
  if (auditTab === 'tablet' || auditTab === 'phone') {
    const size = auditTab === 'phone' ? [390, 844] : [820, 1000]
    const row = node('div', 'auditView')
    row.append(
      node(
        'span',
        '',
        'Checked at ' +
          (auditTab === 'phone' ? '390, 360 and 320' : '820 and 768') +
          ' px. Look at the pages yourself too:',
      ),
    )
    const pick = node('select', '')
    pick.setAttribute('aria-label', 'Page')
    pick.append(...audit.pages.map((p, n) => new Option(p.title, n)))
    const wrap = node('div', 'select')
    wrap.append(pick, icon('chevron-down'))
    const open = button('btn', 'app-window', 'Open at ' + size[0] + ' px', () => {
      const url = audit.pages[pick.value]?.url
      if (url) window.open(url, '_blank', 'noopener,popup,width=' + size[0] + ',height=' + size[1])
    })
    row.append(wrap, open)
    parts.push(row)
  }
  if (now.found.length) parts.push(...now.found.map((f) => auditCard(f, auditTotal(f.id, auditTab))))
  else parts.push(node('p', 'auditLead', 'Nothing found here. Look at the "By hand" list too.'))
  if (now.passed.length) {
    const good = node('details', 'auditItem')
    const head = node('summary', '')
    head.append(
      node('span', 'auditLevel good', 'Fine'),
      node('b', '', 'Passed checks'),
      node('span', 'auditCount', String(now.passed.length)),
    )
    const list = node('ul', 'auditGood')
    list.append(...now.passed.map((p) => node('li', '', p.check.title)))
    const body = node('div', 'auditBody')
    body.append(list)
    good.append(head, body)
    parts.push(good)
  }
  box.replaceChildren(...parts)
}

// ---- The report as text, for an AI app or for the team ----
function auditText() {
  const { found, passed } = auditList('all')
  const L = [
    'Website audit of ' + audit.url,
    new Date(audit.time).toLocaleString() + ', ' + audit.pages.length + ' pages',
    '',
  ]
  for (const [title, list] of [
    ['TO FIX', found.filter((f) => f.check.fix)],
    ['TO LOOK AT', found.filter((f) => !f.check.fix)],
  ]) {
    L.push(title + ' (' + list.length + ')', '')
    list.forEach((f, i) => {
      L.push(i + 1 + '. ' + f.check.title + ' (' + audit.hits[f.id].n + ')', '   ' + f.check.how)
      for (const p of f.places) {
        const bits = [
          auditWhere(p),
          p.text && '"' + p.text + '"',
          p.note,
          p.id && '[' + (p.kind ? p.kind + ' ' : '') + p.id + ']',
          p.url,
        ]
        L.push('   - ' + bits.filter(Boolean).join(' | '))
      }
      L.push('')
    })
  }
  L.push('PASSED (' + passed.length + ')', passed.map((p) => p.check.title).join(', '), '')
  L.push(
    'NOT CHECKED BY THE PROGRAM',
    ...Object.values(auditByHand).flatMap((items) => items.map(([, text]) => '- ' + text)),
  )
  return L.join('\n')
}
const auditPrompt = () =>
  `Correct the points of this website audit on my website ${audit.url}. Work through the Raddito Flow connection of this website.

- "To fix" is wrong. "To look at" can be meant that way: compare it with the design, and ask me when you are not sure.
- The code in square brackets is the ID of the Elementor element. Read the element before you change it.
- Change only what is on the list. Correct a header, a footer or a global style once, not on every page.
- Then look at the changed places on desktop, tablet and phone, and tell me what is fixed, what is still open and why.

${auditText()}`
const auditProof = () =>
  `Proofread the texts of my website ${audit.url}. It is a demo website, the company is invented.

Look for: spelling and grammar, sentences that sound like a machine or like filler, texts that do not fit the topic of the website, a wrong company name, different spellings of the same word, different numbers, prices, addresses or opening hours for the same thing, British and American English mixed.
Give me a table: page, text now, better text, reason. Do not change anything on the website before I say yes.

${audit.pages.map((p, n) => '## ' + p.title + '\n' + (audit.texts[n] || '(no text)')).join('\n\n')}`

function auditCopy(id, text) {
  const n = $(id)
  const label = n.lastChild.textContent
  n.onclick = async () => {
    try {
      await navigator.clipboard.writeText(text())
      n.lastChild.textContent = 'Copied'
      setTimeout(() => (n.lastChild.textContent = label), 1600)
    } catch {
      download(new Blob([text()], { type: 'text/plain' }), 'website-audit.txt')
      notice('Copying is blocked here, so the text was saved as a file.')
    }
  }
}
auditCopy('auditForAi', auditPrompt)
auditCopy('auditProof', auditProof)
$('auditSave').onclick = () => {
  const name = (fileSafe(audit.name) || 'Website').replace(/ /g, '-') + '-audit.txt'
  download(new Blob(['\ufeff' + auditText().replace(/\n/g, '\r\n')], { type: 'text/plain' }), name)
  notice('Download requested · ' + name)
}

try {
  audit = readAudit(JSON.parse(localStorage.getItem(auditKey)))
  if (audit) $('auditUrl').value = audit.url
} catch {}
showAudit()
