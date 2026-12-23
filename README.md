# Raddito Flow

Image compressor, WordPress uploader and media cleanup in one page.

- **Open the app:** https://armanthecreator.github.io/raddito-flow/
- **WordPress plugin:** use **Get Guard ZIP** in the app, install it once, then choose **Enable auto-updates** on the Plugins page.

Site logins stay encrypted in your own browser. Never add logins or backup files to this repository.

## Releasing a new version

Everything on `main` is live: the app at its link, and the plugin on every site that has auto-updates on.

1. Edit `src/app.html` or `plugin/raddito-flow-guard/raddito-flow-guard.php`.
2. For a plugin change, raise `Version` in the plugin and update `plugin/changes.txt`. Test with a current WordPress and note that version in `plugin/tested.txt`.
3. Run `python3 build.py`, check the result, then commit and push. Do not edit `docs/` by hand, and keep the old ZIP files.
