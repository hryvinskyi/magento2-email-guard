# Email Guard for Magento 2

Keeps the mail of a test or staging store away from real people. Every mail the store hands to its mail transport —
order and account mail, admin mail, mail sent from cron and from the command line — goes through the guard first.

## Requirements
- Magento Open Source or Adobe Commerce 2.4.6 or later (`magento/framework` 103.0.6), on either of the mail libraries
  those releases build their mail with.
- PHP 8.1 or later.
- `hryvinskyi/magento2-email-transport` `^1.1`, which rewrites the recipients and the subject of each mail for the
  guard and carries the notes the guard leaves on each mail it changes or holds.
- `hryvinskyi/magento2-base` `^2.3 || ^3.0`, which adds the **Hryvinskyi Extensions** tab the settings are on.

## Installation
Run from the Magento root.

```
composer require hryvinskyi/magento2-email-guard:"^1.1"
bin/magento module:enable Hryvinskyi_Base Hryvinskyi_EmailTransport Hryvinskyi_EmailGuard
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

`module:enable` names the modules this one requires as well: Magento refuses to enable a module while one it requires
is disabled.

## Settings
**Stores > Configuration > Hryvinskyi Extensions > Email Guard > General**, in the default scope only: one value decides
for the whole installation. The settings need the **Stores > Settings > Configuration > Email Guard Settings**
permission (`Hryvinskyi_EmailGuard::config`).

| Setting | Path | What it does |
|---|---|---|
| Mode | `email_guard/general/mode` | `off`, `redirect` or `allowlist` (below). `off` is the default. |
| Send All Mail To | `email_guard/general/redirect_to` | The redirect addresses, separated by commas. |
| Allowed Domains and Addresses | `email_guard/general/allowed` | One domain or address per line. |
| Subject Prefix | `email_guard/general/subject_prefix` | Put before the subject of every guarded mail, for example `[STAGING]`. |

### The modes
- **Off** (`off`) — mail goes out as it is addressed.
- **Redirect all mail** (`redirect`) — every mail goes to the redirect addresses only. Its To, Cc and Bcc recipients are
  replaced, and the original recipients are kept in the `X-Original-To` header of the mail that arrives. Use mailboxes
  your team controls: that header holds customers' addresses. An entry that is not a valid address is skipped and
  logged; with no valid address left, no mail is sent.
- **Only allowed recipients** (`allowlist`) — the recipients outside the allowed list are removed from To, Cc and Bcc.
  An address is allowed when it is listed, or when its domain (the part after the last `@`) is listed. Case does not
  matter. A domain allows that exact domain only: `example.com` does not allow `mail.example.com`, and there are no
  wildcards. A mail with no allowed recipient is not sent. A line that is neither a valid address nor a domain allows
  no one: it is logged with every mail, and the system message says how many such lines there are.

With a subject prefix set, the subject of every mail the guard lets through starts with it, once. While the mode is
anything but Off, every admin page shows a system message (`hryvinskyi_email_guard_on`) with the mode and where mail
goes.

### The guard fails closed
Only the mode `off` lets a mail through untouched. When the guard cannot apply its rules, it does not send the mail:

- the stored mode is not one of the three values (a typo locked from the command line);
- the mode has no strategy;
- the mail is one no rewriter of the email transport module can rewrite;
- reading the settings or rewriting the mail fails.

The error goes to `var/log/system.log`, or with its trace to `var/log/exception.log` when reading the settings or
rewriting the mail failed. Nothing is thrown to the code that sent the mail, so an order
placement or a password reset goes on. An error of the mail transport itself, once the guard let the mail through,
reaches that code as it would without the guard.

## Lock it per environment
Run these from the Magento root of the environment to guard. The guard is a setting, stored in the database. A database copied from production to staging arrives with the guard
off, unless the environment locks the settings in `app/etc/env.php`:

```
bin/magento config:set email_guard/general/mode redirect --lock-env
bin/magento config:set email_guard/general/redirect_to qa@example.com --lock-env
bin/magento config:set email_guard/general/subject_prefix "[STAGING]" --lock-env
```

Or, for an allowlist:

```
bin/magento config:set email_guard/general/mode allowlist --lock-env
bin/magento config:set email_guard/general/allowed example.com --lock-env
```

A locked setting cannot be changed in the admin. To take a lock off, delete the key from `app/etc/env.php` and run
`bin/magento app:config:import`.

## What other modules see
The guard leaves a note on each mail it changes or holds, through `hryvinskyi/magento2-email-transport`'s delivery
notes: a **held** note with the reason when it does not send a mail, and a **redirected** note with the addresses the
mail went to when it changed the recipients. A module that reports on mail reads the notes; the guard depends on none of
them.

The guard is a plugin on `Magento\Framework\Mail\TransportInterface::sendMessage()` with sort order `-1000`. A plugin
sorted at a lower order runs outside it and sees the mail as its sender built it; the transport and the plugins sorted
higher see the mail as the guard left it.

## What it does not cover
- A plugin of another module on the mail transport, sorted below `-1000`, that sends the mail itself instead of
  passing it on.
- A mail transport created without Magento's object manager, which carries no plugins.
- Mail sent by other means than Magento's mail transport.

## License
MIT
