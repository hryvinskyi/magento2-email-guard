# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-email-diagnostics` and `hryvinskyi/magento2-module-email-logger`. Neither is
  required.

## [1.0.0] - 2026-12-09

### Added
- Modes **Off**, **Redirect all mail** and **Only allowed recipients** for every mail the store hands to its mail
  transport, with an optional subject prefix and the original recipients of a redirected mail in `X-Original-To`.
- The guard fails closed: an unknown mode, a mode with no strategy, a redirect with no valid address, a mail it cannot
  read, or an error while applying its rules holds the mail instead of sending it.
- A held or redirected mail carries a delivery note of `hryvinskyi/magento2-email-transport`.
- A system message on every admin page while the guard is on, escaped for HTML. It counts the allowed entries that
  are neither a domain nor an address without printing them; such an entry allows no one and is logged with every
  mail.
- Settings in the default scope, lockable per environment with `bin/magento config:set --lock-env`.
