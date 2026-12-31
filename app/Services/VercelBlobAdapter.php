<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCheckExistence;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToCreateDirectory;
use League\Flysystem\UnableToDeleteDirectory;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;
use League\MimeTypeDetection\FinfoMimeTypeDetector;
use Throwable;

/**
 * Penyimpanan file di Vercel Blob (store PRIVAT), dipakai saat aplikasi berjalan di Vercel
 * karena folder storage/ di sana tidak permanen. Aktif lewat UPLOAD_DRIVER=vercel-blob.
 *
 * Hanya operasi yang dipakai aplikasi ini yang didukung: simpan, baca, cek, dan hapus file.
 */
class VercelBlobAdapter implements FilesystemAdapter
{
    private const API = 'https://vercel.com/api/blob';

    private const API_VERSION = '13'; // sama dengan @vercel/blob 3.x

    public function __construct(private ?string $token = null, private ?string $storeId = null)
    {
    }

    // Dipakai Storage::url(). Isi file dialirkan lewat route /storage/products/{file}.
    public function getUrl(string $path): string
    {
        return url('storage/' . $path);
    }

    public function fileExists(string $path): bool
    {
        try {
            return $this->head($path) !== null;
        } catch (Throwable $e) {
            throw UnableToCheckExistence::forLocation($path, $e);
        }
    }

    public function directoryExists(string $path): bool
    {
        return false; // Blob tidak punya folder sungguhan
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $mime = (new FinfoMimeTypeDetector())->detectMimeType($path, $contents) ?? 'application/octet-stream';

        try {
            $this->api()
                ->withHeaders([
                    'x-vercel-blob-access' => 'private',
                    'x-add-random-suffix'  => '0',
                    'x-allow-overwrite'    => '1',
                    'x-content-type'       => $mime,
                ])
                ->withBody($contents, $mime)
                ->put(self::API . '/?' . http_build_query(['pathname' => $path]))
                ->throw();
        } catch (Throwable $e) {
            throw UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        try {
            [$token, $storeId] = $this->credentials();
            $lokasi = implode('/', array_map('rawurlencode', explode('/', $path)));

            return Http::withToken($token)->timeout(20)
                ->retry(3, 500, fn ($e) => $e instanceof ConnectionException, throw: false)
                ->get("https://{$storeId}.private.blob.vercel-storage.com/{$lokasi}")
                ->throw()->body();
        } catch (Throwable $e) {
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        try {
            $this->api()->post(self::API . '/delete', ['urls' => [$path]])->throw();
        } catch (Throwable $e) {
            throw UnableToDeleteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function mimeType(string $path): FileAttributes
    {
        return $this->attributes($path, 'mimeType');
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->attributes($path, 'fileSize');
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->attributes($path, 'lastModified');
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'private');
    }

    public function setVisibility(string $path, string $visibility): void
    {
        throw UnableToSetVisibility::atLocation($path, 'Tidak didukung Vercel Blob.');
    }

    public function deleteDirectory(string $path): void
    {
        throw UnableToDeleteDirectory::atLocation($path, 'Tidak didukung.');
    }

    public function createDirectory(string $path, Config $config): void
    {
        throw UnableToCreateDirectory::atLocation($path, 'Tidak didukung.');
    }

    public function listContents(string $path, bool $deep): iterable
    {
        throw new \LogicException('Daftar file tidak didukung oleh VercelBlobAdapter.');
    }

    public function move(string $source, string $destination, Config $config): void
    {
        throw UnableToMoveFile::fromLocationTo($source, $destination);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        throw UnableToCopyFile::fromLocationTo($source, $destination);
    }

    private function attributes(string $path, string $jenis): FileAttributes
    {
        try {
            $data = $this->head($path);
        } catch (Throwable $e) {
            throw UnableToRetrieveMetadata::create($path, $jenis, $e->getMessage(), $e);
        }

        if ($data === null) {
            throw UnableToRetrieveMetadata::create($path, $jenis, 'File tidak ditemukan.');
        }

        return new FileAttributes(
            $path,
            (int) $data['size'],
            'private',
            strtotime($data['uploadedAt']) ?: null,
            $data['contentType'],
        );
    }

    private function head(string $path): ?array
    {
        $response = $this->api()->get(self::API . '?' . http_build_query(['url' => $path]));

        return $response->status() === 404 ? null : $response->throw()->json();
    }

    private function api(): PendingRequest
    {
        [$token, $storeId] = $this->credentials();

        return Http::withToken($token)->timeout(20)
            ->retry(3, 500, fn ($e) => $e instanceof ConnectionException, throw: false) // hanya saat koneksi putus
            ->withHeaders([
                'x-api-version'          => self::API_VERSION,
                'x-vercel-blob-store-id' => $storeId,
            ]);
    }

    /**
     * Memakai BLOB_READ_WRITE_TOKEN bila ada. Kalau tidak, memakai token OIDC berumur pendek
     * yang dikirim Vercel di setiap request, berpasangan dengan BLOB_STORE_ID.
     *
     * @return array{0: string, 1: string} token dan id store
     */
    private function credentials(): array
    {
        if ($this->token) {
            // Format: vercel_blob_rw_{storeId}_{rahasia}
            return [$this->token, explode('_', $this->token)[3] ?? ''];
        }

        $oidc = request()->header('x-vercel-oidc-token') ?: env('VERCEL_OIDC_TOKEN');

        if (! $oidc || ! $this->storeId) {
            throw new \RuntimeException('Kredensial Vercel Blob belum diatur.');
        }

        return [$oidc, preg_replace('/^store_/', '', $this->storeId)];
    }
}
