<?php

declare(strict_types=1);

namespace cfv1000\CsvReader\Tests;

use cfv1000\CsvReader\StreamReader;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class StreamReaderTest extends TestCase
{
    /**
     * @return resource
     */
    private function streamFrom(string $contents)
    {
        $stream = fopen('php://memory', 'rb+');
        $this->assertNotFalse($stream);
        fwrite($stream, $contents);
        rewind($stream);

        return $stream;
    }

    public function testReadsRowsFromAMemoryStream(): void
    {
        $reader = new StreamReader($this->streamFrom("A1,B1\nA2,B2\n"), ',', '', "\n");

        $this->assertSame([['A1', 'B1'], ['A2', 'B2']], iterator_to_array($reader));
        $this->assertSame(2, $reader->count());
    }

    public function testCustomSeparatorAndEnclosure(): void
    {
        $reader = new StreamReader($this->streamFrom("\"a\";\"b\"\n\"c\";\"d\"\n"), ';', '"', "\n");

        $this->assertSame(['a', 'b'], $reader->current());
        $reader->next();
        $this->assertSame(['c', 'd'], $reader->current());
    }

    public function testTellAndSeekResumeOnTheSameStream(): void
    {
        $stream = $this->streamFrom("A1,B1\nA2,B2\nA3,B3\n");
        $reader = new StreamReader($stream, ',', '', "\n");
        $this->assertSame(['A1', 'B1'], $reader->current());
        $position = $reader->tell();

        $reader->seek($position);
        $this->assertSame(['A2', 'B2'], $reader->current());
        $this->assertSame(['A3', 'B3'], $reader->current());
        $this->assertFalse($reader->valid());
    }

    public function testDoesNotCloseTheCallerStream(): void
    {
        $stream = $this->streamFrom("A1,B1\n");
        $reader = new StreamReader($stream, ',', '', "\n");
        $this->assertSame(['A1', 'B1'], $reader->current());
        unset($reader);

        $this->assertTrue(is_resource($stream));
        fclose($stream);
    }

    public function testEmptyStreamHasNoRows(): void
    {
        $reader = new StreamReader($this->streamFrom(''), ',', '', "\n");

        $this->assertSame([], iterator_to_array($reader));
        $this->assertSame(0, $reader->count());
        $reader->rewind();
        $this->assertFalse($reader->valid());
    }

    public function testRejectsANonStreamValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        /** @phpstan-ignore-next-line */
        new StreamReader('not-a-stream');
    }

    public function testEmptyColumnSeparatorIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new StreamReader($this->streamFrom("A1,B1\n"), '');
    }

    public function testSeekOnANonSeekableStreamThrows(): void
    {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $this->assertNotFalse($pair);
        fwrite($pair[0], "A1,B1\n");

        $reader = new StreamReader($pair[1], ',', '', "\n");

        try {
            $this->expectException(RuntimeException::class);
            $reader->seek(0);
        } finally {
            fclose($pair[0]);
            fclose($pair[1]);
        }
    }
}
