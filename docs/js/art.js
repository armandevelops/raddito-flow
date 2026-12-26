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
const frame = (inside, dark = false) =>
  box(14, 12, 292, 126, dark ? '#1b2440' : '#fff', dark ? '#1b2440' : '#d8dcea', 10) +
  ['#f28b82', '#f9c65c', '#86d0a4']
    .map((c, i) => `<circle cx="${28 + i * 11}" cy="25" r="3.4" fill="${c}"/>`)
    .join('') +
  inside
const addressBar = (inside, hot = true) => box(66, 16, 228, 20, '#fff', hot ? blue : '#d8dcea', 6) + inside

const drawings = {
  address: [
    'File Explorer: folder-এর path উপরের address bar-এ paste করে Enter',
    frame(
      addressBar(text(75, 30, 'D:\\Websites\\Starter\\New-Website', { mono: true, size: 10 })) +
        pointer(268, 28) +
        folder(34, 56, 1) +
        folder(94, 56, 1) +
        folder(154, 56, 1) +
        keyCap(34, 106, 42, 'Ctrl') +
        text(83, 122, '+') +
        keyCap(94, 106, 26, 'V') +
        arrow(134, 118, 26) +
        keyCap(174, 106, 52, 'Enter'),
    ),
  ],
  copyFolder: [
    'এক ধাপ উপরে গিয়ে New-Website folder বেছে Ctrl + C',
    frame(
      addressBar(text(75, 30, 'D:\\Websites\\Starter', { mono: true, size: 10 }), false) +
        box(34, 46, 96, 82, '#efeeff', blue, 8) +
        folder(60, 60, 1, 'New-Website') +
        pointer(108, 88) +
        keyCap(158, 58, 36, 'Alt') +
        text(201, 74, '+') +
        keyCap(212, 58, 26, '↑') +
        keyCap(158, 96, 42, 'Ctrl') +
        text(207, 112, '+') +
        keyCap(218, 96, 26, 'C'),
    ),
  ],
  rename: [
    'Paste করার পর folder-এর নাম New-Website থেকে my-website',
    folder(40, 36, 1.4, 'New-Website') +
      arrow(134, 64, 48) +
      keyCap(142, 80, 32, 'F2') +
      folder(212, 36, 1.4) +
      box(196, 94, 94, 22, '#fff', blue, 5) +
      text(243, 109, 'my-website', { weight: 650, mid: true }),
  ],
  design: [
    'Figma file আর screenshot design folder-এর ভেতরে রাখুন',
    paper(38, 24, '.fig', blue) +
      paper(84, 24, '.png', '#137951') +
      paper(61, 80, '.jpg', '#c2457a') +
      arrow(140, 74, 40) +
      folder(206, 40, 1.6, 'design'),
  ],
  code: [
    'Claude Desktop-এর Code tab, নিচে Local আর Open folder',
    frame(
      box(80, 17, 50, 18, '#f3f4fb', '#f3f4fb', 5) +
        text(105, 30, 'Chat', { mid: true, color: grey }) +
        box(134, 17, 50, 18, '#efeeff', blue, 5) +
        text(159, 30, 'Code', { mid: true, color: blue, weight: 700 }) +
        box(34, 56, 252, 38, '#fff', '#d8dcea', 8) +
        text(46, 79, 'Message…', { color: grey }) +
        press(34, 104, 56, 'Local', false) +
        press(98, 104, 100, 'Open folder…') +
        pointer(190, 121),
    ),
  ],
  opencode: [
    'Folder-এর address bar-এ cmd লিখে Enter, তারপর কালো window-তে opencode লিখে Enter',
    box(14, 14, 292, 46, '#fff', '#d8dcea', 9) +
      folder(26, 24, 0.6) +
      box(62, 25, 176, 23, '#fff', blue, 6) +
      text(72, 41, 'cmd', { mono: true, weight: 700 }) +
      `<path d="M94 30v13" stroke="${blue}" stroke-width="1.5"/>` +
      keyCap(246, 24, 50, 'Enter') +
      `<path d="M160 65v13m-6-6 6 6 6-6" fill="none" stroke="${blue}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>` +
      box(14, 84, 292, 54, '#1b2440', '#1b2440', 9) +
      text(28, 115, 'my-website&gt;', { mono: true, color: '#aab4d6' }) +
      text(106, 115, 'opencode', { mono: true, color: '#fff', weight: 700 }) +
      keyCap(246, 98, 50, 'Enter'),
  ],
  cowork: [
    'Cowork-এর বাম পাশে Projects, তারপর plus, তারপর Use an existing folder',
    frame(
      `<path d="M104 38v100" stroke="#e2e5ed"/>` +
        box(24, 48, 72, 24, '#efeeff', '#efeeff', 6) +
        text(32, 64, 'Projects', { color: blue, weight: 650 }) +
        text(82, 65, '+', { color: blue, weight: 700, size: 15 }) +
        bar(32, 86, 50) +
        bar(32, 100, 40) +
        pointer(90, 67) +
        box(118, 48, 174, 34, '#fff', blue, 8) +
        folder(128, 56, 0.5) +
        text(158, 69, 'Use an existing folder', { weight: 600 }) +
        press(226, 100, 66, 'Create'),
    ),
  ],
  chatgpt: [
    'ChatGPT-এর বাম পাশে Projects, তারপর New project, ভেতরে design file',
    frame(
      `<path d="M116 38v100" stroke="#e2e5ed"/>` +
        text(28, 60, 'Projects', { weight: 650 }) +
        box(24, 70, 84, 24, '#efeeff', '#efeeff', 6) +
        text(32, 86, '+ New project', { color: blue, weight: 650, size: 10.5 }) +
        bar(32, 108, 50) +
        pointer(101, 89) +
        paper(136, 50, '.fig', blue) +
        paper(182, 50, '.png', '#137951') +
        box(132, 104, 158, 24, '#fff', '#d8dcea', 7) +
        text(142, 120, 'Message…', { color: grey }),
    ),
  ],
  installer: [
    'WordPress installer-এর ঘরে AI-এর দেওয়া মান বসিয়ে Install',
    box(14, 16, 126, 118, '#fff', '#d8dcea', 10) +
      text(26, 36, 'AI', { color: blue, weight: 700 }) +
      [48, 68, 88].map((y) => bar(26, y, 62) + box(98, y - 6, 30, 17, '#efeeff', '#efeeff', 5)).join('') +
      [48, 68, 88].map((y) => text(113, y + 6, 'copy', { size: 8.5, color: blue, weight: 650, mid: true })).join('') +
      arrow(150, 74, 26) +
      box(186, 16, 120, 118, '#fff', '#d8dcea', 10) +
      text(198, 36, 'WordPress', { weight: 700 }) +
      box(198, 45, 96, 16, '#fff', '#cfd4e4', 4) +
      box(198, 67, 96, 16, '#fff', '#cfd4e4', 4) +
      bar(204, 50, 48, '#b9bfd2') +
      bar(204, 72, 60, '#b9bfd2') +
      press(198, 98, 96, 'Install'),
  ],
  turnOn: [
    'WordPress-এ Raddito Flow, তারপর AI connection, তারপর Turn on',
    frame(
      `<path d="M14 40h104v98h-94a10 10 0 0 1-10-10z" fill="#1f2433"/>` +
        text(26, 62, 'Raddito Flow', { color: '#fff', weight: 650 }) +
        box(20, 72, 92, 22, blue, blue, 5) +
        text(28, 87, 'AI connection', { color: '#fff', weight: 600 }) +
        bar(28, 106, 56, '#4a5168') +
        bar(28, 120, 44, '#4a5168') +
        text(136, 64, 'AI connection', { weight: 700, size: 13 }) +
        bar(136, 76, 130) +
        press(136, 96, 78, 'Turn on') +
        pointer(200, 110),
    ),
  ],
  powershell: [
    'PowerShell-এ প্রথম command, তারপর দ্বিতীয় command, প্রতিবার Enter',
    frame(
      text(74, 29, 'PowerShell', { color: '#aab4d6', size: 10 }) +
        [
          ['1', 'opencode mcp add …', 48],
          ['2', 'opencode mcp auth …', 78],
          ['3', 'opencode mcp list', 108],
        ]
          .map(
            ([n, words, y]) =>
              `<circle cx="36" cy="${y + 10}" r="9" fill="${blue}"/>` +
              text(36, y + 14, n, { color: '#fff', weight: 700, mid: true }) +
              text(54, y + 14, words, { mono: true, color: '#fff' }),
          )
          .join('') +
        keyCap(242, 46, 50, 'Enter') +
        keyCap(242, 76, 50, 'Enter') +
        text(214, 122, 'connected', { color: '#86d0a4', weight: 650 }) +
        tick(282, 118),
      true,
    ),
  ],
  connector: [
    'Claude-এ Connectors, Add custom connector, address paste করে Add',
    frame(
      text(76, 29, 'Customize → Connectors', { color: grey, size: 10 }) +
        text(34, 62, 'Add custom connector', { weight: 700, size: 12.5 }) +
        box(34, 72, 252, 24, '#fff', blue, 6) +
        text(44, 88, 'https://my-website.example/…', { mono: true, size: 10 }) +
        press(218, 104, 68, 'Add') +
        pointer(268, 118),
    ),
  ],
  allow: [
    'Browser-এ View and edit বেছে Allow',
    frame(
      text(34, 58, 'Connect this app to your site?', { weight: 700, size: 12.5 }) +
        `<circle cx="42" cy="78" r="6" fill="#fff" stroke="${blue}" stroke-width="4"/>` +
        text(56, 82, 'View and edit', { weight: 650 }) +
        `<circle cx="164" cy="78" r="6" fill="#fff" stroke="#cfd4e4" stroke-width="1.5"/>` +
        text(178, 82, 'View only', { color: grey }) +
        press(34, 100, 78, 'Allow') +
        press(122, 100, 70, 'Cancel', false) +
        pointer(98, 114),
    ),
  ],
  always: [
    'WordPress-এর AI connection পাতায় Always allow',
    frame(
      text(34, 62, 'AI connection', { weight: 700, size: 13 }) +
        tick(44, 82, 8) +
        text(58, 86, 'Your AI app is connected') +
        press(34, 102, 100, 'Always allow') +
        pointer(127, 119),
    ),
  ],
  photos: [
    'বড় ছবি Compressor-এ দিলে ছোট WebP ছবি হয়, তারপর images folder-এ',
    `<g transform="translate(0 9)">` +
      paper(28, 40, '.jpg', '#c2457a') +
      text(44, 98, '4 MB', { mid: true, weight: 650 }) +
      arrow(74, 60, 28) +
      paper(128, 40, '.webp', '#137951') +
      text(144, 98, '180 KB', { mid: true, weight: 650, color: '#137951' }) +
      arrow(178, 60, 28) +
      folder(226, 38, 1.3, 'images') +
      '</g>',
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
    'Template-গুলো থেকে ZIP, তারপর খালি test site-এ import',
    `<g transform="translate(0 3)">` +
      [0, 1, 2]
        .map((i) => box(26 + i * 9, 34 + i * 9, 52, 62, '#fff', '#cfd4e4', 6) + bar(34 + i * 9, 43 + i * 9, 30))
        .join('') +
      arrow(112, 74, 26) +
      box(152, 42, 48, 60, '#f9c65c', '#e2a02f', 7) +
      [0, 1, 2, 3].map((i) => bar(171 + (i % 2) * 5, 48 + i * 7, 6, '#fff', 4)).join('') +
      text(176, 94, 'ZIP', { weight: 800, mid: true }) +
      arrow(210, 74, 24) +
      box(246, 42, 58, 60, '#fff', '#d8dcea', 7) +
      text(275, 60, 'Test site', { size: 10, weight: 650, mid: true }) +
      tick(275, 80) +
      '</g>',
  ],
}

function drawing(name) {
  const figure = node('div', 'drawing')
  const [words, inside] = drawings[name]
  // Fixed drawings from this file, never something that was typed in.
  figure.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 150" role="img" lang="bn" aria-label="${words}">${inside}</svg>`
  return figure
}
