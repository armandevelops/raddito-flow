# Rules for AI coding agents

This repository holds the code of the Raddito Flow WordPress plugin and its web page. Work here is PHP, HTML and JavaScript development. It is not building an Elementor website, so skills and workflows for building sites or template kits do not apply here.

Read `README.md` first. It explains the files and how a release works. Answer Arman in simple Bengali, and keep code, commits and files in simple English.

## Never without a clear yes from Arman

- **Never push to `main`, and never merge into it, until Arman says yes to that release.** A push to `main` with a raised version installs itself on every site with auto-updates on. A yes for one release does not count for the next one. Changes in `docs/` go live on the web page in the same way.
- Never force-push, and never delete branches or old releases.

## Every change

1. Run `git fetch origin`, switch to `main` and pull. Other people and AI apps push here too. If there are changes you did not make, stop and ask.
2. Make a new branch for the work.
3. Edit the files in `plugin/raddito-flow-guard/`. Change only what was asked.
4. For every plugin change, raise `Version` in `raddito-flow-guard.php` and put a short line in plain words at the top of `plugin/changes.txt`.
5. Test it, as described below. Put the WordPress version you tested with in `plugin/tested.txt`.
6. Run `python3 build.py`. It refuses to build a version that is already published with other contents. Raise the version then, and never work around it.
7. Commit on the branch, and tell Arman what changed, what you tested and what you could not test. Then ask whether to release.
8. After the yes: fetch again, merge the newest `main` into the branch, build and test again if something came in, then push to `main`. Check that https://armandevelops.github.io/raddito-flow/plugin/update.json shows the new version.

## Both places stay the same

- Arman's computer folder and GitHub always hold the same version. Whoever did the work, Claude or OpenCode, updates both before saying that it is done.
- Worked in the folder: push to GitHub as described above. Then check that `git status` shows nothing left and that `main` is the same as `origin/main`.
- Worked somewhere else and pushed to GitHub: pull in the computer folder too. If you cannot reach the folder, tell Arman in one line that it still needs a `git pull`.

## The password of the web page

- Never ask for the password, and never write it in a file, a commit or the chat. Arman types it himself at https://armandevelops.github.io/raddito-flow/password.html and gives you the code that starts with `flow1.`
- Put that code between the quotes in `docs/js/lock-key.js`, and raise the version of the web page, so browsers load the new file. An empty code switches the password off. Do that only when Arman says so.
- Never write addresses or names of websites into `sites.html` or `sites.js`. The list stays in the browser.

## Keep as it is

- `docs/plugin/` is written by `build.py`. Never edit it by hand, and keep all old ZIP files there.
- The version numbers started again at 1.0.0 after 2.10.3. `docs/guard/` holds the releases before that, and sites with 2.x still read it. Never delete it, and never put a new `update.json` there. Numbers such as "version 2.6.0" in code comments are the old numbers.
- Count up from 1.0.0 and never go down again: a site does not get an update with a lower number.
- The plugin folder and main file keep the name `raddito-flow-guard`, and the GitHub account and repository keep their names. Updates depend on them.
- The plugin works with WordPress 6.2 and PHP 7.4 or later.
- This repository is public. Never put logins, keys, backups, names of client sites or descriptions of unfixed problems in files, commits or issues. Tell Arman about such a problem in the chat.
- Files use LF line endings. On Windows, run `git config core.autocrlf input` once in the folder. With CRLF files, `build.py` says that an unchanged version is already published.

## Testing

- Use a local WordPress, never a live site. Ask Arman which local site you may use.
- Test a new site, a site with content, and a site with Elementor switched off. For sign-in and AI connection changes, also test a WordPress in a subfolder.
- The files in a release ZIP all have the same date, so PHP may keep running the old code after you unzip one over another. Update the file dates or restart PHP.
- MetForm draws its forms with JavaScript. Check them on the real page, not in the output of `render_design`.
- Never say that a test passed if you did not run it.

## AI connection

- It is off until an administrator turns it on, and it offers fixed actions only. Do not add actions that run code, change files, manage users or install plugins outside the fixed list, and do not allow HTML or shortcode widgets, custom CSS or Elementor V4 elements.
- An app that was approved earlier never gets a new power silently, unless an administrator pressed "Always allow". Each new power needs an entry in `POWERS` and in `lacks()` in `ai-connect.php`.
- Risky changes on a site with content, and moving pages or images to Trash, need the user's yes. The AI connection never deletes pages or images for good.
- A running AI chat may keep its old list of tools after an update. Test new tools in a new chat.

## Image check

- A plain number is not proof of an image ID. Element names, widget counts and licence data have been mistaken for images before.
- When unsure, keep the image and name the exact place where it seems to be used.

## Site setup and export

- New headers and footers are ElementsKit templates. An existing Jeg Kit header or footer with a design stays in use. Published headers from both plugins would show twice.
- The free ElementsKit only offers the condition "Entire Site".
- Do not add White 30% or Black 30% colors, and do not bring back the JSON library. Arman had them removed.
- Template export only reads the original designs.
- Project steps guide the user. They never block other edits.
