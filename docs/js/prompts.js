// The Prompts screen: the way of a project from the first message to the end, with a prompt to copy at each step.
// The texts are plain templates. Nothing here is sent anywhere; the choices are kept in this browser only.
const guideKey = 'raddito.prompts.v1'
const guide = { start: 'figma', kind: 'kit', app: 'claude', brief: '', site: '', done: [] }

const talk = `If you can work in my project folder, read PROGRESS.md there first. After each finished part, update it: done, next, decisions, site address, open problems. Never write a password in it.
Talk to me in simple Bangla and keep technical words in English.`
const builder =
  'The site will be built with free Elementor (classic containers and widgets, no V4 elements), Hello Elementor, ElementsKit Lite for the header, footer and menu, Jeg Elementor Kit for other widgets, and MetForm.'

const spacing =
  'Normal sections have the same content width and the same container padding on every page, for desktop, tablet and phone. Take the values from the finished home page and write them in PROGRESS.md. Header, hero, footer and full-width sections may differ at the top and bottom, but their left and right edges line up with the rest.'
// The same rule as the message on the JSON sections screen of the plugin.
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
    'This is the Figma design for ' +
    product() +
    '. Review all of it before we start.' +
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
    'This is the HTML design for ' +
    product() +
    '. Review all of it, with its CSS, before we start.' +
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

// Where to start in each AI app. Button names checked in December 2026.
const apps = {
  claude: {
    name: 'Claude Desktop',
    steps: [
      'Claude Desktop খুলে <b>Cowork</b>-এ যান। এর জন্য paid plan লাগে।',
      'বাম পাশে <b>Projects</b>, তারপর <b>+</b> চাপুন।',
      '<b>Use an existing folder</b> বেছে website-এর folder-টা দেখিয়ে দিন। নামও website-এর নামে দিন।',
      'নিচের <b>Project instructions</b> copy করে instructions-এর ঘরে বসান, তারপর <b>Create</b> চাপুন।',
      '<b>Project coordinator</b> switch দেখলে বন্ধ রাখুন, তাহলে প্রতিটা chat আপনি নিজে খুলবেন।',
      'এরপর বাম পাশ থেকে project-টা বেছে নতুন chat শুরু করুন। Claude folder-এর সব file নিজে দেখতে পাবে।',
      'Paid plan না থাকলে সাধারণ chat-এর <b>Projects → New project</b>-এ design upload করে কাজ করুন।',
    ],
  },
  chatgpt: {
    name: 'ChatGPT',
    steps: [
      'বাম পাশে <b>Projects → New project</b> চাপুন, website-এর নাম দিন।',
      'নিচের <b>Project instructions</b> project-এর instructions-এর ঘরে বসান।',
      'Project-এর ভেতরে design file যোগ করুন। Free plan-এ এক project-এ মাত্র ৫টা file রাখা যায়।',
      'এই project-এর ভেতরের message box-এ লিখলেই নতুন chat শুরু হবে।',
      'Web-এর ChatGPT কম্পিউটারের folder দেখতে পায় না, তাই file upload করতে হবে।',
    ],
  },
  opencode: {
    name: 'OpenCode',
    steps: [
      'OpenCode-এ folder-টাই project। আলাদা কিছু বানাতে হয় না।',
      'Windows-এ folder-টা খুলে উপরের address bar-এ <b>cmd</b> লিখে Enter চাপুন, তারপর <b>opencode</b> লিখে Enter চাপুন।',
      'Folder-এর <b>AGENTS.md</b> file-টা OpenCode নিজে পড়ে নেবে।',
      'নতুন chat: <b>/new</b>। আগের chat খুঁজতে: <b>/sessions</b>।',
      'Folder-এর কোনো file দেখাতে <b>@</b> লিখে file-টা বেছে নিন।',
    ],
  },
}
const folderTree = `thornfield/
  design/       Figma, HTML, screenshots
  images/       compressed images
  json/         Elementor layouts you like
    header/  hero/  section/  footer/
  notes/        client messages, texts
  rules/        your own rule files, if you have any
  CLAUDE.md     project instructions for Claude
  AGENTS.md     the same text for OpenCode
  PROGRESS.md   the AI makes this and keeps it up to date`

// Standing rules for the project in the AI app, so that every new chat begins in the same way.
const projectInstructions =
  () => `This project is one Elementor website or template kit. Its folder has design, images, json (Elementor layouts by type) and notes.
If there is a rules folder, open only the file for the current step. These instructions win where the two differ.

- At the start of each chat, read PROGRESS.md. If it does not exist, make it.
- After each finished part, update PROGRESS.md: done, next, decisions, site address, open problems. Keep it short, so that another AI app can continue from it.
- Never write a password or a key in any file or chat.
- After the site is connected, use Raddito Flow. Call project_steps to see where the project stands. If it does not match PROGRESS.md, the site is right.
- Follow the approved design exactly. Ask me when something is unclear.
- ${builder}
- Work in this order: header, footer, home page, inner pages. Before each one, ask me: should you build it, or guide me while I build it?
- Set every font size with clamp(), so that it fits desktop, tablet and phone.
- ${spacing}
- Before you build a section, look for a finished one of the same kind on the site and reuse it.
- Use a JSON file only when I ask for it. If several files fit, ask me which one. ${jsonRule}
- I take care of image licenses myself. Do not ask about them or list them.
- Talk to me in simple Bangla and keep technical words in English.`

function placeGuide() {
  const box = node('div', 'place')
  const line = (html) => {
    const p = node('p', '')
    p.lang = 'bn'
    p.innerHTML = html // fixed text from this file
    return p
  }
  const heading = (text) => node('h3', '', text)
  const list = node('ol', '')
  list.lang = 'bn'
  const tabs = node('div', 'segments')
  const show = () => {
    list.replaceChildren(
      ...apps[guide.app].steps.map((html) => {
        const item = node('li', '')
        item.innerHTML = html // fixed text from this file
        return item
      }),
    )
    for (const tab of tabs.children) {
      const on = tab.dataset.app === guide.app
      tab.classList.toggle('active', on)
      tab.setAttribute('aria-pressed', on)
    }
  }
  for (const key of Object.keys(apps)) {
    const tab = button('', '', apps[key].name, () => {
      guide.app = key
      saveGuide()
      show()
    })
    tab.dataset.app = key
    tabs.append(tab)
  }
  show()
  box.append(
    line(
      '<b>একটা website = একটা folder + একটা AI project।</b> পুরোনো chat-এ শুরু করবেন না। আগের কাজের কথা মিশে AI ভুল করে।',
    ),
    heading('1. Folder on your computer'),
    line('Website-এর নামে একটা folder বানান। ভেতরে এগুলো রাখুন:'),
    node('pre', 'tree', folderTree),
    line('<b>json</b>: পছন্দের Elementor section-এর JSON file, ধরন অনুযায়ী আলাদা folder-এ। না থাকলে খালি রাখুন।'),
    line(
      '<b>CLAUDE.md</b> আর <b>AGENTS.md</b>: নিচের <b>Project instructions</b> copy করে দুটো file-এই বসান। আগের তৈরি starter folder copy করলে এগুলো ভেতরেই আছে।',
    ),
    heading('2. Project in your AI app'),
    tabs,
    list,
    node('h3', '', 'Project instructions'),
    promptBox(projectInstructions, 'Copy instructions'),
    heading('3. When to open a new chat'),
    line('প্রতিটা ধাপের উপরে লেখা আছে: <b>New chat</b> নাকি <b>Same chat</b>। নতুন chat সব সময় এই project-এর ভেতরে খুলুন।'),
    line(
      'নতুন chat-এ আগের কাজ হারায় না। কোন ধাপ শেষ, Raddito Flow তা site-এই লিখে রাখে, আর AI সেখান থেকে পড়ে নেয়। বাকি কথা থাকে folder-এর <b>PROGRESS.md</b> file-এ।',
    ),
    line(
      '<b>PROGRESS.md</b> থাকায় OpenCode-এর মতো অন্য app-ও একই folder থেকে কাজ এগিয়ে নিতে পারে। একসাথে দুটো app চালাবেন না।',
    ),
  )
  return box
}

// chat: whether the step starts in a new chat or goes on in the same one. who: what the user does, in simple Bangla. prompt: what the user copies. go: a button to the compressor.
const guideSteps = [
  {
    id: 'place',
    title: () => 'Make a place for the project',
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
    who: () => [
      '<a href="guard/raddito-flow-guard.zip" download>Plugin ZIP download করুন</a>। WordPress-এ <b>Plugins → Add Plugin → Upload Plugin</b> থেকে install আর activate করুন।',
      '<b>Raddito Flow → Site setup → 1 Basics</b> খুলে theme, plugin আর setting বসান। প্রতিটা বদল আগে দেখাবে।',
      '<b>Raddito Flow → AI connection</b>-এ <b>Turn on</b> চাপুন। আপনার AI app বেছে নিয়ে সেখানকার ধাপগুলো করুন।',
      'অনুমতি চাইলে <b>View and edit</b> বেছে <b>Allow</b> চাপুন।',
      'পছন্দের JSON থাকলে <b>Raddito Flow → JSON sections</b>-এ পুরো <b>json</b> folder একবার দিয়ে দিন।',
      '<b>Your project</b>-এর ঘরে site-এর ঠিকানা লিখুন। এরপর সব prompt ঠিক site-এ কাজ করবে।',
    ],
  },
  {
    id: 'setup',
    chat: 'new',
    title: () => 'Check the site and finish the setup',
    who: () => [
      'AI app-এ connector চালু আছে কি না দেখুন, তারপর prompt আর design দিন।',
      'AI রং, font, page আর menu দেখাবে। ঠিক থাকলে অনুমতি দিন।',
    ],
    prompt: () =>
      onSite(`Check the whole site with project_steps and tell me what is ready and what is missing.

Then finish the basic setup with me:
1. Global colors and fonts, exactly from the design.
2. The pages from the design, as empty Elementor pages, and the homepage.
3. The main menu and the footer menus.
4. Site title, tagline and site icon.

Show me the list before you change anything. Do not guess a value; ask me. Give me one step at a time, and do not start the header yet.`),
  },
  {
    id: 'images',
    chat: 'same',
    title: () => 'Prepare the images',
    go: true,
    who: () => [
      'Prompt দিন। AI বলবে কোন ছবি লাগবে, কী নামে আর কত বড়।',
      'ছবিগুলো <b>Compressor</b>-এ দিন: বড় ছবিতে Hero, ছোট ছবিতে Card, logo-তে Logo preset।',
      'Compress করা ছবি <b>images</b> folder-এ রাখুন, তারপর chat-এ দিন বা WordPress Media Library-তে upload করুন।',
    ],
    prompt: () =>
      onSite(`List every image the design needs, in one table: page and section, what it shows, file name in small letters with hyphens, width in pixels, format, and alt text. Leave the alt text empty for pure decoration.

Look in the Media Library first and mark what is already there. When I give you the finished files, upload them with their alt text and check that none is there twice.`),
  },
  {
    id: 'shell',
    chat: 'new',
    title: () => 'Header and footer',
    who: () => [
      'AI আগে জিজ্ঞেস করবে: সে বানাবে, নাকি আপনি বানাবেন আর সে guide করবে। যেটা চান বলুন।',
      'JSON-এর layout চাইলে নিচের <b>Use a JSON section</b> prompt-টা দিন।',
      'Computer, tablet আর phone-এ দেখে তারপর publish করতে বলুন।',
    ],
    prompt: () =>
      onSite(`Continue with project_steps. We do the header first and then the footer.

Before each one, ask me: should you build it, or guide me while I build it myself?
Follow the design exactly: same text, order, sizes and colors. Use the global colors and fonts and the real menus. Make the header, footer and menu with ElementsKit. Set every font size with clamp(). The menu must open and close on a phone.
After each one run check_design, fix what it finds, and let me look at it before you publish.`),
  },
  {
    id: 'home',
    chat: 'new',
    title: () => 'Home page',
    who: () => [
      'AI একটা একটা section করবে। প্রতিটা দেখে "ok" বলুন, না হলে কী ভুল তা লিখুন।',
      'কোনো section JSON-এর layout-এ চাইলে নিচের <b>Use a JSON section</b> prompt-টা দিন।',
      'ভুল বোঝাতে screenshot দিলে কাজ দ্রুত হয়।',
    ],
    prompt: () =>
      onSite(`Continue with project_steps. Now the home page.

Ask me first: should you build it, or guide me while I build it myself?
Then work section by section, in the order of the design, and show me each one before the next.
Follow the design exactly. Do not add, leave out or reword anything. Before you build a card, button or heading, look for the same thing on this site and copy it. Use the global colors and fonts. Set every font size with clamp(), and the tablet and phone sizes right away.
Give all normal sections the same content width and container padding, and write the final values for desktop, tablet and phone in PROGRESS.md. If you cannot open my folder, show them to me. Every other page will use them.
At the end run check_design and fix what it finds.`),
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

Tell me which pages are open and start with the first one. Ask me whether you build it or guide me.
Use the sections that are already on the site again: page title area, cards, call to action, forms. Change only the content. Keep the content width and container padding of the home page on every page, for desktop, tablet and phone, so that the left and right edges line up.
If the design has no picture for a page, show me a short plan of its sections first and wait for my yes.
Run check_design after each page, let me look at it, then go to the next.`),
  },
  {
    id: 'check',
    chat: 'new',
    title: () => 'Final check',
    who: () => [
      'AI যা ঠিক করতে পারে করবে।',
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
  },
  {
    id: 'export',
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
    title: 'Use a JSON section',
    note: 'পছন্দের Elementor JSON-এর layout-এ section বানাতে। JSON-টা আগে Raddito Flow → JSON sections-এ দিন। ওই পাতায় section আর page বেছে তৈরি message-ও copy করা যায়।',
    prompt: () =>
      onSite(`Use my JSON section "[name of the JSON]" for the [type, such as hero] section on the page "[page]".

Read it with read_json_section and follow its steps. If it is not in the library, add it from the json folder of my project, or ask me for the file.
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
      window.getSelection().selectAllChildren(text)
      copy.lastChild.textContent = 'Press Ctrl+C'
    }
  })
  fill()
  box.append(text, copy)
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
  const list = node('ol', '')
  list.lang = 'bn'
  for (const line of step.who?.() || []) {
    const item = node('li', '')
    item.innerHTML = line // fixed text from this file, never something that was typed in
    list.append(item)
  }
  if (list.children.length) body.append(list)

  if (step.prompt) body.append(promptBox(step.prompt))
  const row = node('div', 'stepActions')
  if (step.go) row.append(button('btn', 'image', 'Open Compressor', () => showPage('compressor')))
  row.append(
    button('btn', done ? '' : 'check', done ? 'Not done yet' : 'Done, next step', () => {
      guide.done = done ? guide.done.filter((x) => x !== step.id) : [...guide.done, step.id]
      saveGuide()
      const next = renderGuide()
      const target = $('step-' + (done ? step.id : next))
      if (!target) return
      target.open = true
      target.querySelector('summary').focus({ preventScroll: true })
      target.scrollIntoView({ block: 'nearest' })
    }),
  )
  body.append(row)
  card.append(head, body)
  return card
}

// Returns the step that is open now, or '' when everything is done.
function renderGuide() {
  const steps = guideList()
  const current = steps.find((s) => !guide.done.includes(s.id))?.id || ''
  const finished = steps.filter((s) => guide.done.includes(s.id)).length
  $('guideCount').textContent = current ? finished + ' of ' + steps.length + ' steps done' : 'All steps done'
  $('guideMeter').max = steps.length
  $('guideMeter').value = finished
  $('guideSteps').replaceChildren(...steps.map((s, i) => stepCard(s, i, current)))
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
    'This clears the ticks, the brief and the site address on this page. Your websites and chats stay as they are.'
  if (!(await ask('Start a new project?', text, 'Start new'))) return
  Object.assign(guide, { brief: '', site: '', done: [] })
  $('brief').value = $('site').value = ''
  saveGuide()
  renderGuide()
  window.scrollTo(0, 0)
}

// The two screens. The address keeps the choice, so #prompts can be a bookmark.
function showPage(id) {
  all('main>section').forEach((n) => (n.hidden = n.id !== id))
  all('[data-page]').forEach((n) => {
    n.classList.toggle('active', n.dataset.page === id)
    if (n.dataset.page === id) n.setAttribute('aria-current', 'page')
    else n.removeAttribute('aria-current')
  })
  if (location.hash.slice(1) !== (id === 'prompts' ? id : '')) location.hash = id === 'prompts' ? id : ''
  window.scrollTo(0, 0)
}
all('[data-page]').forEach((n) => (n.onclick = () => showPage(n.dataset.page)))
const pageFromAddress = () => showPage(location.hash === '#prompts' ? 'prompts' : 'compressor')
window.addEventListener('hashchange', pageFromAddress)

try {
  const saved = JSON.parse(localStorage.getItem(guideKey)) || {}
  if (firstPrompts[saved.start]) guide.start = saved.start
  if (['kit', 'client'].includes(saved.kind)) guide.kind = saved.kind
  if (apps[saved.app]) guide.app = saved.app
  if (typeof saved.brief === 'string') guide.brief = saved.brief
  if (typeof saved.site === 'string') guide.site = saved.site
  if (Array.isArray(saved.done)) guide.done = saved.done.filter((x) => guideSteps.some((s) => s.id === x))
} catch {}
$('brief').value = guide.brief
$('site').value = guide.site
$('anytime').append(
  ...anytimePrompts.map((p) => {
    const card = node('details', 'panel step')
    const head = node('summary', '')
    head.append(node('b', '', p.title))
    const note = node('p', '', p.note)
    note.lang = 'bn'
    const body = node('div', 'stepBody')
    body.append(note, promptBox(p.prompt))
    card.append(head, body)
    return card
  }),
)
renderGuide()
pageFromAddress()
