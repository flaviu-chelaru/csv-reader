<?php

declare(strict_types=1);

namespace cfv1000\CsvReader;

use Countable;
use InvalidArgumentException;
use Iterator;
use SplFileInfo;
use SplFileObject;

/**
 * @implements Iterator<int, string[]>
 */
class Reader implements Iterator, Countable
{
    private readonly SplFileObject $file;

    /**
     * @param string $file            Path to the CSV file
     * @param string $columnSeparator Column separator
     * @param string $enclosure       Column enclosure character(s), trimmed from every value
     * @param string $lineSeparator   Line separator
     *
     * @throws InvalidArgumentException When a separator is empty
     * @throws \RuntimeException        When the file cannot be opened
     */
    public function __construct(
        string $file,
        private readonly string $columnSeparator = ',',
        private readonly string $enclosure = '',
        private readonly string $lineSeparator = PHP_EOL,
    ) {
        if ($columnSeparator === '') {
            throw new InvalidArgumentException('The column separator must not be empty.');
        }

        if ($lineSeparator === '') {
            throw new InvalidArgumentException('The line separator must not be empty.');
        }

        $fileInfo = new SplFileInfo($file);
        $this->file = $fileInfo->openFile('rb+');

        $this->next();
    }

    public function valid(): bool
    {
        if ($this->file->eof()) {
            return false;
        }

        // A line separator at the very end of the file does not start another row.
        $position = $this->file->ftell();
        $hasMoreData = $this->file->fread(1) !== '';
        $this->file->fseek((int) $position);

        return $hasMoreData;
    }

    public function next(): void
    {
        $this->file->next();
    }

    /**
     * @return string[]
     */
    public function current(): array
    {
        $buffer = '';
        do {
            $buffer .= $this->file->fread(1);
            $matchLineSeparator = str_contains($buffer, $this->lineSeparator);
        } while (!$this->file->eof() && !$matchLineSeparator);

        $line = explode($this->columnSeparator, $buffer);

        return array_map(
            fn(string $item): string => trim($item, " \t\n\r\0\x0B\xEF\xBB\xBF" . $this->enclosure),
            $line
        );
    }

    public function key(): int
    {
        return $this->file->key();
    }

    public function rewind(): void
    {
        $this->file->rewind();
    }

    /**
     * Jump to $offset file pointer
     */
    public function seek(int $offset): void
    {
        $this->file->fseek($offset);
    }

    /**
     * Return current file pointer
     */
    public function tell(): int
    {
        return (int) $this->file->ftell();
    }

    /**
     * Will return number of lines in the file, counted by "\n" (a trailing newline does not add a line)
     * File cursor will be set to the end of file for it (rewind is required if you want to loop through it)
     */
    public function count(): int
    {
        $this->file->fseek(0);

        $lines = 0;
        $lastByte = '';
        while (!$this->file->eof()) {
            $chunk = $this->file->fread(8192);
            if ($chunk === '' || $chunk === false) {
                break;
            }

            $lines += substr_count($chunk, "\n");
            $lastByte = $chunk[-1];
        }

        // The last line counts even when the file doesn't end with a newline.
        if ($lastByte !== '' && $lastByte !== "\n") {
            ++$lines;
        }

        return $lines;
    }
}
