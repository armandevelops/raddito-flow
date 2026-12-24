// Image encoding. The page and the background worker both run this same function,
// so it must not use anything defined outside it.
function encoderKit() {
  const enc = new TextEncoder(),
    dec = new TextDecoder()
  const MAX_PIXELS = 50_000_000
  const basename = (p) => p.split('/').pop()
  const ext = (p) => (p.match(/\.([a-z0-9]+)$/i) || [])[1]?.toLowerCase() || ''
  const imageFormat = (p) => ({ __proto__: null, png: 'png', webp: 'webp', jpg: 'jpg', jpeg: 'jpg' })[ext(p)]
  // Shared by the encoder and the hint under the quality menu.
  const QUALITY = { full: 94, high: 88, balanced: 76, small: 60 }
  const PNG_COLORS = { high: 256, balanced: 128, small: 64 }
  const mime = { png: 'image/png', webp: 'image/webp', jpg: 'image/jpeg' }
  const pause = () => new Promise((r) => setTimeout(r, 0))
  const crcTable = Uint32Array.from({ length: 256 }, (_, n) => {
    for (let k = 0; k < 8; k++) n = n & 1 ? 0xedb88320 ^ (n >>> 1) : n >>> 1
    return n >>> 0
  })
  function crc32(u) {
    let c = 0xffffffff
    for (let i = 0; i < u.length; i++) c = crcTable[(c ^ u[i]) & 255] ^ (c >>> 8)
    return (c ^ 0xffffffff) >>> 0
  }
  async function transform(u, kind, mode, limit = Infinity) {
    const stream = new Blob([u])
      .stream()
      .pipeThrough(kind === 'compress' ? new CompressionStream(mode) : new DecompressionStream(mode))
    const reader = stream.getReader(),
      chunks = []
    let size = 0
    try {
      while (true) {
        const { done, value } = await reader.read()
        if (done) break
        size += value.length
        if (size > limit) {
          await reader.cancel()
          throw Error('ZIP entry exceeds declared size')
        }
        chunks.push(value)
      }
    } finally {
      reader.releaseLock()
    }
    return new Uint8Array(await new Blob(chunks).arrayBuffer())
  }
  function keyOf(r, g, b, a) {
    return (
      ((a === 0 ? 0 : a === 255 ? 15 : 1 + Math.floor((a * 14) / 256)) << 15) |
      ((r >> 3) << 10) |
      ((g >> 3) << 5) |
      (b >> 3)
    )
  }
  function paletteFor(data, max) {
    const LEN = 1 << 19,
      counts = new Uint32Array(LEN),
      rr = new Float64Array(LEN),
      gg = new Float64Array(LEN),
      bb = new Float64Array(LEN),
      aa = new Float64Array(LEN)
    for (let i = 0; i < data.length; i += 4) {
      let a = data[i + 3],
        r = a ? data[i] : 0,
        g = a ? data[i + 1] : 0,
        b = a ? data[i + 2] : 0,
        k = keyOf(r, g, b, a)
      counts[k]++
      rr[k] += r
      gg[k] += g
      bb[k] += b
      aa[k] += a
    }
    const cells = []
    for (let k = 0; k < LEN; k++)
      if (counts[k])
        cells.push({ k, w: counts[k], v: [rr[k] / counts[k], gg[k] / counts[k], bb[k] / counts[k], aa[k] / counts[k]] })
    function box(cells) {
      let min = [255, 255, 255, 255],
        max = [0, 0, 0, 0],
        w = 0
      for (const c of cells) {
        w += c.w
        for (let d = 0; d < 4; d++) {
          min[d] = Math.min(min[d], c.v[d])
          max[d] = Math.max(max[d], c.v[d])
        }
      }
      const weights = [1, 1.22, 0.85, 1.5],
        spread = max.map((x, i) => (x - min[i]) * weights[i]),
        axis = spread.indexOf(Math.max(...spread))
      return { cells, w, axis, score: cells.length > 1 ? spread[axis] * Math.sqrt(w) : 0 }
    }
    let boxes = [
      cells.filter((c) => c.v[3] === 0),
      cells.filter((c) => c.v[3] > 0 && c.v[3] < 255),
      cells.filter((c) => c.v[3] === 255),
    ]
      .filter((g) => g.length)
      .map(box)
    while (boxes.length < max) {
      let best = 0
      for (let i = 1; i < boxes.length; i++) if (boxes[i].score > boxes[best].score) best = i
      const b = boxes[best]
      if (!b.score) break
      b.cells.sort((x, y) => x.v[b.axis] - y.v[b.axis])
      let cumulative = 0,
        m = 0
      while (m < b.cells.length - 1) {
        cumulative += b.cells[m].w
        m++
        if (cumulative >= b.w / 2) break
      }
      boxes.splice(best, 1, box(b.cells.slice(0, m)), box(b.cells.slice(m)))
    }
    const palette = boxes.map((b) => {
      let sum = [0, 0, 0, 0]
      for (const c of b.cells) for (let d = 0; d < 4; d++) sum[d] += c.v[d] * c.w
      return sum.map((x) => Math.round(x / b.w))
    })
    // Cache nearest palette index for each populated color cell. Alpha is weighted to retain transparent edges.
    const lut = new Int16Array(LEN)
    lut.fill(-1)
    function nearest(r, g, b, a) {
      const k = keyOf(r, g, b, a)
      let found = lut[k]
      if (found >= 0) return found
      let score = Infinity,
        best = 0
      for (let j = 0; j < palette.length; j++) {
        const p = palette[j]
        if ((a === 0 && p[3] !== 0) || (a === 255 && p[3] !== 255)) continue
        const dr = r - p[0],
          dg = g - p[1],
          db = b - p[2],
          da = a - p[3]
        const s = dr * dr + 1.35 * dg * dg + 0.85 * db * db + 2.2 * da * da
        if (s < score) {
          score = s
          best = j
        }
      }
      lut[k] = best
      return best
    }
    for (const c of cells) nearest(...c.v)
    return { palette, nearest }
  }
  function paeth(a, b, c) {
    let p = a + b - c,
      pa = Math.abs(p - a),
      pb = Math.abs(p - b),
      pc = Math.abs(p - c)
    return pa <= pb && pa <= pc ? a : pb <= pc ? b : c
  }
  async function encodeIndexedPNG(image, max) {
    const { width: w, height: h, data } = image,
      { palette, nearest } = paletteFor(data, max)
    const bits = palette.length <= 2 ? 1 : palette.length <= 4 ? 2 : palette.length <= 16 ? 4 : 8,
      stride = Math.ceil((w * bits) / 8),
      rows = new Uint8Array((stride + 1) * h),
      line = new Uint8Array(stride),
      prev = new Uint8Array(stride),
      candidates = Array.from({ length: 5 }, () => new Uint8Array(stride))
    const bayer = [-2, 1, -1, 2, 1, -1, 2, 0, -1, 2, -2, 1, 2, 0, 1, -1],
      cl = (v) => Math.max(0, Math.min(255, v)),
      absByte = (v) => Math.min(v, 256 - v)
    for (let y = 0; y < h; y++) {
      line.fill(0)
      for (let x = 0; x < w; x++) {
        const i = (y * w + x) * 4,
          a = data[i + 3],
          d = bits === 8 && a === 255 ? bayer[(y & 3) * 4 + (x & 3)] : 0,
          r = a ? cl(data[i] + d) : 0,
          g = a ? cl(data[i + 1] + d) : 0,
          b = a ? cl(data[i + 2] + d) : 0
        const p = nearest(r, g, b, a)
        if (bits === 8) line[x] = p
        else line[(x * bits) >> 3] |= p << (8 - bits - ((x * bits) % 8))
      }
      let scores = [0, 0, 0, 0, 0]
      const [f0, f1, f2, f3, f4] = candidates
      for (let x = 0; x < stride; x++) {
        const v0 = line[x],
          a = x ? line[x - 1] : 0,
          b = prev[x],
          c = x ? prev[x - 1] : 0,
          v1 = (v0 - a) & 255,
          v2 = (v0 - b) & 255,
          v3 = (v0 - ((a + b) >> 1)) & 255,
          v4 = (v0 - paeth(a, b, c)) & 255
        f0[x] = v0
        f1[x] = v1
        f2[x] = v2
        f3[x] = v3
        f4[x] = v4
        scores[0] += absByte(v0)
        scores[1] += absByte(v1)
        scores[2] += absByte(v2)
        scores[3] += absByte(v3)
        scores[4] += absByte(v4)
      }
      let best = scores.indexOf(Math.min(...scores))
      let o = y * (stride + 1)
      rows[o] = best
      rows.set(candidates[best], o + 1)
      prev.set(line)
    }
    const header = new Uint8Array(13),
      hv = new DataView(header.buffer)
    hv.setUint32(0, w)
    hv.setUint32(4, h)
    header[8] = bits
    header[9] = 3
    const rgb = Uint8Array.from(palette.flatMap((p) => p.slice(0, 3))),
      alpha = Uint8Array.from(palette.map((p) => p[3]))
    const compressed = await transform(rows, 'compress', 'deflate')
    function chunk(name, data) {
      const type = enc.encode(name),
        u = new Uint8Array(data.length + 12),
        v = new DataView(u.buffer)
      v.setUint32(0, data.length)
      u.set(type, 4)
      u.set(data, 8)
      v.setUint32(u.length - 4, crc32(u.subarray(4, u.length - 4)))
      return u
    }
    const parts = [Uint8Array.of(137, 80, 78, 71, 13, 10, 26, 10), chunk('IHDR', header), chunk('PLTE', rgb)]
    if (alpha.some((x) => x !== 255)) parts.push(chunk('tRNS', alpha))
    parts.push(chunk('IDAT', compressed), chunk('IEND', new Uint8Array()))
    return new Blob(parts, { type: 'image/png' })
  }
  const workerContext = typeof document === 'undefined'
  const drawingSurface = (w, h) => (workerContext ? new OffscreenCanvas(w, h) : document.createElement('canvas'))
  const canvasBlob = (canvas, type, quality) =>
    workerContext
      ? canvas.convertToBlob({ type, quality })
      : new Promise((resolve, reject) =>
          canvas.toBlob((x) => (x ? resolve(x) : reject(Error('Image encoding failed'))), type, quality),
        )
  // Draws the image at its final size. Large reductions go down in halves, which keeps fine lines smooth.
  function drawScaled(bitmap, w, h, target, readBack) {
    let source = bitmap,
      sw = bitmap.width,
      sh = bitmap.height
    while (sw > w * 2) {
      const nw = Math.max(w, Math.ceil(sw / 2)),
        nh = Math.max(h, Math.ceil(sh / 2)),
        step = drawingSurface(nw, nh)
      step.width = nw
      step.height = nh
      const c = step.getContext('2d')
      if (!c) throw Error('Canvas is unavailable.')
      c.imageSmoothingQuality = 'high'
      c.drawImage(source, 0, 0, sw, sh, 0, 0, nw, nh)
      if (source !== bitmap) source.width = source.height = 0
      source = step
      sw = nw
      sh = nh
    }
    const canvas = drawingSurface(w, h)
    canvas.width = w
    canvas.height = h
    const ctx = canvas.getContext('2d', { willReadFrequently: readBack })
    if (!ctx) throw Error('Canvas is unavailable.')
    if (target === 'jpg') {
      ctx.fillStyle = '#fff'
      ctx.fillRect(0, 0, w, h)
    }
    ctx.imageSmoothingQuality = 'high'
    ctx.drawImage(source, 0, 0, sw, sh, 0, 0, w, h)
    if (source !== bitmap) source.width = source.height = 0
    return { canvas, ctx }
  }
  // maxWidth 0 keeps the full size. Smaller images are never enlarged.
  async function encode(item, target, quality, maxWidth = 0) {
    let bitmap, canvas
    try {
      bitmap = await createImageBitmap(item.blob)
      const fullW = bitmap.width,
        fullH = bitmap.height
      if (!fullW || !fullH || fullW * fullH > MAX_PIXELS) throw Error('Image dimensions exceed the 50 megapixel limit.')
      const resized = maxWidth > 0 && fullW > maxWidth
      const w = resized ? maxWidth : fullW,
        h = resized ? Math.max(1, Math.round((fullH * maxWidth) / fullW)) : fullH
      const indexed = target === 'png' && quality !== 'full'
      const drawn = drawScaled(bitmap, w, h, target, indexed)
      canvas = drawn.canvas
      bitmap.close()
      bitmap = null
      let out
      if (indexed) out = await encodeIndexedPNG(drawn.ctx.getImageData(0, 0, w, h), PNG_COLORS[quality])
      else out = await canvasBlob(canvas, mime[target], QUALITY[quality] / 100)
      if (out.type !== mime[target])
        throw Error('This browser cannot encode ' + target.toUpperCase() + '. Use current Chrome or Edge.')
      const kept = !resized && target === imageFormat(item.path) && out.size >= item.blob.size
      return { out: kept ? item.blob : out, kept, width: fullW, height: fullH, outWidth: w, outHeight: h }
    } finally {
      if (bitmap) bitmap.close()
      if (canvas) {
        canvas.width = 0
        canvas.height = 0
      }
    }
  }
  return {
    enc,
    dec,
    MAX_PIXELS,
    basename,
    ext,
    imageFormat,
    mime,
    pause,
    crc32,
    transform,
    encode,
    QUALITY,
    PNG_COLORS,
  }
}
const { enc, dec, MAX_PIXELS, basename, ext, imageFormat, mime, pause, crc32, transform, encode, QUALITY, PNG_COLORS } =
  encoderKit()

// The worker is started from text, because browsers block worker files when the page is opened from a folder.
const workerSource =
  "'use strict';const kit=(" +
  encoderKit +
  `)()
self.onmessage=async ({data})=>{
 if(typeof OffscreenCanvas==='undefined'||typeof createImageBitmap==='undefined'){self.postMessage({fallback:true});return}
 try{
  const result=await kit.encode({blob:data.blob,path:data.path},data.target,data.quality,data.maxWidth)
  if(result.kept)result.out=null
  self.postMessage(result)
 }catch(e){self.postMessage({error:e.message||'Image encoding failed.'})}
}`

// At most two encoders. Very large photos use the whole pixel allowance.
const pool = [],
  waiters = []
let pixelsInUse = 0,
  workerAllowed = typeof Worker === 'function' && typeof OffscreenCanvas === 'function'
const lanes = (navigator.hardwareConcurrency || 4) >= 4 && (navigator.deviceMemory || 8) > 2 ? 2 : 1
const maxRunningPixels = (navigator.deviceMemory || 8) <= 4 ? 14000000 : 26500000
function allocate() {
  while (waiters.length) {
    const task = waiters[0]
    if (pixelsInUse && pixelsInUse + task.pixels > maxRunningPixels) break
    waiters.shift()
    pixelsInUse += task.pixels
    task.resolve()
  }
}
function closePool() {
  for (const slot of pool) slot.worker.terminate()
  pool.length = 0
}
async function useEncoder(rec, target, quality, maxWidth) {
  const pixels = rec.entry.Width * rec.entry.Height
  await new Promise((resolve) => {
    waiters.push({ pixels, resolve })
    allocate()
  })
  try {
    if (workerAllowed) {
      let slot = pool.find((s) => !s.busy)
      if (!slot) {
        let url
        try {
          url = URL.createObjectURL(new Blob([workerSource], { type: 'text/javascript' }))
          slot = { worker: new Worker(url), busy: false }
          pool.push(slot)
        } catch {
          workerAllowed = false
        } finally {
          if (url) URL.revokeObjectURL(url)
        }
      }
      if (slot) {
        slot.busy = true
        const w = slot.worker
        let result
        try {
          result = await new Promise((resolve) => {
            w.onmessage = (e) => resolve(e.data)
            w.onerror = (e) => {
              e.preventDefault()
              resolve({ fallback: true })
            }
            w.onmessageerror = () => resolve({ fallback: true })
            w.postMessage({ blob: rec.blob, path: rec.path, target, quality, maxWidth })
          })
        } catch {
          result = { fallback: true }
        } finally {
          slot.busy = false
          w.onmessage = null
          w.onmessageerror = null
          w.onerror = null
        }
        if (result.error) throw Error(result.error)
        if (!result.fallback) {
          if (result.kept) result.out = rec.blob
          return result
        }
        workerAllowed = false
      }
    }
    return await encode(rec, target, quality, maxWidth)
  } finally {
    pixelsInUse -= pixels
    allocate()
  }
}
