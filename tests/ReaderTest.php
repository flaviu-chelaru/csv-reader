<?php

declare(strict_types=1);

namespace cfv1000\CsvReader\Tests;

use cfv1000\CsvReader\Reader;
use InvalidArgumentException;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ReaderTest extends TestCase
{
    private vfsStreamDirectory $root;

    /**
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    protected function setUp(): void
    {
        $this->root = vfsStream::setup('data', 0, [
            'csv' => [
                'file01.csv' => implode(PHP_EOL, [
                    'A1,B1,C1',
                    'A2,B2,C2',
                    'A3,B3,C3',
                    'A4,B4,C4',
                    'A5,B5,C5',
                ]),
                'file02.csv' => implode(PHP_EOL, [
                    'A1|B1|C1',
                    'A2|B2|C2',
                    'A3|B3|C3',
                    'A4|B4|C4',
                    'A5|B5|C5',
                ]),
                'trailing-newline.csv' => "A1,B1\nA2,B2\n",
                'blank-line.csv' => "A1,B1\n\nA3,B3\n",
                'empty.csv' => '',
            ],
        ]);
    }

    /**
     * Configurations on column separators
     *
     * @return array<string, array{file: string, columnSeparator: string}>
     */
    public static function columnLineSeparatorDataProvider(): array
    {
        return [
            'initial file' => [
                'file' => '/csv/file01.csv',
                'columnSeparator' => ',',
            ],
            'pipe column separator' => [
                'file' => '/csv/file02.csv',
                'columnSeparator' => '|',
            ]
        ];
    }

    #[DataProvider('columnLineSeparatorDataProvider')]
    public function testReader(string $file, string $columnSeparator): void
    {
        $reader = new Reader($this->root->url() . $file, $columnSeparator);
        $data = $reader->current();
        $this->assertSame(['A1', 'B1', 'C1'], $data);
        $this->assertSame(1, $reader->key());
    }

    #[DataProvider('columnLineSeparatorDataProvider')]
    public function testKey(string $file, string $columnSeparator): void
    {
        $reader = new Reader($this->root->url() . $file, $columnSeparator);
        $reader->next();
        $reader->next();

        $this->assertSame(3, $reader->key());
    }

    public function testCount(): void
    {
        $reader = new Reader($this->root->url() . '/csv/file01.csv');
        $this->assertSame(5, $reader->count());
    }

    #[DataProvider('columnLineSeparatorDataProvider')]
    public function testRewind(string $file, string $columnSeparator): void
    {
        $reader = new Reader($this->root->url() . $file, $columnSeparator);
        $this->assertSame(['A1', 'B1', 'C1'], $reader->current());
        $this->assertSame(['A2', 'B2', 'C2'], $reader->current());
        $reader->rewind();
        $this->assertSame(['A1', 'B1', 'C1'], $reader->current());
    }

    public function testTell(): void
    {
        $rowBytes = 8 + strlen(PHP_EOL);
        $reader = new Reader($this->root->url() . '/csv/file01.csv');
        $this->assertSame(0, $reader->tell());
        $reader->current();
        $this->assertSame($rowBytes, $reader->tell());
        $reader->current();
        $this->assertSame($rowBytes * 2, $reader->tell());
    }

    public function testSeekLines(): void
    {
        $rowBytes = 8 + strlen(PHP_EOL);
        $reader = new Reader($this->root->url() . '/csv/file01.csv');
        $reader->seek($rowBytes * 3);

        $data = $reader->current();
        $this->assertSame(['A4', 'B4', 'C4'], $data);
    }

    public function testTrailingNewlineDoesNotAddARow(): void
    {
        $reader = new Reader($this->root->url() . '/csv/trailing-newline.csv', ',', '', "\n");

        $this->assertSame([['A1', 'B1'], ['A2', 'B2']], iterator_to_array($reader));
        $this->assertSame(2, $reader->count());
    }

    public function testBlankLineIsReturnedAsAnEmptyRow(): void
    {
        $reader = new Reader($this->root->url() . '/csv/blank-line.csv', ',', '', "\n");

        $this->assertSame([['A1', 'B1'], [''], ['A3', 'B3']], iterator_to_array($reader));
        $this->assertSame(3, $reader->count());
    }

    public function testEmptyFile(): void
    {
        $reader = new Reader($this->root->url() . '/csv/empty.csv', ',', '', "\n");

        $this->assertSame([], iterator_to_array($reader));
        $this->assertSame(0, $reader->count());
    }

    public function testEmptyFileOnDisk(): void
    {
        // vfsStream reports end-of-file before the first read; a real file only after it.
        $file = (string) tempnam(sys_get_temp_dir(), 'csv-reader');

        try {
            $reader = new Reader($file, ',', '', "\n");
            $this->assertSame(0, $reader->count());
            $reader->rewind();
            $this->assertFalse($reader->valid());
        } finally {
            unlink($file);
        }
    }

    public function testResumeWithTellAndSeek(): void
    {
        $reader = new Reader($this->root->url() . '/csv/trailing-newline.csv', ',', '', "\n");
        $this->assertSame(['A1', 'B1'], $reader->current());
        $position = $reader->tell();

        $resumed = new Reader($this->root->url() . '/csv/trailing-newline.csv', ',', '', "\n");
        $resumed->seek($position);
        $this->assertSame(['A2', 'B2'], $resumed->current());
        $this->assertFalse($resumed->valid());
    }

    public function testEmptyColumnSeparatorIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Reader($this->root->url() . '/csv/file01.csv', '');
    }

    public function testEmptyLineSeparatorIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Reader($this->root->url() . '/csv/file01.csv', ',', '', '');
    }

    public function testMissingFileThrows(): void
    {
        $this->expectException(RuntimeException::class);
        new Reader($this->root->url() . '/csv/missing.csv');
    }
}
