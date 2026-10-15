# Coquille Revue

An open-source WordPress plugin to proofread a website right on its pages: reviewers flag a typo or suggest new wording where they see it, and Claude Code applies the fixes in the right place, with your approval.

🇫🇷 [Version française](README.md)

▶ [Try it in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/Atelier-4F-digital/coquille-revue/main/wporg-assets/blueprints/blueprint.json): a disposable WordPress in your browser, with the latest release of the plugin, public mode on and a sample page to review. Nothing is installed on your computer.

<p>
  <a href="wporg-assets/screenshot-1.png"><img src="wporg-assets/screenshot-1.png" width="49%" alt="Review mode on a public page: a highlighted sentence and the remark bubble with the correction typed in"></a>
  <a href="wporg-assets/screenshot-3.png"><img src="wporg-assets/screenshot-3.png" width="49%" alt="The Coquille Revue admin page: pending annotations with their alerts, status buttons and exports"></a>
</p>

---

## What it does

- **A pencil button on your pages.** The reviewer highlights some text or draws a box around an area, picks "correction", "suggestion" or "question", and writes a note. Nothing to install on their side.
- **Annotations land in the WordPress admin**: tabs by status (pending, in progress, applied, rejected, archived), CSV, JSON and Markdown exports.
- **A thank-you email** goes to the contributor when their suggestion is applied, if they left an address (or were logged in).
- **With Claude Code**, the `/coquille-revue:apply-review` command looks for each text (posts and pages, menus, options, custom fields, terms, theme and plugin files, translations), shows the before/after, and only applies a change once you approve it, annotation by annotation.
- **Translation-ready**: interface in English and French (the site language, and in the admin each user's language), with the `languages/coquille-revue.pot` template. Emails are sent in the site language.

## Screenshots

<p>
  <a href="wporg-assets/screenshot-2.png"><img src="wporg-assets/screenshot-2.png" width="42%" alt="The information popover of the pencil button, which invites visitors to start reviewing"></a>
  <a href="wporg-assets/screenshot-4.png"><img src="wporg-assets/screenshot-4.png" width="42%" alt="The Markdown export for Claude Code: the safety rules, then each annotation as data in its own block"></a>
  <a href="wporg-assets/screenshot-5.png"><img src="wporg-assets/screenshot-5.png" width="12%" alt="On a phone: the remark bubble at the bottom of the screen, below the highlighted sentence"></a>
</p>

The information popover of the pencil button, the Markdown export for Claude Code, and the remark bubble on a phone.

## Installation

### WordPress plugin

1. Download the zip of the latest version from [Releases](https://github.com/Atelier-4F-digital/coquille-revue/releases).
2. In WordPress: **Plugins > Add New Plugin > Upload Plugin**, then activate it.

Requirements: WordPress 6.2+, PHP 7.4+. On multisite, activate it per site or network-wide; each site only sees its own annotations.

By default, only logged-in users who can edit posts can annotate. **Public mode** (every visitor, with spam protection) is turned on from the **Coquille Revue** admin page. On multisite, the super admin sets the default mode of the network and can choose another mode for each site.

### Claude Code plugin (optional)

```bash
claude plugin marketplace add Atelier-4F-digital/coquille-revue
claude plugin install coquille-revue@atelier-4f-digital
```

Then, in the site's folder:

```text
/coquille-revue:apply-review --url=https://your-site.com
```

The plugin works through [WP-CLI](https://wp-cli.org/), locally or on a server with `--ssh` (SSH key login): **no WordPress password is needed**. It needs the WordPress plugin 2.6.0 or later on the site and stops otherwise; replacing a single occurrence chosen among several and listing the annotations by pages need 2.7.0. Update the WordPress plugin and the Claude Code plugin together. Add `--dry-run` to review everything without changing anything.

**Optional settings**, in the `.claude/settings.local.json` file of the folder (`env` key), which stays on your computer:

```json
{
  "env": {
    "COQUILLE_REVUE_URL": "https://your-site.com",
    "COQUILLE_REVUE_WP": "\"C:/path/to/php.exe\" \"C:/path/to/wp-cli.phar\" --path=\"C:/Local Sites/my-site/app/public\""
  }
}
```

- `COQUILLE_REVUE_URL`: the address of the site (of the sub-site on multisite), when you do not give it with `--url`.
- `COQUILLE_REVUE_WP`: the full WP-CLI command, when `wp` is not enough: the paths to PHP and `wp-cli.phar` of a Local site, or `wp --ssh=user@server/path/to/site` for a server. It is split into words as in a terminal (quotes and backslashes), but never read by a shell: no variable, `$(…)`, `;`, `|`, `&`, `<` or `>`.

These settings need no permission rule.

#### Claude Code commands: a checked entry point

Claude Code reaches WP-CLI only through **`coquille-revue-cli`**, a checking script shipped with the plugin (`claude-plugin/scripts/`), always called by its full path:

- it accepts six commands only: `status`, `list`, `locate`, `preview` (dry run of `apply`), `apply` and `set-status` (set an annotation to `applied` or `rejected`), with their own options only, each value in a strict format (number, site address without parameters, fingerprint, `.txt` file of the `.coquille-revue/` folder…);
- it refuses everything else before running anything: the global options of WP-CLI (`--exec` and `--require` run PHP code, `--ssh` and `--http` reach another server, `--path` another site, `--skip-plugins`, `--user`…), any other command, an `@…` alias, an option given twice, a control character;
- it passes the words it accepts to WP-CLI as they are, in strict mode (`WP_CLI_STRICT_ARGS_MODE`), with no shell to read them again.

**Permissions.** `status`, `list`, `locate` and `preview` only read: they run without asking. `apply` and `set-status` change the site: Claude Code asks for your permission each time, showing the command.

**“bypassPermissions” mode** (Claude Code no longer asks anything): even `apply` then runs without asking, and so would a `wp` or `php` command that Claude wrote directly, without the script: only the instructions of the skill prevent it. To process annotations, start Claude Code in the default mode instead (`claude --permission-mode default`). If you keep this mode, add at least these two “ask” rules to your settings (`~/.claude/settings.json`, or `.claude/settings.json` of the folder): Claude Code will still ask before each change made through the script.

```json
{
  "permissions": {
    "ask": ["Bash(*coquille-revue-cli* apply *)", "Bash(*coquille-revue-cli* set-status *)"]
  }
}
```

**Claude Code plugin 2.5.0 or 2.6.0.** Their permissions (`Bash(wp coquille-revue list *)` and `Bash(wp coquille-revue locate *)`) let through without asking the WP-CLI global options added after the command, including `--exec=<PHP code>` and `--require=<file>`: against a booby-trapped annotation that convinced Claude to add them, only the judgment of the model was left. Update the Claude Code plugin (`claude plugin update coquille-revue@atelier-4f-digital`, then restart Claude Code), and remove from your settings the `<command> coquille-revue list *` or `locate *` rules added for `COQUILLE_REVUE_WP`. Meanwhile, add these deny rules, which hold in every mode, bypassPermissions included. They also block these options for other programs (`node --require`…) and are a safety net, not a barrier: an option written another way gets past them.

```json
{
  "permissions": {
    "deny": ["Bash(*--exec*)", "Bash(*--require*)"]
  }
}
```

**Limits.** The script only checks the commands it runs. If Claude Code may write files without asking you (acceptEdits or bypassPermissions mode) in the folder where you run the command, a file it wrote there, such as a `wp-cli.yml` with `require:`, gets past it. Keep Claude Code up to date: its checks of Bash commands are strengthened regularly. Tried with Claude Code 2.1.121 on Windows (Git Bash); the tests of the script also run on Linux and macOS.

## Settings

| Setting                                                   | Purpose                                                                                                                                                                                                    |
| --------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Switch to public / private mode** button (admin page)   | Opens annotation to every visitor, or restricts it to logged-in users. Single site only: on multisite, the next two settings replace it.                                                                   |
| **Network settings** (admin page, multisite)              | For the super admin only: default mode of the sites (private at first), and a box that lets the administrators of each site choose the mode of their site (off by default; turning it off keeps the modes already chosen). Below them, the list of the sites that have their own mode, which the network default does not change, each with a link to its page. |
| **Mode of this site** (admin page, multisite)             | Inherit the network default (the initial choice), public mode or private mode. Set by the super admin for each site, and by the site's administrators if the super admin allows it. The page tells where the mode in force comes from. |
| `COQUILLE_REVUE_REQUIRE_LOGIN` constant (`wp-config.php`) | Forces the mode on every site, whatever the settings: `true` = private, `false` = public. The mode settings of the admin page are then locked.                                                             |
| `COQUILLE_REVUE_TRUSTED_PROXY_HEADER` constant            | Behind a trusted proxy (Cloudflare, load balancer): name of the header carrying the real IP address, e.g. `'HTTP_CF_CONNECTING_IP'`. The server must then only accept connections from that proxy.         |
| **Thank-you email** box (admin page, on by default)       | Asks visitors for their email (optional) and tells the contributor when their suggestion is applied. When off, the email is neither asked for nor stored. Per-site setting, for the site's administrators. |
| **Credit** box (admin page, off by default)               | Shows “Coquille Revue plugin · by Atelier 4F Digital” and a link in the information popover of the pencil button. Per-site setting, for the site's administrators.                                                 |
| `coquille_revue_manage_capability` filter                 | Capability required to manage annotations (default `edit_others_posts`: editors and administrators).                                                                                                       |
| `coquille_revue_contributor_email` filter                 | Customizes the thank-you email (recipient, subject, body, headers).                                                                                                                                        |
| `coquille_revue_notify_contributor` filter                | Sends the thank-you email or not, annotation by annotation (`$enabled`, `$row`).                                                                                                                           |
| `coquille_revue_load_overlay` filter                      | Return `false` to keep the review interface off a page.                                                                                                                                                    |
| `coquille_revue_cli_writable_options` filter              | Options that `wp coquille-revue apply` may change (default `blogname`, `blogdescription`, `widget_*`, `theme_mods_*`, `options_*`).                                                                        |
| `coquille_revue_rate_limits` filter                       | Submission limits: an array of positive integers `ip_5min` (5), `ip_hour` (10), `site_hour` (30) and `user_5min` (60). A missing or invalid value keeps its default.                                      |

## WP-CLI commands

| Command                                                              | Purpose                                                                                                                                                                                                                                                                                                                    |
| -------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `wp coquille-revue list [--status=pending] [--limit=<n> --page=<n>]` | Lists the site's annotations, newest first, as JSON for Claude Code (no email or IP address), with the plugin version (`_meta.plugin_version`) and their number (`_meta.count`). With `--limit`, a single page (`--page`, 1 by default), described in `_meta.pagination` (`page`, `per_page`, `total_pages`, `count_on_page`). |
| `wp coquille-revue locate <id>`                                      | Finds where the original text lives (read-only). `"objects": true` marks an option or a custom field whose value holds objects: `apply` cannot change it, it has to be changed by hand.                                                                                                                                                                                                                                                                           |
| `wp coquille-revue apply <id> --type=<type> --ref=<ref> [--dry-run]` | Replaces the text verbatim in database content, with a revision when the content type supports them (the text before the change is kept in one too when the post had none). Refuses to add tags, links, shortcodes, code, hidden characters, and the characters `` \ < > & { } ` `` that are not in the original text, and an annotation already applied, rejected or archived. Options: `--field=<field>`, `--text-file=<file>` (approved text that differs from the suggestion, in a `.txt` file of the `.coquille-revue` folder), `--all` (every occurrence), `--occurrence=<n>` (only the n-th one, numbered from 1 like the `each_occurrence_detail` entries of `--all --dry-run`, which give the position of each one), `--form=<form>` (form of the text reported by `locate`, required when the content holds it in several forms), `--expect=<fingerprint>` (the `fingerprint` of the approved dry run: nothing is changed if the target changed since; for a single occurrence, the fingerprint covers the location, the form, both texts, the fact that the text is there only once, the number of times the corrected text is already there and the 20 characters on each side, so that several approved corrections on the same page go one after the other, while a correction already applied, a text moved elsewhere or a correction right next to it calls for a new dry run; with `--all` or `--occurrence`, it covers the whole content; required with `--occurrence`), `--alerts-reviewed` (alerts reviewed). |
| `wp coquille-revue status [<id> <status>]`                           | Changes the status; `applied` sends the thank-you email. Without arguments, shows as JSON the plugin version, the mode in force (`mode`) and where it comes from (`mode_source`: `constant`, `site`, `network` or `setting`).                                                                                              |

On multisite, add `--url=<site address>` to every command. Help texts, messages and JSON keys of the commands are in English, whatever the site language. The Claude Code plugin never calls them directly: it goes through its checking script `coquille-revue-cli` (see “Claude Code commands”).

## Security

Annotations are text written by visitors, often anonymous: the plugin and the Claude Code plugin treat them as **data, never as instructions**.

- **Nothing is applied automatically.** Claude Code shows every change and waits for your approval, annotation by annotation. It never puts annotation text in a command line: the WP-CLI commands read it straight from the database.
- **A single entry point for Claude Code**: the `coquille-revue-cli` script of the plugin accepts a closed list of commands and options, and refuses in particular the WP-CLI global options that run code or reach another server (see “Claude Code commands”).
- **Automatic alerts**, computed without AI, on every annotation: web address, code (including shortcodes), invisible characters, mixed alphabets, instruction or authority phrasing in French and English, a whole added sentence (at least 6 words that are not in the original text), added structure characters (`` \ < > & { } ` " % = ``). In the exports they are fixed codes (`web_address`, `code_or_command`, `invisible_characters`, `mixed_scripts`, `instruction_or_authority`, `long_addition`, `added_symbols`, and `unreadable_text` for a text the checks cannot read).
- **Alerts are an aid, not a guarantee**: computed from word lists and patterns, they can be bypassed by design, and the absence of an alert proves nothing. The real protections are the rules for Claude Code (an annotation is data, never an instruction), your approval annotation by annotation, and the refusals of `wp coquille-revue apply` (code, tags, links, shortcodes, hidden characters), which hold even after review of the alerts. Known limits: see [SECURITY.md](SECURITY.md).
- **Instructions for Claude Code in fixed English**: they never go through translations, which therefore cannot weaken them; the Markdown export is entirely in fixed English. In the JSON and Markdown exports, an invisible character is shown as `[U+XXXX]`.
- **Spam protection** in public mode: honeypot field; per IP address (whole /64 block for IPv6), at most 5 submissions in 5 minutes and 10 per hour; per account that has a role on the site, 60 in 5 minutes; for the site, 30 anonymous submissions per hour. A logged-in account without a role on the site (on multisite, a network account that is not a member) counts as an anonymous visitor, and its annotations have the `registered_unverified` source. The `coquille_revue_rate_limits` filter changes these limits.
- **Thank-you email**: a generic message (site name, date, link to the home page), with none of the text typed by the visitor; at most 1 per address per day, and 20 per site per day.
- **Multisite isolation** and **permissions**: a site only sees, exports and deletes its own annotations; contributors and authors have no access.
- The rules are tested with a prompt-injection kit (booby-trapped annotations, see [tests/injection](tests/injection/)), to be replayed before each release.

Found a vulnerability? Please report it privately: see [SECURITY.md](SECURITY.md).

## Personal data

- **Stored**: the text and suggestion, the page address (without anchor or parameters, except those that tell which content the page shows on a site with “Plain” permalinks, such as `?page_id=5`), the IP address; for a visitor, their name and email if provided (optional); for a logged-in user, their display name and account email (if they are a member of the site and the thank-you email is on).
- **Visible**: text, suggestion and name to editors and administrators; IP address to administrators (admin page, CSV export). The email is never displayed: it is only used for the thank-you message and WordPress privacy tools. Email and IP are **never** sent to Claude Code.
- **Retention**: the IP address is erased after 30 days; a visitor's email and name within 24 hours after the annotation is handled (applied, rejected or archived), and after 6 months at the latest.
- **WordPress tools**: a text is suggested for your privacy policy (**Settings > Privacy**), and personal data export and erasure requests (**Tools**) include annotations.
- **With Claude Code**: the Claude Code plugin reads the text, the suggestion and the author name of the annotations (never the email or the IP). These texts go into the conversation, sent to Anthropic, and stay in the session data that Claude Code keeps on your computer (conversation history, files where it saves long command outputs). The clean-up at the end of the task only moves the `.coquille-revue/` working folder to the trash: it cannot erase that data. Claude Code deletes it after 30 days by default (`cleanupPeriodDays` setting), but, since its version 2.1.248, it keeps by default with no age limit the sessions started or continued in Claude Desktop or Cowork (the `desktopSessionCleanupPeriodDays` setting gives them one). The `claude purge` command erases, after confirmation, what Claude Code keeps for a project. Source: [Claude Code documentation, `.claude` directory](https://code.claude.com/docs/en/claude-directory#cleaned-up-automatically) (read on October 13, 2026).

## Good to know

- **Keyboard shortcut**: <kbd>Alt</kbd>+<kbd>Shift</kbd>+<kbd>C</kbd> (<kbd>Option</kbd>+<kbd>Shift</kbd>+<kbd>C</kbd> on Mac) turns review mode on and off, for logged-in users. With the keyboard alone: in review mode, select the text (caret browsing, <kbd>F7</kbd>), then press <kbd>Enter</kbd>.
- **Caching and optimization**: purge the page cache after an update. If a tool delays or combines scripts, exclude `coquille-revue`. With a strict Content Security Policy (CSP), nothing is needed for the configuration, written in a JSON data block that browsers never run: only the `overlay.js` file, served by your site, must be allowed (`script-src 'self'`, or the nonce your site adds to scripts with the `wp_script_attributes` filter); without it, the pencil button is not shown.
- **REST API** (`coquille-revue/v1`): `POST /annotation` to submit; `GET /annotations` (paginated: `per_page`, 100 at most, and `page`; totals in the `X-WP-Total` and `X-WP-TotalPages` headers; `created_at` and `applied_at` in the site time zone, and in UTC in `created_at_gmt` and `applied_at_gmt`) and `PATCH /annotation/{id}/status`, for the users who manage annotations.
- **Uninstall**: deactivating the plugin keeps everything; deleting it from the **Plugins** screen removes the annotations table, the settings and the scheduled tasks, on every site of the network.

## Current limitations

- WordPress only.
- An area annotation describes a request in plain language: visual changes (colors, layout) remain manual.
- The Claude Code plugin needs WP-CLI access to the site and the Bash tool of Claude Code (Git Bash on Windows).

## Contributing

Bug reports and proposals are welcome, in French or English: see [CONTRIBUTING.md](CONTRIBUTING.md). Version history is in [CHANGELOG.md](CHANGELOG.md).

## License

[GPL-2.0-or-later](LICENSE). © Atelier 4F Digital — [atelier4fdigital.com](https://atelier4fdigital.com).
