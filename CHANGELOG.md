# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Add SEPA credit transfer (pain.001.001.09 and pain.001.001.03) generation with `TransferFile`, `Payment`, `Account`, `Iban`, `SepaText` and collected validation errors.
- Initial project structure from the factory utility template.

### Fixed

- Refuse a message identifier or `EndToEndId` that starts or ends with `/` or contains `//`, as the EPC guidelines require.
