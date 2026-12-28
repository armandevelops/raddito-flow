// The website audit. It runs on the website that is checked, after a click on the Raddito Audit bookmark.
// It opens the pages in three frames (desktop, tablet, phone), reads what a visitor sees and changes nothing.
// Everything is inside one function, because the bookmark of a saved copy of this page holds the function itself.
function radditoAudit(home) {
  if (document.getElementById('raddito-audit')) return
  const SIZES = {
    desktop: { w: 1440, h: 900, more: [1920, 1280, 1140, 1025] },
    tablet: { w: 820, h: 1100, more: [768] },
    phone: { w: 390, h: 844, more: [360, 320] },
  }
  const MAX_PAGES = 40
  const MAX_PLACES = 25
  // Pictures of the places: for one check at one size, and for the whole report.
  const MAX_SHOTS = 3
  const MAX_ALL_SHOTS = 90
  const OURS = ['elementor', 'elementskit-lite', 'jeg-elementor-kit', 'metform', 'raddito-flow-guard']
  const TOOLS = ['template-kit-export', 'template-kit-import', 'wordpress-importer', 'elementor-pro']
  const PAID =
    /^(elementskit|metform-pro|premium-addons-pro|essential-addons-elementor|happy-elementor-addons-pro|jet-(?!pack)[\w-]+|dynamic-content-for-elementor|master-addons-pro|revslider|js_composer|bdthemes-element-pack|gravityforms|advanced-custom-fields-pro|powerpack-elements|ultimate-elementor|unlimited-elements-for-elementor-premium|royal-elementor-addons-pro|exclusive-addons-elementor-pro|wp-rocket|perfmatters)$/
  const PRO =
    /^(form|login|nav-menu|mega-menu|posts|archive-posts|portfolio|gallery|slides|nested-carousel|loop-grid|loop-carousel|media-carousel|testimonial-carousel|reviews|call-to-action|flip-box|price-table|price-list|countdown|share-buttons|animated-headline|hotspot|lottie|blockquote|table-of-contents|progress-tracker|video-playlist|off-canvas|search|search-form|author-box|post-[\w-]+|theme-[\w-]+|taxonomy-filter|paypal-button|stripe-button|code-highlight|facebook-[\w-]+)$/
  const KNOWN_CLASS =
    /^(elementor|e-|e--|animated|jkit|jeg|ekit|elementskit|metform|mf-|make-column-clickable|swiper|has-|wp-|sticky|shape-|fade|slide|zoom|bounce|flash|pulse|rubber|shake|head|swing|tada|wobble|jello|rotate|roll|light)/i
  const FILLER =
    /lorem ipsum|dolor sit amet|add your heading text here|this is the heading|click edit button to change this text|^(click here|cool number|my skill|your name|enter your title.*|john doe|(list item|item|tab|accordion|toggle) #\d+)$/i
  const TYPOS =
    /\b(teh|recieve[ds]?|seperat(?:e|ed|ely|ion)|occured|definately|accomodat\w+|adress(?:es)?|buisness(?:es)?|enviroment\w*|goverment|independant|succesful\w*|sucess\w*|untill|wich|thier|begining|beleive|commited|convinien\w+|experiance\w*|garantee\w*|gaurantee\w*|maintainance|maintenence|profesional\w*|proffesional\w*|recomend\w*|reccommend\w*|refered|relevent|responsab\w+|tommorow|truely|appartments?|avaliable|availible|calender|catagory|completly|excellant|existance|finaly|freind\w*|imediately|knowlege|neccessary|necesary|noticable|occassion\w*|oportunity|priviledge|questionaire|resturants?|scedule|shedule|suprise\w*|usefull|writting|alot)\b/i
  const BRITISH =
    /\b((?:col|fav|flav|behavi|neighb|harb|lab|hon|hum|endeav|sav)our\w*|(?:cent|met|theat|lit|fib)re[ds]?|(?:organ|real|special|personal|optim|custom|minim|maxim|recogn|modern|final|priorit|util)is(?:e|es|ed|er|ers|ing|ation|ations)|analys(?:e|ed|es|ing)(?<!analyses)|enquir(?:y|ies|e|es|ed|ing)|programmes?|travell(?:er|ers|ing|ed)|cancell(?:ed|ing)|cosy|grey|tyres?|kerbs?|jewellery|storeys?|licences?|defence|whilst|car parks?|postcodes?|aluminium|plasterboard|moulds?|mouldings?)\b/i
  const SOCIAL =
    /(?:^|\.)(facebook|instagram|twitter|x|linkedin|youtube|pinterest|tiktok|wa|whatsapp|t|telegram|behance|dribbble|threads|snapchat|vimeo)\.(?:com|me|net)$/
  const SOCIAL_NAME =
    /facebook|instagram|linkedin|youtube|twitter|pinterest|tiktok|whatsapp|telegram|behance|dribbble|vimeo|social|share|\bx\b/i
  const SLIDER = '.swiper,.slick-slider,[class*="marquee"],[class*="carousel"],[class*="slider"],[class*="ticker"]'
  const TEXT_WIDGETS =
    ':is(.elementor-widget-text-editor,.elementor-widget-heading,.elementor-widget-icon-box,.elementor-widget-image-box,.elementor-widget-button)'

  // ---- Time, also in a tab that nobody looks at ----
  // Browsers draw nothing in a hidden tab, and its timers come once a second. A worker keeps the right time there.
  const bells = new Map()
  let lastBell = 0
  let clock = null
  const ring = (id) => {
    bells.get(id)?.()
    bells.delete(id)
  }
  try {
    const code = 'onmessage = (e) => setTimeout(() => postMessage(e.data[0]), e.data[1])'
    clock = new Worker(URL.createObjectURL(new Blob([code], { type: 'text/javascript' })))
    clock.onmessage = (e) => ring(e.data)
    // Some websites allow no worker.
    clock.onerror = () => {
      clock = null
      for (const id of [...bells.keys()]) ring(id)
    }
  } catch {}
  const wait = (ms) =>
    new Promise((done) => {
      if (!clock) return setTimeout(done, ms)
      bells.set(++lastBell, done)
      clock.postMessage([lastBell, ms])
    })
  // What a page gets from a browser that draws: animation frames, news about what comes into view, and new sizes.
  // Every page in the frames gets them from here, so that the result is the same in front and in the back.
  const drawnPages = new Map()
  function drawFor(win) {
    const calls = new Map()
    const watchers = new Set()
    let last = 0
    win.requestAnimationFrame = (fn) => {
      calls.set(++last, fn)
      return last
    }
    win.cancelAnimationFrame = (id) => calls.delete(id)
    const run = (fn, ...rest) => {
      try {
        fn(...rest)
      } catch (err) {
        win.reportError?.(err)
      }
    }
    class Watcher {
      constructor(fn) {
        this.fn = fn
        this.list = new Map()
        watchers.add(this)
      }
      observe(el) {
        if (!this.list.has(el)) this.list.set(el, null)
        watchers.add(this)
      }
      unobserve(el) {
        this.list.delete(el)
      }
      disconnect() {
        this.list.clear()
        watchers.delete(this)
      }
      takeRecords() {
        return []
      }
      look() {
        const news = []
        for (const [el, before] of this.list) {
          const now = this.read(el)
          if (now.key === before) continue
          this.list.set(el, now.key)
          news.push(now.entry)
        }
        if (news.length) run(this.fn, news, this)
      }
    }
    win.IntersectionObserver = class IntersectionObserver extends Watcher {
      constructor(fn, options = {}) {
        super(fn)
        this.root = options.root || null
        this.rootMargin = options.rootMargin || '0px'
        this.thresholds = [options.threshold ?? 0].flat()
        const m = this.rootMargin.trim().split(/\s+/)
        this.margins = [m[0], m[1] ?? m[0], m[2] ?? m[0], m[3] ?? m[1] ?? m[0]]
      }
      read(el) {
        const box = el.getBoundingClientRect()
        const area = this.root?.getBoundingClientRect?.() || new DOMRect(0, 0, win.innerWidth, win.innerHeight)
        const more = this.margins.map((v, i) =>
          v.endsWith('%') ? (px(v) / 100) * (i % 2 ? area.width : area.height) : px(v),
        )
        const left = Math.max(box.left, area.left - more[3])
        const right = Math.min(box.right, area.right + more[1])
        const top = Math.max(box.top, area.top - more[0])
        const bottom = Math.min(box.bottom, area.bottom + more[2])
        const isIntersecting = el.isConnected && el.getClientRects().length > 0 && right >= left && bottom >= top
        const size = box.width * box.height
        const seenSize = isIntersecting ? (right - left) * (bottom - top) : 0
        const intersectionRatio = size ? seenSize / size : Number(isIntersecting)
        const step = this.thresholds.filter((v) => intersectionRatio >= v).length
        return {
          key: isIntersecting + '|' + (isIntersecting ? step : 0),
          entry: {
            target: el,
            time: win.performance.now(),
            isIntersecting: isIntersecting && step > 0,
            intersectionRatio,
            boundingClientRect: box,
            intersectionRect: isIntersecting ? new DOMRect(left, top, right - left, bottom - top) : new DOMRect(),
            rootBounds: area,
          },
        }
      }
    }
    win.ResizeObserver = class ResizeObserver extends Watcher {
      read(el) {
        const s = win.getComputedStyle(el)
        const w = Math.max(0, el.clientWidth - px(s.paddingLeft) - px(s.paddingRight)) || 0
        const h = Math.max(0, el.clientHeight - px(s.paddingTop) - px(s.paddingBottom)) || 0
        const border = [{ inlineSize: el.offsetWidth || 0, blockSize: el.offsetHeight || 0 }]
        const content = [{ inlineSize: w, blockSize: h }]
        return {
          key: w + '|' + h + '|' + border[0].inlineSize + '|' + border[0].blockSize,
          entry: {
            target: el,
            contentRect: new DOMRect(px(s.paddingLeft), px(s.paddingTop), w, h),
            borderBoxSize: border,
            contentBoxSize: content,
            devicePixelContentBoxSize: content,
          },
        }
      }
    }
    for (const [name, value] of [
      ['hidden', false],
      ['visibilityState', 'visible'],
    ])
      Object.defineProperty(win.document, name, { configurable: true, get: () => value })
    drawnPages.set(win, () => {
      const now = [...calls.values()]
      calls.clear()
      const time = win.performance.now()
      for (const fn of now) run(fn, time)
      for (const w of [...watchers]) w.look()
    })
  }
  async function keepDrawing() {
    for (let n = 0; !stopped; n++) {
      for (const [win, draw] of drawnPages) {
        try {
          if (win.closed || !win.document?.defaultView) drawnPages.delete(win)
          else draw()
        } catch {
          drawnPages.delete(win)
        }
      }
      await wait(16)
    }
  }
  // Moving parts go to their end at once. What moves for ever stays as it is.
  function finishMoves(doc) {
    for (const a of doc.getAnimations?.() || [])
      try {
        a.finish()
      } catch {}
  }
  // Two drawn pictures. A slow computer needs longer for them, so they are drawn here and not only awaited.
  async function drawn(win) {
    for (let i = 0; i < 2; i++) {
      await wait(25)
      drawnPages.get(win)?.()
    }
    finishMoves(win.document)
  }
  const short = (text, max = 70) => {
    const t = String(text || '')
      .replace(/\s+/g, ' ')
      .trim()
    return t.length > max ? t.slice(0, max - 1).trim() + '…' : t
  }
  const letters = (text) => text.toLowerCase().replace(/[^a-z0-9]/g, '')
  const mb = (n) => (n / 1e6).toFixed(1) + ' MB'
  const px = (value) => parseFloat(value) || 0

  // What was found: a list of places for each check. The Raddito Flow page knows the texts of the checks.
  const hits = {}
  const ran = new Set()
  const seen = new Set()
  const shots = []
  const pictured = new Map()
  const toPicture = []
  function hit(id, c, el, more = {}) {
    const place = { size: c?.size || '', w: c?.w || 0, ...where(c, el), ...more }
    if (place.text == null) place.text = el ? short(el.innerText || el.alt || el.getAttribute?.('aria-label')) : ''
    // The header and footer are on every page, so one page is enough.
    const spot = place.part === 'Header' || place.part === 'Footer' ? place.part : place.page
    const key = [id, place.size, spot, place.id, place.text, place.note, place.url].join('|')
    if (seen.has(key)) return
    seen.add(key)
    const list = (hits[id] ||= { n: 0, places: [] })
    list.n++
    // Each size keeps its own places, so that a long desktop list does not hide the phone.
    if (list.places.filter((p) => p.size === place.size).length >= MAX_PLACES) return
    list.places.push(place)
    // The same thing on several pages is one line in the report, so it needs one picture.
    const line = [id, place.size, place.w, place.part, place.text, place.note].join('|')
    const sort = id + '|' + place.size + '|' + place.w
    if (!el || pictured.has(line)) return
    pictured.set(line, 1)
    toPicture.push({ place, el, sort })
  }
  function where(c, el) {
    if (!c) return { page: -1, part: '', id: '', kind: '' }
    const box = el?.closest?.('.elementor-element[data-id]')
    const root = el?.closest?.('[data-elementor-id]')
    let part = ''
    if (root && c.main && root !== c.main)
      part = c.main.contains(root) ? 'Form' : root.compareDocumentPosition(c.main) & 4 ? 'Header' : 'Footer'
    // A page without a design has only a header and a footer.
    else if (root && !c.main)
      part = root.closest('[class*="footer"]') || root.querySelector('footer') ? 'Footer' : 'Header'
    const kind = box ? (box.dataset.widget_type || 'container').split('.')[0] : ''
    return { page: c.page, part, id: box?.dataset.id || '', kind }
  }

  // ---- The window over the website: progress and the three frames ----
  const host = document.createElement('div')
  host.id = 'raddito-audit'
  host.style.cssText = 'all:initial;position:fixed;inset:0;z-index:2147483647'
  const shadow = host.attachShadow({ mode: 'open' })
  shadow.innerHTML = `<style>
    *{box-sizing:border-box}
    .all{height:100%;background:#f6f7fb;color:#171927;font:14px/1.5 Inter,"Segoe UI",system-ui,sans-serif;display:flex;flex-direction:column;overflow:hidden}
    .top{background:#fff;border-bottom:1px solid #e2e5ed;padding:16px 24px;display:flex;gap:20px;align-items:center}
    .info{flex:1;min-width:0}
    b{display:block;font-size:16px;font-weight:650;letter-spacing:-.3px}
    p{margin:2px 0 0;color:#666e82;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    button{font:600 13.5px Inter,"Segoe UI",system-ui,sans-serif;height:42px;padding:0 17px;border-radius:9px;border:1px solid #dadde8;background:#fff;color:#171927;cursor:pointer;white-space:nowrap}
    button:hover{border-color:#b8b4f8;color:#4f45f1}
    button.solid{background:#4f45f1;border-color:#4f45f1;color:#fff}
    button.solid:hover{background:#4036d6;color:#fff}
    button:focus-visible{outline:3px solid #bbb8ff;outline-offset:2px}
    progress{display:block;width:100%;height:5px;appearance:none;border:0;background:#e6e7ef}
    progress::-webkit-progress-bar{background:#e6e7ef}
    progress::-webkit-progress-value{background:#4f45f1;transition:width .3s}
    progress::-moz-progress-bar{background:#4f45f1}
    .stage{flex:1;min-height:0;display:flex;justify-content:center;align-items:flex-start;gap:24px;padding:20px 24px}
    .size small{display:block;color:#666e82;font-size:12px;margin-bottom:6px}
    .screen{overflow:hidden;border-radius:10px;background:#fff;box-shadow:0 0 0 1px #e2e5ed,0 8px 30px #191a4114}
    iframe{border:0;display:block;transform-origin:0 0;background:#fff;pointer-events:none}
    [hidden]{display:none!important}
  </style><div class="all" role="dialog" aria-modal="true" aria-label="Raddito audit">
    <div class="top"><div class="info"><b id="title">Raddito audit</b><p id="note" role="status"></p></div><button id="go" class="solid" hidden></button><button id="stop">বন্ধ করুন</button></div>
    <progress id="bar" max="1" value="0"></progress><div class="stage" id="stage"></div></div>`
  const part = (id) => shadow.getElementById(id)
  const frames = {}
  let stopped = false
  const titleBefore = document.title
  function say(title, note, value) {
    if (title) part('title').textContent = title
    // The name of the tab shows how far it is.
    if (title) document.title = title + ' · Raddito Audit'
    part('note').textContent = note
    if (value != null) part('bar').value = value
    tell({ raddito: 'progress', note: title ? title + ' · ' + note : note })
  }
  function close() {
    stopped = true
    window.removeEventListener('message', listen)
    clock?.terminate()
    document.title = titleBefore
    host.remove()
  }
  part('stop').onclick = close
  function stage() {
    const room = { w: window.innerWidth - 100, h: window.innerHeight - 160 }
    const wide = SIZES.desktop.w + SIZES.tablet.w + SIZES.phone.w
    const scale = Math.max(0.1, Math.min(room.w / wide, room.h / SIZES.tablet.h))
    for (const [name, size] of Object.entries(SIZES)) {
      const box = document.createElement('div')
      box.className = 'size'
      const label = document.createElement('small')
      label.textContent = { desktop: 'Desktop', tablet: 'Tablet', phone: 'Phone' }[name] + ' ' + size.w + ' px'
      const screen = document.createElement('div')
      screen.className = 'screen'
      screen.style.cssText = `width:${size.w * scale}px;height:${size.h * scale}px`
      const frame = document.createElement('iframe')
      frame.style.cssText = `width:${size.w}px;height:${size.h}px;transform:scale(${scale})`
      frame.tabIndex = -1
      screen.append(frame)
      box.append(label, screen)
      part('stage').append(box)
      frames[name] = frame
    }
  }

  // ---- The way to the Raddito Flow page: the tab that opened this one, or a new one at the end ----
  const target = home ? new URL(home).origin : '*'
  let page = window.opener && !window.opener.closed ? window.opener : null
  let linked = false
  let report = null
  function tell(message) {
    if (page) page.postMessage(message, target)
  }
  function listen(e) {
    if (e.source !== page || (home && e.origin !== target)) return
    if (e.data?.raddito !== 'ready') return
    linked = true
    if (report) tell({ raddito: 'report', report })
  }
  window.addEventListener('message', listen)

  const goOn = () => {
    if (stopped) throw Error('stopped')
  }
  async function pool(jobs, work, size = 6) {
    const list = [...jobs]
    await Promise.all(
      Array.from({ length: size }, async () => {
        while (list.length && !stopped) await work(list.shift())
      }),
    )
  }

  // ---- Which site and which pages ----
  const site = {
    base: '',
    name: '',
    tagline: '',
    icon: '',
    wordpress: false,
    themes: new Set(),
    plugins: new Set(),
    fonts: new Map(),
  }
  const pages = []
  const texts = []
  let rest = ''
  const clean = (url) => {
    const u = new URL(url, location.href)
    u.hash = ''
    return u.href
  }
  const inside = (url) => {
    try {
      const u = new URL(url, location.href)
      return u.origin === location.origin && (u.href + '/').startsWith(site.base)
    } catch {
      return false
    }
  }
  const isPage = (url) => {
    if (!inside(url)) return false
    const { pathname, search } = new URL(url, location.href)
    if (search && !/^\?(page_id|p)=\d+$/.test(search)) return false
    return !/\/(wp-[\w-]+|feed|category|tag|author)(\/|$)|\/page\/\d|\.(?!php)\w{2,5}$/.test(pathname)
  }
  async function api(path, query = '') {
    if (!rest) return null
    try {
      const r = await fetch(rest + path + (query ? (rest.includes('?') ? '&' : '?') + query : ''), {
        credentials: 'omit',
      })
      return r.ok ? await r.json() : null
    } catch {
      return null
    }
  }
  const plain = (html) => new DOMParser().parseFromString(String(html || ''), 'text/html').body.textContent.trim()

  async function findPages() {
    rest = document.querySelector('link[rel="https://api.w.org/"]')?.href || ''
    const asset = [...document.querySelectorAll('[src*="/wp-content/"],[href*="/wp-content/"]')]
      .map((n) => n.src || n.href)
      .find((u) => typeof u === 'string' && u.startsWith(location.origin))
    site.wordpress = !!(rest || asset)
    if (rest) site.base = rest.replace(/(wp-json\/?|index\.php\?.*|\?.*)$/, '')
    else if (asset) {
      site.base = asset.split('/wp-content/')[0] + '/'
      rest = site.base + 'wp-json/'
    } else site.base = location.origin + '/'
    const about = await api('', '_fields=name,description,namespaces,site_icon_url')
    if (about) {
      site.name = plain(about.name)
      site.tagline = plain(about.description)
      site.icon = about.site_icon_url || ''
      for (const name of about.namespaces || []) {
        const first = String(name).split('/')[0]
        if (
          !/^(oembed|wp|wp-[\w-]+|mcp|jkit|elementskit|metform|wpmet|metst|mst|raddito[\w-]*|elementor(?!-mcp)[\w-]*)$/.test(
            first,
          )
        )
          site.plugins.add(first)
      }
    }
    const list = new Map()
    const add = (url, title = '', id = 0) => {
      const key = clean(url)
      if (!list.has(key)) list.set(key, { url: key, title, id })
    }
    add(site.base, 'Home')
    const posts = new Set(((await api('wp/v2/posts', 'per_page=100&_fields=link')) || []).map((p) => clean(p.link)))
    const made = await api('wp/v2/pages', 'per_page=100&_fields=id,link,title&orderby=menu_order&order=asc')
    // The newest pages come first in WordPress. The order in which they were made reads better.
    for (const p of (made || []).sort((a, b) => a.id - b.id)) {
      if (clean(p.link) === clean(site.base))
        Object.assign(list.get(clean(site.base)), { id: p.id, title: plain(p.title?.rendered) || 'Home' })
      else add(p.link, plain(p.title?.rendered), p.id)
    }
    // Pages that the site does not list, for example when its list is switched off.
    if (!made) for (const a of document.links) if (isPage(a.href) && !posts.has(clean(a.href))) add(a.href)
    if (isPage(location.href)) add(location.href, titleBefore)
    pages.push(...[...list.values()].slice(0, MAX_PAGES))
    site.more = Math.max(0, list.size - pages.length)
    site.posts = posts
  }

  // ---- One page in one frame ----
  function load(frame, url) {
    const errors = []
    return new Promise((done) => {
      // The window of a frame stays the same from page to page, so a new page is known by its document.
      let known = frame.contentDocument
      const watch = () => {
        try {
          const win = frame.contentWindow
          const doc = frame.contentDocument
          if (!doc || doc === known || doc.URL === 'about:blank') return
          known = doc
          win.alert = win.confirm = win.prompt = () => undefined
          drawFor(win)
          win.addEventListener('error', (e) => e.message && errors.push(short(e.message, 140)))
        } catch {}
      }
      let open = true
      const end = () => {
        if (!open) return
        open = false
        let doc = null
        try {
          doc = frame.contentDocument
        } catch {}
        done({ win: frame.contentWindow, doc, errors })
      }
      ;(async () => {
        for (const start = Date.now(); open && !stopped && Date.now() - start < 40000; await wait(3)) watch()
        end()
      })()
      frame.onload = end
      frame.src = url
    })
  }
  const scroll = (win, y) => {
    win.scrollTo({ top: y, behavior: 'instant' })
    win.dispatchEvent(new win.Event('scroll'))
  }
  async function settle(c) {
    const { win, doc } = c
    // The admin bar of somebody who is signed in is no part of the website. This only changes the copy in the frame.
    doc.getElementById('wpadminbar')?.remove()
    const style = doc.createElement('style')
    // Phones and tablets show no scroll bar beside the page.
    style.textContent =
      'html{scroll-behavior:auto!important;scrollbar-width:none!important;margin-top:0!important}::-webkit-scrollbar{display:none!important}'
    doc.head.append(style)
    for (const img of doc.querySelectorAll('img[loading="lazy"]')) img.loading = 'eager'
    await Promise.race([doc.fonts.ready, wait(4000)])
    // Entrance animations start when a part comes into view.
    for (let y = 0; y < doc.documentElement.scrollHeight; y += win.innerHeight * 0.7) {
      scroll(win, y)
      await drawn(win)
    }
    await Promise.race([
      Promise.all(
        [...doc.images].filter((i) => !i.complete).map((i) => new Promise((r) => (i.onload = i.onerror = r))),
      ),
      wait(6000),
    ])
    for (const el of [...doc.querySelectorAll('.elementor-invisible')].slice(0, 80)) {
      if (!el.checkVisibility()) continue
      el.scrollIntoView({ block: 'center', behavior: 'instant' })
      await drawn(win)
    }
    // Some entrances start a little later.
    await wait(600)
    for (let i = 0; i < 12 && [...doc.querySelectorAll('.elementor-invisible')].some((el) => el.checkVisibility()); i++)
      await wait(200)
    await drawn(win)
    scroll(win, 0)
    await drawn(win)
  }
  function context(name, n, loaded) {
    const { win, doc } = loaded
    const id = doc.body.className.match(/(?:page-id|postid)-(\d+)/)?.[1]
    const main =
      (id && doc.querySelector(`[data-elementor-id="${id}"]`)) || doc.querySelector('[data-elementor-type="wp-page"]')
    const c = {
      size: name,
      w: SIZES[name].w,
      page: n,
      win,
      doc,
      main,
      css: (el, pseudo) => win.getComputedStyle(el, pseudo),
    }
    c.vw = doc.documentElement.clientWidth
    return c
  }

  // ---- Pictures of the places ----
  // A script cannot take a photo of a page. So the part around the place is drawn again: a copy of the page goes into
  // an SVG together with its styles, fonts and images, and the browser paints this SVG on a canvas.
  const EMPTY = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=='
  const dataUrls = new Map()
  const once = (key, make) => {
    if (!dataUrls.has(key))
      dataUrls.set(
        key,
        make().catch(() => ''),
      )
    return dataUrls.get(key)
  }
  const readFile = (url) =>
    once(url, async () => {
      const r = await fetch(url)
      if (!r.ok) return ''
      const blob = await r.blob()
      return new Promise((done) => {
        const reader = new FileReader()
        reader.onload = () => done(reader.result)
        reader.onerror = () => done('')
        reader.readAsDataURL(blob)
      })
    })
  // An image in the size that a picture needs.
  async function shrink(src, max) {
    const img = new Image()
    img.src = src
    await Promise.race([img.decode(), wait(8000)])
    const scale = Math.min(1, max / img.naturalWidth)
    const canvas = document.createElement('canvas')
    canvas.width = Math.max(1, Math.round(img.naturalWidth * scale))
    canvas.height = Math.max(1, Math.round(img.naturalHeight * scale))
    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height)
    return canvas
  }
  const readImage = (url) =>
    /^data:/.test(url)
      ? url
      : /\.svg(\?|$)/i.test(url)
        ? readFile(url)
        : once('small ' + url, async () => (await shrink(url, 1000)).toDataURL('image/webp', 0.8))
  const urlsOf = (value) => [...String(value).matchAll(/url\(\s*(["']?)(.*?)\1\s*\)/g)].map((m) => m[2])

  // All styles of a page as one text. Each file in it has a number, so that only the needed ones are put in.
  const styleTexts = new WeakMap()
  async function readStyles(c) {
    if (styleTexts.has(c.doc)) return styleTexts.get(c.doc)
    const parts = await Promise.all(
      [...c.doc.styleSheets].map(async (sheet) => {
        const node = sheet.ownerNode
        const base = sheet.href || c.doc.baseURI
        let text = sheet.href ? '' : node?.textContent || ''
        if (sheet.href)
          try {
            text = await (await fetch(sheet.href)).text()
          } catch {}
        text = text
          .replace(/\/\*[^]*?\*\//g, '')
          .replace(/@(charset|import)[^;]*;/g, '')
          .replace(/url\(\s*(["']?)(.*?)\1\s*\)/g, (all, q, url) => {
            if (/^(data:|#)/.test(url)) return all
            try {
              return 'url("' + new URL(url, base).href + '")'
            } catch {
              return 'none'
            }
          })
        return sheet.media?.mediaText ? '@media ' + sheet.media.mediaText + '{' + text + '}' : text
      }),
    )
    let css = parts.join('\n')
    const face = (f) =>
      [
        f.family.replace(/["']/g, ''),
        String(f.weight || 400)
          .replace('normal', 400)
          .replace('bold', 700),
        f.style || 'normal',
        (f.range || 'U+0-10FFFF').replace(/\s/g, '').toUpperCase(),
      ].join('|')
    const loaded = new Set(
      [...c.doc.fonts]
        .filter((f) => f.status === 'loaded')
        .map((f) => face({ family: f.family, weight: f.weight, style: f.style, range: f.unicodeRange })),
    )
    const fonts = []
    css = css.replace(/@font-face\s*{[^}]*}/g, (rule) => {
      const get = (name) => rule.match(new RegExp('[{;\\s]' + name + '\\s*:\\s*([^;}]+)'))?.[1].trim() || ''
      const f = {
        family: get('font-family'),
        weight: get('font-weight'),
        style: get('font-style'),
        range: get('unicode-range'),
      }
      const file = urlsOf(rule).find((u) => /\.woff2/i.test(u)) || urlsOf(rule).find((u) => /\.(woff|ttf|otf)/i.test(u))
      if (file && loaded.has(face(f))) fonts.push({ ...f, file })
      return ''
    })
    const faces = await Promise.all(
      fonts.slice(0, 24).map(async (f) => {
        const data = await readFile(f.file)
        return data
          ? `@font-face{font-family:${f.family};font-weight:${f.weight || 400};font-style:${f.style || 'normal'};${f.range ? 'unicode-range:' + f.range + ';' : ''}src:url("${data}")}`
          : ''
      }),
    )
    const files = []
    css = css.replace(/url\("(https?:[^"]*)"\)/g, (all, url) => 'url("§' + (files.push(url) - 1) + '§")')
    const done = { css, faces: faces.join('\n'), files }
    styleTexts.set(c.doc, done)
    return done
  }

  async function drawView(c, top, height) {
    const { doc, win } = c
    const styles = await readStyles(c)
    const copy = doc.documentElement.cloneNode(true)
    const near = (r) => r.bottom + win.scrollY > top - 50 && r.top + win.scrollY < top + height + 50 && r.width > 0
    const wanted = new Set()
    const real = doc.body.querySelectorAll('*')
    const twins = copy.querySelector('body').querySelectorAll('*')
    const images = []
    real.forEach((el, i) => {
      const twin = twins[i]
      const r = el.getBoundingClientRect()
      const inView = near(r)
      if (inView)
        for (const s of [c.css(el), c.css(el, '::before'), c.css(el, '::after')])
          for (const value of [s.backgroundImage, s.maskImage])
            if (value && value !== 'none') for (const url of urlsOf(value)) wanted.add(url)
      const name = el.localName
      if (/^(img|iframe|video|canvas|object|embed)$/.test(name)) {
        // The place of an image stays the same, also when the image itself is not drawn.
        twin.style.setProperty('width', el.offsetWidth + 'px', 'important')
        twin.style.setProperty('height', el.offsetHeight + 'px', 'important')
        for (const a of ['srcset', 'sizes', 'loading', 'src', 'poster', 'data']) twin.removeAttribute(a)
        if (name === 'img') {
          twin.setAttribute('src', EMPTY)
          if (inView && el.naturalWidth) images.push([twin, el.currentSrc || el.src])
        }
      }
      // A section keeps its height, so that a small difference does not move everything below it.
      if (el.matches('.e-con.e-parent')) twin.style.setProperty('height', el.offsetHeight + 'px', 'important')
    })
    const data = new Map()
    await Promise.all([
      ...[...wanted].map(async (url) => data.set(url, await readImage(url))),
      ...images.map(async ([twin, url]) => twin.setAttribute('src', (await readImage(url)) || EMPTY)),
    ])
    const fill = (text) =>
      text.replace(/url\(\s*(["']?)(.*?)\1\s*\)/g, (all, q, url) => {
        if (/^(data:|#)/.test(url)) return all
        const full = url[0] === '§' ? styles.files[parseInt(url.slice(1))] : new URL(url, doc.baseURI).href
        return 'url("' + (data.get(full) || EMPTY) + '")'
      })
    copy.querySelector('head')?.remove()
    for (const el of copy.querySelectorAll('script,noscript,style,link,template,meta')) el.remove()
    // An SVG is strict XML: comments with "--" and names that only HTML allows would break it.
    const walk = doc.createTreeWalker(copy, 128)
    const comments = []
    while (walk.nextNode()) comments.push(walk.currentNode)
    for (const n of comments) n.remove()
    for (const el of copy.querySelectorAll('*')) if (/[^\w-]/.test(el.localName)) el.remove()
    for (const el of [copy, ...copy.querySelectorAll('*')])
      for (const a of [...el.attributes]) {
        if (!a.namespaceURI && !/^[a-z_][\w.-]*$/i.test(a.name)) el.removeAttributeNode(a)
        else if (/^(on|data-(settings|elementor-(?!device)))/.test(a.name)) el.removeAttribute(a.name)
        else if (a.name === 'style' && a.value.includes('url(')) a.value = fill(a.value)
      }
    const style = doc.createElement('style')
    style.textContent =
      styles.faces +
      fill(styles.css) +
      '*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}' +
      `html{display:block!important;position:relative!important;margin:0!important;width:${c.vw}px!important;height:${height}px!important;overflow:hidden!important}` +
      `body{position:absolute!important;left:0!important;top:${-top}px!important;width:${c.vw}px!important;height:${doc.body.offsetHeight}px!important}`
    copy.prepend(style)
    const xml = new XMLSerializer().serializeToString(copy).replace(/[\x00-\x08\x0b\x0c\x0e-\x1f]/g, '')
    const svg =
      `<svg xmlns="http://www.w3.org/2000/svg" width="${c.vw}" height="${height}" viewBox="0 0 ${c.vw} ${height}" style="font-size:${c.css(doc.documentElement).fontSize}">` +
      `<foreignObject x="0" y="0" width="${c.vw}" height="${height}">${xml}</foreignObject></svg>`
    const img = new Image()
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg)
    await Promise.race([img.decode(), wait(10000)])
    if (!img.naturalWidth) return null
    // Desktop pictures are made a little smaller. Phone pictures stay sharp.
    const scale = Math.min(1, 1100 / c.vw)
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(c.vw * scale)
    canvas.height = Math.round(height * scale)
    const pen = canvas.getContext('2d')
    pen.fillStyle = '#fff'
    pen.fillRect(0, 0, canvas.width, canvas.height)
    pen.drawImage(img, 0, 0, canvas.width, canvas.height)
    return keepShot(canvas)
  }
  async function keepShot(canvas) {
    const blob = await new Promise((done) => canvas.toBlob(done, 'image/webp', 0.75))
    return blob ? shots.push({ blob, w: canvas.width, h: canvas.height }) - 1 : null
  }
  // The places that were found since the last call, on the page as it is now.
  async function takePictures(c) {
    const { win, doc } = c
    c.vw = doc.documentElement.clientWidth
    const height = win.innerHeight
    const last = Math.max(0, doc.documentElement.scrollHeight - height)
    const jobs = toPicture
      .splice(0)
      .filter((j) => j.el.isConnected && j.el.ownerDocument === doc)
      .map((j) => {
        const r = j.el.getBoundingClientRect()
        return { ...j, x: r.left + win.scrollX, y: r.top + win.scrollY, w: r.width, h: r.height }
      })
      .filter((j) => j.w > 0 && j.h > 0)
      .sort((a, b) => a.y - b.y)
    let view = null
    for (const j of jobs) {
      if (stopped) return
      const tall = Math.min(j.h, height)
      // Places close to each other share one picture.
      if (!view || j.y < view.top || j.y + tall > view.top + height) {
        if (shots.length >= MAX_ALL_SHOTS) return
        if ((pictured.get(j.sort) || 0) >= MAX_SHOTS) continue
        pictured.set(j.sort, (pictured.get(j.sort) || 0) + 1)
        const top = Math.round(Math.min(last, Math.max(0, j.y - Math.max(0, (height - tall) / 3))))
        view = { top, shot: null }
        try {
          view.shot = await drawView(c, top, height)
        } catch (err) {
          console.warn('Raddito Audit: no picture', err)
        }
      }
      if (view.shot == null) continue
      const left = Math.max(0, j.x)
      const up = Math.max(0, j.y - view.top)
      j.place.shot = view.shot
      j.place.mark = [
        left / c.vw,
        up / height,
        Math.max(0, Math.min(c.vw, j.x + j.w) - left) / c.vw,
        Math.max(0, Math.min(height, j.y - view.top + j.h) - up) / height,
      ]
    }
  }
  // Places that are only an image, such as a file that is too heavy.
  async function takePhotos() {
    const known = new Map()
    for (const { places } of Object.values(hits))
      for (const p of places
        .filter((x) => x.shot == null && /\.(webp|png|jpe?g|gif|avif)$/i.test(x.url || ''))
        .slice(0, 8)) {
        if (!known.has(p.url)) {
          if (stopped || shots.length >= MAX_ALL_SHOTS + 30) return
          known.set(p.url, await shrink(p.url, 1000).then(keepShot, () => null))
        }
        if (known.get(p.url) != null) p.shot = known.get(p.url)
      }
  }

  // The part of the page in which an element can be seen.
  function clip(c, el) {
    const box = { left: 0, right: c.vw, top: -1e7, bottom: 1e7, scrolls: false, by: null }
    for (let p = el; p && p !== c.doc.body; p = p.parentElement) {
      const s = c.css(p)
      if (s.overflowX === 'visible' && s.overflowY === 'visible') continue
      const r = p.getBoundingClientRect()
      if (/auto|scroll/.test(s.overflowX + s.overflowY)) box.scrolls = true
      if (r.left > box.left) box.left = r.left
      if (r.right < box.right) {
        box.right = r.right
        box.by = p
      }
      box.top = Math.max(box.top, r.top)
      box.bottom = Math.min(box.bottom, r.bottom)
    }
    return box
  }
  // All texts that a visitor sees, each with its place on the page.
  function readTexts(c) {
    const blocks = new Map()
    const walk = c.doc.createTreeWalker(c.doc.body, 4)
    const range = c.doc.createRange()
    while (walk.nextNode()) {
      const n = walk.currentNode
      if (!n.nodeValue.trim()) continue
      let el = n.parentElement
      if (el.closest('script,style,noscript,template,select,option,svg,textarea,iframe')) continue
      while (c.css(el).display === 'inline' && el.parentElement !== c.doc.body) el = el.parentElement
      if (!blocks.has(el)) blocks.set(el, [])
      blocks.get(el).push(n)
    }
    const list = []
    for (const [el, nodes] of blocks) {
      if (!el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true })) continue
      const r = { left: 1e7, top: 1e7, right: -1e7, bottom: -1e7 }
      for (const n of nodes) {
        range.selectNodeContents(n)
        const b = range.getBoundingClientRect()
        if (!b.width) continue
        r.left = Math.min(r.left, b.left)
        r.top = Math.min(r.top, b.top)
        r.right = Math.max(r.right, b.right)
        r.bottom = Math.max(r.bottom, b.bottom)
      }
      if (r.right - r.left < 2) continue
      const box = clip(c, el)
      // Closed answers, hidden menus and texts for screen readers only.
      const w = Math.min(r.right, box.right) - Math.max(r.left, box.left)
      const h = Math.min(r.bottom, box.bottom) - Math.max(r.top, box.top)
      if (w < 3 || h < 3) continue
      const text = nodes
        .map((n) => n.nodeValue)
        .join(' ')
        .replace(/\s+/g, ' ')
        .trim()
      list.push({ el, text, r, box, s: c.css(el), size: px(c.css(el).fontSize) })
    }
    return list
  }
  const area = (r) => Math.max(0, r.right - r.left) * Math.max(0, r.bottom - r.top)

  // ---- Checks for each size: does the page fit? ----
  function checkFit(c, list) {
    ran.add('overflow').add('cut').add('overlap').add('hidden').add('distorted').add('edge')
    checkOverflow(c)
    for (const t of list) {
      const tall = t.size * 0.35
      const { r, box } = t
      // Very large letters have empty space at their sides.
      const side = Math.max(3, t.size * 0.08)
      const outX = r.right > box.right + side || r.left < box.left - side
      const outY = r.bottom > box.bottom + tall || r.top < box.top - tall
      // A very large name at the end of the page is often cut on purpose.
      const sign = !outX && t.size > c.vw * 0.1 && where(c, t.el).part === 'Footer'
      const meant =
        sign || box.scrolls || t.s.textOverflow === 'ellipsis' || t.s.webkitLineClamp !== 'none' || t.el.closest(SLIDER)
      if ((outX || outY) && !meant) hit('cut', c, t.el, { text: short(t.text) })
      else if (c.size !== 'desktop' && !t.el.closest(SLIDER) && !box.scrolls && (r.left < 8 || r.right > c.vw - 8))
        hit('edge', c, t.el, { text: short(t.text) })
    }
    const pinned = (el) => {
      for (let p = el; p && p !== c.doc.body; p = p.parentElement) if (c.css(p).position === 'fixed') return true
      return false
    }
    const free = list
      .filter((t) => !t.el.closest(SLIDER + ',[aria-hidden="true"]') && !pinned(t.el))
      .sort((a, b) => a.r.top - b.r.top)
    // Letters are lower than their line, so lines that only touch do not count.
    const core = (t) => {
      const trim = Math.min((t.r.bottom - t.r.top) * 0.25, t.size * 0.3)
      return { left: t.r.left, right: t.r.right, top: t.r.top + trim, bottom: t.r.bottom - trim }
    }
    for (let i = 0; i < free.length; i++) {
      const a = core(free[i])
      for (let j = i + 1; j < free.length && free[j].r.top < a.bottom; j++) {
        if (free[i].el.contains(free[j].el) || free[j].el.contains(free[i].el)) continue
        const b = core(free[j])
        const both = {
          left: Math.max(a.left, b.left),
          right: Math.min(a.right, b.right),
          top: Math.max(a.top, b.top),
          bottom: Math.min(a.bottom, b.bottom),
        }
        if (area(both) > 0.2 * Math.min(area(a), area(b)))
          hit('overlap', c, free[j].el, { text: short(free[i].text, 34) + ' / ' + short(free[j].text, 34) })
      }
    }
    for (const el of c.doc.querySelectorAll('.elementor-invisible')) if (el.checkVisibility()) hit('hidden', c, el)
    for (const img of c.doc.images) {
      const r = img.getBoundingClientRect()
      if (!img.naturalWidth || r.width < 40 || r.height < 40 || !img.checkVisibility()) continue
      const s = c.css(img)
      const w = r.width - px(s.paddingLeft) - px(s.paddingRight)
      const h = r.height - px(s.paddingTop) - px(s.paddingBottom)
      const change = Math.abs(1 - w / h / (img.naturalWidth / img.naturalHeight))
      if (s.objectFit === 'fill' && change > 0.05 && !/\.svg/i.test(img.currentSrc))
        hit('distorted', c, img, {
          text: img.alt || '',
          note: Math.round(change * 100) + ' % wider or taller',
          url: img.currentSrc,
        })
    }
  }
  function checkOverflow(c, w = c.w) {
    const vw = c.doc.documentElement.clientWidth
    const wide = c.doc.documentElement.scrollWidth
    if (wide <= vw + 1) return
    // Something can be too wide without a page that moves, when the page hides what is outside.
    c.win.scrollTo({ left: 100, top: c.win.scrollY, behavior: 'instant' })
    const moves = c.win.scrollX > 0
    c.win.scrollTo({ left: 0, top: c.win.scrollY, behavior: 'instant' })
    if (!moves) return
    let found = 0
    for (const el of c.doc.body.querySelectorAll('.elementor-element,img,table,iframe,form,p,h1,h2,h3')) {
      const r = el.getBoundingClientRect()
      if (r.right <= vw + 1 || !r.width || r.left > vw + 400 || !el.checkVisibility()) continue
      // The outermost element that is too wide is the one to correct.
      const up = el.parentElement.closest('.elementor-element')
      if (up && up.getBoundingClientRect().right > vw + 1) continue
      let hidden = false
      for (let p = el.parentElement; p && p !== c.doc.body; p = p.parentElement)
        if (c.css(p).overflowX !== 'visible') hidden = true
      if (hidden || found++ > 4) continue
      hit('overflow', { ...c, w }, el, { note: Math.round(r.right - vw) + ' px too wide' })
    }
    if (found) return
    const last = [...c.doc.body.querySelectorAll('*')].find((el) => {
      const r = el.getBoundingClientRect()
      return r.width && r.right >= wide - 1 && r.right <= wide + 1 && el.checkVisibility()
    })
    hit('overflow', { ...c, w }, last || null, { text: '', note: wide - vw + ' px too wide' })
  }

  // ---- Checks for tablet and phone only ----
  function checkSmall(c, list) {
    const phone = c.size === 'phone'
    ran.add('small').add('gap').add('parts')
    for (const t of list)
      if (t.size < 12 && t.text.length > 2)
        hit('small', c, t.el, { text: short(t.text), note: Math.round(t.size * 10) / 10 + ' px' })
    for (const el of c.main?.querySelectorAll(phone ? '.elementor-hidden-mobile' : '.elementor-hidden-tablet') || [])
      if (
        el.textContent.trim().length > 40 &&
        !el.parentElement.closest('.elementor-hidden-mobile,.elementor-hidden-tablet')
      )
        hit('parts', c, el, { text: short(el.textContent) })
    if (c.main) {
      const ink = list.filter((t) => c.main.contains(t.el)).map((t) => ({ top: t.r.top, bottom: t.r.bottom, el: t.el }))
      for (const el of c.main.querySelectorAll(
        'img,svg,iframe,video,canvas,input,textarea,select,button,a.elementor-button,hr,.e-con,.elementor-divider',
      )) {
        const r = el.getBoundingClientRect()
        if (r.height < 2 || r.width < 2 || !el.checkVisibility()) continue
        if (el.matches('.e-con') && !/url\(/.test(c.css(el).backgroundImage + c.css(el, '::before').backgroundImage))
          continue
        ink.push({ top: r.top, bottom: r.bottom, el })
      }
      ink.sort((a, b) => a.top - b.top)
      let end = ink[0]?.bottom
      for (const x of ink) {
        if (x.top - end > (phone ? 220 : 280))
          hit('gap', c, x.el, { note: Math.round(x.top - end) + ' px of empty space above' })
        end = Math.max(end, x.bottom)
      }
    }
    if (!phone) {
      ran.add('alone')
      for (const box of c.main?.querySelectorAll('.e-con,.e-con-inner') || []) {
        const kids = [...box.children]
          .map((el) => ({ el, r: el.getBoundingClientRect() }))
          .filter((k) => k.r.width > 60 && k.r.height > 40)
        if (kids.length < 3 || kids.length > 6) continue
        if (kids.some((k) => Math.abs(k.r.width - kids[0].r.width) > 3)) continue
        const rows = new Map()
        for (const k of kids) rows.set(Math.round(k.r.top / 8), (rows.get(Math.round(k.r.top / 8)) || 0) + 1)
        const counts = [...rows.values()]
        if (counts.length > 1 && counts[0] > 1 && counts[counts.length - 1] < counts[0])
          hit('alone', c, kids[kids.length - 1].el, { note: counts.join(' + ') + ' in the rows' })
      }
      return
    }
    ran.add('tap').add('narrow').add('zoom')
    for (const t of list)
      if (t.text.length > 50 && t.r.right - t.r.left < 115 && !t.el.closest(SLIDER))
        hit('narrow', c, t.el, { text: short(t.text), note: Math.round(t.r.right - t.r.left) + ' px wide' })
    const targets = []
    for (const el of c.doc.querySelectorAll('a[href],button,[role="button"]')) {
      if (!el.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true })) continue
      const r = el.getBoundingClientRect()
      if (r.width < 2 || r.height < 2 || r.right < 0 || r.left > c.vw || el.closest(SLIDER + ',.skip-link')) continue
      // A link in the middle of a sentence may be as low as its line.
      if (c.css(el).display === 'inline' && el.parentElement.textContent.trim() !== el.textContent.trim()) continue
      const inner = el.querySelector('img,svg')?.getBoundingClientRect()
      targets.push({ el, r, w: r.width, h: Math.max(r.height, inner?.height || 0) })
    }
    for (const t of targets) {
      if (t.w >= 24 && t.h >= 24) continue
      // A small link is fine when a finger has 24 px for it before it meets the next one.
      const x = (t.r.left + t.r.right) / 2
      const y = (t.r.top + t.r.bottom) / 2
      const near = ({ r }) =>
        Math.hypot(Math.max(r.left - x, 0, x - r.right), Math.max(r.top - y, 0, y - r.bottom)) < 12
      if (
        Math.min(t.w, t.h) < 18 ||
        targets.some((o) => o !== t && !o.el.contains(t.el) && !t.el.contains(o.el) && near(o))
      )
        hit('tap', c, t.el, {
          text: short(t.el.innerText || t.el.getAttribute('aria-label')),
          note: Math.round(t.w) + ' × ' + Math.round(t.h) + ' px',
        })
    }
    for (const el of c.doc.querySelectorAll(
      'input:not([type=hidden],[type=checkbox],[type=radio],[type=submit]),textarea,select',
    ))
      if (el.checkVisibility() && el.getBoundingClientRect().width > 20 && px(c.css(el).fontSize) < 16)
        hit('zoom', c, el, { text: el.placeholder || el.name || '', note: px(c.css(el).fontSize) + ' px' })
  }
  async function checkMenu(c) {
    const head =
      [...c.doc.querySelectorAll('.ekit-template-content-header,header')].find(
        (h) => h.getBoundingClientRect().height,
      ) || null
    if (!head) return
    ran.add('menu')
    const items = () =>
      [...c.doc.querySelectorAll('.ekit-template-content-header li>a,header li>a')].filter((a) => {
        const r = a.getBoundingClientRect()
        return (
          r.width > 4 &&
          r.height > 4 &&
          r.left >= -1 &&
          r.right <= c.vw + 1 &&
          r.top < c.win.innerHeight * 3 &&
          a.checkVisibility({ checkOpacity: true, checkVisibilityCSS: true })
        )
      })
    const before = items().length
    const open = [...head.querySelectorAll('button,[role="button"],a[class*="toggle"],[class*="hamburger"]')].find(
      (b) => {
        const r = b.getBoundingClientRect()
        return (
          /hamburger|toggle|menu/i.test(b.className + (b.getAttribute('aria-label') || '')) &&
          r.width > 8 &&
          r.height > 8 &&
          b.checkVisibility()
        )
      },
    )
    if (!open) {
      if (before < 2) hit('menu', c, head, { text: '', note: 'No menu and no menu button found' })
      return
    }
    open.click()
    await wait(900)
    finishMoves(c.doc)
    const after = items().length
    if (after <= before) hit('menu', c, open, { text: '', note: 'A click on the menu button shows no menu items' })
    const shut = [...c.doc.querySelectorAll('[class*="menu-close"],[class*="close"]')].find(
      (b) => b.checkVisibility() && b.getBoundingClientRect().width,
    )
    ;(shut || open).click()
    await wait(300)
  }

  // ---- Checks of the design and the content, on desktop ----
  const files = new Map()
  const links = new Map()
  const reached = new Set()
  const headings = new Map()
  const lost = new Set()
  function file(c, url, el, more) {
    if (!/^https?:/.test(url)) return
    const u = url.split(/[?#]/)[0]
    // The export takes the full image, not the smaller copy that WordPress shows.
    const full = u.replace(/-\d+x\d+(?=\.\w+$)/, '')
    if (!files.has(full))
      files.set(full, { c: { size: '', w: 0, page: c.page, main: c.main }, el, shown: u, uses: [], alt: more.alt })
    files.get(full).uses.push(more)
  }
  function checkPage(c, list, loaded) {
    const { doc, main } = c
    const p = pages[c.page]
    const d = { ...c, size: '', w: 0 }
    const slug = new URL(p.url).pathname.split('/').filter(Boolean).pop() || ''
    const isBlog = /^(blog|news|journal|articles|insights)$/i.test(slug)
    const mine = main ? list.filter((t) => main.contains(t.el)) : list
    texts.push(
      short(
        mine
          .map((t) => t.text)
          .join('\n')
          .replace(/ *\n */g, '¶'),
        9000,
      ).replace(/¶/g, '\n'),
    )

    ran.add('empty').add('h1').add('headings')
    if (!main) hit('empty', d, null, { text: '', note: 'No Elementor design' })
    else if (mine.map((t) => t.text).join('').length < 40 && !main.querySelector('img'))
      hit('empty', d, null, { text: '' })
    const heads = [...doc.querySelectorAll('h1,h2,h3,h4,h5,h6')].filter(
      (h) => h.innerText.trim() && h.checkVisibility(),
    )
    const h1 = heads.filter((h) => h.tagName === 'H1')
    if (main && h1.length !== 1)
      hit('h1', d, h1[1] || null, {
        text: h1.map((h) => short(h.innerText, 40)).join(' / '),
        note: h1.length ? h1.length + ' H1 headings' : 'No H1 heading',
      })
    let level = 0
    for (const h of heads) {
      const now = Number(h.tagName[1])
      if (main?.contains(h) && level && now > level + 1)
        hit('headings', d, h, { note: 'H' + level + ' is followed by H' + now })
      level = main?.contains(h) ? now : level
    }

    // A header that lies over the hero has no height of its own, its container has.
    const tall = (r) => [r, ...r.children].some((n) => n.getBoundingClientRect().height > 5)
    if (main) {
      ran.add('title').add('layout').add('header').add('jkitheader')
      const theme = doc.querySelector('.page-header .entry-title')
      if (theme?.checkVisibility() && p.id) hit('title', d, theme)
      const canvas = doc.body.matches('.elementor-template-canvas,.page-template-elementor_canvas')
      if (p.id && !canvas && !doc.body.matches('.elementor-template-full-width,.page-template-elementor_header_footer'))
        hit('layout', d, null, { text: '' })
      const roots = [...doc.querySelectorAll('[data-elementor-id]')].filter(
        (r) => !r.parentElement.closest('[data-elementor-id],.metform-form-main-wrapper') && r !== main && tall(r),
      )
      const above = roots.filter((r) => r.compareDocumentPosition(main) & 4)
      const below = roots.filter((r) => r.compareDocumentPosition(main) & 2)
      const own = (s) =>
        [...doc.querySelectorAll(s)].filter(
          (n) =>
            n.checkVisibility() &&
            n.getBoundingClientRect().height > 5 &&
            !n.closest('[data-elementor-id]') &&
            !n.querySelector('[data-elementor-id]'),
        ).length
      const top = above.length + own('#site-header,.site-header')
      const end = below.length + own('#site-footer,.site-footer')
      if (!canvas && top !== 1) hit('header', d, null, { text: '', note: top ? top + ' headers' : 'No header' })
      if (!canvas && end !== 1) hit('header', d, null, { text: '', note: end ? end + ' footers' : 'No footer' })
      for (const r of above) for (const w of r.querySelectorAll('[data-widget_type^="jkit"]')) hit('jkitheader', d, w)
    }

    // Widgets and settings that a kit must not have.
    ran.add('v4').add('pro').add('code').add('classes').add('inline').add('twocolor').add('breaks')
    const parts = doc.querySelectorAll('.elementor-element')
    for (const el of parts) {
      const kind = (el.dataset.widget_type || '').split('.')[0]
      if (el.matches('.e-atomic-element,[data-element_type^="e-"],[data-e-type^="e-"]')) hit('v4', d, el)
      if (PRO.test(kind)) hit('pro', d, el)
      if (kind === 'html' || kind === 'shortcode') hit('code', d, el)
      const names = [...el.classList].filter((n) => !KNOWN_CLASS.test(n))
      // Envato allows an ID that a link on the same page jumps to.
      if (el.id && !/^(elementor|e-n|jkit|ekit)/.test(el.id) && !doc.querySelector(`a[href$="#${CSS.escape(el.id)}"]`))
        names.unshift('#' + el.id)
      if (names.length && !el.closest('.metform-form-main-wrapper'))
        hit('classes', d, el, { note: names.slice(0, 4).join(', ') })
    }
    for (const el of doc.querySelectorAll('.e-atomic-element:not(.elementor-element)')) hit('v4', d, el)
    for (const el of doc.querySelectorAll(
      TEXT_WIDGETS + ' :is(p,span,strong,b,em,i,u,a,div,h1,h2,h3,h4,h5,h6,ul,ol,li,font)[style]',
    ))
      if (el.getAttribute('style').trim() && !el.matches('.elementor-icon *'))
        hit('inline', d, el, { note: short(el.getAttribute('style'), 50) })
    for (const el of doc.querySelectorAll('[data-widget_type^="elementskit-heading"] [class*="title"]>span'))
      hit('twocolor', d, el)
    for (const el of doc.querySelectorAll('.elementor-heading-title br,.jkit-heading br'))
      hit('breaks', d, el.parentElement)

    checkTexts(d, list, mine)
    checkImages(d)
    checkLinks(d, doc)
    checkNames(d)

    if (isBlog || main?.querySelector('[data-widget_type^="jkit_post"]')) {
      ran.add('posts').add('category')
      const lists = /^(jkit_post_(block|list|slider|carousel|grid)|elementskit-blog-posts|posts|archive-posts|loop-)/
      const widgets = [...(main?.querySelectorAll('[data-widget_type]') || [])].filter((w) =>
        lists.test(w.dataset.widget_type),
      )
      if (isBlog && !widgets.length) hit('posts', d, null, { text: '', note: 'No widget that lists the posts' })
      for (const w of widgets)
        if (!w.querySelector('a[href]:not([href="#"])')) hit('posts', d, w, { text: '', note: 'The list is empty' })
      for (const el of doc.querySelectorAll('.jkit-post-category,[class*="meta-category"],[class*="post-cat"]'))
        if (el.checkVisibility() && el.innerText.trim()) hit('category', d, el)
    }

    ran.add('errors').add('notices').add('heavy').add('broken').add('https')
    for (const text of new Set(loaded.errors)) hit('errors', d, null, { text })
    const notice = doc.body.textContent.match(
      /(?:Warning|Notice|Fatal error|Deprecated|Parse error): .{5,200}? on line \d+/,
    )
    if (notice) hit('notices', d, null, { text: short(notice[0], 140) })
    let weight = 0
    for (const e of c.win.performance.getEntriesByType('resource')) {
      if (/\.(webp|png|jpe?g|gif|avif|svg)(\?|$)/i.test(e.name)) weight += e.encodedBodySize || 0
      if (e.responseStatus >= 400 && !lost.has(e.name) && !/favicon|\/wp-json\//.test(e.name))
        hit('broken', d, null, { text: '', note: 'Error ' + e.responseStatus, url: e.name })
      if (e.name.startsWith('http:') && location.protocol === 'https:') hit('https', d, null, { text: '', url: e.name })
      const plugin = e.name.match(/\/wp-content\/plugins\/([\w-]+)\//)?.[1]
      if (plugin) site.plugins.add(plugin)
    }
    if (weight > 2e6) hit('heavy', d, null, { text: '', note: mb(weight) })
    for (const n of doc.querySelectorAll('[src],link[href]')) {
      const url = n.getAttribute('src') || n.getAttribute('href') || ''
      const plugin = url.match(/\/wp-content\/plugins\/([\w-]+)\//)?.[1]
      const theme = url.match(/\/wp-content\/themes\/([\w-]+)\//)?.[1]
      if (plugin) site.plugins.add(plugin)
      if (theme) site.themes.add(theme)
    }
    for (const name of doc.body.classList) if (name.startsWith('wp-theme-')) site.themes.add(name.slice(9))
    if (location.protocol !== 'https:' && !/^(localhost|127\.)/.test(location.hostname))
      hit('https', null, null, { text: '', url: location.origin })
    if (c.page === 0) {
      ran.add('identity')
      const icon = doc.querySelector('link[rel~="icon"]')
      if (!icon) hit('identity', null, null, { text: '', note: 'No site icon' })
      if (/just another wordpress site/i.test(doc.title + site.tagline))
        hit('identity', null, null, { text: '', note: 'The tagline is still the one of WordPress' })
      else if (site.wordpress && site.name && !site.tagline)
        hit('identity', null, null, { text: '', note: 'No tagline' })
      if (/^(my (site|blog|wordpress.*)|wordpress|site title)?$/i.test(site.name || doc.title))
        hit('identity', null, null, { text: '', note: 'No site title' })
      const logo = [...doc.querySelectorAll('.ekit-template-content-header a[href],header a[href]')].some(
        (a) => a.querySelector('img,svg') && clean(a.href).replace(/\/$/, '') === site.base.replace(/\/$/, ''),
      )
      if (!logo) hit('identity', d, null, { text: '', note: 'No logo with a link to Home in the header' })
    }
    for (const t of list) {
      const name = t.s.fontFamily.split(',')[0].replace(/["']/g, '').trim()
      const font = site.fonts.get(name) || {
        n: 0,
        place: { ...where(d, t.el), text: name, note: 'For example: ' + short(t.text, 40) },
      }
      font.n++
      if (name) site.fonts.set(name, font)
    }
    for (const h of heads)
      headings.set(c.page + '|' + (h.closest('[data-id]')?.dataset.id || '') + h.tagName, px(c.css(h).fontSize))
  }

  function checkTexts(d, list, mine) {
    ran.add('filler').add('double').add('spelling').add('british').add('contact').add('sample')
    const brand = letters(site.name).slice(0, 30)
    const twice = new Map()
    for (const t of mine) {
      const key = t.text.toLowerCase()
      if (t.text.length < 60 || t.el.closest(SLIDER)) continue
      if (twice.has(key)) hit('double', d, t.el, { text: short(t.text) })
      twice.set(key, true)
    }
    for (const t of list) {
      if (FILLER.test(t.text)) hit('filler', d, t.el, { text: short(t.text) })
      if (/\b(sample|dummy|demo) (review|text|content|testimonial)s?\b/i.test(t.text))
        hit('sample', d, t.el, { text: short(t.text) })
      const typo = t.text.match(TYPOS) || t.text.match(/\b(the|a|an|and|of|to|is|in|for|with|we|you|our|your) \1\b/i)
      if (typo) hit('spelling', d, t.el, { text: typo[0], note: short(t.text, 60) })
      const uk = t.text.match(BRITISH) || t.text.match(/\b(?:1[3-9]|2\d|3[01])\/(?:0?[1-9]|1[0-2])\/(?:20)?\d\d\b/)
      if (uk) hit('british', d, t.el, { text: uk[0], note: short(t.text, 60) })
      const mail = t.text.match(/[\w.+-]+@([\w-]+(?:\.[\w-]+)+)/)
      if (
        mail &&
        brand &&
        !/^(example|domain|email|yourdomain|company)\./i.test(mail[1]) &&
        !letters(mail[1]).includes(brand.slice(0, 5))
      )
        hit('contact', d, t.el, { text: mail[0], note: 'The address has another name than ' + site.name })
      if (/©|copyright/i.test(t.text)) {
        const year = t.text.match(/\b20\d\d\b(?!.*\b20\d\d\b)/)?.[0]
        if (year && Number(year) !== new Date().getFullYear())
          hit('contact', d, t.el, { text: short(t.text), note: 'Old year' })
        if (brand && !letters(t.text).includes(brand.slice(0, 5)))
          hit('contact', d, t.el, { text: short(t.text), note: 'The line does not name ' + site.name })
      }
    }
  }

  function checkImages(d) {
    ran.add('alt').add('altname').add('foreignimg').add('webp')
    const own = (url) => /^(data|blob):/.test(url) || new URL(url, location.href).origin === location.origin
    for (const img of d.doc.images) {
      const url = img.currentSrc || img.src
      if (
        !url ||
        img.closest('.metform-form-main-wrapper') ||
        /\/wp-content\/plugins\/(?!elementor\/assets\/images\/placeholder)/.test(url)
      )
        continue
      if (img.complete && !img.naturalWidth) {
        hit('broken', d, img, { text: img.alt, note: 'The image does not load', url })
        lost.add(url)
      }
      if (/elementor\/assets\/images\/placeholder/.test(url)) {
        hit('foreignimg', d, img, { text: '', note: 'Placeholder image of Elementor' })
        continue
      }
      if (!own(url)) {
        if (!/gravatar\.com|gstatic\.com|googleapis\.com/.test(url)) hit('foreignimg', d, img, { text: img.alt, url })
        continue
      }
      const alt = (img.getAttribute('alt') || '').trim()
      const decor = img.closest('[aria-hidden="true"],[role="presentation"]')
      if (!alt && !decor) hit('alt', d, img, { text: '', url })
      else if (
        /\.(webp|png|jpe?g|svg)$|^(img|image|dsc|photo|screenshot|untitled)[-_ ]?\d*$|^[a-z0-9]+([-_][a-z0-9]+){2,}$/i.test(
          alt,
        )
      )
        hit('altname', d, img, { text: alt, url })
      const r = img.getBoundingClientRect()
      file(d, url, img, { alt, w: r.width, h: r.height })
    }
    for (const el of d.doc.querySelectorAll('.elementor-element'))
      for (const pseudo of [undefined, '::before'])
        for (const m of d.css(el, pseudo).backgroundImage.matchAll(/url\("?(https?:[^")]+)"?\)/g)) {
          const r = el.getBoundingClientRect()
          if (!own(m[1])) hit('foreignimg', d, el, { text: '', url: m[1] })
          else file(d, m[1], el, { alt: 'background', w: r.width, h: r.height })
        }
  }

  function checkLinks(d, doc) {
    ran.add('hash').add('real').add('foreign').add('hashnew')
    for (const a of doc.querySelectorAll('a')) {
      const raw = a.getAttribute('href')
      if (
        a.matches('.skip-link,.screen-reader-text') ||
        (raw == null && !a.matches('.elementor-button,[class*="button"],[class*="btn"]'))
      )
        continue
      const words = short(a.innerText || a.textContent)
      const name =
        words +
        ' ' +
        (a.getAttribute('aria-label') || '') +
        ' ' +
        a.className +
        ' ' +
        (a.parentElement?.className || '')
      if (!raw || raw === '#') {
        if (raw === '#' && a.target === '_blank') hit('hashnew', d, a, { text: words })
        const opens =
          a.closest('li')?.querySelector('ul') ||
          a.matches('[role],[aria-expanded],[aria-controls]') ||
          /toggle|tab|accordion/i.test(a.className)
        const meant =
          /@|\d[\d\s().-]{6,}\d|privacy|terms|cookie|legal|licen[cs]e|imprint/i.test(words) ||
          SOCIAL_NAME.test(name) ||
          a.closest('[class*="social"],[class*="share"]')
        if (!opens && !meant && !(!words && a.closest('[data-widget_type^="icon-list"]')))
          hit('hash', d, a, { text: words, note: raw ? '#' : 'empty link' })
        continue
      }
      if (raw.startsWith('#')) {
        if (
          a.matches(
            '[role],[aria-expanded],[aria-controls],[data-toggle],[data-target],[data-bs-toggle],[data-ekit-toggle]',
          )
        )
          continue
        if (!doc.getElementById(decodeURIComponent(raw.slice(1))) && !raw.startsWith('#elementor-action'))
          hit('hash', d, a, { text: words, note: raw + ' is not on this page' })
        continue
      }
      if (/^(tel|mailto|sms|whatsapp|callto):/i.test(raw)) {
        hit('real', d, a, { text: words, note: raw })
        continue
      }
      let url
      try {
        url = new URL(a.href)
      } catch {
        hit('hash', d, a, { text: words, note: raw })
        continue
      }
      if (!/^https?:$/.test(url.protocol)) continue
      if (SOCIAL.test(url.hostname)) hit('real', d, a, { text: words, note: url.href })
      else if (!inside(url.href)) hit('foreign', d, a, { text: words, url: url.href })
      else {
        const key = clean(url.href)
        reached.add(key)
        if (!links.has(key)) links.set(key, { d, a, words })
      }
    }
  }

  function checkNames(d) {
    ran.add('iconname').add('labels')
    for (const el of d.doc.querySelectorAll('a[href],button')) {
      if (!el.checkVisibility({ checkVisibilityCSS: true }) || !el.getBoundingClientRect().width) continue
      const name =
        el.textContent.trim() ||
        el.getAttribute('aria-label') ||
        el.title ||
        el.getAttribute('aria-labelledby') ||
        [...el.querySelectorAll('img')].map((i) => i.alt).join('') ||
        el.querySelector('[aria-label],svg title')
      if (!name) hit('iconname', d, el, { text: '', note: el.getAttribute('href') || 'button' })
    }
    for (const el of d.doc.querySelectorAll('input:not([type=hidden],[type=submit],[type=button]),textarea,select')) {
      if (!el.checkVisibility() || el.closest('[aria-hidden="true"]') || el.tabIndex < 0) continue
      const label =
        el.labels?.length ||
        el.getAttribute('aria-label') ||
        el.getAttribute('aria-labelledby') ||
        el.title ||
        el.closest('.mf-input-wrapper')?.querySelector('label')
      if (!label) hit('labels', d, el, { text: el.placeholder || el.name || '' })
    }
  }

  // Text against what is really behind it. Photos and gradients are left out: only a person can judge those.
  function checkContrast(c, list) {
    ran.add('contrast')
    const d = { ...c, size: '', w: 0 }
    const color = (value) => {
      const m = value.match(/^rgba?\(([\d.]+),? ([\d.]+),? ([\d.]+)(?:[,/ ]+([\d.]+))?\)$/)
      return m && [Number(m[1]), Number(m[2]), Number(m[3]), m[4] == null ? 1 : Number(m[4])]
    }
    const mix = (top, under) => [0, 1, 2].map((i) => top[i] * top[3] + under[i] * (1 - top[3]))
    const light = (rgb) => {
      const [r, g, b] = rgb.map((v) => (v / 255 <= 0.04045 ? v / 255 / 12.92 : ((v / 255 + 0.055) / 1.055) ** 2.4))
      return 0.2126 * r + 0.7152 * g + 0.0722 * b
    }
    const see = c.win.innerHeight
    const left = new Set(list.filter((t) => !t.el.closest(SLIDER)))
    for (let y = 0; y < c.doc.documentElement.scrollHeight && left.size; y += see * 0.8) {
      scroll(c.win, y)
      const top = c.win.scrollY
      for (const t of left) {
        const cy = (t.r.top + t.r.bottom) / 2 - top
        if (cy < 0 || cy >= see) continue
        left.delete(t)
        const stack = c.doc.elementsFromPoint((t.r.left + t.r.right) / 2, cy)
        const at = stack.findIndex((n) => n === t.el || t.el.contains(n))
        const ink = color(t.s.color)
        if (at < 0 || !ink || ink[3] < 0.15) continue
        const layers = []
        let known = true
        for (const n of stack.slice(at)) {
          const s = c.css(n)
          const before = c.css(n, '::before')
          const over =
            before.content !== 'none' &&
            (before.backgroundImage !== 'none' || (color(before.backgroundColor)?.[3] ?? 1) > 0) &&
            px(before.width) > 60
          if (
            /^(IMG|VIDEO|CANVAS|IFRAME|svg|PICTURE)$/.test(n.tagName) ||
            s.backgroundImage !== 'none' ||
            over ||
            Number(s.opacity) < 1
          )
            known = false
          if (!known) break
          const bg = color(s.backgroundColor)
          if (!bg) known = false
          else if (bg[3] > 0) layers.push(bg)
          if (!known || bg[3] === 1) break
        }
        if (!known) continue
        const back = layers.reverse().reduce((under, l) => mix(l, under), [255, 255, 255])
        const [a, b] = [light(mix(ink, back)), light(back)].sort((x, z) => z - x)
        const ratio = (a + 0.05) / (b + 0.05)
        const large = t.size >= 24 || (t.size >= 18.6 && Number(t.s.fontWeight) >= 700)
        if (ratio < (large ? 3 : 4.5) - 0.05)
          hit('contrast', d, t.el, {
            text: short(t.text),
            note: ratio.toFixed(1) + ' : 1, needed ' + (large ? '3' : '4.5') + ' : 1',
          })
      }
    }
    scroll(c.win, 0)
  }

  // ---- The settings behind the design, read from the style sheets ----
  const sheets = new Set()
  const kit = { colors: new Map(), found: false }
  function* rules(list) {
    for (const r of list) {
      if (r.selectorText) yield r
      else if (r.cssRules) yield* rules(r.cssRules)
    }
  }
  const hex = (value) => {
    const m = value.match(/rgba?\(([\d.]+),? ([\d.]+),? ([\d.]+)(?:[,/ ]+([\d.]+))?\)/)
    if (!m) return value.trim().toUpperCase()
    const two = (n) => Math.round(n).toString(16).padStart(2, '0')
    return (
      '#' +
      two(m[1]) +
      two(m[2]) +
      two(m[3]) +
      (m[4] == null || Number(m[4]) === 1 ? '' : two(m[4] * 255))
    ).toUpperCase()
  }
  function checkStyles(c) {
    const d = { ...c, size: '', w: 0 }
    ran.add('px').add('clamp').add('formula').add('color').add('font').add('width').add('css')
    for (const s of c.doc.querySelectorAll('style#wp-custom-css'))
      if (s.textContent.replace(/\/\*[\s\S]*?\*\//g, '').trim())
        hit('css', null, null, { text: '', note: 'Additional CSS in the Customizer' })
    for (const s of c.main?.querySelectorAll('.elementor-widget-text-editor style,.elementor-widget-html style') || [])
      hit('css', d, s, { text: '', note: 'A style tag in a widget' })
    for (const sheet of c.doc.styleSheets) {
      const name = sheet.href || sheet.ownerNode?.textContent?.slice(0, 400)
      if (!name || sheets.has(name)) continue
      sheets.add(name)
      let list
      try {
        list = sheet.cssRules
      } catch {
        continue
      }
      if (/\/themes\/hello-[\w-]*child/.test(sheet.href || '') && [...rules(list)].length)
        hit('css', null, null, { text: '', note: 'Styles in a child theme' })
      for (const r of rules(list)) {
        if (/^\.elementor-kit-\d+$/.test(r.selectorText)) readKit(r.style)
        const id = r.selectorText.match(/\.elementor-element-([0-9a-f]{5,8})/)?.[1]
        if (!id || !r.selectorText.includes('.elementor-element.')) continue
        const el = c.doc.querySelector('.elementor-element-' + id)
        if (!el || el.closest('.metform-form-main-wrapper')) continue
        readRule(d, r, el)
      }
    }
  }
  function readRule(d, r, el) {
    const box = el.dataset.element_type === 'container'
    const direct = /(\.elementor-element-[0-9a-f]+|> \.elementor-widget-container|\.elementor-button)$/.test(
      r.selectorText.split(',')[0].trim(),
    )
    const space = box
      ? [
          '--padding-top',
          '--padding-right',
          '--padding-bottom',
          '--padding-left',
          '--margin-top',
          '--margin-right',
          '--margin-bottom',
          '--margin-left',
          '--row-gap',
          '--column-gap',
        ]
      : direct
        ? ['margin', 'padding']
        : []
    const text = { text: short(el.innerText, 50) }
    for (const name of space) {
      const value = r.style.getPropertyValue(name).replace(/var\([^()]*\)/g, '')
      const what = name.replace(/^--/, '') + ': ' + value.trim()
      if (/clamp\(/.test(value)) hit('clamp', d, el, { ...text, note: short(what, 60) })
      else if ((value.match(/-?[\d.]+px/g) || []).some((v) => parseFloat(v))) hit('px', d, el, { ...text, note: what })
    }
    const width = r.style.getPropertyValue('--width') || (direct ? r.style.getPropertyValue('width') : '')
    if (/(min|max|calc|clamp)\(/.test(width))
      hit('formula', d, el, {
        ...text,
        note: 'width: ' + short(width.replace(/^var\(\s*--container-widget-width,\s*(.*)\)$/, '$1'), 50),
      })
    if (box && el.parentElement?.closest('.elementor-element') == null && r.style.getPropertyValue('--content-width')) {
      const own = r.style.getPropertyValue('--content-width').trim()
      if (own === d.css(el).getPropertyValue('--container-max-width').trim())
        hit('width', d, el, { ...text, note: own })
    }
    // Values that the menu widget brings along for its own buttons.
    if (/indicator|hamburger|toggler|menu-close/.test(r.selectorText)) return
    for (const name of r.style) {
      if (!/color$|^--fill$|^fill$|^stroke$/.test(name) || /shadow|--e-global/.test(name)) continue
      const value = r.style.getPropertyValue(name)
      if (!/#|rgb|hsl/.test(value) || /var\(/.test(value)) continue
      const code = hex(value)
      if (/^#(?:[0-9A-F]{6}00|0000)$/.test(code) || code === 'TRANSPARENT') continue
      hit('color', d, el, { ...text, note: code })
    }
    const family = r.style.fontFamily
    const size = r.style.fontSize
    if (family && !/var\(/.test(family)) hit('font', d, el, { ...text, note: short(family, 40) })
    else if (size && !/var\(/.test(size) && !/icon|svg|\bi\b|::/.test(r.selectorText) && r.style.length > 1)
      hit('font', d, el, { ...text, note: 'font size ' + short(size, 40) })
  }
  function readKit(style) {
    kit.found = true
    ran.add('defaults').add('opacity').add('samecolor').add('fontsize')
    const fresh = { primary: '#6EC1E4', secondary: '#54595F', text: '#7A7A7A', accent: '#61CE70' }
    for (const name of style) {
      const value = style.getPropertyValue(name).trim()
      const color = name.match(/^--e-global-color-(\w+)$/)?.[1]
      const font = name.match(/^--e-global-typography-(\w+)-font-(size|family)$/)
      if (color) {
        const code = hex(value)
        if (fresh[color] === code) hit('defaults', null, null, { text: '', note: 'Color ' + color + ' ' + code })
        if (/^#(FFFFFF|000000)4[CD]$/.test(code)) hit('opacity', null, null, { text: '', note: code })
        const twin = kit.colors.get(code)
        // Two of the four system colors may have the same value.
        if (twin && twin !== color && !(fresh[twin] && fresh[color]))
          hit('samecolor', null, null, { text: '', note: code })
        kit.colors.set(code, color)
      } else if (font?.[2] === 'family' && /^"?Roboto( Slab)?"?$/.test(value) && fresh[font[1]])
        hit('defaults', null, null, { text: '', note: 'Font ' + font[1] + ' ' + value.replace(/"/g, '') })
      else if (font?.[2] === 'size') {
        const three = value
          .match(/^clamp\(([^,]+),([^,]+),([^,]+)\)$/)
          ?.slice(1)
          .map((v) => v.trim())
        if (/^[\d.]+px$/.test(value))
          hit('fontsize', null, null, { text: '', note: 'Global font ' + font[1] + ': ' + value })
        else if (three && three[0] === three[2])
          hit('fontsize', null, null, { text: '', note: 'Global font ' + font[1] + ': ' + short(value, 60) })
      }
    }
  }

  // ---- The same spacing and the same edges on all pages ----
  const sections = { desktop: [], tablet: [], phone: [] }
  function readSections(c) {
    if (!c.main) return
    const list = [...c.main.children].flatMap((n) =>
      n.matches('.e-con') ? [n] : [...n.children].filter((k) => k.matches('.e-con')),
    )
    list.forEach((el, n) => {
      const r = el.getBoundingClientRect()
      if (r.height < 80 || !el.checkVisibility()) return
      const s = c.css(el)
      const inner = [...el.children].find((k) => k.matches('.e-con-inner'))
      const i = inner ? c.css(inner) : s
      let left = 1e6
      for (const k of el.querySelectorAll('.elementor-widget,.e-con')) {
        const b = k.getBoundingClientRect()
        if (b.width < 20 || b.height < 8 || b.left < 2 || !k.checkVisibility()) continue
        if (k.matches('.e-con')) {
          const ks = c.css(k)
          if (ks.backgroundColor === 'rgba(0, 0, 0, 0)' && ks.backgroundImage === 'none' && !px(ks.borderLeftWidth))
            continue
        }
        left = Math.min(left, b.left)
      }
      sections[c.size].push({
        c: { ...c },
        el,
        n,
        text: short(el.innerText, 50),
        left: Math.round(left),
        top: Math.round(px(s.paddingTop) + (inner ? px(i.paddingTop) : 0)),
        bottom: Math.round(px(s.paddingBottom) + (inner ? px(i.paddingBottom) : 0)),
        place: where(c, el),
      })
    })
  }
  const common = (list) => {
    const count = new Map()
    for (const v of list) count.set(v, (count.get(v) || 0) + 1)
    return [...count].sort((a, b) => b[1] - a[1])[0]
  }
  function compareSections() {
    for (const [size, list] of Object.entries(sections)) {
      if (list.length < 4) continue
      ran.add('edges').add('space')
      const [edge, times] = common(list.filter((s) => s.left < 1e6).map((s) => s.left)) || []
      const reach = size === 'phone' ? 24 : 60
      if (times > 2)
        for (const s of list) {
          const off = Math.abs(s.left - edge)
          if (off > 2 && off <= reach)
            hit('edges', { size, w: SIZES[size].w }, null, {
              ...s.place,
              text: s.text,
              note: s.left + ' px from the left, most sections ' + edge + ' px',
            })
        }
      // The first section is the hero. Home decides what is normal for the others.
      const normal = new Set(list.filter((s) => s.c.page === 0 && s.n > 0).flatMap((s) => [s.top, s.bottom]))
      if (normal.size && normal.size < 7)
        for (const s of list) {
          if (s.c.page === 0 || s.n === 0) continue
          const odd = [s.top, s.bottom].filter((v) => v && ![...normal].some((x) => Math.abs(x - v) < 2))
          if (odd.length)
            hit('space', { size, w: SIZES[size].w }, null, {
              ...s.place,
              text: s.text,
              note:
                'Top ' +
                s.top +
                ' px, bottom ' +
                s.bottom +
                ' px. Home uses ' +
                [...normal]
                  .filter(Boolean)
                  .sort((a, b) => a - b)
                  .join(', ') +
                ' px',
            })
        }
    }
  }

  async function checkAllSizes(n) {
    const made = await Promise.all(
      Object.keys(SIZES).map(async (name) => {
        const loaded = await load(frames[name], pages[n].url)
        if (!loaded.doc?.body || loaded.win.location.href === 'about:blank') return null
        const c = context(name, n, loaded)
        await settle(c)
        c.vw = c.doc.documentElement.clientWidth
        return { c, loaded }
      }),
    )
    if (made.some((m) => !m))
      return hit('dead', { size: '', w: 0, page: n }, null, {
        text: '',
        note: 'The page did not load in time',
        url: pages[n].url,
      })
    for (const { c, loaded } of made) {
      if (stopped) return
      const list = readTexts(c)
      if (c.size === 'desktop') {
        checkPage(c, list, loaded)
        checkStyles(c)
      } else checkSmall(c, list)
      checkFit(c, list)
      readSections(c)
      if (c.size === 'phone') {
        ran.add('bighead')
        for (const h of c.doc.querySelectorAll('h1,h2')) {
          const now = px(c.css(h).fontSize)
          const was = headings.get(n + '|' + (h.closest('[data-id]')?.dataset.id || '') + h.tagName)
          if (was && now >= was && now > 34 && h.checkVisibility())
            hit('bighead', c, h, { note: Math.round(now) + ' px on desktop and on phone' })
        }
      }
      if (c.size === 'desktop') checkContrast(c, list)
      await takePictures(c)
      if (n === 0 && c.size !== 'desktop') {
        await checkMenu(c)
        await takePictures(c)
      }
      // The sizes in between need no new loading, only another width.
      const frame = frames[c.size]
      for (const w of SIZES[c.size].more) {
        frame.style.width = w + 'px'
        c.win.dispatchEvent(new c.win.Event('resize'))
        await wait(180)
        finishMoves(c.doc)
        checkOverflow(c, w)
        if (n === 0 && c.size === 'desktop' && w < 1440) checkRow(c, w)
        await takePictures(c)
      }
      frame.style.width = SIZES[c.size].w + 'px'
    }
  }
  // The first menu level has to stay in one line on small desktops.
  function checkRow(c, w) {
    const lists = [...c.doc.querySelectorAll('.ekit-template-content-header ul,header ul')].filter(
      (u) => u.children.length > 2 && !u.parentElement.closest('ul') && u.checkVisibility(),
    )
    const menu = lists.find((u) => u.getBoundingClientRect().width > 150 && /menu|nav/i.test(u.className + u.id))
    if (!menu) return
    ran.add('row')
    const tops = new Set(
      [...menu.children]
        .filter((li) => li.getBoundingClientRect().width)
        .map((li) => Math.round(li.getBoundingClientRect().top / 6)),
    )
    const tall = [...menu.children].some(
      (li) =>
        li.getBoundingClientRect().height > 1.9 * px(c.css(li.querySelector('a') || li).lineHeight) &&
        li.querySelector('a')?.getClientRects().length > 1,
    )
    if (tops.size > 1 || tall) hit('row', { ...c, w }, menu, { text: '', note: 'The menu needs more than one line' })
  }

  // ---- The whole site ----
  async function checkFiles() {
    ran.add('heavyfile').add('bigimage')
    await pool(files, async ([url, f]) => {
      const ext = url.match(/\.(\w+)$/)?.[1]?.toLowerCase()
      if (/^(png|jpe?g|gif|bmp|tiff?)$/.test(ext)) hit('webp', f.c, f.el, { text: f.alt || '', url })
      let size = 0
      let from = url
      try {
        let r = await fetch(url, { method: 'HEAD' })
        if (!r.ok && f.shown !== url) r = await fetch((from = f.shown), { method: 'HEAD' })
        size = Number(r.headers.get('content-length')) || 0
      } catch {}
      if (size > 250000)
        hit('heavyfile', f.c, f.el, { text: f.alt || '', note: Math.round(size / 1000) + ' KB', url: from })
      if (ext === 'svg') return
      const img = new Image()
      img.src = from
      await Promise.race([img.decode().catch(() => {}), wait(8000)])
      if (!img.naturalWidth) return
      const need = Math.max(...f.uses.map((u) => Math.max(u.w / img.naturalWidth, u.h / img.naturalHeight)))
      // Twice the shown size is right for sharp screens.
      if (need > 0 && 1 / need > 3 && img.naturalWidth > 700)
        hit('bigimage', f.c, f.el, {
          text: f.alt || '',
          note: img.naturalWidth + ' px wide, shown ' + Math.round(img.naturalWidth * need) + ' px wide',
          url: from,
        })
    })
  }
  async function checkAddresses() {
    ran.add('dead').add('orphan').add('starter')
    for (const p of pages)
      if (!links.has(clean(p.url)))
        links.set(clean(p.url), { d: { size: '', w: 0, page: pages.indexOf(p) }, a: null, words: p.title })
    await pool([...links].slice(0, 250), async ([url, l]) => {
      try {
        const r = await fetch(url, { credentials: 'omit' })
        if (r.status >= 400) hit('dead', l.d, l.a, { text: l.words, note: 'Error ' + r.status, url })
      } catch {
        hit('dead', l.d, l.a, { text: l.words, note: 'Does not answer', url })
      }
    })
    const slug = (url) => new URL(url).pathname.split('/').filter(Boolean).pop() || ''
    for (const [n, p] of pages.entries()) {
      const at = { size: '', w: 0, page: n }
      if (n && !reached.has(clean(p.url))) hit('orphan', at, null, { text: p.title, url: p.url })
      if (/^(sample-page|hello-world)$/.test(slug(p.url))) hit('starter', at, null, { text: p.title, url: p.url })
      if (/-\d$/.test(slug(p.url)) && pages.some((x) => slug(x.url) === slug(p.url).replace(/-\d$/, '')))
        hit('starter', at, null, { text: p.title, note: 'The same page twice', url: p.url })
    }
    for (const url of site.posts)
      if (slug(url) === 'hello-world') hit('starter', null, null, { text: 'Hello world!', url })
  }
  function checkSite() {
    if (site.wordpress) {
      ran.add('theme').add('plugins').add('paid').add('ten').add('needed')
      const themes = [...site.themes]
      if (!themes.some((t) => /^hello-elementor/.test(t)))
        hit('theme', null, null, {
          text: '',
          note: themes.length ? 'Theme: ' + themes.join(', ') : 'Theme not recognized',
        })
      for (const p of site.plugins) {
        if (PAID.test(p)) hit('paid', null, null, { text: p })
        else if (!OURS.includes(p) && !TOOLS.includes(p)) hit('plugins', null, null, { text: p })
      }
      if (site.plugins.has('elementor-pro')) hit('pro', null, null, { text: 'elementor-pro' })
      const empty = (hits.empty?.places || []).map((x) => x.page)
      const real = pages.filter((p, n) => !empty.includes(n) && !/privacy|terms|cookie/i.test(p.title + p.url)).length
      if (real < 10)
        hit('ten', null, null, { text: '', note: real + (real === 1 ? ' page' : ' pages') + ' with a design' })
      const names = pages.map((p) => p.title + ' ' + p.url).join('\n')
      const need = {
        Testimonials: /testimonial|reviews/i,
        FAQ: /faq|questions/i,
        Blog: /blog|news|journal|articles/i,
        'Blog Details': /(blog|article|post|news)[\s-]*(details|single)|single[\s-]*(post|blog)/i,
        404: /404/,
      }
      for (const [name, test] of Object.entries(need)) if (!test.test(names)) hit('needed', null, null, { text: name })
    }
    ran.add('fonts')
    // The two fonts that are used most are the ones of the design.
    const used = [...site.fonts.values()].filter((f) => f.n > 2).sort((a, b) => b.n - a.n)
    for (const f of used.slice(2)) hit('fonts', null, null, f.place)
  }

  async function run() {
    document.documentElement.append(host)
    keepDrawing()
    tell({ raddito: 'hello' })
    say('Raddito Audit', 'Page খোঁজা হচ্ছে …', 0)
    stage()
    await findPages()
    const all = pages.length + 2
    for (let n = 0; n < pages.length; n++) {
      goOn()
      say(
        `Page ${n + 1} / ${pages.length}`,
        (pages[n].title || pages[n].url) + ' দেখা হচ্ছে। আপনি অন্য tab-এ যেতে পারেন, শুধু এই tab-টা বন্ধ করবেন না।',
        n / all,
      )
      await checkAllSizes(n)
    }
    goOn()
    compareSections()
    say('প্রায় শেষ', 'ছবি দেখা হচ্ছে …', pages.length / all)
    await checkFiles()
    say('প্রায় শেষ', links.size + 'টা link দেখা হচ্ছে …', (pages.length + 1) / all)
    await checkAddresses()
    checkSite()
    await takePhotos()
    if (stopped) return
    report = {
      v: 1,
      url: site.base,
      name: site.name || titleBefore,
      time: Date.now(),
      wordpress: site.wordpress,
      more: site.more,
      pages: pages.map((p) => ({ url: p.url, title: p.title || p.url })),
      ran: [...ran],
      hits,
      texts,
      shots,
    }
    // Only the bar stays, so that the website can be seen again.
    part('stage').hidden = true
    host.style.bottom = 'auto'
    say('Check শেষ', linked ? 'Report Raddito Flow page-এ আছে।' : 'Report দেখতে button-টা চাপুন।', 1)
    part('stop').textContent = 'বন্ধ করুন'
    const go = part('go')
    go.hidden = false
    go.textContent = 'Report দেখুন'
    if (linked) {
      tell({ raddito: 'report', report })
      // This tab was opened by the Raddito Flow page, so closing it leads back there. The button is for browsers
      // that do not let a tab close itself.
      wait(1200).then(() => window.close())
      go.onclick = () => {
        close()
        window.close()
      }
    } else
      go.onclick = () => {
        page = window.open(home + '#audit')
        part('note').textContent = page
          ? 'Report নতুন tab-এ খুলেছে।'
          : 'Browser নতুন tab আটকে দিয়েছে। Pop-up চালু করে আবার চাপুন।'
      }
    go.focus()
  }
  run().catch((err) => {
    if (stopped) return
    part('stage').hidden = true
    host.style.bottom = 'auto'
    say('Check থেমে গেছে', short(err?.message || String(err), 160))
    part('stop').textContent = 'বন্ধ করুন'
    console.error(err)
  })
}
{
  // The bookmark loads this file with ?run. The Raddito Flow page loads it without, only for the bookmark.
  const src = document.currentScript?.src || ''
  if (/[?&]run/.test(src)) radditoAudit(new URL('../', src).href)
}
