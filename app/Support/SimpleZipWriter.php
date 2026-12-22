<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Penulis ZIP32 sederhana tanpa ekstensi zip.
 *
 * ZipArchive::close() pada Windows melambat kuadratik untuk puluhan ribu
 * entri (vendor ±16.000 berkas), sehingga paket pembaruan ditulis manual:
 * setiap berkas dialirkan satu per satu (deflate via gzdeflate) dengan
 * central directory di akhir. Hasilnya kompatibel dengan ZipArchive.
 */
final class SimpleZipWriter
{
    private const MAX_ENTRIES = 65535;

    private const MAX_OFFSET = 0xFFFFFFFF;

    /** @var resource */
    private $handle;

    /** @var array<int, array{name: string, method: int, crc: int, compressed: int, uncompressed: int, offset: int}> */
    private array $central = [];

    private int $offset = 0;

    private int $dosTime;

    private int $dosDate;

    public function __construct(private string $path)
    {
        $handle = @fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka berkas ZIP untuk ditulis: '.$path);
        }
        $this->handle = $handle;

        $now = getdate();
        $this->dosTime = (($now['hours'] << 11) | ($now['minutes'] << 5) | ($now['seconds'] >> 1)) & 0xFFFF;
        $this->dosDate = ((max(1980, $now['year']) - 1980) << 9) | ($now['mon'] << 5) | $now['mday'];
    }

    public function addFile(string $absolutePath, string $entryName): void
    {
        $data = @file_get_contents($absolutePath);
        if ($data === false) {
            throw new RuntimeException('Gagal membaca berkas: '.$absolutePath);
        }

        $this->addString($entryName, $data);
    }

    public function addString(string $entryName, string $data): void
    {
        if ($this->count() >= self::MAX_ENTRIES) {
            throw new RuntimeException('Jumlah berkas melebihi batas ZIP32 (65535).');
        }
        if ($this->offset > self::MAX_OFFSET) {
            throw new RuntimeException('Ukuran paket melebihi batas ZIP32 (4 GB).');
        }

        $name = str_replace('\\', '/', $entryName);
        $nameLength = strlen($name);
        if ($nameLength === 0 || $nameLength > 0xFFFF) {
            throw new RuntimeException('Nama entri ZIP tidak valid: '.$entryName);
        }

        $uncompressed = strlen($data);
        $compressed = gzdeflate($data, 6);
        if ($compressed === false) {
            throw new RuntimeException('Gagal mengompresi berkas: '.$entryName);
        }

        if (strlen($compressed) >= $uncompressed) {
            $method = 0;
            $payload = $data;
        } else {
            $method = 8;
            $payload = $compressed;
        }

        $crc = crc32($data);
        $compressedSize = strlen($payload);
        $flags = 0x0800; // UTF-8 filename

        $localHeader = pack(
            'VvvvvvVVVvv',
            0x04034B50,
            20,
            $flags,
            $method,
            $this->dosTime,
            $this->dosDate,
            $crc,
            $compressedSize,
            $uncompressed,
            $nameLength,
            0,
        );

        $this->write($localHeader.$name.$payload);

        $this->central[] = [
            'name' => $name,
            'method' => $method,
            'crc' => $crc,
            'compressed' => $compressedSize,
            'uncompressed' => $uncompressed,
            'offset' => $this->offset - ($compressedSize + $nameLength + 30),
        ];
    }

    public function finish(): void
    {
        $centralOffset = $this->offset;
        $centralData = '';

        foreach ($this->central as $entry) {
            $name = $entry['name'];
            $centralData .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0x0800,
                $entry['method'],
                $this->dosTime,
                $this->dosDate,
                $entry['crc'],
                $entry['compressed'],
                $entry['uncompressed'],
                strlen($name),
                0,
                0,
                0,
                0,
                0,
                $entry['offset'],
            ).$name;
        }

        $count = count($this->central);
        $centralSize = strlen($centralData);
        $end = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            $centralSize,
            $centralOffset,
            0,
        );

        $this->write($centralData.$end);
        fclose($this->handle);
    }

    public function count(): int
    {
        return count($this->central);
    }

    private function write(string $bytes): void
    {
        $length = strlen($bytes);
        $written = 0;
        while ($written < $length) {
            $chunk = fwrite($this->handle, substr($bytes, $written));
            if ($chunk === false || $chunk === 0) {
                fclose($this->handle);

                throw new RuntimeException('Gagal menulis berkas ZIP.');
            }
            $written += $chunk;
        }
        $this->offset += $length;
    }
}
