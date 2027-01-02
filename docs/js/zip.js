// Reading and writing ZIP files.
const MAX_ENTRIES = 1000,
  MAX_ZIP_BYTES = 512 * 1024 * 1024
async function readZip(file, add, warnings) {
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
  if (e < 0) throw Error('Invalid ZIP archive.')
  if (v.getUint16(e + 4, true) || v.getUint16(e + 6, true)) throw Error('Split ZIP archives are not supported.')
  const count = v.getUint16(e + 10, true),
    start = v.getUint32(e + 16, true),
    length = v.getUint32(e + 12, true)
  if (count === 65535 || start === 0xffffffff || length === 0xffffffff) throw Error('ZIP64 archives are not supported.')
  if (count > MAX_ENTRIES || start + length > e) throw Error('Invalid archive or too many files (maximum 1,000).')
  let off = start,
    total = 0,
    skipped = 0
  for (let i = 0; i < count; i++) {
    if (off + 46 > e || v.getUint32(off, true) !== 0x02014b50) throw Error('Invalid ZIP directory.')
    const flags = v.getUint16(off + 8, true),
      method = v.getUint16(off + 10, true),
      crc = v.getUint32(off + 16, true),
      compressed = v.getUint32(off + 20, true),
      size = v.getUint32(off + 24, true)
    const n = v.getUint16(off + 28, true),
      extra = v.getUint16(off + 30, true),
      comment = v.getUint16(off + 32, true),
      local = v.getUint32(off + 42, true)
    if (off + 46 + n + extra + comment > e) throw Error('Invalid ZIP entry.')
    const raw = dec.decode(u.subarray(off + 46, off + 46 + n)),
      path = safePath(raw)
    off += 46 + n + extra + comment
    if (raw.endsWith('/') || raw.startsWith('__MACOSX/') || basename(path).startsWith('._')) continue
    if (!path || !imageFormat(path)) {
      skipped++
      continue
    }
    progress('Reading ' + basename(path), (100 * i) / count)
    try {
      if (size > maxFile) throw Error('Image exceeds 100 MiB')
      if (flags & 1) throw Error('Encrypted entry')
      if (method !== 0 && method !== 8) throw Error('Unsupported ZIP compression')
      total += size
      if (total > MAX_ZIP_BYTES) throw Error('Archive expanded images exceed 512 MB limit')
      if (local + 30 > start || v.getUint32(local, true) !== 0x04034b50) throw Error('Invalid local ZIP header')
      const dataStart = local + 30 + v.getUint16(local + 26, true) + v.getUint16(local + 28, true)
      if (dataStart + compressed > start) throw Error('Invalid ZIP entry length')
      const packed = u.subarray(dataStart, dataStart + compressed)
      const data = method === 0 ? packed : await transform(packed, 'decompress', 'deflate-raw', size)
      if (data.length !== size || crc32(data) !== crc) throw Error('ZIP entry checksum failed')
      await add(new Blob([data], { type: mime[imageFormat(path)] }), path)
    } catch (err) {
      warnings.push(basename(path) + ': ' + err.message)
    }
    await pause()
  }
  if (skipped) warnings.push(skipped + ' non-image file(s) skipped.')
}
function put16(v, o, x) {
  v.setUint16(o, x, true)
}
function put32(v, o, x) {
  v.setUint32(o, x, true)
}
async function makeZip(items, report = progress) {
  let offset = 0,
    centralSize = 0
  const localParts = [],
    centralParts = []
  const now = new Date(),
    dosTime = (now.getHours() << 11) | (now.getMinutes() << 5) | (now.getSeconds() >> 1),
    dosDate = ((now.getFullYear() - 1980) << 9) | ((now.getMonth() + 1) << 5) | now.getDate()
  for (let i = 0; i < items.length; i++) {
    const item = items[i],
      name = enc.encode(item.outPath),
      data = new Uint8Array(await item.output.arrayBuffer()),
      crc = crc32(data)
    if (name.length > 65535 || offset + data.length + 30 + name.length >= 0xffffffff)
      throw Error('ZIP output is too large.')
    if (report) report('Creating ZIP · ' + basename(item.outPath), (100 * i) / items.length)
    const h = new Uint8Array(30),
      v = new DataView(h.buffer)
    put32(v, 0, 0x04034b50)
    put16(v, 4, 20)
    put16(v, 6, 0x800)
    put16(v, 10, dosTime)
    put16(v, 12, dosDate)
    put32(v, 14, crc)
    put32(v, 18, data.length)
    put32(v, 22, data.length)
    put16(v, 26, name.length)
    const c = new Uint8Array(46),
      cv = new DataView(c.buffer)
    put32(cv, 0, 0x02014b50)
    put16(cv, 4, 20)
    put16(cv, 6, 20)
    put16(cv, 8, 0x800)
    put16(cv, 12, dosTime)
    put16(cv, 14, dosDate)
    put32(cv, 16, crc)
    put32(cv, 20, data.length)
    put32(cv, 24, data.length)
    put16(cv, 28, name.length)
    put32(cv, 42, offset)
    localParts.push(h, name, item.output)
    centralParts.push(c, name)
    offset += h.length + name.length + data.length
    centralSize += c.length + name.length
    if (report || i % 40 === 0) await pause()
  }
  if (offset + centralSize + 22 >= 0xffffffff) throw Error('ZIP output exceeds 4 GB.')
  const end = new Uint8Array(22),
    ev = new DataView(end.buffer)
  put32(ev, 0, 0x06054b50)
  put16(ev, 8, items.length)
  put16(ev, 10, items.length)
  put32(ev, 12, centralSize)
  put32(ev, 16, offset)
  return new Blob([...localParts, ...centralParts, end], { type: 'application/zip' })
}
