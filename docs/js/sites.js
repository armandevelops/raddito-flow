// sites.html: asks every website in the list whether the Raddito Flow plugin is on.
// WordPress shows the names of its active interfaces to everybody at /wp-json/. The plugin has the same name there since version 1.2.1.
const $ = (id) => document.getElementById(id)
const sitesKey = 'raddito.sites.v1'
const sitesPlugin = 'raddito-flow/v1'
const node = (tag, cls, text) => {
  const n = document.createElement(tag)
  n.className = cls
  if (text != null) n.textContent = text
  return n
}
const icon = (name) => {
  const n = document.createElement('i')
  n.innerHTML = icons[name] || ''
  return n
}
document.querySelectorAll('[data-i]').forEach((n) => n.replaceWith(icon(n.dataset.i)))

// on: active. off: WordPress answers without the plugin. shut: a website is there but does not tell. gone: no answer.
const siteStates = {
  on: { group: 'on', name: 'চালু' },
  shut: {
    group: 'ask',
    name: 'দেখা যায়নি',
    why: 'Site খোলে, কিন্তু তথ্য দেখতে দেয়নি। Link-টা site-এর প্রথম page-এর কিনা দেখুন।',
  },
  gone: { group: 'ask', name: 'দেখা যায়নি', why: 'Site খোলেনি। Link-টা ঠিক আছে কিনা দেখুন।' },
  off: { group: 'off', name: 'চালু না' },
  wait: { group: '', name: 'দেখছি…' },
}
let sites = []
let siteTab = 'all'
let siteRun = 0

// The address of the website itself, also from a link into wp-admin.
function siteAddress(text) {
  const t = text.replace(/^[<("']+|[>)"',;.]+$/g, '')
  if (!/^https?:\/\//i.test(t)) {
    if (t.includes('@') || !/^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?(\/\S*)?$/i.test(t)) return ''
    if (/^[^/]+\.(png|jpe?g|webp|svg|gif|zip|json|html?|pdf|php|docx?|xlsx?)$/i.test(t)) return ''
  }
  try {
    const u = new URL(/^https?:/i.test(t) ? t.replace(/^http:/i, 'https:') : 'https://' + t)
    if (!u.hostname.includes('.')) return ''
    const path = u.pathname.replace(
      /\/(wp-admin|wp-login\.php|wp-json|wp-content|wp-includes|index\.php)(\/.*)?$/i,
      '/',
    )
    return u.origin + path.replace(/\/*$/, '/')
  } catch {
    return ''
  }
}
const siteAddresses = (text) => [
  ...new Set(
    text
      .split(/[\s|]+/)
      .map(siteAddress)
      .filter(Boolean),
  ),
]

async function siteGet(address, options, read) {
  const stop = new AbortController()
  const clock = setTimeout(() => stop.abort(), 20000)
  try {
    const answer = await fetch(address, { credentials: 'omit', cache: 'no-store', signal: stop.signal, ...options })
    return read ? await read(answer) : true
  } catch {
    return null
  } finally {
    clearTimeout(clock)
  }
}
async function siteAsk(url) {
  // Only three fields, and a new address every time, so no cache on the website gives an old answer.
  const fields = '_fields=name,namespaces&fresh=' + Date.now()
  for (const address of [url + 'wp-json/?' + fields, url + '?rest_route=/&' + fields]) {
    const about = await siteGet(address, {}, (answer) => answer.json())
    if (Array.isArray(about?.namespaces)) {
      const name = new DOMParser().parseFromString(String(about.name || ''), 'text/html').body.textContent
      return { state: about.namespaces.includes(sitesPlugin) ? 'on' : 'off', name: name.trim().slice(0, 120) }
    }
  }
  // no-cors tells only whether something answers at all.
  return { state: (await siteGet(url, { mode: 'no-cors' })) ? 'shut' : 'gone' }
}

const siteSave = () => {
  try {
    localStorage.setItem(sitesKey, JSON.stringify(sites.map(({ url, name }) => ({ url, name }))))
  } catch {}
}
async function siteCheck(list) {
  const run = ++siteRun
  const queue = [...list]
  let done = 0
  queue.forEach((s) => (s.state = 'wait'))
  $('siteAgain').disabled = true
  $('siteAgain').classList.add('turning')
  siteShow()
  const worker = async () => {
    for (let s; (s = queue.shift());) {
      const found = await siteAsk(s.url)
      if (run !== siteRun) return
      s.state = found.state
      if (found.name) s.name = found.name
      $('siteState').textContent = `${++done} / ${list.length} দেখা হয়েছে`
      siteShow()
    }
  }
  await Promise.all(Array.from({ length: 6 }, worker))
  if (run !== siteRun) return
  const order = Object.keys(siteStates)
  sites.sort((a, b) => order.indexOf(a.state) - order.indexOf(b.state) || a.url.localeCompare(b.url))
  siteShow()
  $('siteAgain').disabled = false
  $('siteAgain').classList.remove('turning')
  $('siteState').textContent =
    'শেষ check: ' + new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })
  siteSave()
}

// Every site keeps its row, so a button does not move away while the check goes on.
function siteRow(s) {
  if (!s.row) {
    const row = node('li', '')
    const text = node('div', 'siteName')
    const link = node('a', '', s.url.replace(/^https:\/\/|\/$/g, ''))
    const plugins = node('a', 'btn', 'Plugins page')
    for (const [a, href] of [
      [link, s.url],
      [plugins, s.url + 'wp-admin/plugins.php'],
    ])
      Object.assign(a, { href, target: '_blank', rel: 'noopener noreferrer' })
    s.pill = node('span', '')
    s.title = node('b', '')
    s.why = node('small', '')
    text.append(s.title, link, s.why)
    const remove = node('button', 'icon')
    remove.title = 'List থেকে বাদ দিন'
    remove.setAttribute('aria-label', 'List থেকে বাদ দিন: ' + link.textContent)
    remove.append(icon('x'))
    remove.onclick = () => {
      sites = sites.filter((x) => x !== s)
      siteSave()
      siteShow()
      $('siteSay').textContent = link.textContent + ' list থেকে বাদ গেছে। Site-এ কিছু বদলায়নি।'
    }
    row.append(s.pill, text, plugins, remove)
    s.row = row
  }
  const state = siteStates[s.state]
  s.pill.className = 'sitePill ' + state.group
  s.pill.textContent = state.name
  s.title.textContent = s.name
  s.title.hidden = !s.name
  s.why.textContent = state.why || ''
  s.why.hidden = !state.why
  return s.row
}
function siteShow() {
  $('siteReport').hidden = $('siteCopy').hidden = !sites.length
  if (!sites.length) return
  const group = (s) => siteStates[s.state].group
  const count = (g) => sites.filter((s) => group(s) === g).length
  $('siteVerdict').textContent = `${sites.length}টা site-এর মধ্যে ${count('on')}টায় plugin চালু`
  $('siteTabs').replaceChildren(
    ...[
      ['all', 'সব', sites.length],
      ['on', 'চালু', count('on')],
      ['off', 'চালু না', count('off')],
      ['ask', 'দেখা যায়নি', count('ask')],
    ].map(([id, text, n]) => {
      const b = node('button', id === siteTab ? 'active' : '', `${text} ${n}`)
      b.setAttribute('aria-pressed', id === siteTab)
      b.dataset.tab = id
      b.onclick = () => {
        siteTab = id
        siteShow()
        $('siteTabs').querySelector('.active').focus()
      }
      return b
    }),
  )
  const shown = sites.filter((s) => siteTab === 'all' || group(s) === siteTab)
  const rows = shown.length ? shown.map(siteRow) : [node('li', 'hint', 'এখানে কোনো site নেই।')]
  const now = $('siteList').children
  if (rows.length !== now.length || rows.some((row, n) => row !== now[n])) $('siteList').replaceChildren(...rows)
}

$('siteAdd').onsubmit = (e) => {
  e.preventDefault()
  const found = siteAddresses($('siteText').value)
  const fresh = found
    .filter((url) => !sites.some((s) => s.url === url))
    .map((url) => ({ url, name: '', state: 'wait' }))
  if (!found.length)
    return ($('siteSay').textContent = 'এখানে কোনো site-এর link পাইনি। যেমন: https://example.com/my-kit')
  $('siteText').value = ''
  const old = found.length - fresh.length
  $('siteSay').textContent = `${fresh.length}টা site যোগ হয়েছে।` + (old ? ` ${old}টা আগেই list-এ ছিল।` : '')
  if (!fresh.length) return
  sites.push(...fresh)
  siteTab = 'all'
  siteSave()
  // A check that is still running starts again with the ones it had not finished.
  siteCheck(sites.filter((s) => s.state === 'wait'))
}
$('siteAgain').onclick = () => siteCheck(sites)
$('siteCopy').onclick = async () => {
  const text = sites.map((s) => s.url).join('\n')
  const label = $('siteCopy').querySelector('span')
  try {
    await navigator.clipboard.writeText(text)
    label.textContent = 'Copy হয়েছে'
    setTimeout(() => (label.textContent = 'পুরো list copy করুন'), 1600)
  } catch {
    $('siteText').value = text
    $('siteText').select()
  }
}

try {
  sites = JSON.parse(localStorage.getItem(sitesKey))
    .map((s) => ({ url: siteAddress(String(s.url)), name: String(s.name || '').slice(0, 120), state: 'wait' }))
    .filter((s) => s.url)
} catch {
  sites = []
}
if (sites.length) siteCheck(sites)
