// The list of images, held in memory only.
const records = new Map()
let serial = 0
const maxFile = 100 * 1024 * 1024
function safePath(path) {
  if (!path || path.length > 2048 || /[\x00-\x1f\\:*?"<>|\u202a-\u202e\u2066-\u2069]/.test(path)) return ''
  for (const part of path.split('/')) {
    if (
      !part ||
      part.length > 245 ||
      part.endsWith('.') ||
      part.endsWith(' ') ||
      /^(?:aux|nul|con|prn|com[1-9]|lpt[1-9])(\.|$)/i.test(part)
    )
      return ''
  }
  return path
}
async function dimensions(blob, kind) {
  if (!blob.size || blob.size > maxFile) throw Error('Select an image up to 100 MiB.')
  const buf = await blob.slice(0, 2 * 1024 * 1024).arrayBuffer(),
    v = new DataView(buf),
    u = new Uint8Array(buf)
  const code = (p) => String.fromCharCode(...u.subarray(p, p + 4))
  let w = 0,
    h = 0
  if (
    kind === 'png' &&
    u.length >= 33 &&
    v.getUint32(0) === 0x89504e47 &&
    v.getUint32(4) === 0x0d0a1a0a &&
    code(12) === 'IHDR'
  ) {
    w = v.getUint32(16)
    h = v.getUint32(20)
    for (let p = 8; p + 12 <= u.length; p += 12 + v.getUint32(p)) {
      const id = code(p + 4)
      if (id === 'acTL') throw Error('Animated PNG is unsupported.')
      if (id === 'IDAT') break
    }
  } else if (kind === 'jpg' && u[0] === 255 && u[1] === 216) {
    for (let p = 2; p + 8 < u.length;) {
      if (u[p] !== 255) break
      while (u[p] === 255) p++
      let id = u[p++]
      if (id === 218 || id === 217 || p + 7 > u.length) break
      if ([192, 193, 194, 195, 197, 198, 199, 201, 202, 203, 205, 206, 207].includes(id)) {
        h = v.getUint16(p + 3)
        w = v.getUint16(p + 5)
        break
      }
      let len = v.getUint16(p)
      if (len < 2) break
      p += len
    }
  } else if (kind === 'webp' && u.length >= 30 && code(0) === 'RIFF' && code(8) === 'WEBP') {
    const tag = code(12)
    if (tag === 'VP8X') {
      if (u[20] & 2) throw Error('Animated WebP is unsupported.')
      w = 1 + u[24] + 256 * u[25] + 65536 * u[26]
      h = 1 + u[27] + 256 * u[28] + 65536 * u[29]
    } else if (tag === 'VP8L') {
      const wh = v.getUint32(21, true)
      w = 1 + (wh & 16383)
      h = 1 + ((wh >>> 14) & 16383)
    } else if (tag === 'VP8 ') {
      w = v.getUint16(26, true) & 16383
      h = v.getUint16(28, true) & 16383
    }
  }
  if (w < 1 || h < 1) throw Error('Invalid image or extension mismatch.')
  if (w * h > MAX_PIXELS || w > 32767 || h > 32767) throw Error('Image is too large for the browser canvas.')
  return { Width: w, Height: h }
}
function queue(warnings = []) {
  return {
    Files: Array.from(records.values(), (a) => a.entry),
    Warnings: warnings.slice(0, 8).concat(warnings.length > 8 ? [String(warnings.length - 8) + ' more warnings.'] : []),
  }
}
async function addInputs(incoming) {
  let total = Array.from(records.values()).reduce((s, x) => s + x.blob.size, 0),
    warnings = []
  async function add(blob, path, archive) {
    const k = imageFormat(path)
    if (!safePath(path) || !k) throw Error('Unsafe or unsupported filename.')
    if (records.size >= MAX_ENTRIES || total + blob.size > MAX_ZIP_BYTES) throw Error('The batch is full.')
    const wh = await dimensions(blob, k)
    const e = { Name: path, Size: blob.size, ID: ++serial, OutSize: 0, OutName: '', Kept: false, ...wh }
    records.set(e.ID, { entry: e, path, blob: blob.slice(0, blob.size, mime[k]), archive, alt: '', failure: null })
    total += blob.size
  }
  for (const file of incoming) {
    if (total >= MAX_ZIP_BYTES || records.size >= MAX_ENTRIES) {
      warnings.push('The batch is full.')
      break
    }
    progress('Reading ' + file.name)
    try {
      if (ext(file.name) === 'zip') await readZip(file, (b, p) => add(b, p, file), warnings)
      else await add(file, file.name, null)
    } catch (err) {
      warnings.push(file.name + ' · ' + err.message)
    }
  }
  if (!records.size && !warnings.length) warnings.push('No supported images found.')
  return queue(warnings)
}

// Output names. A base name turns the whole list into base-01, base-02 and so on, in list order.
const cleanName = (text) =>
  text
    .normalize('NFC')
    .trim()
    .toLowerCase()
    .replace(/[^\p{L}\p{M}\p{N}]+/gu, '-')
    .replace(/^-+|-+$/g, '')
function uniquePath(path, target, used) {
  let source = imageFormat(path),
    base = path.replace(/\.[^.\/]+$/, ''),
    suffix = target === source ? (path.match(/\.([^.\/]+)$/) || [])[1] : target,
    candidate = base + '.' + suffix,
    idx = 2
  while (used.has(candidate.toLowerCase())) candidate = base + '-' + idx++ + '.' + suffix
  used.add(candidate.toLowerCase())
  return candidate
}

let nameCache = null
function nameFor(id, r) {
  const key = [r.format, r.base, serial, records.size].join('/')
  if (nameCache?.key !== key) {
    const used = new Set(),
      names = new Map(),
      digits = Math.max(2, String(records.size).length)
    let n = 0
    for (const [recID, rec] of records) {
      n++
      const kind = imageFormat(rec.path),
        folder = rec.path.slice(0, rec.path.length - basename(rec.path).length)
      const path = r.base ? folder + r.base + '-' + String(n).padStart(digits, '0') + '.' + kind : rec.path
      names.set(recID, uniquePath(path, r.format === 'original' ? kind : r.format, used))
    }
    nameCache = { key, names }
  }
  if (nameCache.names.has(id)) return nameCache.names.get(id)
  throw Error('This file is no longer in the list.')
}
async function compress(id, r) {
  const rec = records.get(id)
  if (!rec) throw Error('This file is no longer in the list.')
  const target = r.format === 'original' ? imageFormat(rec.path) : r.format,
    key = [target, r.quality, r.maxWidth].join('/')
  if (!safePath(nameFor(id, r))) throw Error('Use a shorter filename.')
  if (!rec.output || rec.recipe !== key) {
    await pause()
    const result = await useEncoder(rec, target, r.quality, r.maxWidth),
      out = result.out
    if (!out.size || out.size > maxFile) throw Error('Result exceeds 100 MiB. Try another format.')
    let sum = out.size
    for (const other of records.values()) if (other !== rec) sum += other.output?.size || 0
    if (sum > MAX_ZIP_BYTES) throw Error('Results exceed 512 MiB. Try a smaller batch.')
    rec.output = out
    rec.recipe = key
    Object.assign(rec.entry, {
      Width: result.width,
      Height: result.height,
      OutWidth: result.outWidth,
      OutHeight: result.outHeight,
      OutSize: out.size,
      Kept: result.kept,
    })
  }
}
function download(blob, name) {
  const u = URL.createObjectURL(blob),
    a = document.createElement('a')
  a.href = u
  a.download = name
  document.body.append(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(u), 60000)
}
// A sheet that lists each file with its alt text. It opens in Excel and Google Sheets.
function altSheet(items) {
  const cell = (v) => '"' + String(v).replace(/"/g, '""') + '"'
  const rows = [['File', 'Alt text'], ...items.map((x) => [x.outPath, x.alt])]
  return new Blob(['\ufeff' + rows.map((x) => x.map(cell).join(',')).join('\r\n') + '\r\n'], { type: 'text/csv' })
}
async function saveFiles(ids, r, one, withAlt) {
  const recs = ids.map((id) => records.get(id))
  if (!recs.length || recs.some((a) => !a?.output)) throw Error('Compress images first.')
  const items = recs.map((x) => ({ output: x.output, outPath: nameFor(x.entry.ID, r), alt: x.alt.trim() }))
  if (items.length === 1 && (one || !recs[0].archive)) {
    const name = basename(items[0].outPath),
      result = name === basename(recs[0].path) ? name.replace(/(\.[^.]+)$/, '-compressed$1') : name
    download(items[0].output, result)
    return result
  }
  const src = recs[0].archive
  const name =
    (r.base || (src && recs.every((i) => i.archive === src) ? src.name.replace(/\.zip$/i, '') : 'Raddito-Images')) +
    '-compressed.zip'
  const parts =
    withAlt && items.some((x) => x.alt) ? [...items, { outPath: 'alt-text.csv', output: altSheet(items) }] : items
  download(await makeZip(parts), name)
  return name
}
