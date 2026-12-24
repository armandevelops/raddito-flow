// Small helpers shared by the whole page.
const $ = (id) => document.getElementById(id),
  all = (s) => Array.from(document.querySelectorAll(s))
const icon = (name) => {
  const el = document.createElement('i')
  el.innerHTML = icons[name] || ''
  return el
}
all('[data-i]').forEach((i) => i.replaceWith(icon(i.dataset.i)))
const node = (tag, cls, text) => {
  const n = document.createElement(tag)
  n.className = cls
  if (text != null) n.textContent = text
  return n
}
const button = (cls, name, text, handler) => {
  const n = node('button', cls)
  if (name) n.append(icon(name))
  if (cls === 'icon') {
    n.title = text
    n.setAttribute('aria-label', text)
  } else n.append(text)
  n.onclick = handler
  return n
}
const human = (n) =>
  n < 1024 ? n + ' B' : n < 1048576 ? (n / 1024).toFixed(1) + ' KiB' : (n / 1048576).toFixed(2) + ' MiB'
let busy = false,
  stopped = false,
  format = 'original',
  files = []

function notice(text = '', warn = false) {
  $('notice').hidden = !text
  $('noticeText').textContent = text
  $('notice').classList.toggle('warn', warn)
  if (text) window.scrollTo(0, 0)
}
$('dismiss').onclick = () => notice()
function openInfo() {
  $('options').showModal()
  $('options').scrollTop = 0
}
$('settings').onclick = () => openInfo()
$('close').onclick = () => $('options').close()
function ask(title, text, action) {
  $('question').textContent = title
  $('detail').textContent = text
  $('yes').textContent = action
  const d = $('confirm')
  d.returnValue = ''
  d.showModal()
  $('no').focus()
  return new Promise((resolve) => {
    d.onclose = () => resolve(d.returnValue === 'yes')
    $('no').onclick = () => d.close('no')
    $('yes').onclick = () => d.close('yes')
  })
}
function progress(label, value, canStop = false) {
  $('progressLabel').textContent = label
  $('stop').hidden = !canStop
  if (value == null) $('meter').removeAttribute('value')
  else $('meter').value = value
  $('progress').hidden = false
}
$('stop').onclick = () => {
  stopped = true
  $('stop').textContent = 'Stopping…'
  $('stop').disabled = true
}
async function task(fn) {
  if (busy) return
  busy = true
  stopped = false
  notice()
  $('stop').textContent = 'Stop after active files'
  $('stop').disabled = false
  all('main>section,header').forEach((n) => (n.inert = true))
  refresh()
  try {
    await fn()
  } catch (err) {
    notice(err?.message || String(err), true)
  } finally {
    busy = false
    $('progress').hidden = true
    all('main>section,header').forEach((n) => (n.inert = false))
    refresh()
    scheduleThumbs()
  }
}
