// The Prompts screen: the way of a project from the first message to the end, with a prompt to copy at each step.
// The texts are plain templates. Nothing here is sent anywhere; the choices are kept in this browser only.
const videoId = 'Jx0ehqt8nLs' // the explainer on YouTube
const guideKey = 'raddito.prompts.v1'
const defaultSites = 'D:\\Raddito'
const defaultStarter = defaultSites + '\\New-Website'
const guide = { start: 'figma', kind: 'kit', app: 'opencode', brief: '', site: '', project: '', starter: defaultStarter, sites: defaultSites, done: [] }

const talk = `If you can work in my project folder, read PROGRESS.md there first. After each finished part, update it: done, next, decisions, site address, open problems. Never write a password in it.
Talk to me in simple Bangla and keep technical words in English.`
const builder =
  'The site will be built with free Elementor (classic containers and widgets, no V4 elements), Hello Elementor, ElementsKit Lite for the header, footer and menu, Jeg Elementor Kit for widgets everywhere except the header, and MetForm for forms.'

const spacing =
  'Normal sections have the same content width and the same container padding on every page, for desktop, tablet and phone. Take the values from the finished home page and write them in PROGRESS.md. Header, hero, footer and full-width sections may differ at the top and bottom, but their left and right edges line up with the rest.'
const fontRule =
  'Use clamp() only for font sizes: display text, H1 to H4 and large body text. H5, H6 and normal body text get clamp() only if the design has another size on the phone, otherwise a fixed rem. Button, menu, label and small text are always a fixed rem. Padding, margin and gaps are plain rem, with their own values for desktop, tablet and phone.'
const threeChoices =
  '(1) you build it from the design, (2) you build it with the layout of a JSON file that I name, or (3) I build it and you guide me. Say which one you recommend, and wait for my answer.'
const compare =
  'Before you say that it is finished, take screenshots of the live page on desktop, tablet and phone, compare them with the design section by section and fix the differences. If you cannot take screenshots, ask me for them. Then show me what still differs and why.'
const jsonRule =
  'Take only the layout from the JSON. Colors, fonts, buttons and spacing come from my site, and the text and images from my design. If the site already has a finished section with this layout, copy that one, otherwise build this layout. Rebuild V4 elements with classic widgets, and menus with ElementsKit.'

const isDesigned = () => guide.start === 'figma' || guide.start === 'html'
const isOwn = () => guide.start === 'own'
const isKit = () => guide.kind === 'kit'
const product = () =>
  isKit() ? 'an Elementor template kit for ThemeForest' : isOwn() ? 'a website' : 'a website for a client'
const quoted = (label) => (guide.brief.trim() ? '\n\n' + label + '\n"""\n' + guide.brief.trim() + '\n"""' : '')
const designName = () =>
  ({
    figma: 'the approved Figma design (in the project files, or I send it with this message)',
    html: 'the approved HTML design (in the project files, or I send it with this message)',
    niche: 'the approved design from our design step (in the project files, or I send it with this message)',
    own: 'the approved design from our design step (in the project files, or I send it with this message)',
  })[guide.start]
const connection = () =>
  guide.site.trim()
    ? 'Work on this site with its Raddito Flow connection: ' + guide.site.trim()
    : 'Work on my site with Raddito Flow. If more than one site is connected, ask me which one.'
// Every prompt after the connection starts and ends the same way.
const onSite = (text) => connection() + '\nThe design is ' + designName() + '.\n\n' + text + '\n\n' + talk

const firstPrompts = {
  figma: () =>
    'This is a new project: ' +
    product() +
    '. The Figma design is in the design folder, or I send it with this message. Review all of it before we start.' +
    quoted('More about the project:') +
    `

Tell me in a short list:
1. Brand name, niche and type of website.
2. The pages in the design, and the pages that are missing but needed.
3. Colors, fonts and font sizes, exactly as in the design.
4. The menu, the forms and anything that moves or opens.
5. Anything that free Elementor cannot do as designed, with the closest simple way.

Do not guess a value you cannot read. Mark it, and ask me only about what is really unclear. Do not change the design.
${builder}

${talk}`,
  html: () =>
    'This is a new project: ' +
    product() +
    '. The HTML design is in the design folder, or I send it with this message. Review all of it, with its CSS, before we start.' +
    quoted('More about the project:') +
    `

Treat it as the approved design. We will build it again with Elementor widgets and not paste the HTML, CSS or scripts into WordPress.

Tell me in a short list:
1. Brand name, niche and type of website.
2. The pages and sections it has, and the pages that are missing but needed.
3. Colors, fonts, font sizes and spacing, taken from the CSS.
4. The menu, the forms, and what the scripts do.
5. Anything that free Elementor cannot do in the same way, with the closest simple way.

Ask me only about what is really unclear. Do not change the design.
${builder}

${talk}`,
  niche: () =>
    'I am starting ' +
    product() +
    '. There is no design yet, only a niche or a short brief.' +
    (quoted('What I know:') || '\n\nNiche: [write the niche here]') +
    `

Do not build anything yet. First give me a plan to approve:
1. Type of website, who visits it and what they should do there.
2. ${isKit() ? 'Five brand name ideas that sound real, with your favorite.' : 'The brand name. If it is missing, ask me to get it from the client.'}
3. The pages, and the sections of the home page in order, with one line on what each section says.
4. The look: colors with HEX codes, a font pair from Google Fonts, button and image style.
5. ${isKit() ? 'What similar kits do, and how this one will be different.' : 'A short list of questions for the client: logo, texts, photos, phone, address, opening hours, domain.'}

Mark what is a guess. Never invent facts such as reviews, awards, prices or numbers of customers${isKit() ? '. Sample texts are fine when they are clearly samples' : ''}.
${builder}

${talk}`,
  own: () =>
    'I want to start ' +
    product() +
    ' of my own.' +
    (quoted('My idea:') ||
      '\n\nI have no niche yet. Suggest five niches first, say in one line why each is worth it, and wait for my choice.') +
    `

Do not build anything yet. After the niche is clear, give me a plan to approve:
1. Type of website, who visits it and what they should do there.
2. Five brand name ideas that sound real, with your favorite.
3. The pages, and the sections of the home page in order, with one line on what each section says.
4. The look: colors with HEX codes, a font pair from Google Fonts, button and image style.
5. What similar ${isKit() ? 'kits' : 'websites'} do, and how this one will be different.

Mark what is a guess. The design must be original, not a copy of another site.
${builder}

${talk}`,
}

// Where to start in each AI app, and how it is connected to a site. Button names checked in December 2026.
const allowAccess = 'Browser-এ site খুললে <b>View and edit</b> বেছে <b>Allow</b> চাপুন।'
const connectClaude = [
  'WordPress-এর <b>AI connection</b> পাতা থেকে address copy করুন।',
  'Claude-এ <b>Customize → Connectors → Add custom connector</b>-এ paste করে <b>Add</b> চাপুন।',
  '<b>Connect</b> চাপুন। ' + allowAccess,
  'Website-এর folder-এ নতুন chat নিন।',
]
const connectClaudeMore = [
  'OAuth client চাইলে <b>Register automatically</b> বাছুন।',
  'Chat-এ connector বন্ধ থাকলে <b>+ → Connectors</b> থেকে চালু করুন।',
]
// steps and connect: what everybody needs. more and connectMore: shown under "More help".
const apps = {
  code: {
    name: 'Claude Code',
    connectArt: 'connector',
    steps: [
      'Claude Desktop-এ <b>Code</b> tab খুলে নতুন session নিন।',
      '<b>Local</b> বেছে <b>Open folder…</b> থেকে website-এর folder দিন।',
    ],
    more: ['Paid plan লাগে।', 'Folder-এর নিয়ম Claude নিজে পড়ে নেবে।'],
    connect: connectClaude,
    connectMore: connectClaudeMore,
  },
  opencode: {
    name: 'OpenCode',
    connectArt: 'powershell',
    steps: [
      'OpenCode-এ উপরের <b>Project folder</b> খুলুন। নতুন project হলে <b>New session</b> নিন।',
      'ধাপ ৩ শেষ করে <b>Done, next step</b> চাপুন। পরের ধাপের prompt দিন। বিকল্প হিসেবে <b>START.md</b>-এর প্রথম prompt ব্যবহার করতে পারেন।',
      'পরে একই folder-এ নতুন chat খুলে লিখুন: <b>Read PROGRESS.md and go on with the next step.</b>',
    ],
    more: [
      'Folder-এর নিয়ম OpenCode নিজে পড়ে নেবে।',
      'Terminal-এ চালালে: folder-এর address bar-এ <b>cmd</b> লিখে Enter, তারপর <b>opencode</b> লিখে Enter।',
      'Terminal-এ নতুন chat: <b>/new</b>। আগের chat: <b>/sessions</b>।',
    ],
    connect: [
      'WordPress-এর <b>AI connection</b> পাতায় <b>OpenCode</b> tab খুলুন। ওখানে দুটো command আছে।',
      'নতুন website-এর <b>Project folder</b> খুলুন। File Explorer-এর address bar-এ <b>powershell</b> লিখে Enter দিন। প্রথম command চালান। এই project-এর জন্য <b>--global</b> বাদ রাখুন।',
      'দ্বিতীয়টাও paste করে Enter দিন। ' + allowAccess,
      'OpenCode বন্ধ করে আবার খুলে <b>নতুন session</b> নিন।',
    ],
    connectMore: [
      'ঠিক হয়েছে কি না দেখতে PowerShell-এ <b>opencode mcp list</b> লিখুন। Site-টা connected দেখাবে।',
      'অন্য site-ও connected থাকতে পারে। কাজ শুরুর আগে এই project-এর URL আর connection মিলিয়ে নিন। পুরোনো project থেকে <b>opencode.json</b> copy করবেন না।',
      'পুরোনো session নতুন connection চেনে না।',
    ],
  },
  claude: {
    name: 'Cowork',
    connectArt: 'connector',
    instructions: true,
    steps: [
      'Claude Desktop-এ <b>Cowork → Projects → +</b> চাপুন।',
      '<b>Use an existing folder</b> থেকে website-এর folder দিন।',
      'নিচের instructions copy করে বসান, তারপর <b>Create</b> চাপুন।',
    ],
    more: ['Paid plan লাগে।', '<b>Project coordinator</b> switch দেখলে বন্ধ রাখুন, তাহলে প্রতিটা chat আপনি নিজে খুলবেন।'],
    connect: connectClaude,
    connectMore: connectClaudeMore,
  },
  chatgpt: {
    name: 'ChatGPT',
    connectArt: 'connector',
    instructions: true,
    steps: [
      '<b>Projects → New project</b> চাপুন।',
      'নিচের instructions copy করে project-এর instructions-এ বসান।',
      'Design file upload করুন।',
    ],
    more: [
      'Free plan-এ এক project-এ মাত্র ৫টা file রাখা যায়।',
      'Web-এর ChatGPT কম্পিউটারের folder দেখতে পায় না, তাই file upload করতে হয়।',
    ],
    connect: [
      'WordPress-এর <b>AI connection</b> পাতায় <b>ChatGPT</b> tab-এর ধাপগুলো করুন।',
      allowAccess,
      'Project-এর ভেতরে নতুন chat নিন।',
    ],
  },
}

// Kind, name and what belongs there.
const folderTree = [
  ['folder', 'design', 'Figma, HTML, screenshots'],
  ['folder', 'images', 'full-size photos'],
  ['folder', 'json', 'Elementor layouts you like, in header, hero, section, footer and form'],
  ['folder', 'notes', 'client messages, texts'],
  ['folder', 'rules', 'your own rule files, if you have any'],
  ['file-text', 'AGENTS.md', 'the project instructions below'],
  ['file-text', 'CLAUDE.md', 'one line: @AGENTS.md'],
  ['file-text', 'PROGRESS.md', 'the AI makes this and keeps it up to date'],
]
function treeView() {
  const row = ([kind, name, note]) => {
    const n = node('li', kind === 'folder' ? 'dir' : '')
    n.append(icon(kind), node('b', '', name), node('span', '', note))
    return n
  }
  const box = node('div', 'folderTree')
  const list = node('ul', '')
  list.append(...folderTree.map(row))
  const top = node('p', 'dir')
  top.append(icon('folder'), node('b', '', 'my-website'))
  box.append(top, list)
  return box
}

// Standing rules for the project in the AI app, so that every new chat begins in the same way.
const projectInstructions =
  () => `This project is one Elementor website or template kit. Its folder has design, images, json (Elementor layouts by type) and notes.
If the folder has an AGENTS.md, read it first. It wins where it differs from these instructions. If there is a rules folder, open only the file for the current step.

- At the start of each chat, read PROGRESS.md. If it does not exist, make it. If there is a LESSONS.md, read it before the setup and before the first part you build.
- After each finished part, update PROGRESS.md: done, next, decisions, site address, open problems. Keep it short, so that another AI app can continue from it.
- Never write a password or a key in any file or chat.
- After the site is connected, use Raddito Flow. Call project_steps to see where the project stands. If it does not match PROGRESS.md, the site is right. If you have no Raddito Flow tools for this website, or they belong to another website, stop and tell me.
- Follow the approved design exactly. Never guess a value: ask me only for the one that is missing, and go on with the rest.
- ${builder}
- Finish the setup and check it before the first section is built. Then work in this order: header, footer, home page, inner pages.
- Before each of these parts, ask me to choose: ${threeChoices}
- Inside a part, go on without stopping after each small step. Ask before you delete or overwrite something that has content.
- ${compare}
- ${fontRule}
- ${spacing}
- Before you build a section, look for a finished one of the same kind on the site and reuse it.
- When I choose a JSON file: ${jsonRule} If json/INDEX.md exists, read it to find a file, and never load a whole JSON into the chat.
- I take care of image licenses myself. Do not ask about them or list them.
- Talk to me in simple Bangla and keep technical words in English.`

// The tabs for the AI apps are on two steps. A choice on one shows on the other as well.
function appTabs(show) {
  const box = node('div', 'appTabs')
  const tabs = node('div', 'segments')
  const body = node('div', '')
  for (const key of Object.keys(apps)) {
    const tab = button('', '', apps[key].name, () => {
      guide.app = key
      saveGuide()
      all('.appTabs').forEach((n) => n.show())
    })
    tab.dataset.app = key
    tabs.append(tab)
  }
  box.show = () => {
    for (const tab of tabs.children) {
      const on = tab.dataset.app === guide.app
      tab.classList.toggle('active', on)
      tab.setAttribute('aria-pressed', on)
    }
    body.replaceChildren(...show(apps[guide.app]))
  }
  box.show()
  box.append(tabs, body)
  return box
}
// The texts are fixed ones from this file, never something that was typed in.
function bangla(tag, html) {
  const n = node(tag, '')
  n.lang = 'bn'
  n.innerHTML = html
  return n
}
function banglaList(lines) {
  const list = node('ol', '')
  list.lang = 'bn'
  list.append(...lines.map((html) => bangla('li', html)))
  return list
}
// A list whose items each have a drawing: [name of the drawing, text].
function pictureList(items) {
  const list = node('ol', 'pictures')
  list.lang = 'bn'
  for (const [name, html] of items) {
    const item = node('li', '')
    item.append(drawing(name), bangla('p', html))
    list.append(item)
  }
  return list
}
// Text with its drawing beside it, or above it on a phone.
function withArt(content, name) {
  const box = node('div', 'withArt')
  box.append(content, drawing(name))
  return box
}
// Everything that is not needed every time stays closed.
function more(title, ...content) {
  const box = node('details', 'byHand')
  box.append(node('summary', '', title), ...content)
  return box
}
// A folder on the user's computer. It is typed in once and stays in this browser, also for the next project.
function folderField(key, label, example, refresh) {
  const box = node('div', 'folderField')
  const name = node('label', '', label)
  const input = node('input', '')
  name.htmlFor = input.id = 'folder-' + key
  Object.assign(input, { type: 'text', maxLength: 400, autocomplete: 'off', spellcheck: false, placeholder: example })
  input.value = guide[key]
  const copy = button('btn', 'copy', 'Copy', async () => {
    if (!guide[key]) return input.focus()
    try {
      await navigator.clipboard.writeText(guide[key])
      copy.lastChild.textContent = 'Copied'
      setTimeout(() => (copy.lastChild.textContent = 'Copy'), 1600)
    } catch {
      input.select()
    }
  })
  copy.setAttribute('aria-label', 'Copy: ' + label)
  input.oninput = () => {
    guide[key] = input.value.trim().replace(/^"|"$/g, '') // Windows copies a path with quotes
    refresh()
    saveGuide()
  }
  const row = node('div', '')
  row.append(input, copy)
  box.append(name, row)
  return box
}

// This is a path preview. Only the local Windows launcher creates folders.
function projectFolders() {
  const box = node('div', 'projectFolders')
  const name = node('input', '')
  const label = node('label', '', 'Website folder name')
  label.htmlFor = name.id = 'projectFolder'
  Object.assign(name, { type: 'text', maxLength: 80, placeholder: 'My-Website', autocomplete: 'off', value: guide.project })
  const hint = node('p', 'folderHint')
  hint.id = 'folderHint'
  hint.lang = 'bn'
  name.setAttribute('aria-describedby', hint.id)
  const rows = node('div', 'pcPaths')
  function pathRow(title, parent = rows) {
    const row = node('div', 'pcPath')
    const path = node('code', '')
    const text = node('div', '')
    text.append(node('b', '', title), path)
    const copy = button('btn', 'copy', 'Copy', async () => {
      try {
        await navigator.clipboard.writeText(path.textContent)
        copy.lastChild.textContent = 'Copied'
      } catch {
        window.getSelection().selectAllChildren(path)
        copy.lastChild.textContent = 'Ctrl+C'
      }
      setTimeout(() => (copy.lastChild.textContent = 'Copy'), 1600)
    })
    copy.setAttribute('aria-label', 'Copy: ' + title)
    row.append(text, copy)
    parent.append(row)
    return (value, example = '') => {
      path.textContent = value || example || '—'
      copy.disabled = !value
    }
  }
  const launcher = pathRow('Create a website')
  const starter = pathRow('Master starter')
  const project = pathRow('Project folder')
  const design = pathRow('Design folder')
  const files = more('কোন file কোথায় রাখবেন')
  const locations = [
    ['images', 'Original photos'],
    ['notes\\order.md', 'Project brief'],
    ['json\\INDEX.md', 'Elementor layouts'],
    ['rules', 'Step-by-step rules'],
    ['START.md', 'First prompts'],
    ['AGENTS.md', 'AI instructions'],
    ['LESSONS.md', 'Lessons from previous work'],
    ['PROGRESS.md', 'Resume in a new chat'],
  ].map(([file, title]) => [file, pathRow(title, files)])
  const library = pathRow('Global Library · OpenCode', files)
  files.append(bangla('p', 'এই PC-তে Global Library-এর <b>Projects</b> folder-এ প্রতিটি website-এর আলাদা record থাকে।'))
  library(defaultSites + '\\Elementor Automation — Prompt Library\\OpenCode')
  function refresh() {
    const root = guide.sites.replace(/[\\/]+$/, '')
    const value = guide.project.trim()
    const folder = root && value ? root + '\\' + value : ''
    // Match Create-Website.py's Windows folder names and keep the master separate.
    const valid = /^[\p{L}\p{N}_][\p{L}\p{N}_ .&()'-]{0,79}$/u.test(value) && !value.endsWith('.') &&
      !/^(?:con|prn|aux|nul|com[1-9¹²³]|lpt[1-9¹²³]) *(?:\.|$)/i.test(value) &&
      folder.toLowerCase() !== guide.starter.replace(/\//g, '\\').replace(/\\+$/, '').toLowerCase()
    const example = !value && root ? root + '\\My-Website' : ''
    const target = valid ? folder : ''
    launcher(root && root + '\\Create-Website.cmd')
    starter(guide.starter)
    project(target, example)
    design(target && target + '\\design', example && example + '\\design')
    for (const [file, update] of locations) update(target && target + '\\' + file, example && example + '\\' + file)
    name.setAttribute('aria-invalid', Boolean(value && !valid))
    hint.textContent = !root ? 'My folder paths-এ website রাখার মূল folder দিন।'
      : !value ? 'নিচে উদাহরণ দেখুন। নিজের website-এর নাম লিখলে তার path দেখা যাবে।'
      : !valid ? 'শুধু নতুন folder-এর নাম দিন। পুরো path, Windows-এর সংরক্ষিত নাম বা master-এর নাম ব্যবহার করবেন না।'
      : 'নামটি এই browser-এ থাকে। PC-তে folder বানাতে নিচের .cmd file চালান।'
  }
  name.oninput = () => {
    guide.project = name.value
    refresh()
    saveGuide()
  }
  box.append(
    label, name, hint, rows,
    more(
      'My folder paths',
      bangla('p', 'PC-তে অন্য জায়গায় রাখলে এখানে path ঠিক করুন। এই browser-এ পরের project-এর জন্যও থাকবে।'),
      folderField('sites', 'My websites are in', defaultSites, refresh),
      folderField('starter', 'My starter folder', defaultStarter, refresh),
      bangla('p', 'Folder খুলতে path copy করে File Explorer-এর address bar-এ paste করে Enter দিন।'),
    ),
  )
  refresh()
  return [box, files]
}

function designGuide() {
  if (guide.start === 'html') return bangla('p', 'অনুমোদিত HTML, CSS, ছবি ও অন্যান্য asset একই structure-এ <b>design</b> folder-এ রাখুন।')
  if (!isDesigned()) return bangla('p', 'Niche বা idea <b>notes\\order.md</b> বা <b>Your project</b>-এ লিখুন। Plan অনুমোদনের পর final HTML রাখুন <b>design</b> folder-এ।')
  const box = node('div', '')
  box.append(
    bangla('p', 'Figma-তে পরিবর্তন থাকলে আগে শেষ করুন। তারপর <b>File → Save local copy</b> দিয়ে final <b>.fig</b> উপরের <b>Design folder</b>-এ রাখুন। Desktop ও phone screenshot থাকলে সেগুলোও একই folder-এ রাখুন।'),
    more(
      'OpenCode দিয়ে আগে Figma edit করতে চাইলে',
      banglaList([
        'Project folder থেকে PowerShell খুলে <b>opencode mcp list</b> চালান। <b>figma</b> না থাকলে একবার চালান: <code>opencode mcp add figma --url https://mcp.figma.com/mcp</code>',
        'OpenCode-এ ওই folder-এ নতুন session নিন। <b>/mcps → figma</b> থেকে sign in করে অনুমতি দিন। File-এ edit access আর উপযুক্ত Figma plan লাগবে।',
        'Original-এর একটি copy রাখুন। AI-কে যে file-এ কাজ করবেন তার link, frame আর কী বদলাতে হবে বলুন। ফল দেখে তারপর local copy save করুন।',
      ]),
    ),
  )
  return box
}

function placeGuide() {
  const box = node('div', 'place')
  const [folders, files] = projectFolders()
  box.append(
    node('h3', '', '1. Create the project folder'),
    folders,
    banglaList([
      'File Explorer-এ <b>Create-Website.cmd</b> double-click করুন। <b>Website name</b> দেখালে উপরের নামটি লিখে Enter দিন।',
      'নতুন <b>Project folder</b>-এ কাজ করুন। একই নামে folder থাকলে আগে দেখে নিন সেটি এই project-এর কি না। <b>Master starter</b> অক্ষত রাখুন।',
    ]),
    files,
    more(
      'Create-Website.cmd না চললে',
      bangla('p', 'এই PC-তে <b>Create-Website.cmd</b>, <b>Create-Website.py</b> ও <b>New-Website</b> একই folder-এ থাকে। Python বা এই file দুটো না থাকলে, অথবা master অন্য জায়গায় থাকলে নিজে copy করুন।'),
      pictureList([
        ['copyFolder', '<b>Master starter</b> copy করে <b>My websites are in</b> folder-এ paste করুন।'],
        ['rename', 'শুধু কপির নাম বদলে নতুন website-এর নাম দিন।'],
        ['openFolder', 'নতুন folder খুলে <b>START.md</b> ও <b>PROGRESS.md</b> দেখে নিন।'],
      ]),
      bangla('p', 'পুরোনো project-এর progress, ছবি বা connection copy করবেন না।'),
    ),
    more(
      'No starter folder?',
      bangla('p', 'Website-এর নামে একটা folder বানান। ভেতরে এগুলো রাখুন:'),
      treeView(),
      bangla('p', 'এই লেখাটা <b>AGENTS.md</b> file-এ বসান। <b>CLAUDE.md</b>-এ শুধু <b>@AGENTS.md</b> লিখুন।'),
      promptBox(projectInstructions, 'Copy instructions'),
    ),
    node('h3', '', '2. Open it in your AI app'),
    appTabs((app) => [
      withArt(banglaList(app.steps), 'openFolder'),
      ...(app.instructions ? [promptBox(projectInstructions, 'Copy instructions')] : []),
      more('More help', banglaList(app.more)),
    ]),
    node('h3', '', '3. ' + (isDesigned() ? 'Save the design' : 'Add the brief')),
    designGuide(),
  )
  return box
}
function connectGuide() {
  const box = node('div', 'place')
  box.append(
    node('h3', '', '1. In WordPress'),
    withArt(
      banglaList([
        '<a href="plugin/raddito-flow-guard.zip" download>Plugin ZIP download করুন</a>।',
        '<b>Plugins → Add Plugin → Upload Plugin</b> থেকে install আর activate করুন।',
        '<b>Raddito Flow → AI connection</b>-এ <b>Turn on</b> চাপুন।',
      ]),
      'turnOn',
    ),
    node('h3', '', '2. In your AI app'),
    appTabs((app) => [
      withArt(banglaList(app.connect), app.connectArt),
      ...(app.connectMore ? [more('More help', banglaList(app.connectMore))] : []),
    ]),
    node('h3', '', '3. Finish'),
    withArt(
      banglaList([
        'WordPress-এর <b>AI connection</b> পাতায় <b>Always allow</b> চাপুন।',
        'এই পাতার <b>Site address</b> ঘরে site-এর ঠিকানা লিখুন।',
      ]),
      'always',
    ),
  )
  return box
}
// Going on with a project that was started in another app or on another computer.
function handoverGuide() {
  const box = node('div', 'place')
  box.append(
    withArt(
      banglaList([
        'নতুন app-এ website-এর <b>একই folder</b> খুলুন।',
        'নিচের prompt-টা দিন।',
        'Site-এ কাজ করতে ওই app-টা একবার connect করুন।',
      ]),
      'handover',
    ),
  )
  return box
}

// chat: whether the step starts in a new chat or goes on in the same one. who: what the user does, in simple Bangla. prompt: what the user copies. go: a button to the compressor, or to the audit.
const guideSteps = [
  {
    id: 'place',
    title: () => 'Start a new website: folders and files',
    guide: placeGuide,
  },
  {
    id: 'plan',
    chat: 'new',
    title: () => (isDesigned() ? 'Review the design' : 'Plan the project'),
    who: () =>
      isDesigned()
        ? [
            guide.start === 'figma'
              ? 'Prompt-টা দিন, সাথে Figma link, <b>.fig</b> ফাইল বা screenshot দিন।'
              : 'Prompt-টা দিন, সাথে client-এর HTML ফাইল বা ZIP দিন।',
            'AI নাম, niche আর page-এর তালিকা বলবে। ভুল থাকলে ঠিক করে দিন।',
          ]
        : [
            '<b>Your project</b>-এর ঘরে niche বা যা জানেন লিখুন। Prompt-এ নিজে বসে যাবে।',
            'Prompt-টা দিন।',
            'Plan পছন্দ হলে "approved" লিখুন, না হলে কী বদলাবে বলুন।',
          ],
    prompt: () => firstPrompts[guide.start](),
  },
  {
    id: 'design',
    chat: 'same',
    title: () => 'Make the design',
    show: () => !isDesigned(),
    who: () => [
      'Prompt-টা দিন।',
      'আগে Home page দেখুন। পছন্দ হওয়ার পর বাকি page করতে বলুন।',
      'শেষ HTML ফাইলটা project-এর <b>design</b> folder-এ রাখুন, আর AI project-এর file-এও দিন। পরের সব chat-এ এটাই design।',
    ],
    prompt: () => `The plan is approved. Now make the design as one HTML file that I can open in a browser.

1. Start with the header, the home page and the footer only, and wait until I approve them.
2. Then add the inner pages in the same style, each with its own button at the top of the file.
3. It must look right at 1440, 768 and 390 pixels wide.
4. Use the approved colors and fonts, and the same style for every button, card and heading.
5. Use only layouts that classic Elementor containers and widgets can do. Nothing that needs custom code.
6. Use plain placeholder boxes for photos, and write in each box what the photo should show.

This file is only the design. We will build it again in Elementor and not paste the HTML there.

${talk}`,
  },
  {
    id: 'install',
    art: 'installer',
    chat: 'same',
    title: () => 'Install WordPress',
    who: () => [
      'Prompt-টা দিন, সাথে installer-এর screenshot দিন। Password থাকলে ঢেকে দিন।',
      'AI-এর দেওয়া মানগুলো copy করে installer-এ বসান।',
      '<b>আসল password chat-এ লিখবেন না।</b> Installer-এর generator বা password manager থেকে নিন। AI-এর password শুধু উদাহরণ।',
    ],
    prompt:
      () => `Now guide me through the WordPress install on my hosting. I will send you a screenshot of the installer.

Give me a table with every field I can see and a value to copy:
- https, domain, and a folder name in small letters
- site name and tagline that fit this project
- 5 usernames, never admin, and say which one is best
- 5 example passwords of 20 or more characters. They are only examples; I will make the real one myself
- admin email, language and table prefix
- Multisite off, WordPress Cron left on, no extra plugins or themes
- your advice for automatic updates and backup

Before I click Install, tell me the final address and check with me that no other site is in that folder. Never ask me for a password. Give me one step at a time.

${talk}`,
  },
  {
    id: 'connect',
    title: () => 'Download and connect the Raddito Flow plugin',
    guide: connectGuide,
  },
  {
    id: 'setup',
    chat: 'new',
    title: () => 'Check the site and finish the setup',
    who: () => [
      'Connect করার পরে খোলা নতুন chat-এ prompt-টা দিন।',
      'AI নিজেই theme, plugin, setting, রং, font, page আর menu বসাবে। শেষে কী ঠিক আছে আর কী বাকি, তা দেখাবে।',
    ],
    prompt: () =>
      onSite(`The site is connected. Check first that you have the Raddito Flow tools of this website. If not, stop and tell me.

If my folder has a LESSONS.md, read it. Then do everything that comes before the design:
1. Run check_site_setup and apply_site_setup until nothing is left.
2. Site title, tagline, site icon and logo.
3. Global colors and fonts exactly from the design, and the styles for body text, headings, links, buttons and form fields.
4. The pages from the design, as empty Elementor pages, and the homepage.
5. The main menu and the footer menus.

If my folder has a rules folder, check the site against rule files 02 to 06, one after the other.
Do not guess a value. Ask me only for what is missing and go on with the rest. At the end tell me what is right, what you fixed and what is still open. Do not start the header before that is finished.`),
  },
  {
    id: 'images',
    art: 'photos',
    chat: 'same',
    title: () => 'Prepare the images',
    go: true,
    who: () => [
      'Prompt দিন। AI বলবে কোন ছবি লাগবে, কী নামে আর কত বড়।',
      'ছবিগুলো <b>Compressor</b>-এ দিন: বড় ছবিতে Hero, ছোট ছবিতে Card। Logo-ও WebP হবে, শুধু site icon PNG।',
      'Compress করা ছবি <b>images</b> folder-এ রাখুন, তারপর chat-এ দিন বা WordPress Media Library-তে upload করুন।',
    ],
    prompt: () =>
      onSite(`List every image the design needs, in one table: page and section, what it shows, file name in small letters with hyphens, width in pixels, alt text and a readable title. Leave the alt text empty for pure decoration. Everything is WebP, only the site icon is PNG.

Look in the Media Library first and mark what is already there. When I give you the finished files, upload them with their alt text and title and check that none is there twice.`),
  },
  {
    id: 'shell',
    art: 'choices',
    chat: 'new',
    title: () => 'Header and footer',
    who: () => [
      'AI আগে জিজ্ঞেস করবে: Figma দেখে বানাবে, JSON-এর layout-এ বানাবে, নাকি আপনি বানাবেন আর সে guide করবে। নম্বর লিখে বলুন।',
      'Computer, tablet আর phone-এ দেখে তারপর publish করতে বলুন।',
    ],
    prompt: () =>
      onSite(`Continue with project_steps. We do the header first and then the footer.

Before each one, ask me to choose: ${threeChoices}
Follow the design exactly: same text, order, sizes and colors. Use the global colors and fonts and the real menus. Make the header, footer and menu with ElementsKit. No Jeg Elementor Kit in the header. The menu must open and close on a phone.
${fontRule}
After each one run check_design and fix what it finds. ${compare} Let me look at it before you publish.`),
  },
  {
    id: 'home',
    art: 'compare',
    chat: 'new',
    title: () => 'Home page',
    who: () => [
      'AI আগে জিজ্ঞেস করবে কে বানাবে, তারপর পুরো page করে design-এর সাথে মিলিয়ে দেখাবে। কিছু ভুল হলে লিখুন।',
      'শুধু একটা section JSON-এর layout-এ চাইলে নিচের <b>Use a JSON section</b> prompt-টা দিন।',
      'ভুল বোঝাতে screenshot দিলে কাজ দ্রুত হয়।',
    ],
    prompt: () =>
      onSite(`Continue with project_steps. Now the home page.

Ask me first to choose: ${threeChoices}
Then work section by section, in the order of the design, and go on without stopping after each one.
Follow the design exactly. Do not add, leave out or reword anything. Before you build a card, button or heading, look for the same thing on this site and copy it. Use the global colors and fonts. Set the tablet and phone sizes right away.
${fontRule}
Give all normal sections the same content width and container padding, and write the final values for desktop, tablet and phone in PROGRESS.md. If you cannot open my folder, show them to me. Every other page will use them.
At the end run check_design and fix what it finds. ${compare}`),
  },
  {
    id: 'inner',
    chat: 'new',
    title: () => 'Inner pages',
    who: () => [
      'একবারে একটা page করুন। একটা শেষ হলে "next page" লিখুন।',
      '২-৩টা page পরপর নতুন chat নিন, আর নিচের <b>Continue in a new chat</b> prompt-টা দিন।',
    ],
    prompt: () =>
      onSite(`Continue with project_steps. Now the inner pages, one page at a time.

Tell me which pages are open and start with the first one. Before each page, ask me to choose: ${threeChoices}
Use the sections that are already on the site again: page title area, cards, call to action, forms. Change only the content. Keep the content width and container padding of the home page on every page, for desktop, tablet and phone, so that the left and right edges line up.
If the design has no picture for a page, show me a short plan of its sections first and wait for my yes.
Run check_design after each page. ${compare} Then go to the next.`),
  },
  {
    id: 'check',
    art: 'devices',
    chat: 'new',
    title: () => 'Final check',
    who: () => [
      'AI যা ঠিক করতে পারে করবে।',
      '<b>Audit</b> page-এ website-এর link দিয়ে check করুন। যা ভুল বের হয়, <b>ভুলগুলো copy করুন</b> চেপে AI-কে দিন।',
      'আপনি নিজে computer, tablet আর phone-এ প্রতিটা page খুলুন। Menu, link আর প্রতিটা form একবার করে পরীক্ষা করুন।',
      'ভুল পেলে page-এর নাম আর screenshot দিন।',
    ],
    prompt: () =>
      onSite(`Continue with project_steps. Every page is built, so do the final check.

1. Run check_design for the whole site. Fix the clear mistakes and ask me about the rest.
2. Compare every page with the design: text, order, spacing, colors, images.
3. Check links, menus, one H1 on each page, alt text, and leftover sample text.
4. Give me a short list of what I have to test myself on real devices, with each form.

Do not say that something works if you did not test it. At the end tell me clearly: ready, or not ready and why.`),
    go: 'audit',
  },
  {
    id: 'export',
    art: 'zip',
    chat: 'new',
    title: () => 'Envato export',
    show: isKit,
    who: () => [
      '<b>Media cleanup</b>-এ অব্যবহৃত ছবি Trash-এ দিন।',
      'প্রতিটা page, header, footer আর form-এর screenshot (PNG বা JPG) আর একটা cover image Media Library-তে দিন।',
      '<b>Template export</b>-এ scan করে <b>Prepare templates</b> চাপুন।',
      'প্রতিটা ছবির <b>#</b> বদলে আসল source link দিন, তারপর ZIP export করুন।',
      'ZIP-টা একটা খালি test site-এ import করে সব template দেখুন।',
    ],
    prompt: () =>
      onSite(`Continue with project_steps. This is a template kit, so take me through the Envato export, one step at a time.

Rules:
- The original pages stay as they are. Only copies go into the Envato plugin.
- One blog list page and one blog details page. No single articles.
- Every separate form has the type Other.
- # is only a temporary image source. I put in the real links myself.

Check the current Envato rules on their own help pages before you state one. Tell me when I need to do something by hand. After I import the ZIP on a clean test site, go through the result with me. If something is wrong, we fix it here and export again.`),
  },
  {
    id: 'deliver',
    chat: 'same',
    title: () => (isKit() ? 'ThemeForest listing' : isOwn() ? 'Launch the website' : 'Hand over to the client'),
    who: () =>
      isKit()
        ? [
            'AI title, description, tag আর buyer guide লিখবে। পড়ে ঠিক করুন।',
            'Thumbnail, preview image আর দাম আপনি দেবেন। Submit-ও আপনি করবেন।',
          ]
        : isOwn()
          ? [
              'Google-এ দেখাতে চাইলে এখন search engine-এর অনুমতি চালু করুন।',
              'Backup চালু আছে কি না দেখুন।',
              'আর না লাগলে <b>AI connection</b> থেকে app disconnect করুন।',
            ]
          : [
              'Client-এর জন্য লেখা guide-টা পড়ে দেখুন, তারপর পাঠান।',
              'Client-কে আলাদা login দিন। নিজের password পাঠাবেন না।',
              'কাজ শেষে না লাগলে <b>AI connection</b> থেকে app disconnect করুন।',
            ],
    prompt: () =>
      isKit()
        ? onSite(`Continue with project_steps. The exported ZIP passed the import test. Write in simple English, for me to review:

1. Item title, short summary, three key features and the full description.
2. The list of templates and the plugins the buyer needs.
3. Tags.
4. A buyer guide: install, import order, homepage, menus, header and footer, forms, changing colors, fonts, logo and images, image credits.

Check the current ThemeForest limits on their own help pages. Claim only what is in the kit and was tested. I make the thumbnail, set the price and submit it myself.`)
        : isOwn()
          ? onSite(`Continue with project_steps. This is my own website, so skip the Envato export and prepare the launch.

1. Check with me: search engines may see the site, each form sends to my address, there is a backup, and no sample text is left.
2. Write a title and a short search description for each page. Tell me which ones I have to enter by hand.
3. Give me a short list of what to look after each month: updates, backups, forms.

Never ask me for a password.`)
          : onSite(`Continue with project_steps. This is a website for a client, so skip the Envato export and prepare the handover.

1. Check with me: search engines may see the site, each form sends to the client's address, there is a backup, and no sample text is left.
2. Write a short guide for the client, in the client's language: log in, change text and images, menus, colors and fonts, and where form entries arrive.
3. Write a short, friendly message that I can send with the guide.

Never put a password in the guide or the message.`),
  },
]

const anytimePrompts = [
  {
    id: 'handover',
    title: 'Go on in another Claude or OpenCode',
    guide: handoverGuide,
    go: 'connect',
    prompt:
      () => `This project was started in another app. Read AGENTS.md, PROGRESS.md and LESSONS.md in this folder first.

Tell me in a few lines what is finished and what comes next, then go on with the next step. Do not start again and do not change finished parts.
If you need the site and have no Raddito Flow tools for this website, or they belong to another website, stop and tell me, so that I can connect you first.

${talk}`,
  },
  {
    title: 'Use a JSON section',
    note: 'পছন্দের Elementor JSON-এর layout-এ section বানাতে। AI আপনার <b>json</b> folder পড়তে পারলে শুধু file-এর নাম লিখুন। ChatGPT বা Muse হলে file-টা message-এর সাথে দিন।',
    prompt: () =>
      onSite(`Use my JSON file "[name of the JSON]" for the [type, such as hero] section on the page "[page]".

Read the file from the json folder of my project. If you cannot open that folder and the file is not in this message, ask me to send it.
Tell me in one line which type and layout it shows. ${jsonRule}
If the design shows another layout for this section, ask me which one to follow. Do not change the section you copy from.
Tell me at the end what you reused and what is new.`),
  },
  {
    title: 'Continue in a new chat',
    note: 'Chat লম্বা হলে বা পরের দিন শুরু করলে। Design-টা আবার দিন।',
    prompt: () =>
      onSite(
        'We already started this project. Read PROGRESS.md if you can open my project folder. Then call project_steps, look at what is on the site, and tell me in a few lines what is finished and what comes next. Do not start again and do not change finished parts. Then go on from there.',
      ),
  },
  {
    title: 'Something looks wrong',
    note: 'সাথে screenshot দিন, আর page-এর নাম লিখুন।',
    prompt: () =>
      onSite(`Something looks wrong.
Page and section: [write here]
What is wrong: [write here]
Device: [computer, tablet or phone]

Find the cause first and tell me in one line. Fix only that, with Elementor settings and no custom code. Then check that the other screen sizes and pages are still right.`),
  },
  {
    title: 'The client wants changes',
    note: 'Client-এর message-টা জায়গামতো বসান।',
    prompt: () =>
      onSite(`The client sent these changes:
"""
[paste the message here]
"""

Make a numbered list: what to change, on which page, and what is unclear. Say what is a small change and what is new work. Wait for my yes, then do them one by one and tell me what you changed.`),
  },
]

const guideList = () => guideSteps.filter((s) => !s.show || s.show())

function saveGuide() {
  try {
    localStorage.setItem(guideKey, JSON.stringify(guide))
  } catch {}
}

function promptBox(prompt, label = 'Copy prompt') {
  const box = node('div', 'promptBox')
  const text = node('pre', '')
  text.tabIndex = 0
  text.setAttribute('aria-label', 'Prompt text')
  const fill = () => (text.textContent = prompt())

  const copy = button('btn solid', 'copy', label, async () => {
    try {
      await navigator.clipboard.writeText(prompt())
      copy.lastChild.textContent = 'Copied'
      setTimeout(() => (copy.lastChild.textContent = label), 1600)
    } catch {
      look.open = true
      window.getSelection().selectAllChildren(text)
      copy.lastChild.textContent = 'Press Ctrl+C'
    }
  })
  fill()
  const look = more('See the text', text)
  box.append(copy, look)
  box.fill = fill
  return box
}

function stepCard(step, index, current) {
  const done = guide.done.includes(step.id)
  const card = node('details', 'panel step' + (done ? ' done' : ''))
  card.id = 'step-' + step.id
  card.open = step.id === current
  const head = node('summary', '')
  const number = node('span', 'stepNumber', done ? null : String(index + 1))
  if (done) number.append(icon('check'))
  head.append(number, node('b', '', step.title()))
  if (done) head.append(node('span', 'stepState', 'Done'))
  else if (step.id === current) head.append(node('span', 'stepState now', 'Now'))
  const body = node('div', 'stepBody')
  if (step.chat) {
    const isNew = step.chat === 'new'
    const text = isNew ? 'এই project-এর ভেতরে নতুন chat খুলুন।' : 'আগের ধাপের chat-এই থাকুন।'
    const where = node('p', 'where' + (isNew ? ' new' : ''))
    const note = node('span', '', text)
    note.lang = 'bn'
    where.append(icon('message'), node('b', '', isNew ? 'New chat' : 'Same chat'), note)
    body.append(where)
  }
  if (step.guide) body.append(step.guide())
  if (step.who) body.append(step.art ? withArt(banglaList(step.who()), step.art) : banglaList(step.who()))

  if (step.prompt) body.append(promptBox(step.prompt))
  const row = node('div', 'stepActions')
  if (step.go === 'audit') row.append(button('btn', 'eye', 'Open Audit', () => showPage('audit')))
  else if (step.go) row.append(button('btn', 'image', 'Open Compressor', () => showPage('compressor')))
  row.append(
    button('btn', done ? '' : 'check', done ? 'Not done yet' : 'Done, next step', () => {
      guide.done = done ? guide.done.filter((x) => x !== step.id) : [...guide.done, step.id]
      saveGuide()
      const next = renderGuide()
      if (done || next) openStep(done ? step.id : next)
    }),
  )
  body.append(row)
  card.append(head, body)
  return card
}

// The whole way in six pictures. Only the steps of one picture are shown at a time.
let part = 0 // the picture whose steps are shown
const road = [
  ['folder', 'Folder', 'শুরু করুন', ['place']],
  ['palette', 'Design', 'AI-কে দেখান', ['plan', 'design']],
  ['app-window', 'WordPress', 'Install করুন', ['install']],
  ['plug', 'Connect', 'AI যুক্ত করুন', ['connect', 'setup', 'images']],
  ['hammer', 'Build', 'Page বানান', ['shell', 'home', 'inner']],
  ['send', 'Finish', 'দেখে জমা দিন', ['check', 'export', 'deliver']],
]
const partOf = (id) => road.findIndex((x) => x[3].includes(id))
function showPart(index) {
  part = index
  ;[...$('road').children].forEach((n, i) => {
    n.classList.toggle('shown', i === part)
    n.firstChild.setAttribute('aria-pressed', i === part)
  })
  for (const card of $('guideSteps').children) card.hidden = partOf(card.id.slice(5)) !== part
}
function openStep(id) {
  if (partOf(id) >= 0) showPart(partOf(id))
  const target = $('step-' + id)
  target.open = true
  target.querySelector('summary').focus({ preventScroll: true })
  target.scrollIntoView({ block: 'nearest' })
}
function renderRoad(current) {
  const visible = guideList().map((s) => s.id)
  $('road').replaceChildren(
    ...road.map(([sign, name, note, ids], index) => {
      const steps = ids.filter((id) => visible.includes(id))
      const open = steps.find((id) => !guide.done.includes(id))
      const state = !open ? 'done' : steps.includes(current) ? 'now' : ''
      const item = node('li', state)
      const go = button('', '', '', () => {
        showPart(index)
        $('step-' + (open || steps[0])).open = true
      })
      const picture = node('span', 'roadSign')
      picture.append(icon(open ? sign : 'check'))
      const line = node('span', '', note)
      line.lang = 'bn'
      go.append(picture, node('b', '', name), line)
      if (state === 'now') go.setAttribute('aria-current', 'step')
      item.append(go)
      return item
    }),
  )
}

// Returns the step that is open now, or '' when everything is done.
function renderGuide() {
  const steps = guideList()
  const current = steps.find((s) => !guide.done.includes(s.id))?.id || ''
  const finished = steps.filter((s) => guide.done.includes(s.id)).length
  $('guideCount').textContent = current ? finished + ' of ' + steps.length + ' steps done' : 'All steps done'
  renderRoad(current)
  $('guideSteps').replaceChildren(...steps.map((s, i) => stepCard(s, i, current)))
  showPart(current ? partOf(current) : road.length - 1)
  $('briefLabel').textContent = {
    figma: 'More about the project (optional)',
    html: 'More about the project (optional)',
    niche: 'Niche, or what the client said',
    own: 'Your idea (empty: the AI suggests niches)',
  }[guide.start]
  $('clientKind').textContent = isOwn() ? 'Website' : 'Client website'
  for (const key of ['start', 'kind']) {
    all('[data-' + key + ']').forEach((n) => {
      const on = n.dataset[key] === guide[key]
      n.classList.toggle('active', on)
      n.setAttribute('aria-pressed', on)
    })
  }
  return current
}

for (const key of ['start', 'kind']) {
  all('[data-' + key + ']').forEach((n) => {
    n.onclick = () => {
      guide[key] = n.dataset[key]
      saveGuide()
      renderGuide()
    }
  })
}
for (const key of ['brief', 'site']) {
  $(key).oninput = () => {
    guide[key] = $(key).value
    saveGuide()
    all('.promptBox').forEach((box) => box.fill())
  }
}
$('newProject').onclick = async () => {
  const text =
    'This clears the project name, ticks, brief and site address on this page. Your saved base paths, folders, websites and chats stay as they are.'
  if (!(await ask('Start a new project?', text, 'Start new'))) return
  Object.assign(guide, { project: '', brief: '', site: '', done: [] })
  $('brief').value = $('site').value = ''
  saveGuide()
  renderGuide()
  window.scrollTo(0, 0)
}

// The screens. The address keeps the choice, so #prompts, #audit and #kit can be bookmarks.
function showPage(id) {
  const tag = id === 'compressor' ? '' : id
  all('main>section').forEach((n) => (n.hidden = n.id !== id))
  all('[data-page]').forEach((n) => {
    n.classList.toggle('active', n.dataset.page === id)
    if (n.dataset.page === id) n.setAttribute('aria-current', 'page')
    else n.removeAttribute('aria-current')
  })
  if (location.hash.slice(1) !== tag) location.hash = tag
  window.scrollTo(0, 0)
}
all('[data-page]').forEach((n) => (n.onclick = () => showPage(n.dataset.page)))
const pageFromAddress = () =>
  showPage(['#prompts', '#audit', '#kit'].includes(location.hash) ? location.hash.slice(1) : 'compressor')
window.addEventListener('hashchange', pageFromAddress)

try {
  const saved = JSON.parse(localStorage.getItem(guideKey)) || {}
  if (firstPrompts[saved.start]) guide.start = saved.start
  if (['kit', 'client'].includes(saved.kind)) guide.kind = saved.kind
  if (apps[saved.app]) guide.app = saved.app
  if (typeof saved.brief === 'string') guide.brief = saved.brief
  for (const key of ['site', 'project', 'starter', 'sites']) {
    if (typeof saved[key] === 'string' && saved[key].trim()) guide[key] = saved[key]
  }
  if (Array.isArray(saved.done)) guide.done = saved.done.filter((x) => guideSteps.some((s) => s.id === x))
} catch {}
$('brief').value = guide.brief
$('site').value = guide.site
$('anytime').append(
  ...anytimePrompts.map((p) => {
    const card = node('details', 'panel step')
    const head = node('summary', '')
    head.append(node('b', '', p.title))
    if (p.id) card.id = 'step-' + p.id
    const body = node('div', 'stepBody')
    body.append(p.guide ? p.guide() : bangla('p', p.note), promptBox(p.prompt))
    if (p.go) {
      const row = node('div', 'stepActions')
      row.append(button('btn', 'plug', 'How to connect', () => openStep(p.go)))
      body.append(row)
    }
    card.append(head, body)
    return card
  }),
)
renderGuide()
$('handover').onclick = () => openStep('handover')
$('showFolders').onclick = () => openStep('place')
$('goOn').onclick = () => openStep(guideList().find((s) => !guide.done.includes(s.id))?.id || 'deliver')
// Without an address the picture only says that the video is coming.
if (videoId) $('guideVideo').href = 'https://youtu.be/' + videoId
$('guideVideo').onclick = (e) => {
  // YouTube plays only inside pages with a web address. From a file on the computer the link opens YouTube.
  if (!videoId || !location.protocol.startsWith('http') || e.ctrlKey || e.metaKey || e.shiftKey) return
  e.preventDefault()
  const player = document.createElement('iframe')
  player.title = $('videoTitle').textContent
  player.allow = 'autoplay; fullscreen; encrypted-media; picture-in-picture'
  player.referrerPolicy = 'strict-origin-when-cross-origin' // YouTube refuses to play without it
  player.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation')
  player.src = 'https://www.youtube-nocookie.com/embed/' + videoId + '?autoplay=1&rel=0&playsinline=1'
  $('videoFrame').replaceChildren(player)
  $('videoBox').showModal()
}
$('videoClose').onclick = () => $('videoBox').close()
$('videoBox').onclick = (e) => e.target === $('videoBox') && $('videoBox').close()
$('videoBox').onclose = () => $('videoFrame').replaceChildren() // stops the sound
$('videoLabel').textContent = videoId ? 'পুরো কাজটা দেখুন, ৩ মিনিট' : 'Video শিগগির আসছে'
pageFromAddress()
