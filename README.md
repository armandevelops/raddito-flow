# Raddito Flow

A WordPress plugin for people who build Elementor sites and template kits, and a separate [image compressor and prompts page](https://armandevelops.github.io/raddito-flow/). Made by [Arman Ahmed](https://github.com/armandevelops).

- **Site setup:** prepare a new site in five steps: WordPress basics with Hello Elementor, Elementor, ElementsKit, Jeg Kit and MetForm, Elementor global colors and fonts, pages, menus with an empty header and footer in ElementsKit, and a check. Every change is shown before it is made. Raddito Flow asks WordPress.org for the theme and plugins only when you apply that step.
- **Project steps:** the way from the empty site to the finished kit: setup, header, footer, home page, inner pages, final check, Envato export and listing. It shows what is done, what comes next and who does it. A connected AI app follows the same list, and asks before each part of the design whether it should build it or guide you.
- **Design check:** finds mistakes in finished Elementor designs, such as space in px, colors and fonts outside the global styles, dead links, missing alt text and placeholder text. It changes nothing, and it cannot see how a page looks.
- **Compressor:** compress PNG, JPG and WebP images in your browser, then add them to the site or save them.
- **Media cleanup:** find images the site does not use, move them to Trash, restore them or delete them. No tool can detect every use of an image, so keep a backup and review the list.
- **Template export:** copy finished Elementor pages, headers, footers and forms into the [Envato Template Kit Export](https://wordpress.org/plugins/template-kit-export/) plugin, with template types, screenshots and image sources. The original designs are only read. The scan lists what the exporter would refuse. Prepare also fills in the kit name and the required plugins, turns links to your own site into # in the copies, and opens the image list of the exporter, where one button fills in all photos. It needs Elementor and the Envato plugin, and it does not export the final ZIP. When the Envato plugin is installed but switched off, you can activate it there for this site.
- **AI connection:** let Claude, ChatGPT, Muse or OpenCode set up a new site, build and change your Elementor pages, menus, header and footer, set the site details, add images and write blog posts over MCP. It can also edit the export templates. It is off until you turn it on, you approve each app as view only or view and edit, and you can disconnect it at any time. An app with view and edit can install only Hello Elementor, Elementor, ElementsKit, Jeg Kit and MetForm, and moves only the WordPress starter content to Trash, and deletes only unused themes. It can move a page to Trash after you say yes and restore it, but it cannot delete pages for good, install any other plugin, change files or run code. The site needs https.

## Install

**[⬇ Download the plugin (ZIP)](https://armandevelops.github.io/raddito-flow/plugin/raddito-flow-guard.zip)**

This link always gives the latest version.

1. In WordPress, open **Plugins → Add New → Upload Plugin**.
2. Choose the ZIP you downloaded. Do not unzip it.
3. Click **Install Now**, then **Activate**.
4. Open **Raddito Flow** in the admin menu.
5. Optional: click **Enable auto-updates** on the Plugins page.

Needs WordPress 6.2 or later, PHP 7.4 or later and an administrator account.

**About updates:** the plugin gets new versions from this GitHub repository, not from WordPress.org. With auto-updates on, whatever is released here is installed on your site. Leave them off if you prefer to review each version first.

The version numbers started again at 1.0.0 in December 2026, after 2.10.3. WordPress never offers a lower number as an update, so on a site with 2.x or Raddito Flow Media Guard, install the ZIP once by hand: upload it and choose **Replace current with uploaded**. After that, updates come by themselves again.

## The compressor and prompts page

**[Open Raddito Flow](https://armandevelops.github.io/raddito-flow/)**

A separate page that compresses, resizes and renames images in your browser. Its **Prompts** screen is a guide from the first message to the finished website or kit, with a prompt to copy into your AI app at each step. Its **Kit package** screen takes the ZIP that Elementor exports under Tools > Website Templates, writes a README.txt with the theme, plugins, pages and install steps found in it, and saves one ZIP with a folder that holds the kit and the README. It also warns about plugins the kit does not use and author email addresses inside the export. Its **Website audit** screen checks a finished website by its link: our rules, the Envato rules for template kits, tablet, phone and content. Because a browser does not let one website read another, the check runs on the website itself, after a click on the Raddito Audit bookmark, and the report comes back to the page. The check goes on while you work in another tab. The report shows a picture of each place, with a red frame around what is wrong. It changes nothing on the website, and a list shows what only a person can check. Its **Sites** screen is a page of its own, `sites.html`: paste the addresses of your websites, and it shows on which of them the plugin is active. It asks each website at `/wp-json/`, where WordPress lists its active interfaces, so it works with every version since 1.2.1 and needs no login. It cannot show the version number, and some websites do not answer. The list stays in your browser. The other screens have no connection to WordPress or the plugin, and they cannot send your images or texts anywhere. The only thing it can load from another site is the explainer video from YouTube, after a click on it. It also works offline: download the repository and open `docs/index.html`.

There is no build step. The files are in `docs/`:

| File | What it does |
| --- | --- |
| `index.html` | The page itself |
| `sites.html`, `js/sites.js` | The Sites screen. Only this page may contact websites |
| `password.html`, `js/password.js` | Turns a password into the code for `js/lock-key.js` |
| `js/lock.js`, `js/lock-key.js` | The password screen, and the one-way code of the password. An empty code means no password |
| `css/style.css` | All styles |
| `js/app.js` | Settings, presets, the file list and saving |
| `js/art.js` | The drawings on the Prompts screen |
| `js/prompts.js` | The Prompts screen: all steps and prompt texts, and the menu |
| `starter.html`, `js/starter.js` | Public starter download. The same form is on the sign-in screen and the first Prompts step. |
| `js/starter-data.js` | Reviewed, portable snapshot of the starter files. Loaded on demand. |
| `js/kit.js` | The Kit package screen: reads an Elementor export ZIP, writes its README and packs both |
| `js/audit.js` | The Website audit screen: the bookmark, the texts of all checks, the report and the list for the eye |
| `js/audit-run.js` | The checks themselves and the pictures of the places. The bookmark loads this file on the website that is checked |
| `js/files.js` | Reading images, output names, alt text sheet and downloads |
| `js/encoder.js` | Compression and resizing, in a background worker |
| `js/zip.js` | Reading and writing ZIP files |
| `js/viewer.js` | Thumbnails and the preview window |
| `js/ui.js`, `js/icons.js` | Small helpers and icons |

A new check needs two entries: the test in `audit-run.js` (`ran.add` and `hit` with its name) and its texts in `auditChecks` in `audit.js`. The bookmark always loads the newest `audit-run.js` from the web page, so nobody has to make it again.

After a change, raise the version in `index.html`, `sites.html`, `password.html`, `starter.html` and `js/starter.js` (the badge and every `?v=`), so browsers load the new files.

### Public starter ZIP

Share `starter.html` directly. Anyone can enter a website name, press Enter or click Download ZIP, extract the named folder and open `START.md`. The public form uses the name locally without storing it. The signed-in Prompts screen still remembers the project name on this device. Downloading never creates files on the maintainer's PC.

The static snapshot works without access to the original computer. When the clean master changes, run `python build_starter.py "path/to/New-Website"` with Python 3.11+ and review the generated `docs/js/starter-data.js` before publishing. **Never run it on a working project.** Keep personal information, accounts, project records and private links out of public files. The builder creates blank notes, replaces machine-specific startup instructions and converts the layout examples to anonymous structure and spacing references with a matching index. These references are for AI-assisted planning, not direct Elementor imports. Normal page changes and plugin releases do not require rebuilding this file.

**About the password:** it keeps visitors out of the screens. It does not hide the code of the page, because this repository is public, and it does not cover the plugin ZIP and `update.json`, which websites need for updates. Do not put anything secret in this repository.

## Releasing a new plugin version

Everything on `main` is live on every site that has auto-updates on.

1. Edit the files in `plugin/raddito-flow-guard/`. `raddito-flow-guard.php` and `setup.php` work inside the site and `app.html` holds the screens. The project steps are in `project.php` (the steps and what an AI app is told), `project-screen.php` and `design-check.php`. The AI connection is in `ai-connect.php` (sign-in and MCP), `ai-tools.php` (what an AI app may do) and `ai-screen.php`.
2. Raise `Version` in the PHP file and update `plugin/changes.txt`. Test with a current WordPress and note that version in `plugin/tested.txt`.
3. Run `python3 build.py`, check the result, then commit and push. Do not edit `docs/plugin/` or `docs/guard/` by hand, and keep the old ZIP files there. Never add logins or backup files to this repository.
