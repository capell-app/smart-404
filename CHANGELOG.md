# Changelog

All notable changes to `capell-app/smart-404` will be documented in this file.

## Unreleased

### Changed

- The "Enable Smart 404" setting is removed. Installing the package is the switch: while it is installed, missing pages show its suggestions. A site that had switched the setting off will now see suggestions on its 404 page; remove the package to go back to the plain 404 page. A settings migration deletes the stored value.
