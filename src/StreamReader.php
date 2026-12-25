<?php

declare(strict_types=1);

namespace cfv1000\CsvReader;

use InvalidArgumentException;

class StreamReader extends AbstractReader
{
    /**
     * @param resource $stream         Readable CSV stream
     * @param string   $columnSeparator Column separator
     * @param string   $enclosure       Column enclosure character(s), trimmed from every value
     * @param string   $lineSeparator   Line separator
     *
     * @throws InvalidArgumentException When a separator is empty or the stream is invalid
     */
    public function __construct(
        $stream,
        string $columnSeparator = ',',
        string $enclosure = '',
        string $lineSeparator = PHP_EOL,
    ) {
        parent::__construct($stream, $columnSeparator, $enclosure, $lineSeparator);
    }
}
