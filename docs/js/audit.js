// The Website audit screen: the bookmark, the report that comes back from the website, and the list for the eye.
// The checks themselves run on the website, in audit-run.js. This page cannot read another website.
const auditKey = 'raddito.audit.v2'
const auditHandKey = 'raddito.audit.hand.v1'

// "fix" is wrong in every kit. The others can be meant that way, so a person decides.
// in: R our rules, E Envato rules, C content. A place on tablet or phone goes to that tab by itself.
const auditChecks = {
  // Tablet, phone and desktop
  overflow: {
    fix: true,
    title: 'No sideways scrolling',
    how: 'This element is wider than the screen. Give it a width in % for this device, or let the row wrap. Do not just hide what sticks out.',
  },
  cut: {
    fix: true,
    title: 'No text is cut off',
    how: 'Give the box more room, a smaller font for this device, or let the text wrap.',
  },
  overlap: {
    fix: true,
    title: 'No texts lie on top of each other',
    how: 'Look at this place on the website. Often a fixed height, a negative margin or an absolute position is the reason.',
  },
  hidden: {
    fix: true,
    title: 'Everything becomes visible',
    how: 'This part has an entrance animation that did not start. Take the animation off or put it on a smaller element.',
  },
  distorted: {
    fix: true,
    title: 'No stretched images',
    how: 'Set Object Fit to Cover, or leave the height of the image empty.',
  },
  edge: {
    fix: true,
    title: 'Text keeps its distance from the edge',
    how: 'Text stands closer than 8 px to the edge of the screen. The side padding of a section is 1.25rem on tablet and phone.',
  },
  menu: {
    fix: true,
    title: 'The menu opens and shows its items',
    how: 'Open the website on this size and click the menu button. Check the menu widget and its breakpoint.',
  },
  bighead: {
    fix: true,
    title: 'Big headings get smaller on phone',
    how: 'The heading has the same size on desktop and on phone. Use the global font with clamp().',
  },
  edges: {
    title: 'The left edges of the sections line up',
    how: 'Give these sections the same side padding as the others, if the design does not show it differently.',
  },
  space: {
    title: 'Inner pages use the spacing of Home',
    how: 'Top and bottom padding differ from the sections of Home. Fine for a banner or a call to action.',
  },
  small: { title: 'No text under 12 px', how: 'Make this text a little larger on this device.' },
  gap: {
    title: 'No large empty space',
    how: 'Look for a min height from desktop, an empty container or a double padding.',
  },
  parts: {
    title: 'No content is hidden on this size',
    how: 'Do not hide content to solve a layout problem, and do not build the same section twice for two devices.',
  },
  alone: {
    title: 'No card stands alone in the last row',
    how: 'Let the last card fill the row, or choose another number of columns for tablet.',
  },
  tap: {
    title: 'Links and buttons are large enough for a finger',
    how: 'They are lower or narrower than 24 px and stand close to the next one. Give them more padding or more space on phone.',
  },
  narrow: { title: 'No column is too narrow', how: 'Put the columns below each other on phone.' },
  zoom: {
    title: 'Form fields do not zoom in on iPhones',
    how: 'An iPhone zooms into fields with a font under 16 px. Set 1rem for the field text on phone.',
  },
  row: {
    fix: true,
    in: 'R',
    title: 'The header menu stays in one line',
    how: 'Make the gap in the header smaller for small desktops. Look at 1025 to 1280 px.',
  },

  // Envato and our rules
  theme: {
    fix: true,
    in: 'ER',
    title: 'The website runs on Hello Elementor',
    how: 'Envato wants the demo and the kit on the Hello theme.',
  },
  ten: {
    fix: true,
    in: 'E',
    title: 'At least 10 designed pages',
    how: 'Envato wants at least 10 templates of different kinds. Header, footer and forms count too, but this check only sees pages.',
  },
  paid: {
    fix: true,
    in: 'E',
    title: 'No paid add-ons',
    how: 'Envato only allows free plugins from WordPress.org. Elementor Pro is the only paid one.',
  },
  css: { fix: true, in: 'ER', title: 'No custom CSS', how: 'Take it out and use the normal settings of Elementor.' },
  code: { fix: true, in: 'ER', title: 'No HTML or shortcode widget', how: 'Use a normal widget instead.' },
  classes: {
    in: 'ER',
    title: 'No own CSS classes or IDs',
    how: 'Empty the fields CSS ID and CSS Classes under Advanced. A name from a widget itself can stay.',
  },
  inline: {
    fix: true,
    in: 'E',
    title: 'No inline styles in texts',
    how: 'The Envato exporter refuses them. Open the Text tab of the editor and take out style="…", then use the style settings of the widget.',
  },
  heavyfile: {
    fix: true,
    in: 'ER',
    title: 'No image over 250 KB',
    how: 'The Envato exporter refuses it. Compress the image on the Compressor screen and replace it.',
  },
  bigimage: {
    in: 'E',
    title: 'Images are not larger than needed',
    how: 'The image is more than three times as large as it is shown. Envato can reject a kit for that. Make it smaller and replace it.',
  },
  posts: {
    fix: true,
    in: 'ER',
    title: 'The blog shows real posts',
    how: 'Envato wants lists that show the real content of the buyer. Use the Post Block widget and publish posts.',
  },
  foreignimg: {
    fix: true,
    in: 'ER',
    title: 'All images are in the own media library',
    how: 'Upload the image and choose it again. An image from another website or the Elementor placeholder breaks the kit.',
  },
  fonts: {
    in: 'E',
    title: 'Not more than two fonts',
    how: 'The Envato author guide advises not to use more than two fonts. Often a widget brings its own font: link the global font there.',
  },
  v4: {
    fix: true,
    in: 'R',
    title: 'No Elementor V4 elements',
    how: 'Build this part again with classic containers and widgets.',
  },
  pro: {
    fix: true,
    in: 'R',
    title: 'Only free Elementor widgets',
    how: 'Use a widget of Elementor, ElementsKit, Jeg Elementor Kit or MetForm.',
  },
  plugins: {
    in: 'R',
    title: 'Only our four plugins',
    how: 'We use Elementor, ElementsKit Lite, Jeg Elementor Kit and MetForm. Delete the others if the design does not need them.',
  },
  needed: {
    fix: true,
    in: 'R',
    title: 'Testimonials, FAQ, Blog, Blog Details and 404 are there',
    how: 'These pages belong to every kit.',
  },
  identity: {
    fix: true,
    in: 'R',
    title: 'Title, tagline, logo and site icon are set',
    how: 'Set them under Settings, General and in the Elementor Site Settings. The logo in the header links to Home.',
  },
  layout: {
    in: 'R',
    title: 'Pages use Elementor Full Width',
    how: 'Set the Page Layout to Elementor Full Width in the page settings.',
  },
  title: {
    fix: true,
    in: 'R',
    title: 'The page title of the theme is hidden',
    how: 'Turn on Hide Title in the page settings.',
  },
  header: {
    fix: true,
    in: 'R',
    title: 'One header and one footer on each page',
    how: 'Look for a second template in ElementsKit, Jeg Elementor Kit or the theme.',
  },
  jkitheader: {
    fix: true,
    in: 'R',
    title: 'No Jeg Elementor Kit in the header',
    how: 'Use the ElementsKit widget instead.',
  },
  h1: {
    fix: true,
    in: 'RC',
    title: 'One H1 on each page',
    how: 'The hero title is the H1. All other headings are H2 or lower.',
  },
  headings: {
    in: 'R',
    title: 'Headings are in order',
    how: 'After an H2 comes an H3, not an H4. A small label is a p, div or span.',
  },
  px: { fix: true, in: 'R', title: 'Spacing is in rem, not in px', how: 'Set padding, margin and gap in rem.' },
  clamp: {
    fix: true,
    in: 'R',
    title: 'No clamp() in spacing',
    how: 'clamp() is only for font sizes. Use one rem value each for desktop, tablet and phone.',
  },
  formula: {
    in: 'R',
    title: 'Widths are plain numbers',
    how: 'No min(), max() or calc() in a width, because a buyer cannot change it easily.',
  },
  width: {
    in: 'R',
    title: 'Sections follow the global content width',
    how: 'Empty the Width field of the section, so that it follows the Site Settings.',
  },
  color: {
    in: 'R',
    title: 'Colors come from the Global Colors',
    how: 'Link the global color. Some values can be the default of a widget.',
  },
  font: {
    in: 'R',
    title: 'Fonts come from the Global Fonts',
    how: 'Link the global font instead of setting a font or a size on the element.',
  },
  defaults: {
    fix: true,
    in: 'R',
    title: 'Global colors and fonts are set',
    how: 'These are still the values that Elementor starts with.',
  },
  opacity: { fix: true, in: 'R', title: 'No 30% opacity colors', how: 'We only use 10%, 20%, 50% and 70%.' },
  samecolor: { in: 'R', title: 'No global color twice', how: 'Keep one of them and link it everywhere.' },
  fontsize: {
    fix: true,
    in: 'R',
    title: 'Global font sizes are clamp() or rem',
    how: 'No px. When phone and desktop have the same size, write a plain rem value instead of clamp().',
  },
  webp: {
    fix: true,
    in: 'R',
    title: 'All photos are WebP',
    how: 'Convert the image on the Compressor screen and replace it.',
  },
  alt: {
    fix: true,
    in: 'R',
    title: 'Every image has an alt text',
    how: 'Write in the media library what the photo shows, then choose the image again in the widget.',
  },
  altname: {
    in: 'R',
    title: 'Alt texts describe the photo',
    how: 'This looks like a file name. Write what the photo shows.',
  },
  heavy: { in: 'R', title: 'The images of a page stay under 2 MB', how: 'Compress the largest images of this page.' },
  contrast: {
    fix: true,
    in: 'R',
    title: 'Text is easy to read on its background',
    how: 'Choose a darker or lighter color. Text on photos is not measured, look at it yourself.',
  },
  iconname: {
    fix: true,
    in: 'R',
    title: 'Icon links and buttons have a name',
    how: 'A screen reader has nothing to read here. Use a widget with a label field.',
  },
  labels: {
    in: 'R',
    title: 'Form fields have a label',
    how: 'Show the label of the field, or set one that only screen readers read.',
  },
  real: {
    fix: true,
    in: 'R',
    title: 'Phone, email and social links are #',
    how: 'The buyer puts in the own ones. The visible number and address stay as demo text.',
  },
  hashnew: { in: 'R', title: 'A # link does not open a new tab', how: 'Turn off Open in new window.' },
  twocolor: {
    in: 'R',
    title: 'Two-color headings are made with Jeg Kit Heading',
    how: 'The ElementsKit Heading with {{ }} is hard to edit for a buyer.',
  },
  breaks: { in: 'R', title: 'No forced line breaks in headings', how: 'Set the width of the heading instead.' },
  category: { in: 'R', title: 'Blog cards show no category', how: 'Turn off Category in the Post Block.' },
  https: { fix: true, in: 'R', title: 'Everything loads over https', how: 'Change the address from http to https.' },
  errors: {
    fix: true,
    in: 'R',
    title: 'No JavaScript errors while loading',
    how: 'Open the page, press F12 and look at the Console. Often a plugin is the reason.',
  },

  // Content
  filler: { fix: true, in: 'C', title: 'No filler text', how: 'Write a real text for the niche.' },
  empty: {
    fix: true,
    in: 'C',
    title: 'No empty page',
    how: 'Build the page, or take it out of the menu and set it to draft.',
  },
  dead: { fix: true, in: 'C', title: 'Every link works', how: 'Correct the link or publish the page.' },
  broken: {
    fix: true,
    in: 'CE',
    title: 'No missing image or file',
    how: 'Upload the file again and choose it in the widget. For a style file, regenerate the Elementor files under Elementor, Tools.',
  },
  notices: {
    fix: true,
    in: 'C',
    title: 'No PHP message on a page',
    how: 'A plugin or the theme writes an error into the page. Update it or turn off WP_DEBUG_DISPLAY.',
  },
  starter: { fix: true, in: 'C', title: 'No WordPress starter content, no page twice', how: 'Move it to the Trash.' },
  hash: {
    in: 'C',
    title: 'Buttons and links lead somewhere',
    how: 'Link a real page. # is right only for phone, email, social media, privacy, terms and menu titles.',
  },
  foreign: {
    in: 'CR',
    title: 'No links to other websites',
    how: 'Is this link meant? A kit should not lead to another website.',
  },
  orphan: {
    in: 'C',
    title: 'Every page can be reached',
    how: 'No link leads to this page. Put it into the menu or link it.',
  },
  double: { in: 'C', title: 'No text stands twice on a page', how: 'Often a copied card that still has its old text.' },
  spelling: {
    in: 'C',
    title: 'No common spelling mistakes',
    how: 'This only finds frequent mistakes. For the rest, copy the texts for your AI app.',
  },
  british: {
    in: 'C',
    title: 'American English and dates',
    how: 'Right for a company in the USA. When the demo address is in another country, use the English of that country everywhere.',
  },
  contact: { in: 'C', title: 'Email and copyright line fit the brand', how: 'Often left over from another project.' },
  sample: {
    in: 'C',
    title: 'No "sample" labels on the page',
    how: 'Take the label away. The documentation says that the texts are demo texts.',
  },
}

// The same checks for the report on the screen, in simple Bangla: what is wrong, and what to do.
const auditBangla = {
  overflow: ['Page পাশে scroll হয়', 'এই অংশটা screen-এর চেয়ে চওড়া। এই device-এ width % -এ দিন, অথবা wrap চালু করুন।'],
  cut: ['লেখা কেটে যাচ্ছে', 'Box-টা বড় করুন, অথবা এই device-এ font ছোট করুন।'],
  overlap: [
    'একটা লেখার উপর আরেকটা লেখা উঠে গেছে',
    'Fixed height, negative margin বা absolute position আছে কি না দেখুন।',
  ],
  hidden: ['কিছু অংশ দেখা যাচ্ছে না', 'Entrance animation চালু হয়নি। Animation-টা তুলে দিন।'],
  distorted: ['ছবি টেনে লম্বা বা চওড়া হয়ে গেছে', 'Object Fit-এ Cover দিন।'],
  edge: ['লেখা screen-এর একদম কিনারে', 'Section-এর দুই পাশে 1.25rem padding দিন।'],
  menu: ['Menu খুলছে না', 'এই মাপে website খুলে menu button চেপে দেখুন। Menu widget-এর breakpoint দেখুন।'],
  bighead: ['Phone-এ heading ছোট হচ্ছে না', 'clamp() দেওয়া global font ব্যবহার করুন।'],
  edges: ['Section-গুলোর বাম দিক এক লাইনে নেই', 'অন্য section-এর মতো একই side padding দিন।'],
  space: [
    'উপর-নিচের ফাঁকা জায়গা Home-এর সাথে মেলে না',
    'Home-এর section-এর মতো padding দিন। Banner বা call to action হলে ঠিক আছে।',
  ],
  small: ['লেখা খুব ছোট, 12 px-এর কম', 'এই device-এ font একটু বড় করুন।'],
  gap: ['অনেক বড় ফাঁকা জায়গা', 'Min height, খালি container বা দুইবার padding আছে কি না দেখুন।'],
  parts: ['এই device-এ কিছু অংশ লুকানো', 'ইচ্ছা করে লুকালে ঠিক আছে। না হলে Responsive থেকে hide তুলে দিন।'],
  alone: ['শেষ সারিতে card কম পড়েছে', 'শেষ card-টা পুরো সারি জুড়ে দিন, অথবা tablet-এ column সংখ্যা বদলান।'],
  tap: ['Button বা link আঙুলের জন্য ছোট', 'Phone-এ padding বাড়ান।'],
  narrow: ['Column খুব সরু', 'Phone-এ column-গুলো একটার নিচে আরেকটা দিন।'],
  zoom: ['iPhone-এ form-এর ঘরে চাপলে page zoom হবে', 'Phone-এ ঘরের লেখা 1rem করুন।'],
  row: ['Header-এর menu দুই লাইনে ভেঙে যায়', 'ছোট desktop-এ header-এর gap কমান। 1025 থেকে 1280 px-এ দেখুন।'],
  theme: ['Hello Elementor theme নেই', 'Envato চায় demo আর kit দুইটাই Hello theme-এ চলুক।'],
  ten: [
    'Design করা page 10টার কম',
    'Envato-তে কমপক্ষে 10টা template লাগে। Header, footer আর form-ও গোনা হয়, এখানে শুধু page ধরা হয়েছে।',
  ],
  paid: [
    'টাকা দিয়ে কেনা add-on আছে',
    'Envato শুধু WordPress.org-এর free plugin নেয়। কেনা plugin-এর মধ্যে শুধু Elementor Pro চলে।',
  ],
  css: ['Custom CSS আছে', 'তুলে দিয়ে Elementor-এর setting দিয়ে করুন।'],
  code: ['HTML বা shortcode widget আছে', 'এর বদলে সাধারণ widget দিন।'],
  classes: ['নিজের CSS class বা ID দেওয়া আছে', 'Advanced-এ CSS ID আর CSS Classes-এর ঘর খালি করুন।'],
  inline: ['লেখার ভেতরে inline style আছে', 'Envato exporter এটা নেয় না। Editor-এর Text tab খুলে style="…" মুছে দিন।'],
  heavyfile: ['ছবি 250 KB-এর বেশি', 'Envato exporter এটা নেয় না। Compressor-এ ছোট করে বদলে দিন।'],
  bigimage: ['ছবির মাপ দরকারের চেয়ে অনেক বড়', 'যত বড় দেখায় তার 3 গুণের বেশি। ছোট মাপে বানিয়ে বদলে দিন।'],
  posts: ['Blog page-এ আসল post দেখা যাচ্ছে না', 'Post Block widget দিন আর post publish করুন।'],
  foreignimg: ['ছবি নিজের Media Library-তে নেই', 'ছবিটা upload করে widget-এ আবার বেছে নিন।'],
  fonts: ['2টার বেশি font', 'কোনো widget নিজের font আনছে। সেখানে global font দিন।'],
  v4: ['Elementor V4 element আছে', 'Classic container আর widget দিয়ে আবার বানান।'],
  pro: ['Elementor Pro লাগছে', 'Free widget দিয়ে করুন।'],
  plugins: ['আমাদের 4টার বাইরে plugin আছে', 'দরকার না হলে delete করুন।'],
  needed: ['দরকারি page নেই', 'Testimonials, FAQ, Blog, Blog Details আর 404 সব kit-এ লাগে।'],
  identity: ['Title, tagline, logo বা site icon বাকি', 'Settings, General আর Elementor-এর Site Settings-এ দিন।'],
  layout: ['Page Layout "Elementor Full Width" না', 'Page settings-এ Page Layout বদলান।'],
  title: ['Theme-এর page title দেখা যাচ্ছে', 'Page settings-এ Hide Title চালু করুন।'],
  header: ['Header বা footer ঠিক একটা করে নেই', 'দুইটা থাকলে একটা বন্ধ করুন। না থাকলে template-টা publish করুন।'],
  jkitheader: ['Header-এ Jeg Kit-এর widget আছে', 'এর বদলে ElementsKit-এর widget দিন।'],
  h1: ['Page-এ ঠিক একটা H1 নেই', 'Hero-র title H1 হবে, বাকি সব H2 বা তার নিচে।'],
  headings: ['Heading-এর ক্রম ঠিক নেই', 'H2-এর পরে H3 আসবে, সরাসরি H4 না।'],
  px: ['Spacing px-এ দেওয়া', 'Padding, margin আর gap rem-এ দিন।'],
  clamp: ['Spacing-এ clamp() আছে', 'Desktop, tablet আর phone-এ আলাদা rem দিন।'],
  formula: ['Width-এ min(), max() বা calc() আছে', 'সাধারণ সংখ্যা দিন।'],
  width: ['Section-এ আলাদা করে content width দেওয়া', 'Width-এর ঘর খালি করুন, মান Site Settings থেকে আসবে।'],
  color: ['Global Color-এর বাইরে রং আছে', 'Global Color link করুন। কিছু রং widget-এর নিজেরও হতে পারে।'],
  font: ['Global Font-এর বাইরে font আছে', 'Global Font link করুন।'],
  defaults: ['Global color বা font এখনো Elementor-এর শুরুর মান', 'Site Settings-এ নিজের রং আর font দিন।'],
  opacity: ['30% opacity-র রং আছে', 'আমরা শুধু 10, 20, 50 আর 70% ব্যবহার করি।'],
  samecolor: ['একই global color দুইবার', 'একটা রেখে সব জায়গায় সেটাই link করুন।'],
  fontsize: ['Global font-এর মাপ ঠিক নেই', 'clamp() বা rem দিন, px না। Phone আর desktop-এ মাপ এক হলে শুধু rem দিন।'],
  webp: ['ছবি WebP না', 'Compressor-এ WebP করে বদলে দিন।'],
  alt: ['ছবিতে alt text নেই', 'ছবিতে কী আছে সেটা Media Library-তে লিখুন, তারপর widget-এ ছবিটা আবার বাছুন।'],
  altname: ['Alt text-এ file-এর নাম', 'ছবিতে কী দেখা যায় সেটা লিখুন।'],
  heavy: ['এক page-এর সব ছবি মিলে 2 MB-এর বেশি', 'বড় ছবিগুলো compress করুন।'],
  contrast: ['লেখা পড়া কঠিন, রং background-এর খুব কাছাকাছি', 'লেখার রং আরও গাঢ় বা আরও হালকা করুন।'],
  iconname: ['Icon button-এর কোনো নাম নেই', 'Label দেওয়া যায় এমন widget দিন। Screen reader এই নামটা পড়ে শোনায়।'],
  labels: ['Form-এর ঘরে label নেই', 'Field-এর Label চালু করুন।'],
  real: ['Phone, email বা social link আসল', 'সবগুলো # করে দিন, buyer নিজেরটা বসাবে।'],
  hashnew: ['# link নতুন tab খোলে', 'Open in new window বন্ধ করুন।'],
  twocolor: ['দুই রঙের heading ElementsKit দিয়ে বানানো', 'Jeg Kit Heading দিয়ে বানান।'],
  breaks: ['Heading-এ জোর করে লাইন ভাঙা', 'লাইন ভাঙা তুলে heading-এর width ঠিক করুন।'],
  category: ['Blog card-এ category দেখা যাচ্ছে', 'Post Block-এ Category বন্ধ করুন।'],
  https: ['কিছু জিনিস http থেকে আসছে', 'ঠিকানা http থেকে https করুন।'],
  errors: ['Page-এ JavaScript error', 'F12 চেপে Console দেখুন। সাধারণত কোনো plugin-এর কারণে হয়।'],
  filler: ['নকল লেখা রয়ে গেছে, যেমন Lorem ipsum', 'আসল লেখা দিন।'],
  empty: ['খালি page', 'Page-টা বানান, অথবা draft করে menu থেকে সরান।'],
  dead: ['Link কাজ করে না', 'Link ঠিক করুন, অথবা page-টা publish করুন।'],
  broken: ['ছবি বা file পাওয়া যাচ্ছে না', 'আবার upload করে widget-এ বেছে নিন।'],
  notices: ['Page-এ PHP error লেখা দেখা যাচ্ছে', 'Plugin বা theme update করুন।'],
  starter: ['WordPress-এর শুরুর page বা একই page দুইবার', 'Trash-এ দিন।'],
  hash: ['Button বা link কোথাও যায় না', 'আসল page-এর link দিন।'],
  foreign: ['অন্য website-এর link আছে', 'ইচ্ছা করে দেওয়া কি না দেখুন।'],
  orphan: ['এই page-এ যাওয়ার কোনো link নেই', 'Menu-তে দিন, অথবা কোথাও link করুন।'],
  double: ['এক page-এ একই লেখা দুইবার', 'Copy করা card-এর লেখা হয়তো বদলানো হয়নি।'],
  spelling: ['বানান ভুল', 'বানানটা ঠিক করুন। এখানে শুধু পরিচিত ভুলগুলো ধরা পড়ে।'],
  british: ['British বানান বা তারিখ', 'Demo-র ঠিকানা USA হলে American বানান দিন।'],
  contact: ['Email বা copyright-এ অন্য নাম বা পুরনো সাল', 'নিজের brand-এর নাম আর এই বছর দিন।'],
  sample: ['Page-এ "sample" লেখা আছে', 'লেখাটা তুলে দিন।'],
}

// What no program can see on the website. The Bangla is for the screen, the English for the saved report.
const auditByHand = {
  'আমাদের rules': [
    [
      'design',
      'সব section design-এর মতো, desktop আর phone দুটোতেই',
      'Every section looks like the design on desktop and on phone.',
    ],
    [
      'own',
      'কোনো section আমাদের অন্য website-এর মতো হুবহু এক না',
      'No section is the same as on another of our websites.',
    ],
    [
      'photos',
      'সব ছবি পরিষ্কার আর niche-এর সাথে মেলে, লেখা বা কালো overlay-এর নিচে ঢাকা না',
      'Every photo is clear, fits the niche and is not hidden by text or a dark overlay.',
    ],
    [
      'hover',
      'Button, link, card আর form-এর hover আছে',
      'Buttons, links, cards and form fields have a hover and a focus style.',
    ],
    [
      'plugin',
      'Raddito Flow plugin-এর Design check-এ কিছু বাকি নেই',
      'Design check in the Raddito Flow plugin has no open points.',
    ],
    [
      'form',
      'Form খালি, ভুল আর ঠিক তিনভাবে পাঠিয়ে দেখেছি',
      'The form shows its messages for empty, wrong and right input.',
    ],
    [
      'parts',
      'Accordion, tab, slider আর dropdown খোলে ও বন্ধ হয়',
      'Accordion, tabs, slider and dropdown menus open and close.',
    ],
  ],
  'আসল device': [
    ['phone', 'আসল phone-এ খুলে দেখেছি', 'The website was opened on a real phone.'],
    ['browsers', 'Safari আর Firefox-এ দেখেছি', 'The website was opened in Safari and Firefox.'],
    ['console', 'F12 চেপে Console-এ লাল লেখা নেই', 'The browser console (F12) shows no red lines on the main pages.'],
  ],
  'ThemeForest-এ upload-এর আগে': [
    [
      'people',
      'মানুষ, বাড়ি বা দালানের ছবি Envato Elements থেকে, প্রতিটার source link আছে',
      'Photos with people or property come from Envato Elements, and each photo has a link to its source.',
    ],
    ['brands', 'কোনো আসল brand বা logo নেই', 'No real brands and no real logos.'],
    [
      'name',
      'Kit-এর নাম নিজের brand নাম দিয়ে শুরু, অন্য কেউ ব্যবহার করে না',
      'The kit name starts with an own brand name. No other author uses it, and it is not our author name.',
    ],
    [
      'different',
      'Template-গুলো একটা আরেকটার মতো না, পুরনো kit-এর রং বদলানো copy না',
      'The templates are different from each other, and the kit is not an old one with other colors.',
    ],
    [
      'export',
      'ZIP বানানো Envato-র Template Kit Export দিয়ে',
      'The ZIP was made with the Template Kit Export plugin of Envato.',
    ],
    [
      'import',
      'এই ZIP-ই একটা খালি site-এ import করে সব template দেখেছি',
      'Exactly this ZIP was imported on a clean site with Hello Elementor, and every template was looked at.',
    ],
    [
      'guide',
      'Documentation-এ plugin, import-এর ধাপ আর # link-এর কথা লেখা',
      'The documentation names the plugins, the import steps and the # links.',
    ],
    [
      'images',
      'Preview image, thumbnail আর screenshot upload page-এর মাপে',
      'Preview image, thumbnail and screenshots have the size that the upload page asks for.',
    ],
    ['demo', 'Demo login ছাড়া খোলে আর online থাকবে', 'The demo is online without a login and stays online.'],
    [
      'rules',
      'Envato-র নিয়মের page আবার পড়েছি, নিয়ম বদলাতে পারে',
      'The Envato page about template kits was read again. The rules can change.',
    ],
  ],
}
const auditTabs = {
  all: 'সব',
  R: 'আমাদের rules',
  E: 'Envato',
  tablet: 'Tablet',
  phone: 'Phone',
  C: 'লেখা ও link',
  hand: 'নিজে দেখুন',
}
const auditSizes = { desktop: 'Desktop', tablet: 'Tablet', phone: 'Phone' }
// These run on every size, so each tab can say that they passed.
const auditFit = ['overflow', 'cut', 'overlap', 'hidden', 'distorted', 'edge', 'edges', 'space']
const auditSmall = {
  tablet: [...auditFit, 'menu', 'small', 'gap', 'parts', 'alone'],
  phone: [...auditFit, 'menu', 'bighead', 'small', 'gap', 'parts', 'tap', 'narrow', 'zoom'],
}

let audit = null
let auditTab = 'all'
let auditWindow = null
// The pictures of the last report: { src, w, h }. A place names its picture by number.
let auditShots = []

// A link as people write it: "example.com/kit" is enough. Local sites have no https.
function webAddress(text) {
  const t = text.trim()
  const start = /^[a-z]+:\/\//i.test(t) ? '' : /^(localhost|127\.|[\w-]+\.local\b)/i.test(t) ? 'http://' : 'https://'
  try {
    const u = new URL(start + t)
    return /^https?:$/.test(u.protocol) && /^localhost$|\./.test(u.hostname) ? u.href : ''
  } catch {
    return ''
  }
}

// ---- The bookmark ----
// Online it loads the newest checks each time. In a saved copy of this page the checks are inside the bookmark.
const auditOnline = location.protocol.startsWith('http')
$('auditMark').href = auditOnline
  ? 'javascript:' +
    encodeURIComponent(
      `(()=>{const s=document.createElement('script');s.src=${JSON.stringify(new URL('js/audit-run.js', location.href).href)}+'?run='+Date.now();s.onerror=()=>alert('এই website check চালু হতে দেয়নি।');document.head.append(s)})()`,
    )
  : 'javascript:' + encodeURIComponent(`(${radditoAudit})('')`)
$('auditMark').onclick = (e) => {
  e.preventDefault()
  notice('এই button-টা mouse দিয়ে টেনে bookmarks bar-এ রাখুন। তারপর যে website check করবেন, সেখানে গিয়ে চাপুন।', true)
}

$('auditOpen').onclick = () => {
  const url = webAddress($('auditUrl').value)
  if (!url) return notice('Website-এর link দিন, যেমন https://example.com/my-kit', true)
  notice()
  auditWindow = window.open(url, '_blank')
  if (!auditWindow) return notice('Browser নতুন tab আটকে দিয়েছে। এই page-এর জন্য pop-up চালু করে আবার চাপুন।', true)
  $('auditState').textContent = 'Website খুলেছে। এখন ওই tab-এ গিয়ে bookmark-এর Raddito Audit একবার চাপুন।'
}
$('auditUrl').onkeydown = (e) => {
  if (e.key === 'Enter') $('auditOpen').click()
}

// The website reports back to the tab that opened it.
window.addEventListener('message', (e) => {
  const from = e.source
  if (!from || (from !== auditWindow && from !== window.opener)) return
  const say = e.data?.raddito
  if (say === 'hello') from.postMessage({ raddito: 'ready' }, e.origin === 'null' ? '*' : e.origin)
  else if (say === 'progress') $('auditState').textContent = String(e.data.note || '').slice(0, 200)
  else if (say === 'report') {
    const report = readAudit(e.data.report)
    if (!report) return notice('Report পড়া যায়নি। Website-টা reload করে আবার check করুন।', true)
    audit = report
    auditTab = 'all'
    const pictures = readShots(e.data.report.shots)
    showShots(pictures)
    keepShots(pictures)
    try {
      localStorage.setItem(auditKey, JSON.stringify(audit))
    } catch {}
    $('auditState').textContent = ''
    $('auditUrl').value = audit.url
    showPage('audit')
    showAudit()
    // Somebody who works in another tab sees it in the name of this one.
    if (document.hidden) {
      const name = document.title
      document.title = '✓ Report এসেছে'
      document.addEventListener('visibilitychange', () => (document.title = name), { once: true })
    }
  }
})
if (window.opener && location.hash === '#audit') window.opener.postMessage({ raddito: 'ready' }, '*')

// A report comes from a website, so only texts, numbers and web links are taken from it.
function readAudit(r) {
  if (!r || r.v !== 1 || !webAddress(String(r.url)) || !Array.isArray(r.pages) || typeof r.hits !== 'object')
    return null
  const text = (v, max = 200) => (v == null ? '' : String(v).slice(0, max))
  const link = (v) => (v && /^https?:/i.test(v) ? webAddress(text(v, 2000)) : '')
  const hits = {}
  for (const id of Object.keys(auditChecks)) {
    const h = r.hits[id]
    if (!h || !Array.isArray(h.places) || !h.places.length) continue
    hits[id] = {
      n: Number(h.n) || h.places.length,
      places: h.places.slice(0, 100).map((p) => ({
        page: Number.isInteger(p.page) ? p.page : -1,
        size: auditSizes[p.size] ? p.size : '',
        w: Number(p.w) || 0,
        part: text(p.part, 20),
        kind: text(p.kind, 40),
        id: /^[0-9a-f]{5,8}$/.test(p.id) ? p.id : '',
        text: text(p.text),
        note: text(p.note),
        url: link(p.url),
        shot: Number.isInteger(p.shot) ? p.shot : -1,
        mark:
          Array.isArray(p.mark) && p.mark.length === 4
            ? p.mark.map((v) => Math.min(1, Math.max(0, Number(v) || 0)))
            : null,
      })),
    }
  }
  return {
    v: 1,
    url: webAddress(String(r.url)),
    name: text(r.name, 100),
    time: Number(r.time) || Date.now(),
    wordpress: !!r.wordpress,
    more: Number(r.more) || 0,
    pages: r.pages.slice(0, 60).map((p) => ({ url: link(p?.url), title: text(p?.title, 100) })),
    ran: Array.isArray(r.ran) ? r.ran.filter((id) => auditChecks[id]) : [],
    texts: Array.isArray(r.texts) ? r.texts.slice(0, 60).map((t) => text(t, 9000)) : [],
    hits,
  }
}

// ---- The pictures ----
// They are too large for the place where the report is kept, so the last ones lie in the database of the browser.
const readShots = (list) =>
  (Array.isArray(list) ? list.slice(0, 200) : []).map((s) =>
    s?.blob instanceof Blob && /^image\/(webp|png|jpeg)$/.test(s.blob.type) && s.w > 0 && s.h > 0
      ? { blob: s.blob, w: Number(s.w), h: Number(s.h) }
      : null,
  )
function showShots(list) {
  for (const s of auditShots) if (s) URL.revokeObjectURL(s.src)
  auditShots = list.map((s) => s && { src: URL.createObjectURL(s.blob), w: s.w, h: s.h })
}
function shotStore(mode, work) {
  return new Promise((done) => {
    const open = indexedDB.open('raddito-audit', 1)
    open.onupgradeneeded = () => open.result.createObjectStore('last')
    open.onerror = () => done(null)
    open.onsuccess = () => {
      const deal = open.result.transaction('last', mode)
      const ask = work(deal.objectStore('last'))
      deal.oncomplete = () => done(ask.result)
      deal.onerror = deal.onabort = () => done(null)
    }
  }).catch(() => null)
}
const keepShots = (list) => shotStore('readwrite', (s) => s.put({ time: audit.time, list }, 'report'))
async function loadShots() {
  const kept = await shotStore('readonly', (s) => s.get('report'))
  if (!audit || kept?.time !== audit.time) return
  showShots(readShots(kept.list))
  showAudit()
}
const shotOf = (group) => group.find((p) => auditShots[p.shot])

// The red frame around the place, in percent of what is shown of the picture.
function shotMark(p, part) {
  const [x, y, w, h] = p.mark
  const mark = node('span', 'auditMarked')
  mark.style.left = ((x - part.x) / part.w) * 100 + '%'
  mark.style.top = ((y - part.y) / part.h) * 100 + '%'
  mark.style.width = (w / part.w) * 100 + '%'
  mark.style.height = (h / part.h) * 100 + '%'
  return mark
}
// The small picture shows only the part around the place, so that the place can be recognized.
function shotThumb(p, open) {
  const shot = auditShots[p.shot]
  const shape = 1.5
  const tall = shot.h / shot.w
  let part = { x: 0, y: 0, w: 1, h: 1 / shape / tall }
  if (p.mark && shot.w > 500) part.w = Math.min(1, Math.max(0.45, p.mark[2] * 1.15))
  part.h = part.w / shape / tall
  if (part.h > 1) part = { ...part, h: 1, w: shape * tall }
  const middle = (from, size, room) => Math.min(1 - room, Math.max(0, size > room ? from : from + size / 2 - room / 2))
  part.x = middle(p.mark?.[0] || 0, p.mark?.[2] ?? 1, part.w)
  part.y = middle(p.mark?.[1] || 0, p.mark?.[3] ?? 1, part.h)
  const thumb = button('auditShot', '', '', open)
  thumb.setAttribute('aria-label', 'ছবিটা বড় করে দেখুন')
  thumb.title = 'বড় করে দেখুন'
  const img = new Image()
  img.src = shot.src
  img.alt = ''
  img.style.width = 100 / part.w + '%'
  img.style.left = (-part.x / part.w) * 100 + '%'
  img.style.top = (-part.y / part.h) * 100 + '%'
  thumb.replaceChildren(img)
  if (p.mark) thumb.append(shotMark(p, part))
  return thumb
}
// The large picture. The arrows go through the pictures of the same check.
let shotList = []
let shotNow = 0
function openShot(id, groups, n) {
  shotList = groups
  $('shotName').textContent = auditBangla[id][0]
  $('shotTodo').textContent = auditBangla[id][1]
  drawShot(n)
  if (!$('shotBox').open) $('shotBox').showModal()
}
function drawShot(n) {
  shotNow = (n + shotList.length) % shotList.length
  const p = shotOf(shotList[shotNow])
  const shot = auditShots[p.shot]
  const img = new Image()
  img.src = shot.src
  img.alt = ''
  img.width = shot.w
  img.height = shot.h
  $('shotView').replaceChildren(img)
  if (p.mark) $('shotView').append(shotMark(p, { x: 0, y: 0, w: 1, h: 1 }))
  $('shotWhere').textContent = [auditWhere(p), auditWords(p) && '“' + auditWords(p) + '”', p.note]
    .filter(Boolean)
    .join(' · ')
  $('shotCount').textContent = shotNow + 1 + ' / ' + shotList.length
  $('shotSteps').hidden = shotList.length < 2
  $('shotGo').hidden = !auditPage(p)?.url
  $('shotGo').onclick = () => auditGoTo(p)
}
$('shotBack').onclick = () => drawShot(shotNow - 1)
$('shotNext').onclick = () => drawShot(shotNow + 1)
$('shotClose').onclick = () => $('shotBox').close()
$('shotBox').onclick = (e) => {
  if (e.target === $('shotBox')) $('shotBox').close()
}
$('shotBox').onkeydown = (e) => {
  if (shotList.length < 2) return
  if (e.key === 'ArrowLeft') drawShot(shotNow - 1)
  if (e.key === 'ArrowRight') drawShot(shotNow + 1)
}

// ---- The report ----
// The checks of one tab: what was found, and what is fine.
function auditList(tab) {
  const found = []
  const passed = []
  for (const [id, check] of Object.entries(auditChecks)) {
    const small = tab === 'tablet' || tab === 'phone'
    const belongs = tab === 'all' || (small ? auditSmall[tab].includes(id) : (check.in || 'R').includes(tab))
    if (!belongs || !audit.ran.includes(id)) continue
    const places = (audit.hits[id]?.places || []).filter((p) =>
      tab === 'all' ? true : small ? p.size === tab : !['tablet', 'phone'].includes(p.size),
    )
    if (places.length) found.push({ id, check, places })
    else passed.push({ id, check })
  }
  // Wrong things first, then the ones to look at.
  found.sort((a, b) => !!b.check.fix - !!a.check.fix)
  return { found, passed }
}
const auditPage = (p) => audit.pages[p.page]
const auditWhere = (p) =>
  [
    p.part === 'Header' || p.part === 'Footer' ? p.part : auditPage(p)?.title,
    p.part === 'Form' ? 'Form' : '',
    p.size && p.size !== 'desktop' ? auditSizes[p.size] + ' ' + p.w + ' px' : p.w > 0 ? p.w + ' px' : '',
  ]
    .filter(Boolean)
    .join(' · ')

// Opens the page at this place. Tablet and phone open in a window of that size.
function auditGoTo(p) {
  const page = auditPage(p)
  if (!page?.url) return
  const words = p.text.split(' / ')[0].replace(/…$/, '').trim().split(' ').slice(0, 7).join(' ')
  const mark = words ? '#:~:text=' + encodeURIComponent(words).replace(/-/g, '%2D') : ''
  const small = p.size === 'tablet' || p.size === 'phone'
  window.open(
    page.url.split('#')[0] + mark,
    '_blank',
    small ? 'noopener,popup,width=' + p.w + ',height=' + (p.size === 'phone' ? 844 : 1000) : 'noopener',
  )
}
// The same thing on several pages is one line with the names of the pages.
function auditGroups(places) {
  const groups = new Map()
  for (const p of places) {
    const key = p.text || p.note || p.url ? [p.size, p.part, p.text, p.note, p.url].join('|') : Math.random()
    if (groups.has(key)) groups.get(key).push(p)
    else groups.set(key, [p])
  }
  return [...groups.values()]
}
// The name that the check gives to a photo behind a section.
const auditWords = (p) => (p.text === 'background' ? 'Background-এর ছবি' : p.text)
function auditPlace(group, open) {
  const p = group[0]
  const li = node('li', '')
  const box = node('div', '')
  if (open) li.append(shotThumb(shotOf(group), open))
  li.append(box)
  const names = [...new Set(group.map(auditWhere).filter(Boolean))]
  const label = names.slice(0, 3).join(', ') + (names.length > 3 ? ' + আরও ' + (names.length - 3) + 'টা' : '')
  if (auditPage(p)?.url) {
    const go = button('text', '', label, () => auditGoTo(p))
    go.title = 'Website-এ এই জায়গাটা খুলুন'
    box.append(go)
  } else if (label) box.append(node('b', '', label))
  if (p.text) box.append(node('span', 'auditText', '“' + auditWords(p) + '”'))
  if (p.note) box.append(node('span', '', p.note))
  if (p.url) {
    const a = node('a', '', p.url.split('/').filter(Boolean).pop())
    a.href = p.url
    a.title = p.url
    a.target = '_blank'
    a.rel = 'noopener noreferrer'
    box.append(a)
  }
  return li
}
function auditCard({ id, check, places }, total) {
  const [wrong, todo] = auditBangla[id]
  const card = node('details', 'auditItem')
  const head = node('summary', '')
  head.append(
    node('span', 'auditDot' + (check.fix ? ' fix' : '')),
    node('b', '', wrong),
    node('span', 'auditCount', total + ' জায়গায়'),
    icon('chevron-down'),
  )
  const list = node('ul', '')
  const body = node('div', 'auditBody')
  body.append(node('p', '', todo), list)
  // The places are drawn when they are needed, because a report can hold a few thousand.
  card.ontoggle = () => {
    if (!card.open || list.childNodes.length) return
    // The places with a picture come first.
    const groups = auditGroups(places).sort((a, b) => !!shotOf(b) - !!shotOf(a))
    const seen = groups.filter(shotOf)
    const place = (g) => auditPlace(g, shotOf(g) && (() => openShot(id, seen, seen.indexOf(g))))
    list.append(...groups.slice(0, 6).map(place))
    if (groups.length > 6) {
      const more = button('text', '', 'আরও ' + (groups.length - 6) + 'টা দেখুন', () => {
        more.remove()
        list.append(...groups.slice(6).map(place))
      })
      body.append(more)
    }
  }
  card.append(head, body)
  return card
}
// A closed part of the report with its number, such as the passed checks.
function auditFold(title, n, parts) {
  const fold = node('details', 'auditFold')
  const head = node('summary', '')
  head.append(node('b', '', title), node('span', 'auditCount', n + 'টা'), icon('chevron-down'))
  fold.append(head, ...parts)
  return fold
}

function auditHand() {
  const key = audit.url
  let all = {}
  try {
    all = JSON.parse(localStorage.getItem(auditHandKey)) || {}
  } catch {}
  const done = new Set(Array.isArray(all[key]) ? all[key] : [])
  const out = [node('p', 'auditLead', 'এগুলো কোনো program দেখতে পারে না। নিজে দেখে টিক দিন।')]
  for (const [title, items] of Object.entries(auditByHand)) {
    out.push(node('h3', '', title))
    for (const [id, text] of items) {
      const label = node('label', 'option')
      const box = node('input', '')
      box.type = 'checkbox'
      box.checked = done.has(id)
      box.onchange = () => {
        if (box.checked) done.add(id)
        else done.delete(id)
        all[key] = [...done]
        try {
          localStorage.setItem(auditHandKey, JSON.stringify(all))
        } catch {}
      }
      label.append(box, node('span', '', text))
      out.push(label)
    }
  }
  return out
}

function auditTotal(id, tab) {
  // Without a tab the number is the real one, also when not every place came along.
  return tab === 'all' ? audit.hits[id].n : auditList(tab).found.find((f) => f.id === id).places.length
}
function showAudit() {
  const has = !!audit
  $('auditReport').hidden = $('auditResult').hidden = !has
  $('auditAbout').hidden = has
  $('auditHow').open = !has
  if (!has) return
  const fix = auditList('all').found.filter((f) => f.check.fix).length
  $('auditName').textContent = audit.name || audit.url
  $('auditMeta').textContent =
    audit.pages.length +
    'টা page · ' +
    new Date(audit.time).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' })
  $('auditVerdict').textContent = fix ? fix + 'টা জিনিস ঠিক করতে হবে' : 'কোনো ভুল পাওয়া যায়নি'
  $('auditVerdict').className = fix ? 'bad' : 'good'
  const notes = []
  if (audit.more) notes.push('আরও ' + audit.more + 'টা page check হয়নি।')
  if (!audit.wordpress)
    notes.push('এটা WordPress website না, তাই theme, plugin আর Elementor-এর check এখানে কাজে লাগবে না।')
  $('auditNotes').textContent = notes.join(' ')
  $('auditNotes').hidden = !notes.length

  $('auditTabs').replaceChildren(
    ...Object.entries(auditTabs).map(([id, label]) => {
      const n = id === 'hand' ? 0 : auditList(id).found.filter((f) => f.check.fix).length
      const tab = button('', '', label, () => {
        auditTab = id
        showAudit()
      })
      if (n) tab.append(node('small', '', String(n)))
      tab.classList.toggle('active', id === auditTab)
      tab.setAttribute('aria-pressed', id === auditTab)
      return tab
    }),
  )
  const box = $('auditItems')
  if (auditTab === 'hand') return box.replaceChildren(...auditHand())
  const now = auditList(auditTab)
  const cards = (list) => list.map((f) => auditCard(f, auditTotal(f.id, auditTab)))
  const wrong = now.found.filter((f) => f.check.fix)
  const maybe = now.found.filter((f) => !f.check.fix)
  const parts = []
  if (auditTab === 'tablet' || auditTab === 'phone') {
    const size = auditTab === 'phone' ? [390, 844] : [820, 1000]
    const row = node('div', 'auditView')
    const pick = node('select', '')
    pick.setAttribute('aria-label', 'Page')
    pick.append(...audit.pages.map((p, n) => new Option(p.title, n)))
    const wrap = node('div', 'select')
    wrap.append(pick, icon('chevron-down'))
    const open = button('btn', 'app-window', auditSizes[auditTab] + '-এর মাপে খুলুন', () => {
      const url = audit.pages[pick.value]?.url
      if (url) window.open(url, '_blank', 'noopener,popup,width=' + size[0] + ',height=' + size[1])
    })
    row.append(node('span', '', 'নিজের চোখেও দেখুন:'), wrap, open)
    parts.push(row)
  }
  if (wrong.length) parts.push(node('h3', '', 'ঠিক করতে হবে'), ...cards(wrong))
  else parts.push(node('p', 'auditLead', 'এখানে কোনো ভুল নেই।'))
  if (maybe.length) parts.push(auditFold('একবার দেখে নিন, ভুল নাও হতে পারে', maybe.length, cards(maybe)))
  if (now.passed.length) {
    const list = node('ul', 'auditGood')
    list.lang = 'en'
    list.append(...now.passed.map((p) => node('li', '', p.check.title)))
    parts.push(auditFold('ঠিক আছে', now.passed.length, [list]))
  }
  box.replaceChildren(...parts)
}

// ---- The report as text, for an AI app or for the team ----
function auditText() {
  const { found, passed } = auditList('all')
  const L = [
    'Website audit of ' + audit.url,
    new Date(audit.time).toLocaleString() + ', ' + audit.pages.length + ' pages',
    '',
  ]
  for (const [title, list] of [
    ['TO FIX', found.filter((f) => f.check.fix)],
    ['TO LOOK AT', found.filter((f) => !f.check.fix)],
  ]) {
    L.push(title + ' (' + list.length + ')', '')
    list.forEach((f, i) => {
      L.push(i + 1 + '. ' + f.check.title + ' (' + audit.hits[f.id].n + ')', '   ' + f.check.how)
      for (const p of f.places) {
        const bits = [
          auditWhere(p),
          p.text && '"' + p.text + '"',
          p.note,
          p.id && '[' + (p.kind ? p.kind + ' ' : '') + p.id + ']',
          p.url,
        ]
        L.push('   - ' + bits.filter(Boolean).join(' | '))
      }
      L.push('')
    })
  }
  L.push('PASSED (' + passed.length + ')', passed.map((p) => p.check.title).join(', '), '')
  L.push(
    'NOT CHECKED BY THE PROGRAM',
    ...Object.values(auditByHand).flatMap((items) => items.map(([, , text]) => '- ' + text)),
  )
  return L.join('\n')
}
const auditPrompt = () =>
  `Correct the points of this website audit on my website ${audit.url}. Work through the Raddito Flow connection of this website.

- "To fix" is wrong. "To look at" can be meant that way: compare it with the design, and ask me when you are not sure.
- The code in square brackets is the ID of the Elementor element. Read the element before you change it.
- Change only what is on the list. Correct a header, a footer or a global style once, not on every page.
- Then look at the changed places on desktop, tablet and phone, and tell me what is fixed, what is still open and why.

${auditText()}`
const auditProof = () =>
  `Proofread the texts of my website ${audit.url}. It is a demo website, the company is invented.

Look for: spelling and grammar, sentences that sound like a machine or like filler, texts that do not fit the topic of the website, a wrong company name, different spellings of the same word, different numbers, prices, addresses or opening hours for the same thing, British and American English mixed.
Give me a table: page, text now, better text, reason. Do not change anything on the website before I say yes.

${audit.pages.map((p, n) => '## ' + p.title + '\n' + (audit.texts[n] || '(no text)')).join('\n\n')}`

function auditCopy(id, text) {
  const n = $(id)
  const label = n.lastChild.textContent
  n.onclick = async () => {
    try {
      await navigator.clipboard.writeText(text())
      n.lastChild.textContent = 'Copy হয়েছে'
      setTimeout(() => (n.lastChild.textContent = label), 1600)
    } catch {
      download(new Blob([text()], { type: 'text/plain' }), 'website-audit.txt')
      notice('এখানে copy করা যায় না, তাই লেখাটা file হিসেবে save হয়েছে।')
    }
  }
}
auditCopy('auditForAi', auditPrompt)
auditCopy('auditProof', auditProof)
$('auditSave').onclick = () => {
  const name = (fileSafe(audit.name) || 'Website').replace(/ /g, '-') + '-audit.txt'
  download(new Blob(['\ufeff' + auditText().replace(/\n/g, '\r\n')], { type: 'text/plain' }), name)
  notice('Download requested · ' + name)
}

try {
  audit = readAudit(JSON.parse(localStorage.getItem(auditKey)))
  if (audit) $('auditUrl').value = audit.url
} catch {}
if (audit) loadShots()
showAudit()
