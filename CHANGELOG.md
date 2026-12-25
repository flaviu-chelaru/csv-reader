# Changelog

All notable changes to this project are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/). Releases before 2.1.0 are listed on the
[GitHub releases page](https://github.com/flaviu-chelaru/csv-reader/releases).

## [Unreleased]

### Added
- `FileReader` reads CSV from a file path.
- `StreamReader` reads CSV from an open stream resource. The caller keeps ownership of the stream.

### Changed
- Shared row reading lives in the readers themselves instead of `SplFileObject`.
- `key()` starts at 0 after construction. `foreach` keys were already 0-based.
- `Reader` remains as an alias of `FileReader`.

## [2.1.0]

### Changed
- PHP 8.3 or newer is required. Composer installs 2.0.5 on PHP 7.1–8.2.
- `Reader` uses strict types and readonly, typed constructor properties: the separator
  and enclosure arguments must be strings.
- An empty column or line separator throws `InvalidArgumentException` from the
  constructor, instead of a `ValueError` on the first read.

### Fixed
- A line separator at the end of the file no longer produces an extra `[""]` row, and
  `count()` no longer counts it as a line.
- An empty file has no rows, and `count()` returns 0 for it (was 1).
- A blank line is returned as a `[""]` row instead of being merged into the next row,
  so iteration matches `key()` and `count()`.

### Documentation
- README: limitations (quoted fields), API reference, errors, line endings, and a
  pause-and-resume example with `tell()` and `seek()`.
- Added `CONTRIBUTING.md` and this changelog.

### Development
- Tested on PHP 8.3, 8.4 and 8.5, with PHPUnit 12 and Rector 2.
- Added Rector, PHP_CodeSniffer, PHPMD, strict PSR-4, `composer audit` and
  conventional branch name checks to CI.
- Package downloads no longer include tests, CI and tooling configuration.

[Unreleased]: https://github.com/flaviu-chelaru/csv-reader/compare/2.1.0...HEAD
[2.1.0]: https://github.com/flaviu-chelaru/csv-reader/compare/2.0.5...2.1.0
