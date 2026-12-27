// The compressor screen: settings, the file list and saving.
const settingsKey = 'raddito.compressor.settings.v1'
const presets = {
  plain: { format: 'original', quality: 'high', maxWidth: 0 },
  hero: { format: 'webp', quality: 'high', maxWidth: 1920 },
  card: { format: 'webp', quality: 'balanced', maxWidth: 800 },
  logo: { format: 'png', quality: 'full', maxWidth: 600 },
}

// The settings on screen, in the form the encoder needs.
function recipe() {
  const custom = $('width').value === 'custom'
  const typed = Math.round(Number($('customWidth').value))
  const maxWidth = custom ? (typed >= 1 && typed <= 32767 ? typed : 0) : Number($('width').value)
  return { format, quality: $('quality').value, maxWidth, base: cleanName($('baseName').value) }
}

function applySettings(s) {
  if (['original', 'png', 'webp', 'jpg'].includes(s.format)) format = s.format
  if (QUALITY[s.quality]) $('quality').value = s.quality
  if (Number.isInteger(s.maxWidth) && s.maxWidth >= 0 && s.maxWidth <= 32767) {
    const listed = [...$('width').options].some((o) => o.value === String(s.maxWidth))
    $('width').value = listed ? String(s.maxWidth) : 'custom'
    $('customWidth').value = listed ? '' : s.maxWidth
  }
  if (typeof s.alt === 'boolean') $('altOn').checked = s.alt
}

function rememberSettings() {
  const { format, quality, maxWidth } = recipe()
  try {
    localStorage.setItem(settingsKey, JSON.stringify({ format, quality, maxWidth, alt: $('altOn').checked }))
  } catch {}
}

function showSettings() {
  const r = recipe()
  const png = r.quality === 'full' ? 'Full-color PNG.' : 'PNG uses up to ' + PNG_COLORS[r.quality] + ' colors.'
  const q = QUALITY[r.quality]
  $('tip').textContent = {
    png: png + ' Transparency supported.',
    webp: 'WebP quality ' + q + '%. Transparency supported.',
    jpg: 'JPG quality ' + q + '%. Transparency becomes white.',
    original: 'Keeps the input format. ' + png + ' JPG and WebP quality ' + q + '%.',
  }[r.format]
  $('customWidth').hidden = $('width').value !== 'custom'
  $('widthTip').textContent = r.maxWidth
    ? 'Wider images shrink to ' + r.maxWidth + ' px. Smaller images stay as they are.'
    : $('width').value === 'custom'
      ? 'Type a width in pixels.'
      : 'Images keep their full size.'
  all('[data-f]').forEach((n) => {
    n.classList.toggle('active', n.dataset.f === format)
    n.setAttribute('aria-pressed', n.dataset.f === format)
  })
  all('[data-preset]').forEach((n) => {
    const p = presets[n.dataset.preset]
    const on = p.format === r.format && p.quality === r.quality && p.maxWidth === r.maxWidth
    n.classList.toggle('active', on)
    n.setAttribute('aria-pressed', on)
  })
}

// Format, quality or width changed, so earlier results no longer fit.
function settingsChanged() {
  showSettings()
  rememberSettings()
  notice()
  for (const rec of records.values()) {
    rec.output = null
    rec.recipe = ''
    rec.failure = null
    Object.assign(rec.entry, { OutSize: 0, OutWidth: 0, OutHeight: 0, Kept: false })
  }
  render()
}

all('[data-f]').forEach((n) => {
  n.onclick = () => {
    if (format === n.dataset.f) return
    format = n.dataset.f
    settingsChanged()
  }
})
all('[data-preset]').forEach((n) => {
  n.onclick = () => {
    applySettings(presets[n.dataset.preset])
    settingsChanged()
  }
})
$('quality').onchange = settingsChanged
$('width').onchange = () => {
  settingsChanged()
  if ($('width').value === 'custom') $('customWidth').focus()
}
$('customWidth').onchange = settingsChanged

// A new name does not need a new compression, only new labels.
function showNames() {
  const r = recipe()
  for (const f of files) {
    const el = $('file' + f.ID)?.querySelector('.fileName')
    if (el) el.textContent = basename(nameFor(f.ID, r))
  }
  const first = files[0]
  $('nameTip').textContent = !r.base
    ? 'Leave empty to keep the original names.'
    : 'Files become ' + (first ? basename(nameFor(first.ID, r)) : r.base + '-01') + ' and so on, in list order.'
}
$('baseName').oninput = showNames
$('baseName').onchange = () => {
  $('baseName').value = recipe().base
  showNames()
}
$('altOn').onchange = () => {
  rememberSettings()
  render()
}

function refresh() {
  $('save').disabled = busy || !files.length
}

function stats() {
  let orig = 0
  let prev = 0
  let out = 0
  let n = 0
  for (const f of files) {
    orig += f.Size
    if (f.OutSize) {
      prev += f.Size
      out += f.OutSize
      n++
    }
  }
  $('count').textContent = files.length + (files.length === 1 ? ' image' : ' images')
  $('before').textContent = human(orig)
  $('after').textContent = n === files.length ? human(out) : n ? n + ' of ' + files.length : '—'
  $('deltaLabel').textContent = out > prev ? 'Larger by' : 'Saved'
  $('delta').textContent = prev ? Math.abs(100 - (100 * out) / prev).toFixed(1) + '%' : '—'
  $('delta').style.color = out > prev ? '#99540e' : ''
}

function tag(parent, ico, label, cls) {
  const el = node('div', 'stateMark ' + cls)
  el.append(icon(ico), node('bdi', '', label))
  parent.append(el)
}

function altField(rec) {
  const wrap = node('div', 'altField')
  const input = node('input', '')
  input.type = 'text'
  input.maxLength = 250
  input.placeholder = 'Alt text: what does this image show?'
  input.setAttribute('aria-label', 'Alt text for ' + basename(rec.path))
  input.value = rec.alt
  const copy = button('icon', 'copy', 'Copy alt text', async () => {
    try {
      await navigator.clipboard.writeText(rec.alt.trim())
      copy.title = 'Copied'
      copy.classList.add('copied')
      setTimeout(() => {
        copy.title = 'Copy alt text'
        copy.classList.remove('copied')
      }, 1600)
    } catch {
      input.select()
      notice('Alt text selected. Press Ctrl+C to copy it.')
    }
  })
  copy.disabled = !rec.alt.trim()
  input.oninput = () => {
    rec.alt = input.value
    copy.disabled = !rec.alt.trim()
  }
  // Enter moves to the next image, so a whole batch can be typed without the mouse.
  input.onkeydown = (e) => {
    if (e.key !== 'Enter' || e.isComposing) return
    const fields = all('.altField input')
    fields[fields.indexOf(input) + 1]?.focus()
  }
  wrap.append(input, copy)
  return wrap
}

function row(f) {
  const rec = records.get(f.ID)
  const el = node('div', 'file')
  el.id = 'file' + f.ID
  const info = node('div', 'meta')
  const name = button('fileName', '', basename(nameFor(f.ID, recipe())), () => openViewer(f.ID))
  name.title = 'Preview ' + f.Name
  name.setAttribute('aria-haspopup', 'dialog')
  const resized = f.OutSize && f.OutWidth !== f.Width ? ' → ' + f.OutWidth + ' × ' + f.OutHeight : ''
  const details = f.Width + ' × ' + f.Height + resized + ' · ' + human(f.Size)
  info.append(name, node('span', '', details + (f.Kept ? ' · Kept smaller original' : '')))
  if (rec.activity) tag(info, 'loader-circle', rec.activity, 'waiting')
  else if (rec.failure) tag(info, 'circle-alert', rec.failure, 'error')
  if ($('altOn').checked) info.append(altField(rec))
  const size = node('div', 'size', f.OutSize ? human(f.OutSize) : '')
  if (f.OutSize) {
    const p = Math.round(100 * (f.OutSize / f.Size - 1))
    size.append(node('small', '', (p > 0 ? '+' : '') + p + '%'))
  }
  el.append(makeThumb(f), info, size)
  if (f.OutSize) {
    const saveOne = async () => {
      const r = recipe()
      await compress(f.ID, r)
      updateRow(f)
      notice('Download requested · ' + (await saveFiles([f.ID], r, true, false)))
    }
    el.append(button('icon', 'download', 'Save this image', () => task(saveOne)))
  }
  const remove = () => {
    records.delete(f.ID)
    notice()
    accept(queue())
  }
  el.append(button('icon', 'x', 'Remove from list', remove))
  return el
}

function render() {
  $('queue').hidden = !files.length
  $('compressor').classList.toggle('loaded', !!files.length)
  $('browse').querySelector('span').textContent = files.length ? 'Add files' : 'Choose files'
  thumbObserver?.disconnect()
  pendingThumbs.clear()
  $('list').replaceChildren(...files.map(row))
  showNames()
  stats()
  refresh()
  scheduleThumbs()
}

function updateRow(f) {
  const old = $('file' + f.ID)
  if (old) {
    thumbObserver?.unobserve(old.querySelector('.thumb'))
    old.replaceWith(row(f))
  }
  stats()
}

function accept(q) {
  files = q.Files
  render()
  if (q.Warnings.length) notice(q.Warnings.join('\n'), true)
}

$('clear').onclick = () => {
  records.clear()
  notice()
  accept(queue())
}

async function compressAndSave() {
  const jobs = [...files]
  const r = recipe()
  const done = new Set()
  const active = new Map()
  let next = 0
  let finished = 0
  function show() {
    const first = active.values().next().value
    const names = first ? 'Compressing ' + first + (active.size > 1 ? '  +  ' + (active.size - 1) : '') : 'Finishing…'
    progress(
      finished + ' / ' + jobs.length + ' complete · ' + names,
      Math.round((100 * finished) / jobs.length),
      jobs.length > 1,
    )
  }
  async function lane() {
    while (!stopped && next < jobs.length) {
      const f = jobs[next++]
      const rec = records.get(f.ID)
      rec.failure = null
      rec.activity = 'Compressing'
      active.set(f.ID, basename(f.Name))
      updateRow(f)
      show()
      try {
        await compress(f.ID, r)
        done.add(f.ID)
      } catch (err) {
        rec.failure = String(err?.message || 'Unable to process image.')
      }
      rec.activity = ''
      active.delete(f.ID)
      finished++
      updateRow(f)
      show()
    }
  }
  await Promise.all(Array.from({ length: Math.min(jobs.length, lanes) }, lane))
  $('progress').hidden = true
  const ids = jobs.filter((f) => done.has(f.ID)).map((f) => f.ID)
  if (stopped) return notice('Stopped. Completed files are available individually.', true)
  if (!ids.length) return notice('No images were processed. Check the file list.', true)
  if (ids.length !== jobs.length) {
    const text = ids.length + ' ready. ' + (jobs.length - ids.length) + ' failed.'
    if (!(await ask('Download successful images?', text, 'Download'))) return
  }
  notice('Download requested · ' + (await saveFiles(ids, r, false, $('altOn').checked)))
}
$('save').onclick = () => files.length && task(compressAndSave)

// Files arrive from the picker, by drag and drop, or by paste.
function intake(list) {
  if (busy || !list.length || document.querySelector('dialog[open]')) return
  // On the Kit package screen a dropped ZIP is a kit, not a batch of images.
  if (!$('kit').hidden) return kitIntake(list)
  showPage('compressor')
  task(async () => accept(await addInputs(list)))
}
$('picker').onchange = (e) => {
  const list = [...e.target.files]
  e.target.value = ''
  intake(list)
}
$('browse').onclick = () => $('picker').click()
$('drop').onclick = (e) => {
  if (!e.target.closest('button') && !busy) $('picker').click()
}
for (const event of ['dragenter', 'dragover']) {
  window.addEventListener(event, (e) => {
    e.preventDefault()
    if (!busy) dropTarget().classList.add('dropping')
  })
}
const dropTarget = () => ($('kit').hidden ? $('drop') : $('kitDrop'))
window.addEventListener('dragleave', (e) => {
  if (!e.relatedTarget) dropTarget().classList.remove('dropping')
})
window.addEventListener('drop', (e) => {
  e.preventDefault()
  dropTarget().classList.remove('dropping')
  intake([...e.dataTransfer.files])
})
window.addEventListener('paste', (e) => {
  if (!e.clipboardData?.files.length) return
  e.preventDefault()
  intake([...e.clipboardData.files])
})
window.addEventListener('pagehide', () => {
  if (viewer.open) viewer.close()
  clearViewImage()
  closePool()
})

// Version 1.8 could save WordPress logins in this browser. This version never reads them, but can remove them.
const oldLoginsKey = 'raddito.flow.sites.v1'
try {
  $('oldLogins').hidden = !localStorage.getItem(oldLoginsKey)
} catch {}
$('forgetLogins').onclick = async () => {
  const text =
    'The encrypted WordPress logins from version 1.8 will be erased from this browser. This cannot be undone.'
  if (!(await ask('Remove saved logins?', text, 'Remove'))) return
  try {
    localStorage.removeItem(oldLoginsKey)
    $('oldLogins').hidden = true
  } catch {}
}

try {
  applySettings(JSON.parse(localStorage.getItem(settingsKey)) || {})
} catch {}
showSettings()
render()
