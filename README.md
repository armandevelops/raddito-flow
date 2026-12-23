# Raddito Flow

Image compressor, WordPress uploader and media cleanup in one page. Made by [Arman Ahmed](https://github.com/armandevelops).

**[Open the app](https://armandevelops.github.io/raddito-flow/)**

Site logins stay in your own browser and are encrypted if you choose to save them.

## WordPress plugin: Media Guard

Install this on a site to use Trash, Restore and permanent delete in **Media cleanup**. Compressing and uploading images works without it.

**[⬇ Download the plugin (ZIP)](https://armandevelops.github.io/raddito-flow/guard/raddito-flow-guard.zip)**

This link always gives the latest version.

1. In WordPress, open **Plugins → Add New → Upload Plugin**.
2. Choose the ZIP you downloaded. Do not unzip it.
3. Click **Install Now**, then **Activate**.
4. Optional: click **Enable auto-updates** on the Plugins page.

Needs WordPress 6.2 or later, PHP 7.4 or later, HTTPS and an administrator account.

**About updates:** the plugin gets new versions from this GitHub repository, not from WordPress.org. With auto-updates on, whatever is released here is installed on your site. Leave them off if you prefer to review each version first.

## Releasing a new version

Everything on `main` is live: the app at its link, and the plugin on every site that has auto-updates on.

1. Edit `src/app.html` or `plugin/raddito-flow-guard/raddito-flow-guard.php`.
2. For a plugin change, raise `Version` in the plugin and update `plugin/changes.txt`. Test with a current WordPress and note that version in `plugin/tested.txt`.
3. Run `python3 build.py`, check the result, then commit and push. Do not edit `docs/` by hand, and keep the old ZIP files. Never add logins or backup files to this repository.
