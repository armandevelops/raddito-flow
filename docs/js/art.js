// The drawings on the Prompts screen. They are drawn here and hold no real site, name or address.
// Every drawing is 320 x 150. The parts below are small functions that return SVG text.
const ink = '#171927'
const grey = '#8a91a5'
const blue = '#4f45f1'
const text = (x, y, words, { size = 11, color = ink, weight = 500, mono = false, mid = false } = {}) =>
  `<text x="${x}" y="${y}" font-size="${size}" fill="${color}" font-weight="${weight}"${mid ? ' text-anchor="middle"' : ''}${mono ? ' font-family="Consolas,Menlo,monospace"' : ''}>${words}</text>`
const box = (x, y, w, h, fill = '#fff', line = '#d8dcea', r = 7) =>
  `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}" fill="${fill}" stroke="${line}"/>`
const bar = (x, y, w, color = '#e2e5ed', h = 6) =>
  `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${h / 2}" fill="${color}"/>`
const press = (x, y, w, words, main = true) =>
  box(x, y, w, 24, main ? blue : '#fff', main ? blue : '#d8dcea', 6) +
  text(x + w / 2, y + 16, words, { color: main ? '#fff' : ink, weight: 650, mid: true })
const keyCap = (x, y, w, words) =>
  box(x, y + 2, w, 24, '#cfd4e4', '#cfd4e4', 6) +
  box(x, y, w, 24, '#fff', '#cfd4e4', 6) +
  text(x + w / 2, y + 16, words, { weight: 650, mid: true })
const folder = (x, y, size = 1, name = '') =>
  `<g transform="translate(${x} ${y}) scale(${size})"><path d="M0 5a4 4 0 0 1 4-4h11l5 6h20a4 4 0 0 1 4 4v3H0z" fill="#e2a02f"/><rect y="9" width="44" height="27" rx="4" fill="#f9c65c"/></g>` +
  (name ? text(x + 22 * size, y + 36 * size + 14, name, { weight: 600, mid: true }) : '')
const paper = (x, y, words, color) =>
  `<path d="M${x + 4} ${y}h18l10 10v26a4 4 0 0 1-4 4h-24a4 4 0 0 1-4-4v-32a4 4 0 0 1 4-4z" fill="#fff" stroke="#cfd4e4"/><path d="M${x + 22} ${y}v10h10" fill="none" stroke="#cfd4e4"/>` +
  `<rect x="${x - 3}" y="${y + 20}" width="38" height="14" rx="3" fill="${color}"/>` +
  text(x + 16, y + 30.5, words, { size: 9, color: '#fff', weight: 700, mid: true })
const arrow = (x, y, w = 34) =>
  `<path d="M${x} ${y}h${w}m-7-6 7 6-7 6" fill="none" stroke="${blue}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>`
const pointer = (x, y) =>
  `<path d="M${x} ${y}l4.5 17 3.6-6.4 7.2-1.8z" fill="${ink}" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/>`
const tick = (x, y, r = 9) =>
  `<circle cx="${x}" cy="${y}" r="${r}" fill="#137951"/><path d="m${x - r * 0.42} ${y}l${r * 0.3} ${r * 0.34} ${r * 0.56}-${r * 0.68}" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>`
const sheet = (inside) => box(24, 18, 272, 114, '#fff', '#d8dcea', 10) + inside
const app = (x, y, name) =>
  box(x, y, 104, 72, '#fff', blue, 12) + text(x + 52, y + 41, name, { size: 14, weight: 700, color: blue, mid: true })

const drawings = {
  copyFolder: ['Starter folder থেকে একটা copy', folder(44, 40, 1.6) + arrow(136, 72, 44) + folder(206, 40, 1.6)],
  rename: [
    'Folder-এর নতুন নাম my-website',
    folder(118, 22, 1.8) +
      box(92, 98, 136, 30, '#fff', blue, 7) +
      text(160, 118, 'my-website', { size: 15, weight: 700, mid: true }),
  ],
  design: [
    'Figma file design folder-এর ভেতরে',
    `<g transform="translate(-12 -26) scale(1.45)">${paper(48, 46, '.fig', blue)}</g>` +
      arrow(136, 72, 44) +
      folder(206, 34, 1.6) +
      text(241, 116, 'design', { size: 15, weight: 700, mid: true }),
  ],
  openFolder: [
    'Website-এর folder AI app-এ খুলুন',
    folder(36, 30, 1.6) +
      text(71, 112, 'my-website', { size: 14, weight: 700, mid: true }) +
      arrow(130, 66, 42) +
      app(192, 30, 'AI app'),
  ],
  handover: [
    'একই folder এক AI app থেকে অন্য AI app-এ',
    [14, 226].map((x) => box(x, 40, 80, 62, '#fff', x > 100 ? blue : '#d8dcea', 12)).join('') +
      text(54, 76, 'App 1', { size: 14, weight: 700, color: grey, mid: true }) +
      text(266, 76, 'App 2', { size: 14, weight: 700, color: blue, mid: true }) +
      arrow(100, 71, 20) +
      folder(133, 48, 1.25) +
      arrow(196, 71, 20),
  ],
  installer: [
    'WordPress installer-এর ঘরগুলো পূরণ করে Install চাপুন',
    sheet(
      box(44, 34, 232, 20, '#fff', '#cfd4e4', 5) +
        bar(54, 41, 90, '#b9bfd2') +
        box(44, 62, 232, 20, '#fff', '#cfd4e4', 5) +
        bar(54, 69, 120, '#b9bfd2') +
        press(44, 94, 90, 'Install') +
        pointer(126, 110),
    ),
  ],
  turnOn: [
    'AI connection-এ Turn on চাপুন',
    sheet(text(44, 58, 'AI connection', { size: 17, weight: 700 }) + press(44, 80, 96, 'Turn on') + pointer(132, 97)),
  ],
  powershell: [
    'PowerShell-এ দুটো command, প্রতিবার paste করে Enter',
    box(24, 18, 272, 114, '#1b2440', '#1b2440', 10) +
      [
        ['1', 'Paste', 36],
        ['2', 'Paste', 84],
      ]
        .map(
          ([n, words, y]) =>
            `<circle cx="54" cy="${y + 14}" r="13" fill="${blue}"/>` +
            text(54, y + 19, n, { size: 14, color: '#fff', weight: 700, mid: true }) +
            text(82, y + 19, words, { size: 14, mono: true, color: '#fff' }) +
            keyCap(214, y + 1, 58, 'Enter'),
        )
        .join(''),
  ],
  connector: [
    'Address paste করে Add চাপুন',
    sheet(
      box(44, 42, 232, 28, '#fff', blue, 6) +
        text(56, 60, 'https://…', { size: 13, mono: true }) +
        press(44, 86, 80, 'Add') +
        pointer(116, 103),
    ),
  ],
  always: [
    'Always allow চাপুন',
    sheet(
      tick(62, 56, 12) +
        text(84, 61, 'Connected', { size: 16, weight: 700 }) +
        press(44, 84, 116, 'Always allow') +
        pointer(152, 101),
    ),
  ],
  photos: [
    'বড় ছবি Compressor-এ দিলে ছোট হয়',
    `<g transform="translate(-14 -30) scale(1.7)">${paper(44, 40, '.jpg', '#c2457a')}</g>` +
      text(88, 128, '4 MB', { size: 14, mid: true, weight: 700 }) +
      arrow(136, 72, 46) +
      paper(218, 50, '.webp', '#137951') +
      text(234, 128, '180 KB', { size: 14, mid: true, weight: 700, color: '#137951' }),
  ],
  choices: [
    'তিনটা পছন্দ: ১ Figma দেখে AI বানাবে, ২ JSON-এর layout-এ AI বানাবে, ৩ আপনি বানাবেন',
    [
      ['1', 'Figma', 'AI builds'],
      ['2', 'JSON', 'AI builds'],
      ['3', 'You', 'AI guides'],
    ]
      .map(([n, head, line], i) => {
        const x = 14 + i * 99
        return (
          box(x, 20, 94, 110, '#fff', i ? '#d8dcea' : blue, 10) +
          `<circle cx="${x + 47}" cy="48" r="14" fill="${i ? '#efeeff' : blue}"/>` +
          text(x + 47, 53, n, { size: 14, weight: 700, mid: true, color: i ? blue : '#fff' }) +
          text(x + 47, 86, head, { size: 13, weight: 700, mid: true }) +
          text(x + 47, 106, line, { mid: true, color: '#666e82' })
        )
      })
      .join(''),
  ],

  compare: [
    'বাম পাশে design, ডান পাশে তৈরি page, দুটো একই',
    [
      [30, 'Design'],
      [186, 'Website'],
    ]
      .map(
        ([x, name]) =>
          box(x, 14, 104, 100, '#fff', '#d8dcea', 8) +
          bar(x + 10, 23, 24, '#b9bfd2', 5) +
          bar(x + 66, 23, 28, '#e2e5ed', 5) +
          box(x + 10, 35, 84, 32, '#dcd9ff', '#dcd9ff', 5) +
          [0, 1, 2].map((i) => box(x + 10 + i * 29, 75, 26, 28, '#f1f2f7', '#f1f2f7', 4)).join('') +
          text(x + 52, 131, name, { weight: 650, mid: true }),
      )
      .join('') +
      text(160, 58, '=', { size: 24, weight: 700, color: blue, mid: true }) +
      tick(160, 80),
  ],

  devices: [
    'Computer, tablet আর phone তিনটাতেই দেখুন',
    box(24, 24, 140, 84, '#fff', ink, 7) +
      box(34, 34, 120, 28, '#dcd9ff', '#dcd9ff', 4) +
      [0, 1, 2].map((i) => box(34 + i * 41, 70, 38, 28, '#f1f2f7', '#f1f2f7', 4)).join('') +
      `<path d="M74 126h40m-20-18v18" stroke="${ink}" stroke-width="3" stroke-linecap="round"/>` +
      box(184, 36, 62, 90, '#fff', ink, 7) +
      box(191, 44, 48, 26, '#dcd9ff', '#dcd9ff', 4) +
      box(191, 76, 48, 18, '#f1f2f7', '#f1f2f7', 4) +
      box(191, 99, 48, 18, '#f1f2f7', '#f1f2f7', 4) +
      box(264, 54, 36, 72, '#fff', ink, 7) +
      box(269, 61, 26, 20, '#dcd9ff', '#dcd9ff', 3) +
      box(269, 86, 26, 13, '#f1f2f7', '#f1f2f7', 3) +
      box(269, 104, 26, 13, '#f1f2f7', '#f1f2f7', 3) +
      [
        [160, 26],
        [243, 38],
        [297, 56],
      ]
        .map(([x, y]) => tick(x, y, 8))
        .join(''),
  ],

  zip: [
    'Template থেকে ZIP',
    box(52, 30, 72, 88, '#fff', '#cfd4e4', 8) +
      box(62, 42, 52, 26, '#dcd9ff', '#dcd9ff', 4) +
      bar(62, 80, 52) +
      bar(62, 94, 36) +
      arrow(142, 74, 40) +
      box(204, 34, 64, 80, '#f9c65c', '#e2a02f', 9) +
      [0, 1, 2, 3].map((i) => bar(230 + (i % 2) * 6, 42 + i * 9, 7, '#fff', 5)).join('') +
      text(236, 102, 'ZIP', { size: 15, weight: 800, mid: true }),
  ],
}

function drawing(name) {
  const figure = node('div', 'drawing')
  const [words, inside] = drawings[name]
  // Fixed drawings from this file, never something that was typed in.
  figure.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 150" role="img" lang="bn" aria-label="${words}">${inside}</svg>`
  return figure
}
