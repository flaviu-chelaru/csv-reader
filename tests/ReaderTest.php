<?php

declare(strict_types=1);

namespace cfv1000\CsvReader\Tests;

use cfv1000\CsvReader\FileReader;
use cfv1000\CsvReader\Reader;
use PHPUnit\Framework\TestCase;

class ReaderTest extends TestCase
{
    public function testReaderRemainsAFileReaderAlias(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'csv-reader');
        file_put_contents($file, "A1,B1\nA2,B2\n");

        try {
            $reader = new Reader($file, ',', '', "\n");
            $this->assertInstanceOf(FileReader::class, $reader);
            $this->assertSame([['A1', 'B1'], ['A2', 'B2']], iterator_to_array($reader));
        } finally {
            unlink($file);
        }
    }
}
