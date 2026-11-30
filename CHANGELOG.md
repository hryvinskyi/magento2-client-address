# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-11-30

### Added
- `Api\IpAnonymiserInterface` (`@api`): `anonymise()` keeps the network part of one client address, the first 24
  bits of an IPv4 address and the first 48 of an IPv6 address, read as bytes so every spelling gives one answer; an
  IPv4-mapped IPv6 address is its IPv4 address, and a text that is not exactly one address is `null`.
  `isAnonymised()` is true only for the anonymiser's own answer.
