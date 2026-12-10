# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-10

### Added
- `Api\ClientAddressInterface` (`@api`): `current()` is the address of the visitor of the current request: the value
  of the request header the store names, while it holds exactly one IPv4 or IPv6 address; otherwise the address
  Magento's `RemoteAddress` resolves; an empty string when neither is known.
- **Stores > Configuration > General > Web > Visitor Address > Visitor Address Header**
  (`web/client_address/trusted_header`, default scope, empty by default): the header the proxy in front of the store
  sets to the visitor's address.

### Changed
- The module requires the platform's Backend, Config and Store modules, for its setting.

## [1.0.0] - 2026-11-30

### Added
- `Api\IpAnonymiserInterface` (`@api`): `anonymise()` keeps the network part of one client address, the first 24
  bits of an IPv4 address and the first 48 of an IPv6 address, read as bytes so every spelling gives one answer; an
  IPv4-mapped IPv6 address is its IPv4 address, and a text that is not exactly one address is `null`.
  `isAnonymised()` is true only for the anonymiser's own answer.
