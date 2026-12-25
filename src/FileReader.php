<?php

declare(strict_types=1);

namespace cfv1000\CsvReader;

use InvalidArgumentException;
use RuntimeException;

class FileReader extends AbstractReader
{
    /**
     * @param string $file            Path to the CSV file
     * @param string $columnSeparator Column separator
     * @param string $enclosure       Column enclosure character(s), trimmed from every value
     * @param string $lineSeparator   Line separator
     *
     * @throws InvalidArgumentException When a separator is empty
     * @throws RuntimeException         When the file cannot be opened
     */
    public function __construct(
        string $file,
        string $columnSeparator = ',',
        string $enclosure = '',
        string $lineSeparator = PHP_EOL,
    ) {
        if ($columnSeparator === '') {
            throw new InvalidArgumentException('The column separator must not be empty.');
        }

        if ($lineSeparator === '') {
            throw new InvalidArgumentException('The line separator must not be empty.');
        }

        set_error_handler(static fn(): bool => true);
        try {
            $stream = fopen($file, 'rb');
        } finally {
            restore_error_handler();
        }

        if ($stream === false) {
            throw new RuntimeException('The file cannot be opened.');
        }

        parent::__construct($stream, $columnSeparator, $enclosure, $lineSeparator);
    }

    public function __destruct()
    {
        $stream = $this->getStream();
        if (is_resource($stream)) {
            fclose($stream);
        }
    }
}
