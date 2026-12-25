<?php

declare(strict_types=1);

namespace cfv1000\CsvReader;

use Countable;
use InvalidArgumentException;
use Iterator;
use RuntimeException;

/**
 * @implements Iterator<int, string[]>
 */
abstract class AbstractReader implements Iterator, Countable
{
    private int $index = 0;

    private string $lookahead = '';

    /**
     * @param resource $stream         Readable CSV stream
     * @param string   $columnSeparator Column separator
     * @param string   $enclosure       Column enclosure character(s), trimmed from every value
     * @param string   $lineSeparator   Line separator
     *
     * @throws InvalidArgumentException When a separator is empty or the stream is invalid
     */
    public function __construct(
        private $stream,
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

        if (!is_resource($stream) || get_resource_type($stream) !== 'stream') {
            throw new InvalidArgumentException('The stream must be an open stream resource.');
        }
    }

    public function valid(): bool
    {
        if ($this->lookahead !== '') {
            return true;
        }

        $byte = fread($this->stream, 1);
        if ($byte === false || $byte === '') {
            return false;
        }

        $this->lookahead = $byte;

        return true;
    }

    public function next(): void
    {
        ++$this->index;
    }

    /**
     * @return string[]
     */
    public function current(): array
    {
        $buffer = '';
        do {
            $byte = $this->readByte();
            if ($byte === '') {
                break;
            }

            $buffer .= $byte;
        } while (!str_contains($buffer, $this->lineSeparator));

        $line = explode($this->columnSeparator, $buffer);

        return array_map(
            fn(string $item): string => trim($item, " \t\n\r\0\x0B\xEF\xBB\xBF" . $this->enclosure),
            $line
        );
    }

    public function key(): int
    {
        return $this->index;
    }

    public function rewind(): void
    {
        $this->assertSeekable();
        $this->lookahead = '';
        $this->index = 0;
        rewind($this->stream);
    }

    /**
     * Jump to $offset stream pointer
     */
    public function seek(int $offset): void
    {
        $this->assertSeekable();
        $this->lookahead = '';
        fseek($this->stream, $offset);
    }

    /**
     * Return current stream pointer
     */
    public function tell(): int
    {
        $position = ftell($this->stream);
        if ($position === false) {
            throw new RuntimeException('The stream position cannot be determined.');
        }

        return $position - strlen($this->lookahead);
    }

    /**
     * Will return number of lines in the stream, counted by "\n" (a trailing newline does not add a line)
     * Stream cursor will be set to the end of stream for it (rewind is required if you want to loop through it)
     */
    public function count(): int
    {
        $this->assertSeekable();
        $this->lookahead = '';
        rewind($this->stream);

        $lines = 0;
        $lastByte = '';
        while (!feof($this->stream)) {
            $chunk = fread($this->stream, 8192);
            if ($chunk === false || $chunk === '') {
                break;
            }

            $lines += substr_count($chunk, "\n");
            $lastByte = $chunk[-1];
        }

        if ($lastByte !== '' && $lastByte !== "\n") {
            ++$lines;
        }

        return $lines;
    }

    /**
     * @return resource
     */
    protected function getStream()
    {
        return $this->stream;
    }

    private function readByte(): string
    {
        if ($this->lookahead !== '') {
            $byte = $this->lookahead;
            $this->lookahead = '';

            return $byte;
        }

        $byte = fread($this->stream, 1);

        return $byte === false ? '' : $byte;
    }

    private function assertSeekable(): void
    {
        $metadata = stream_get_meta_data($this->stream);
        if (!$metadata['seekable']) {
            throw new RuntimeException('The stream is not seekable.');
        }
    }
}
