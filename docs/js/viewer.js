// Thumbnails and the full preview window.
// Create only small queue thumbnails. Keep the original Blob for the viewer.
const pendingThumbs = new Set()
let thumbDecoding = false,
  thumbTimer = 0
const viewer = $('viewer'),
  pane = $('viewPane'),
  viewCanvas = $('viewCanvas')
const thumbObserver =
  typeof IntersectionObserver === 'function'
    ? new IntersectionObserver(
        (entries) => {
          for (const entry of entries) {
            const target = entry.target,
              id = Number(target.dataset.id)
            if (!target.isConnected) continue
            const f = records.get(id)?.entry
            if (entry.isIntersecting && f && !f.Thumb && !f.thumbFailed) pendingThumbs.add(id)
            else pendingThumbs.delete(id)
          }
          scheduleThumbs()
        },
        { root: $('list'), rootMargin: '500px 0px' },
      )
    : null
function drawThumb(control, f) {
  control.replaceChildren()
  if (f.Thumb) {
    const im = new Image()
    im.src = f.Thumb
    im.alt = ''
    im.draggable = false
    control.append(im)
  } else control.append(icon(f.thumbFailed ? 'file-image' : 'image'))
  const hover = icon('eye')
  hover.className = 'peek'
  control.append(hover)
}
function makeThumb(f) {
  const control = node('button', 'thumb')
  control.type = 'button'
  control.title = 'Preview ' + basename(f.Name)
  control.dataset.id = f.ID
  control.setAttribute('aria-label', control.title)
  control.setAttribute('aria-haspopup', 'dialog')
  control.onclick = () => openViewer(f.ID)
  drawThumb(control, f)
  if (!f.Thumb && !f.thumbFailed) {
    if (thumbObserver && files.length > 36) thumbObserver.observe(control)
    else pendingThumbs.add(f.ID)
  }
  return control
}
function scheduleThumbs() {
  if (thumbTimer || thumbDecoding || busy || viewer.open || !pendingThumbs.size) return
  thumbTimer = setTimeout(processThumb, 0)
}
async function processThumb() {
  thumbTimer = 0
  if (thumbDecoding || busy || viewer.open || !pendingThumbs.size) return
  const id = pendingThumbs.values().next().value
  pendingThumbs.delete(id)
  const rec = records.get(id),
    entry = rec?.entry
  if (!rec || entry.Thumb || entry.thumbFailed) {
    scheduleThumbs()
    return
  }
  thumbDecoding = true
  const pixels = entry.Width * entry.Height
  let bmp
  await new Promise((resolve) => {
    waiters.push({ pixels, resolve })
    allocate()
  })
  try {
    bmp = await createImageBitmap(rec.blob)
    if (records.get(id) !== rec) return
    const w = bmp.width,
      h = bmp.height,
      canvas = document.createElement('canvas')
    canvas.width = 144
    canvas.height = 120
    const ctx = canvas.getContext('2d')
    ctx.imageSmoothingEnabled = true
    ctx.imageSmoothingQuality = 'high'
    const scale = Math.max(canvas.width / w, canvas.height / h)
    // Tall website captures are easiest to identify by their top section.
    const x = (canvas.width - w * scale) / 2,
      y = h > 1.4 * w ? 0 : (canvas.height - h * scale) / 2
    ctx.drawImage(bmp, x, y, w * scale, h * scale)
    entry.Thumb = canvas.toDataURL('image/png')
    canvas.width = canvas.height = 0
  } catch {
    entry.thumbFailed = true
  } finally {
    bmp?.close()
    pixelsInUse -= pixels
    allocate()
    if (records.get(id) === rec) {
      const control = $('file' + id)?.querySelector('.thumb')
      if (control) {
        thumbObserver?.unobserve(control)
        drawThumb(control, entry)
      }
    }
    thumbDecoding = false
    scheduleThumbs()
  }
}

const view = { pos: 0, mode: 'fit', scale: 1, w: 0, h: 0, img: null, url: '', output: false }
const modes = all('[data-view]')
function clearViewImage() {
  if (view.img) {
    view.img.onload = view.img.onerror = null
    view.img.removeAttribute('src')
    view.img = null
  }
  viewCanvas.replaceChildren()
  if (view.url) {
    URL.revokeObjectURL(view.url)
    view.url = ''
  }
  view.w = view.h = 0
}
function viewMetrics() {
  const gutter = parseFloat(getComputedStyle($('viewSheet')).paddingLeft) || 0
  const width = Math.max(1, pane.clientWidth - 2 * gutter)
  const height = Math.max(1, pane.clientHeight - 2 * gutter)
  const fit = Math.min(1, width / view.w, height / view.h)
  return { fit, width: width / view.w, min: Math.min(0.1, fit), max: Math.max(4, width / view.w) }
}
function anchorAt(point) {
  const box = pane.getBoundingClientRect(),
    image = view.img.getBoundingClientRect()
  const x = point?.clientX ?? box.left + box.width / 2,
    y = point?.clientY ?? box.top + box.height / 2
  const within = (n) => Math.min(1, Math.max(0, n))
  return {
    x: within((x - image.left) / image.width),
    y: within((y - image.top) / image.height),
    left: x - box.left,
    top: y - box.top,
  }
}
function sizeView(mode, scale = 1, anchor = null) {
  view.mode = mode
  for (const btn of modes) btn.setAttribute('aria-pressed', String(btn.dataset.view === mode))
  if (!view.w || !viewer.open) return
  const limits = viewMetrics()
  view.scale =
    mode === 'fit'
      ? limits.fit
      : mode === 'width'
        ? limits.width
        : mode === 'actual'
          ? 1
          : Math.max(limits.min, Math.min(limits.max, scale))
  const w = Math.max(1, Math.floor(view.w * view.scale + 0.0001)),
    h = Math.max(1, Math.floor(view.h * view.scale + 0.0001))
  view.img.style.width = w + 'px'
  view.img.style.height = h + 'px'
  view.img.style.cursor = mode === 'fit' ? 'zoom-in' : 'zoom-out'
  $('viewScale').textContent =
    (view.scale < 0.095 ? +(view.scale * 100).toFixed(1) : Math.round(view.scale * 100)) + '%'
  $('viewMinus').disabled = view.scale <= limits.min + 0.00001
  $('viewPlus').disabled = view.scale >= limits.max - 0.00001
  if (anchor) {
    const rect = view.img.getBoundingClientRect(),
      box = pane.getBoundingClientRect()
    pane.scrollLeft += rect.left - box.left + anchor.x * rect.width - anchor.left
    pane.scrollTop += rect.top - box.top + anchor.y * rect.height - anchor.top
  } else {
    pane.scrollTop = 0
    pane.scrollLeft = Math.max(0, (pane.scrollWidth - pane.clientWidth) / 2)
  }
}
function zoomBy(factor) {
  if (view.w) sizeView('custom', view.scale * factor, anchorAt())
}
function toggleZoom(event) {
  if (!view.w) return
  if (view.mode !== 'fit') {
    sizeView('fit')
    return
  }
  const { fit, width } = viewMetrics(),
    where = anchorAt(event)
  if (width > fit * 1.08 && view.h > view.w) sizeView('width', 1, where)
  else if (fit < 0.95) sizeView('actual', 1, where)
  else sizeView('custom', 2, where)
}
function showView(index, output = false, compare = false) {
  const f = files[index],
    rec = records.get(f?.ID)
  if (!rec) return
  const anchor = compare && view.w ? anchorAt() : null
  clearViewImage()
  view.pos = index
  view.output = !!(output && rec.output)
  const blob = view.output ? rec.output : rec.blob
  const name = view.output ? nameFor(f.ID, recipe()) : rec.path
  const label = basename(name)
  $('viewName').textContent = label
  $('viewName').title = name
  const meta = (w, h) => {
    $('viewMeta').textContent =
      w +
      ' × ' +
      h +
      ' px · ' +
      human(blob.size) +
      ' · ' +
      imageFormat(name).toUpperCase() +
      (view.output && f.Kept ? ' · Kept smaller original' : '')
  }
  if (view.output) meta(f.OutWidth, f.OutHeight)
  else meta(f.Width, f.Height)
  $('viewIndex').textContent = index + 1 + ' / ' + files.length
  $('viewNav').hidden = files.length < 2
  $('viewSource').hidden = !rec.output
  $('viewOriginal').setAttribute('aria-pressed', String(!view.output))
  $('viewOutput').setAttribute('aria-pressed', String(view.output))
  $('viewScale').textContent = '—'
  $('viewLoading').textContent = 'Loading preview…'
  $('viewLoading').hidden = false
  $('viewSheet').hidden = true
  $('viewPlus').disabled = $('viewMinus').disabled = true
  for (const btn of modes) {
    btn.disabled = true
    btn.setAttribute('aria-pressed', String(view.mode === btn.dataset.view))
  }
  pane.scrollTop = pane.scrollLeft = 0
  const img = new Image()
  img.alt = label
  img.draggable = false
  img.decoding = 'async'
  view.img = img
  img.onload = async () => {
    // Keep the loading state until the whole image is ready, even for long screenshots.
    try {
      await img.decode()
    } catch {
      if (view.img === img) img.onerror?.()
      return
    }
    if (view.img !== img || !viewer.open) return
    view.w = img.naturalWidth
    view.h = img.naturalHeight
    meta(view.w, view.h)
    $('viewSheet').hidden = false
    $('viewLoading').hidden = true
    viewCanvas.replaceChildren(img)
    for (const btn of modes) btn.disabled = false
    sizeView(view.mode, view.scale, anchor)
  }
  img.onerror = () => {
    if (view.img !== img) return
    clearViewImage()
    $('viewLoading').textContent = 'Unable to open this image. Check the file and try again.'
  }
  img.onclick = toggleZoom
  view.url = URL.createObjectURL(blob)
  img.src = view.url
}
function openViewer(id) {
  if (busy || viewer.open) return
  const pos = files.findIndex((f) => f.ID === id)
  if (pos < 0) return
  view.mode = 'fit'
  view.scale = 1
  viewer.showModal()
  showView(pos)
}
function stepView(delta) {
  if (files.length < 2) return
  const next = (view.pos + delta + files.length) % files.length
  if (view.mode === 'custom') view.mode = 'fit'
  showView(next, view.output)
}
function expandView(expanded) {
  viewer.classList.toggle('expanded', expanded)
  $('viewExpand').setAttribute('aria-pressed', String(expanded))
  $('viewExpand').title = expanded ? 'Restore preview' : 'Expand preview'
  $('viewExpand').setAttribute('aria-label', $('viewExpand').title)
}
$('viewPrev').onclick = () => stepView(-1)
$('viewNext').onclick = () => stepView(1)
$('viewClose').onclick = () => viewer.close()
$('viewExpand').onclick = () => expandView(!viewer.classList.contains('expanded'))
$('viewPlus').onclick = () => zoomBy(1.25)
$('viewMinus').onclick = () => zoomBy(0.8)
$('viewOriginal').onclick = () => {
  if (view.output) showView(view.pos, false, true)
}
$('viewOutput').onclick = () => {
  if (!view.output) showView(view.pos, true, true)
}
modes.forEach((btn) => (btn.onclick = () => sizeView(btn.dataset.view)))
let outside = false
viewer.addEventListener('pointerdown', (e) => {
  outside = e.target === viewer
})
viewer.addEventListener('click', (e) => {
  if (outside && e.target === viewer) viewer.close()
  outside = false
})
viewer.addEventListener('close', () => {
  if (viewer.open) return
  clearViewImage()
  expandView(false)
  scheduleThumbs()
})
viewer.addEventListener('keydown', (event) => {
  if (event.altKey || event.ctrlKey || event.metaKey) return
  switch (event.key) {
    case 'ArrowLeft':
      stepView(-1)
      break
    case 'ArrowRight':
      stepView(1)
      break
    case 'ArrowDown':
      pane.scrollBy(0, 60)
      break
    case 'ArrowUp':
      pane.scrollBy(0, -60)
      break
    case '+':
    case '=':
      zoomBy(1.25)
      break
    case '-':
      zoomBy(0.8)
      break
    case '0':
      sizeView('fit')
      break
    default:
      return
  }
  event.preventDefault()
})
function resizeView() {
  if (!viewer.open || !view.w) return
  const prev = pane.scrollTop / Math.max(1, pane.scrollHeight - pane.clientHeight)
  const left = pane.scrollLeft / Math.max(1, pane.scrollWidth - pane.clientWidth)
  sizeView(view.mode, view.scale)
  pane.scrollTop = prev * (pane.scrollHeight - pane.clientHeight)
  pane.scrollLeft = left * (pane.scrollWidth - pane.clientWidth)
}
if (typeof ResizeObserver === 'function') new ResizeObserver(resizeView).observe(pane)
else window.addEventListener('resize', resizeView)
