[![Tests](https://github.com/flaviu-chelaru/csv-reader/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/flaviu-chelaru/csv-reader/actions/workflows/tests.yml)
[![Quality](https://github.com/flaviu-chelaru/csv-reader/actions/workflows/quality.yml/badge.svg?branch=master)](https://github.com/flaviu-chelaru/csv-reader/actions/workflows/quality.yml)
[![Latest Stable Version](https://img.shields.io/packagist/v/cfv1000/csv-reader.svg?style=flat-square&label=stable)](https://packagist.org/packages/cfv1000/csv-reader)
[![PHP Version Require](https://img.shields.io/packagist/dependency-v/cfv1000/csv-reader/php?style=flat-square)](https://packagist.org/packages/cfv1000/csv-reader)
[![Total Downloads](https://img.shields.io/packagist/dt/cfv1000/csv-reader.svg?style=flat-square)](https://packagist.org/packages/cfv1000/csv-reader)
[![Monthly Downloads](https://img.shields.io/packagist/dm/cfv1000/csv-reader.svg?style=flat-square)](https://packagist.org/packages/cfv1000/csv-reader)
[![License](https://img.shields.io/packagist/l/cfv1000/csv-reader.svg?style=flat-square)](https://github.com/flaviu-chelaru/csv-reader/blob/master/LICENSE)
[![PHPUnit](https://img.shields.io/badge/PHPUnit-12-blue.svg?style=flat-square&logo=php)](https://phpunit.de/)
[![Rector](https://img.shields.io/badge/Rector-2-blueviolet.svg?style=flat-square)](https://getrector.com/)
[![PSR-4](https://img.shields.io/badge/PSR--4-autoload-brightgreen.svg?style=flat-square)](https://www.php-fig.org/psr/psr-4/)

# 🚀 Why Use This Class?
**Memory efficiency:** the readers implement `Iterator`, so they read one row at a time instead of loading the source into an array. You can process multi-gigabyte files or streams with a small, constant amount of memory.

**Custom separators:** you choose the column separator, the line separator and the enclosure characters to strip, so it can read files that don't use commas and newlines.

**Pause and resume:** `tell()` returns the byte position after the last row read, and `seek()` jumps back to it, so a long-running import can stop and pick up where it left off, even in another process.

**Countable and iterable:** use a reader directly in `foreach`, and get the number of lines with `count()`.

**Files and streams:** `FileReader` opens a path. `StreamReader` reads an already open stream resource, such as `php://memory` or a `fopen()` handle.

## ⚠️ Limitations
This is a simple, fast splitter, not a full CSV parser:

- **Quoted fields that contain the column separator or a line break are not supported.** The enclosure characters are only trimmed from the start and end of each value, so `"a","b,c"` is read as `["a", "b", "c"]`. If your files need this, use [`fgetcsv()`](https://www.php.net/fgetcsv) or `SplFileObject` with the `READ_CSV` flag instead.
- Spaces, tabs, line-break characters and a UTF-8 byte order mark are also trimmed from every value.
- `rewind()`, `seek()` and `count()` need a seekable stream. Sequential reading still works on a non-seekable stream.

# 📦 Requirements & Installation
- PHP 8.3 or newer from version 2.1.0. Projects on PHP 7.1–8.2 automatically get 2.0.5, the last release that supports them.

```bash
composer require cfv1000/csv-reader
```

# 📖 API
```php
new FileReader(
    string $file,
    string $columnSeparator = ',',
    string $enclosure = '',
    string $lineSeparator = PHP_EOL,
)

new StreamReader(
    resource $stream,
    string $columnSeparator = ',',
    string $enclosure = '',
    string $lineSeparator = PHP_EOL,
)
```

`Reader` remains as an alias of `FileReader`.

| Parameter | Default | Description |
|---|---|---|
| `$file` | | Path to the file. Used by `FileReader`. |
| `$stream` | | Open stream resource. Used by `StreamReader`. The caller keeps ownership of the stream. |
| `$columnSeparator` | `','` | Splits each row into values. Must not be empty. |
| `$enclosure` | `''` | Characters trimmed from the start and end of every value, for example `'"'`. |
| `$lineSeparator` | `PHP_EOL` | Ends each row. Must not be empty. See [Line endings](#line-endings). |

| Method | Returns |
|---|---|
| `current(): array` | Reads the next row and returns its values as strings. |
| `key(): int` | Index of the current row, starting at 0. |
| `next()`, `rewind()`, `valid()` | Standard `Iterator` methods; `rewind()` goes back to the first row. |
| `tell(): int` | Byte position after the last row read. |
| `seek(int $offset)` | Moves to a byte position previously returned by `tell()`. |
| `count(): int` | Number of lines in the source. Moves to the end; call `rewind()` before reading again. |

**Errors**
- An empty `$columnSeparator` or `$lineSeparator` throws `InvalidArgumentException`.
- A file that can't be opened throws `RuntimeException`.
- A value that is not an open stream resource throws `InvalidArgumentException`.
- `rewind()`, `seek()` or `count()` on a non-seekable stream throws `RuntimeException`.

# ✍️ Usage Examples
## Basic usage
To read a comma-separated file, provide the file path:

```php
<?php

require 'vendor/autoload.php';

use cfv1000\CsvReader\FileReader;

$csv = new FileReader('path/to/your/file.csv');

foreach ($csv as $line) {
    print_r($line);
}
```

A line separator at the end of the file doesn't produce an extra row. A blank line in the middle of the file is returned as `['']`.

## Reading from a stream
Pass an open stream resource to `StreamReader`:

```php
<?php

require 'vendor/autoload.php';

use cfv1000\CsvReader\StreamReader;

$stream = fopen('php://memory', 'rb+');
fwrite($stream, "name,city\nAda,London\n");
rewind($stream);

$csv = new StreamReader($stream);

foreach ($csv as $line) {
    print_r($line);
}

fclose($stream);
```

## Custom separators and enclosures
For a semicolon-separated file with quoted values:

```php
<?php

require 'vendor/autoload.php';

use cfv1000\CsvReader\FileReader;

$csv = new FileReader('path/to/your/semicolon_file.csv', ';', '"');

foreach ($csv as $line) {
    print_r($line); // "a";"b" is read as ['a', 'b']
}
```

## Line endings
The default line separator is `PHP_EOL`: `"\n"` on Linux and macOS, `"\r\n"` on Windows. If a file was created on another system, pass its line separator explicitly:

```php
$unixFile = new FileReader('export.csv', ',', '', "\n");
$windowsFile = new FileReader('export.csv', ',', '', "\r\n");
```

## Pausing and resuming
Save the position returned by `tell()`, then pass it to `seek()` later, even from a new process, to continue with the next row:

```php
<?php

require 'vendor/autoload.php';

use cfv1000\CsvReader\FileReader;

$csv = new FileReader('path/to/your/file.csv');

foreach ($csv as $line) {
    importRow($line);

    if (timeIsUp()) {
        file_put_contents('import.position', (string) $csv->tell());
        break;
    }
}

// Later, in another request or process:
$csv = new FileReader('path/to/your/file.csv');
$csv->seek((int) file_get_contents('import.position'));

while ($csv->valid()) {
    importRow($csv->current());
    $csv->next();
}
```

Use a `while` loop after `seek()`: `foreach` calls `rewind()` first, which would go back to the start of the file.

## Counting lines
Use `count()` to get the number of lines:

```php
<?php

require 'vendor/autoload.php';

use cfv1000\CsvReader\FileReader;

$csv = new FileReader('path/to/your/file.csv');

echo 'Total lines: ' . count($csv) . PHP_EOL;

// count() moves to the end of the file: rewind before reading.
$csv->rewind();

foreach ($csv as $line) {
    print_r($line);
}
```

`count()` counts newline (`"\n"`) separated lines, whatever `$lineSeparator` is set to. A newline at the end of the file doesn't add a line, and an empty file has 0 lines.

# 🤝 Contributing
See [CONTRIBUTING.md](CONTRIBUTING.md) for the commit and branch naming conventions and how to run the checks locally. Changes are listed in [CHANGELOG.md](CHANGELOG.md).

# 📄 License
MIT. See [LICENSE](LICENSE).
