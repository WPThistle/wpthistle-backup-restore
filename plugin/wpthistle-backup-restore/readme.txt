=== WPThistle Backup and Restore ===
Contributors: ItsMNLOP
Donate link: https://buymeacoffee.com/ItsMNLOP
Tags: backup, restore, nextcloud, webdav, disaster-recovery
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 2.11.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Backs up your WordPress files and database to a Nextcloud, ownCloud, or OpenCloud server you control over authenticated HTTPS WebDAV -- or straight to your browser, zero cloud dependency -- with read-back checksum verification before anything is called a success, and one-click restore.

== Description ==

Back up your WordPress files and database to a Nextcloud, ownCloud, or OpenCloud server you control -- or straight to your browser with "Download Now," zero cloud dependency -- on-demand or on a schedule, with retention pruning, incremental file backups, and one-click in-place restore from either your configured destination or an uploaded bundle. Supports domain migration (restore an old backup onto a new domain with every stored URL rewritten to match), failure/success notifications across email, Discord, Slack, Pushover, Pushbullet, ntfy, Gotify, Telegram, or a generic webhook, and WP-CLI support for running backups, checking status, and restoring. Every backup is independently verified: nothing is reported successful until each uploaded component has been read back from storage and its SHA-256 checksum confirmed against what was sent. Multisite is not supported.

== Requirements ==

* To use "Download Now": nothing beyond WordPress itself -- the backup goes straight to your browser.
* To back up to a Nextcloud, ownCloud, or OpenCloud destination: that server reachable over HTTPS with a valid certificate (or a private CA you supply the path to), plus a dedicated, non-admin account and an app password generated under Personal Settings > Security on that server. Do not use your main account password.

== Installation ==

1. Upload and activate the plugin.
2. Go to WPThistle > Backup and Restore.
3. To back up to a Nextcloud, ownCloud, or OpenCloud destination: enter its URL, the dedicated account's username, its app password, and a destination folder, then click Test Connection. Skip this step to use "Download Now" instead.
4. Click Back Up Now.

**Reinstalling or manually updating via Upload Plugin:** if the plugin is already installed and you're uploading a new copy by hand (rather than via Plugins > Updates), WordPress will offer a "Replace current with uploaded" option — use it. If you instead delete and re-upload without that option, or upload more than once without removing the previous attempt first, WordPress creates a second folder (e.g. `wpthistle-backup-restore-1`) instead of overwriting, which can leave a broken or duplicate install. If you ever see two WPThistle Backup and Restore entries in your Plugins list, delete the extra folder via FTP or your host's file manager before activating either one.

== Frequently Asked Questions ==

= Is my data safe with this, do I need to trust some third-party service? =

No third party is involved unless you already chose one yourself. Nextcloud, ownCloud, and OpenCloud are server software you (or your host) run. This plugin talks to storage you already control over your own HTTPS connection, the same trust relationship as using your own FTP or email account. Nothing is ever sent anywhere this plugin's author operates. If you'd rather not depend on any server at all, use "Download Now" instead and keep every backup entirely on your own computer.

= Is this free? Any catch? =

Free. No account, no license key, no feature paywall. The donate link in the plugin header is entirely optional.

= Where's my Nextcloud/ownCloud/OpenCloud password stored, can it leak? =

It's stored in your WordPress database, never echoed back to you after you save it, and deliberately excluded from a backup's own exported database content, so a backup of your site can never also contain the key to your own storage account. Always generate a dedicated app password/app token for this (see the next question) rather than using your real account password.

If you'd rather it never touch the database at all, define `WPTHISTLE_BACKUP_APP_PASSWORD` (a constant, not an option) in your site's wp-config.php instead. When that constant is defined, the Connection tab's password field locks and shows it's set via that constant; whatever you've saved in the database is ignored, and "Forget Connection" can't clear it either, since there's nothing there to clear. A similar `WPTHISTLE_BACKUP_CA_BUNDLE` constant exists for the optional private-CA path, same reasoning.

= What's an "app password" / "app token," and why can't I just use my normal password? =

It's a separate credential, scoped to this one connection, that you generate under your Nextcloud/ownCloud/OpenCloud account's own Security settings. This plugin doesn't create it for you. If it's ever exposed, you revoke just that one credential and your real account password is untouched. Using your real password instead means any leak, from any angle, hands over your entire account, not just backup access.

= Does this back up absolutely everything? =

Yes. Your full database (every table under your WordPress install's own prefix, not just core tables, so other plugins' data is included) plus everything under wp-content/ (themes, plugins, uploads, all of it), plus wp-config.php and .htaccess if present. WordPress's own core files (wp-admin/, wp-includes/, the loader scripts in your site's root) are deliberately left out. They're identical, regenerable files for whatever WordPress version you're running (recorded in the backup's own manifest), not anything unique to your site, so a restore re-downloads them for free instead of this plugin backing up the same unchanged files on every single run.

= Does wp-config.php get backed up with my secrets still in it? =

With two different rules depending on where it's going. Any app password/app token this plugin itself stored via the constant-override option is always stripped first, on every destination. Your database credentials (DB_NAME/DB_USER/DB_PASSWORD/DB_HOST) are additionally stripped for a "Download Now" bundle, since that file is leaving your server's custody entirely. They are NOT stripped for a Nextcloud/ownCloud/OpenCloud backup, which is documented, deliberate behavior: you already trust that storage with your entire site, and you'd need those credentials intact to actually use the backup from there. If that tradeoff doesn't sit right for your setup, use Download Now and keep the bundle somewhere you control directly.

= Is there a size limit? Will this work for a big site? =

No hard limit built into the plugin itself. Large files upload in resumable chunks (so a dropped connection mid-upload doesn't mean starting that file over on Nextcloud/ownCloud), and the whole backup processes in small time-boxed batches so it doesn't hit your host's PHP execution-time limit. A very large site still takes proportionally longer and uses proportionally more of your storage quota and server resources while it runs. There's just no artificial cap on top of that.

= What even is Nextcloud/ownCloud/OpenCloud, do I have to sign up for something? =

They're self-hosted file-server software. Think "a private Dropbox you or your host runs," not a company account you sign up for through this plugin. Many hosting panels offer a one-click Nextcloud install, and some hosts bundle one already. If you don't have one and don't want to set one up, you don't need one. Use "Download Now" instead, which needs none of this.

= What's the difference between a Nextcloud destination and "Download Now"? Which should I use? =

Download Now sends a zip straight to your browser. Zero setup, zero ongoing dependency, but it's on you to actually move that file somewhere safe afterward, since nothing else keeps a copy once it's on your computer. A Nextcloud/ownCloud/OpenCloud destination needs that one-time setup but then runs unattended on a schedule with no further action from you, and, importantly, keeps backups on a different server than the one being backed up, which matters if that server ever fails outright. Most people want a cloud destination for ongoing scheduled backups, and Download Now for an occasional one-off "before I do something risky" backup.

= How do I actually restore a backup if something goes wrong? =

The Restore section of the settings page: pick a backup (from your configured cloud destination, or upload a bundle you downloaded earlier), type RESTORE to confirm, then click Restore Now. It replaces your live files and database with the backup's contents in place. There's no separate staging site involved.

= Does restoring a backup log me out or break two-factor authentication? =

No. Real restores, including full production drills, have kept two-factor auth state intact. Your login session itself may still get invalidated as a side effect of the database swap (sessions live in the database), so you might need to log back in once, but your 2FA setup survives the restore.

= Can I undo a restore if I picked the wrong backup? =

There's no one-click undo, but nothing a restore replaces is ever deleted outright: the database tables it swaps out are renamed aside (not dropped), and the files it replaces move into a timestamped rollback folder, specifically so you, or whoever manages your server, can manually recover the previous state via phpMyAdmin/FTP/your host's file manager if a restore turns out to be the wrong call. Read the warning on the Restore screen before using it on a site that matters, regardless.

= Can I restore a backup onto a different domain, e.g. to migrate my site? =

Yes -- there's a Migrate section under the Advanced tab that walks through it. Take a backup on the old site, then on the new domain check "this backup is from a different site" when restoring, and every URL stored anywhere in the backup (post content, widget settings, serialized data, everywhere WordPress stores a URL) is rewritten to the new site's own address before anything goes live, so logging into the migrated site actually works afterward.

This is a one-time domain move, not a staging &lt;-&gt; production sync tool. It does not support the source and target having different credentials, and it does not merge or preserve the target site's own settings -- it's the same full restore described above, just with URL rewriting confirmed. If the new domain lands in a subdirectory (e.g. `example.com` to `example.com/blog`) that's supported too; moving between two paths on the *same* host (no domain change at all) is refused outright rather than risk a partial migration, since that specific shape isn't safe to retry if a restore is interrupted partway through.

= How do I know a backup actually succeeded? =

The settings page shows a plain-English status (succeeded / running / stalled / failed) for the most recent backup. No server access or technical tools needed. A backup is never marked succeeded until every uploaded piece has been read back from storage and its checksum independently verified against what was actually sent, so "succeeded" means confirmed, not just "the upload calls didn't error."

= What happens if my internet connection drops in the middle of a backup? =

For a Nextcloud or ownCloud destination, an interrupted large file resumes from where it left off rather than re-uploading the whole thing from scratch. OpenCloud doesn't support that resume dialect yet, so an interrupted file there restarts from the beginning on retry. Either way the backup eventually completes and gets independently verified; OpenCloud on a flaky connection just costs more re-transferred data getting there.

= Does running a backup slow down my site? =

To some degree, yes. Archiving files and uploading to your storage destination uses your own server's CPU, disk, and bandwidth while it runs, same as any backup tool would. It's processed in small time-boxed batches specifically so it doesn't hit your host's execution-time limit and die mid-job, but that's a reliability measure, not a promise of zero impact. There's no time-of-day setting to dodge your busiest hours with directly; a scheduled backup starts on whichever request happens to reach your site first on a selected day, at whatever time that turns out to be.

If your site is quiet overnight, you can still get close to a chosen time with the optional overnight ping on the settings page's Advanced tab ("Guaranteed scheduling"): point a free service like cron-job.org at your site's wp-cron.php URL, set it to run once around, say, 2:00AM, and on a backup day that becomes the latest the backup will start, since any earlier visitor would trigger it sooner. It's a nudge toward a quiet hour, not an exact scheduled time.

= What if I forget to check on it, will I know if backups silently stop working? =

Yes, if you turn it on. The Notifications tab has a "Notify on failure" toggle plus a choice of where to send it: email, Discord, Slack, Pushover, Pushbullet, ntfy, Gotify, Telegram, or a generic webhook for your own automation. Nothing is enabled by default, including email; pick whichever you actually check. Whatever you turn on is told the site name, the backup ID, when it finished, (on failure) the error text, and a link back to your settings page; the custom webhook additionally gets this plugin's version number. Nothing else about this site. A success notification is a separate opt-in on the same tab, off by default, since most people don't want an "it worked" message every time.

One honest limit: a notification only fires once a backup has actually started and reaches a real end state, success or failure. A scheduled backup that never starts at all (a genuinely quiet site with zero traffic on its selected day, credentials cleared, or another backup already in progress at that moment) sends nothing, since there's nothing that failed, just nothing that ran yet. As of 2.1.0, a backup that does start is very unlikely to quietly die partway through (it advances itself to completion rather than depending on visitor traffic), so this mostly matters for a site that goes a long stretch with no traffic at all on its scheduled day. Worth an occasional glance at the status page either way, rather than assuming silence always means success.

= If I uninstall the plugin, do my existing backups get deleted too? =

No. Uninstalling removes this plugin's own settings and local job history from your WordPress site, but anything already uploaded to your Nextcloud/ownCloud/OpenCloud destination stays exactly where it is. This plugin only ever adds to that storage, never deletes from it on uninstall. Remove those backups from your cloud account directly if you want them gone too.

= Will updating the plugin wipe my settings or schedule? =

No. Your settings, schedule, and backup/job history live in your WordPress database, entirely separate from the plugin's code files. Updating, deactivating, and reactivating the plugin never touches that stored data.

= What's the actual difference between "Scheduled" and "Tiered"? =

Scheduled only ever attempts a backup on the day(s) you pick. On every
other day, nothing runs at all. Tiered has no day picker because it
attempts a backup every single day, with no exceptions; the daily/
weekly/monthly keep-counts only control how many of those get kept
afterward, not whether that day's backup happens in the first place.

This matters most if you set Tiered's "keep daily" count to 0: backups
still run every day (full bandwidth/server load/Nextcloud API cost each
time), and pruning simply deletes most of them again right away, keeping
only whichever one represents the current week/month. If you only want
a backup on specific day(s), and never want the server to do backup work
on the others, use Scheduled instead. Tiered will always cost more than
that, even configured down to the same number of backups kept.

= I set all three Tiered counts (daily/weekly/monthly) to 0, does that delete everything? =

Setting just ONE tier to 0 (covered above) is not the same as setting
ALL THREE to 0. Here's the simple version of how it works.

Every day a new backup finishes, the plugin asks itself a fresh
question: "Of every backup I have right now, which one is the newest
for today, the newest for this week, and the newest for this month?"
Whichever backups answer "yes" to one of those get kept. Everything
else gets deleted right then, every single time. There's no holding
pen where a backup waits around and later gets promoted into the
weekly or monthly group. It's just asked fresh, from scratch, every
time a backup finishes.

A "week" here is defined as Monday through Sunday.

Picture one backup a day, for a week, with daily turned off (0) and
weekly set to keep 4 weeks:

  Mon    Tue    Wed    Thu    Fri    Sat    Sun
  B1     B2     B3     B4     B5     B6     B7
  gone   gone   gone   gone   gone   gone   KEPT (for now)

Each new day's backup knocks the day before it out of the "newest this
week" spot, so the older one gets deleted. Only the very last backup
made before the week ends (Sunday) survives, because once that week is
over, nothing can ever beat it for "newest in that week" again.

Setting ALL THREE tiers to 0 is a completely different switch. The
plugin checks for that exact combination first, before any of the
above even starts, and simply refuses to delete anything at all, no
matter how many backups pile up. That's the only way to turn pruning
off entirely.

0 in just one box means "skip that question, let the other boxes
decide." 0 in all three boxes means "don't delete anything, period."

= What happens if I click "Back Up Now" after today's scheduled or tiered backup already ran? =

It starts a second, independent backup right alongside it. Clicking
Back Up Now never checks whether today's slot was already claimed, and
isn't blocked by it either way. The only thing Back Up Now refuses is a
backup that's currently running (any backup, scheduled/tiered/manual).
That returns "A backup is already running." instead of starting a new
one.

What happens to that extra backup afterward depends on your plan. Under
Tiered, nothing changes long-term: the daily tier only ever keeps the
most recent backup per calendar day, so the manual one simply becomes
that day's kept copy once pruning runs again. Under Scheduled's flat
keep-last-N count, there's no such dedupe. Both backups count as
separate entries toward N, so you'll reach your kept-count limit one
backup sooner than expected.

== Changelog ==

= 2.11.1 =
Fixed: backups and connection tests failed with "MKCOL failed with HTTP 409" on Nextcloud accounts whose sign-in name differs from the account's actual WebDAV user ID -- for example, you sign in with an email-style name, but the user ID the server uses for storage paths is shorter. The plugin was building its storage paths out of the sign-in name from its settings; it now asks the server for the account's real user ID once it has signed in and builds the paths from that instead, falling back to the sign-in name if the server does not answer. Accounts where the two names are the same are completely unaffected, and your saved settings do not need to change.

= 2.11.0 =
Email notifications no longer have to go only to the site admin. The Email channel gains a "Send to Site Admin" checkbox (checked by default, and the admin address is read when each email is sent, so it follows any change to the site admin email automatically) plus an "Additional recipients" field for a comma- or semicolon-separated list of extra addresses. Saving with email enabled but no recipient at all is now rejected with an explanation instead of silently sending nowhere. Existing installs behave exactly as before until the new settings are changed.

= 2.10.2 =
The rest of the user-facing times follow 2.10.1's lead: the admin page's backup status lines ("Last backup: succeeded at …", the stalled-job message, the last-verified line) and the WP-CLI progress clock now show the site's local time with its abbreviation instead of UTC. All displays share one conversion helper. Storage, manifests, logs, and backup IDs are unchanged.

= 2.10.1 =
Notification times now show in the site's own timezone, with its abbreviation (for example "2026-12-03 04:41:41 CST"), instead of UTC. Backup times are still stored in GMT internally; only the times printed in notification emails and messages changed. The generic webhook payload is unchanged.

= 2.10.0 =
Scheduled backups no longer depend on WP-Cron firing. Jobs now also advance on ordinary site traffic: when a request arrives while a backup or restore job is active, the plugin runs a bounded slice of the job in the background of that request, and the next ordinary request carries it forward. This is the fallback that keeps scheduled backups moving on hosts where WP-Cron spawn or loopback never fires -- proven on the test site, where the cron schedule had sat frozen for months and every scheduled backup stranded until the stale-lock reaper failed it. The cron and loopback paths are unchanged and still work where they fire. Nine new unit tests cover the eligibility rules.

= 2.9.1 =
Documentation and release-process fixes following an external code review. The "View details" popup on the Plugins screen (shown since 2.8.0) was describing the Phase 1 MVP -- manual backups only, no scheduling, no retention, no one-click restore -- long after all of that shipped. Rewritten to describe what 2.9.1 actually does, and to stop assuming every destination is Nextcloud (Download Now and ownCloud/OpenCloud needed no server setup at all). README.md on GitHub had the same two problems (a stale version number, and several Nextcloud-only descriptions of now-multi-backend features). Added an automated check that fails the build if the plugin's version ever disagrees across its own header, this file, README.md, and STATUS.md -- this has drifted stale twice now, this time not a manual fix alone. Also corrected the repo's own `LICENSE` file (named the pre-rename plugin, and was too short for GitHub to recognize as GPLv2 -- now the full canonical license text) and removed lingering "(MVP)" framing from `docs/operations.md`/`docs/architecture.md` where the underlying gaps it described are still real but the MVP framing was not. No backup/restore logic changed.

Reviewed by a security audit before release: not sent -- no plugin runtime code changed (documentation, readme/license text, and CI configuration only).

= 2.9.0 =
The WPThistle Dock page (the shared landing page across every WPThistle plugin) no longer shows promotional "upgrade to Pro" banners from unrelated third-party plugins. WordPress's notice hooks are global, so any installed plugin's upsell nag could render on this page alongside the WPThistle brand -- now filtered out, on this one page only. Real warnings and errors, including WordPress core's own update/PHP-end-of-life nags, are never affected: this only drops recognizably promotional notices, and keeps anything it isn't confident about rather than risk hiding something that matters. Every other admin page, including this plugin's own settings page, is completely unaffected.

Reviewed by a security audit before release: one real finding, fixed before shipping -- an edge case in malformed notice markup from another plugin could have caused this page to drop a real warning or error along with the intended banner. Closed by re-checking the whole page's structure before dropping anything, and re-verified live.

= 2.8.0 =
Scheduled-backup notifications (email, Discord, Slack, Pushover, Pushbullet, ntfy, Gotify, Telegram, generic webhook) now identify the site by its URL instead of its WordPress site Title. If you run two sites with the same Title and different domains, you can now tell which one a notification is about.

Fixed a real bug: the "View details" link on this plugin's row on the Plugins screen was disappearing whenever the site was already on the latest version -- which is most of the time. WordPress only shows that link when the plugin reports either an available update or confirmation it's current; this plugin was only ever reporting the former. Now reports both, so the link (and the FAQ/details popup it opens) stays available regardless of update status.

Reviewed by a security audit before release: no findings. The update-checker fix re-verifies and extends an existing protection (a WordPress.org-sourced entry for this plugin's still-unclaimed slug must never be trusted) to the second data path it now also writes to.

= 2.7.1 =
Moved the Migrate explainer out of its own dedicated nav tab and into a new section under the Advanced tab. The tab added no functionality of its own beyond checking the existing "this backup is from a different site" box and jumping back to Home -- it didn't warrant a dedicated top-level tab by itself. Same explanatory text, same non-goals notice, same button and behavior; purely a navigation change, no backend logic touched.

Simplified the migration checkbox on the Home tab itself: the long inline explanation (what checking it rewrites, the non-goals) is now just on the Advanced tab's Migrate section, with the Home tab pointing there instead of repeating it. The checkbox and its core behavior are unchanged.

Brought the Advanced tab's heading structure in line with the Notifications tab's pattern: one "Advanced" heading for the tab, with "Migrate to a new domain" and "Guaranteed scheduling" as subsections underneath it, instead of two equal-weight headings separated by a divider. Text and behavior unchanged.

= 2.7.0 =
Added a dedicated Migrate tab that walks through moving this site to a new domain, step by step, and makes clear what it is and isn't: a one-time domain move (not a staging &lt;-&gt; production sync tool), with the same credentials and settings carried over exactly, only the domain changing.

Fixed a real gap in the safety check behind that feature: migrating OUT of a subdirectory on the same host (e.g. `example.com/old-install` back to `example.com`) wasn't being refused the way migrating INTO one already was, even though it's exactly as unsafe to retry if a restore is ever interrupted partway through. A different-domain move that happens to land in a subdirectory (the actual supported migration case) was never affected and still works.

Reviewed by a security audit before release: the fix above, re-verified correct; one additional low-severity hardening found and fixed the same day (a narrower edge case in the same safety check, not reachable through any normal WordPress site). No findings on the new tab itself.

= 2.6.0 =
Pushover notifications now show the WPThistle icon too, the same as Discord, Slack, ntfy, Gotify, and Telegram already did -- it just needed a different delivery mechanism (Pushover has no URL-based image option) rather than being a platform limitation as the 2.5.0 note below said. If Pushover ever rejects the icon-enriched message, the notification automatically retries without the icon rather than being lost.

Housekeeping: fixed a local test-harness quirk that was occasionally causing a few E2E test scripts to fail or abort partway through on this project's own development machine. No effect on the plugin itself.

Reviewed by a security audit before release: no findings beyond one low-severity gap (no fallback if Pushover rejected the icon-enriched request), fixed and verified same-day.

= 2.5.0 =
Notifications now say who they're from. Email alerts get a real subject line (plugin and site name) and a proper HTML body with the WPThistle mark and a clear summary (plugin, site, result, backup ID, time, and the error if there was one). Discord, Slack, ntfy, Gotify, and Telegram messages now show the WPThistle icon alongside the alert; Pushover gets a link back to your settings page instead (no inline icon there -- a platform limitation, not an oversight).

Fixed: the "Clear saved value" checkbox and "already saved" hint on the Notifications tab's credential fields now appear right after you save, instead of only after reloading the page.

Reviewed by a security audit before release; one finding addressed: the test-notification cooldown added in 2.4.1 wasn't actually airtight under truly simultaneous requests. Fixed with a real lock, now covered by its own regression test proving exactly one request wins.

= 2.4.1 =
Two small follow-ups to the Notifications tab added in 2.4.0: each saved credential (webhook URL, token, key) now has a "Clear saved value" checkbox next to it, so you can actually remove one without typing a replacement. "Send Test Notification" now has a short cooldown between clicks, to avoid accidentally hammering whichever services you've connected.

= 2.4.0 =
New Notifications tab (between Backup Schedule and Advanced): get alerted the moment a scheduled backup fails or succeeds, without having to go check. Email is listed first, followed by eight third-party services -- Discord, Slack, Pushover, Pushbullet, ntfy, Gotify, Telegram, and a generic JSON webhook for anything else. A "Send Test Notification" button fires a one-off test message to every channel you've turned on, so you can confirm it's wired up correctly before relying on it.

Every channel is off by default. Turn one on and failure alerts are on by default, success alerts are off by default -- flip either independently. Only scheduled (automatic) backups ever trigger an alert; a manual "Back Up Now" never does, since you're already watching it run.

Credentials for each service follow the same "leave blank to keep what's saved" rule as the existing Nextcloud app password field, and are never echoed back into the page. Reviewed by a security audit before release; findings addressed: outbound notification requests never follow redirects, and bot tokens embedded in a request URL are now redacted from logs in both their raw and URL-encoded form.

Cosmetic: the WPThistle family hub page now shows the wordmark in its header, and the Backup and Restore settings page shows its icon next to the page title. The plugin's icon on the Plugins page and the Updates page (previously a generic placeholder) now shows the real WPThistle mark.

= 2.3.2 =
Cosmetic/docs only, no behavior changes. The FAQ above now also shows up right in WordPress: click "View details" on this plugin's row on the Plugins screen, and there's a new FAQ tab alongside Description and Changelog, same content as here. Also refreshed the wordmark banner on the plugin's GitHub page to match the circular icon mark.

= 2.3.1 =
Cosmetic only, no behavior changes. WPThistle now has a real brand mark: a thistle icon in the admin menu (recolors to match whichever admin color scheme is active), the same icon on the family hub's status card, and a wordmark banner on the plugin's GitHub page. Also added a small "Buy me a coffee" mention to each settings tab (Home, Connection, Backup Schedule, Advanced), worded a little differently on each one, since the plugin stays fully free either way and this is meant to be visible, not pushy.

= 2.3.0 =
Settings page split into four tabs (Home, Connection, Backup Schedule, Advanced) instead of one long scrolling page; Home now defaults to Manual backup and Restore, since that's what most visits are for once a site is set up. Save Settings has a button on both the Connection and Backup Schedule tabs now, and switching tabs or leaving the page with unsaved changes prompts for confirmation first.

New "Forget Connection" action on the Connection tab: type FORGET to clear the stored server URL, username, app password/token, folder, and CA bundle path, without touching your schedule or retention settings. Useful if credentials need clearing for some reason without resetting everything else. A credential set via a wp-config.php constant keeps working regardless, since this only clears what the database remembers.

The WPThistle family hub card for this plugin now shows the installed version, colored green or red depending on whether an update is available, and the latest version number when one is.

Fix: the daily/monthly/tiered scheduling triggers now check that credentials are actually configured before claiming that day's or month's backup slot. Previously, a site with no connection configured yet (or one that just used Forget Connection) could burn that slot with no backup made and no way to retry until the next period.

Docs: the FAQ entry explaining Tiered retention's zero-value behavior got an ELI10 rewrite with a diagram, and now states plainly that a week here runs Monday through Sunday.

= 2.2.2 =
Docs only: added an FAQ section explaining the real difference between Scheduled and Tiered (Tiered backs up every day regardless of its keep-counts, including a "keep daily" of 0; Scheduled only ever runs on the day(s) picked). Lives on the plugin's "View details" page, not the Settings screen, so it's there for whoever wants it without adding more text to the settings UI itself.

= 2.2.1 =
UI fix: the Backup Plan and Cadence dropdowns' option text was long enough to get clipped in the dropdown box itself. Options are now short ("Scheduled"/"Tiered", "Daily"/"Monthly"); the fuller explanation moved to description text below the dropdown that switches to match whichever option is currently selected.

= 2.2.0 =
Backup plan is now one dropdown instead of two settings that could silently contradict each other (picking specific days of the week while tiered retention was also on, which made the "daily" tier not actually daily). Choose Scheduled: pick a cadence (daily day-of-week, or now also monthly day-of-month, including a "Last Day of the Month" option for shorter months) plus a simple keep-last-N count. Or choose Tiered: backs up every day, no day picker, GFS-style daily/weekly/monthly keep-counts. Existing installs carry their current setup over automatically (day-of-week + keep-last-N users land on Scheduled/Daily with their days intact; anyone who had the old standalone tiered-retention checkbox on lands on Tiered). Nothing changes behavior on upgrade without being resaved.

= 2.1.0 =
Scheduling and retention overhaul. Replaces the old exact-time (HH:MM) single-event schedule with a day-based trigger: the first site visit (of any kind) on a selected day starts that day's backup, whichever day it is, no missed-instant window to depend on. Fixes the real cause of a backup silently stalling overnight with no one around to finish it: a job now advances itself step-by-step via a self-triggered background request (the same mechanism WordPress core uses to wake up its own cron) instead of waiting on a visitor's browser to keep polling it forward. Adds a plain-English backup status readout right on the settings page (succeeded / running / stalled / failed) — no CLI or database access ever required to check on a backup. Adds optional tiered (daily/weekly/monthly) retention using the same bucket-and-prune approach as restic/Borg, off by default. Security audit of the new self-advance endpoint in progress; see STATUS.md once complete.

= 2.0.0 =
Renamed from "WPGuard Nextcloud Backup" to "WPThistle Backup and Restore" — the plugin outgrew its old name once it covered ownCloud, OpenCloud, and zero-cloud local downloads, and "WPGuard" turned out to already be in active use elsewhere in the WordPress security space. This is a breaking change from WordPress's point of view: a new plugin slug, so it shows up as a separate install. Your settings, backup history, and site identity carry over automatically the first time this version activates — deactivate the old plugin first (do not delete it yet), activate this one, confirm everything looks right, then delete the old plugin's files. See docs/releasing.md and STATUS.md for the full migration detail and what was checked before shipping this.

Also fixes a credential-handling gap found while rehearsing this migration, present since one-click restore shipped in 1.1.0 (not present in 1.0.0, which had no restore feature yet): a one-click restore's own job record legitimately holds your Nextcloud/ownCloud/OpenCloud app password/app token temporarily, and backups taken afterward did not exclude that record from the exported database — only the separate settings row was ever excluded. This does not apply if you used the wp-config.php constant-override credential storage with no password ever saved to the database. It also means any backup you downloaded to your own computer during that window, not just ones left on your Nextcloud/ownCloud/OpenCloud server, may contain it. This release excludes it going forward and clears it from any job record already in your database. If you have ever used one-click restore on this site between 1.1.0 and 1.4.0, revoke and replace that app password/token as a precaution — the WordPress admin password and your database credentials are not affected.

Note for anyone still running 1.4.0 or earlier: this version cannot offer itself as an automatic update to those installs, since the plugin slug and update-feed repository both changed. Install this version manually (deactivate the old plugin, activate this one, confirm, then delete the old plugin's files) rather than waiting for an update notice that will not appear.

= 1.4.0 =
Phase 2 release (final item): resumable WebDAV chunking v2 for backup parts bigger than one chunk, on servers that support it (Nextcloud, ownCloud — confirmed live; OpenCloud keeps the existing single-PUT transport, confirmed live it doesn't support this dialect). If a connection drops mid-upload, the next attempt resumes from whatever the server already has instead of re-sending the whole part, with no change to how backups are configured or run. Security audit: one MEDIUM, two LOW, all fixed and re-verified before release — see this project's STATUS.md and docs/threat-model.md (T24) for the full history.

= 1.3.0 =
Phase 3 release: a shared top-level WPThistle admin menu (future WPThistle-family plugins land as submenus); "Download Now" — a second, independent backup destination that packages a backup into a flat zip and serves it to your browser, with zero Nextcloud dependency; multi-backend support (ownCloud, OpenCloud, anything speaking the same WebDAV dialect, alongside Nextcloud); and WP-CLI parity for both of the above (`run --destination=download`, `restore_local`). Every feature went through an independent security audit, fixes applied, and re-verification before shipping — see this project's STATUS.md and docs/threat-model.md (T21–T23) for the full history.

= 1.2.0 =
Phase 2.5 release: checking "this backup is from a different site" on restore now means migration, not just "proceed anyway" — every URL in the backup (including inside PHP-serialized data) is rewritten to match this site's own address before anything is restored live, so logging into the restored site actually works. Four rounds of independent security audit findings, all fixed and re-verified, including two distinct PHP serialization-amplification attack shapes found via live adversarial testing against real production backup data. See this project's STATUS.md and docs/threat-model.md for the full history.

= 1.1.0 =
Phase 2 release: automatic stale-lock recovery, scheduled (daily/weekly) backups, retention pruning, incremental file backups, a self-hosted update feed via GitHub Releases, and one-click in-place restore (from either the configured Nextcloud destination or an uploaded backup bundle). Every feature went through an independent security audit, fixes applied, and re-verification before shipping — see this project's STATUS.md and docs/threat-model.md for the full history. Verified against real production WordPress/Nextcloud data throughout, including full real restores with 2FA state intact.

= 1.0.0 =
Phase 1 MVP release. Two full independent security audits, both CLEAR TO SHIP. Verified against real production WordPress/Nextcloud data, including a full real restore with 2FA state intact. Fixes and additions since the initial 0.1.0 build: concurrent job-advance mutual exclusion; wp-config.php credential redaction before archiving; WebDAV redirect/streaming/CA-bundle hardening; ZIP packaging fixed to use spec-compliant path separators; batched file/table export to cut AJAX round trips; a manual Cancel/Reset action for a stuck job; a diagnostic per-backup job-log.json; archive-writer performance fixes (no longer reopens the ZIP per file; skips recompressing already-compressed file types).

= 0.1.0 =
Initial MVP: manual backup, versioned manifest, SHA-256 verified WebDAV transfer, no retention/scheduling.
