# Raddito Flow

A WordPress plugin for people who build Elementor sites and template kits. Made by [Arman Ahmed](https://github.com/armandevelops).

- **Site setup:** prepare a new site in five steps: WordPress basics with Hello Elementor, Elementor, Jeg Kit and MetForm, Elementor global colors and fonts, pages, menus, and a check. Every change is shown before it is made. Raddito Flow asks WordPress.org for the theme and plugins only when you apply that step.
- **Compressor:** compress PNG, JPG and WebP images in your browser, then add them to the site or save them.
- **Media cleanup:** find images the site does not use, move them to Trash, restore them or delete them. No tool can detect every use of an image, so keep a backup and review the list.
- **Template export:** copy finished Elementor pages, headers, footers and forms into the [Envato Template Kit Export](https://wordpress.org/plugins/template-kit-export/) plugin, with template types, screenshots and image sources. The original designs are only read. It needs Elementor and the Envato plugin, and it does not export the final ZIP.
- **AI connection:** let Claude, ChatGPT, Muse or OpenCode build and change your Elementor pages, menus, header and footer, set the site details and add images over MCP. It is off until you turn it on, you approve each app as view only or view and edit, and you can disconnect it at any time. An AI app cannot delete pages, install plugins, change files or run code. The site needs https.

## Install

**[⬇ Download the plugin (ZIP)](https://armandevelops.github.io/raddito-flow/guard/raddito-flow-guard.zip)**

This link always gives the latest version.

1. In WordPress, open **Plugins → Add New → Upload Plugin**.
2. Choose the ZIP you downloaded. Do not unzip it.
3. Click **Install Now**, then **Activate**.
4. Open **Raddito Flow** in the admin menu.
5. Optional: click **Enable auto-updates** on the Plugins page.

Needs WordPress 6.2 or later, PHP 7.4 or later and an administrator account.

**About updates:** the plugin gets new versions from this GitHub repository, not from WordPress.org. With auto-updates on, whatever is released here is installed on your site. Leave them off if you prefer to review each version first.

If Raddito Flow Media Guard is already installed, this version replaces it. The plugin folder keeps its old name so that updates reach those sites.

## The older web page

[Raddito Flow 1.8](https://armandevelops.github.io/raddito-flow/) still works as a separate page with its own saved logins. `docs/index.html` is that page as it was released, and it is no longer built from this source.

## Releasing a new version

Everything on `main` is live on every site that has auto-updates on.

1. Edit the files in `plugin/raddito-flow-guard/`. `raddito-flow-guard.php` and `setup.php` work inside the site and `app.html` holds the screens. The AI connection is in `ai-connect.php` (sign-in and MCP), `ai-tools.php` (what an AI app may do) and `ai-screen.php`.
2. Raise `Version` in the PHP file and update `plugin/changes.txt`. Test with a current WordPress and note that version in `plugin/tested.txt`.
3. Run `python3 build.py`, check the result, then commit and push. Do not edit `docs/` by hand, and keep the old ZIP files. Never add logins or backup files to this repository.
