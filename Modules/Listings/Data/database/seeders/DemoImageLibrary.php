<?php

declare(strict_types=1);

namespace Modules\Listings\Data\database\seeders;

use Illuminate\Http\UploadedFile;

// MODULE: Listings | LAYER: Data (seeders)
// WHY: One small class owns where the demo photos live. The seeder asks it for files by key,
// and a test can point it at a temporary folder.
final class DemoImageLibrary
{
    private readonly string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = rtrim($directory ?? self::defaultDirectory(), '/\\');
    }

    public static function defaultDirectory(): string
    {
        return __DIR__.DIRECTORY_SEPARATOR.'images';
    }

    public function directory(): string
    {
        return $this->directory;
    }

    public function path(string $key): string
    {
        return $this->directory.DIRECTORY_SEPARATOR.$key.'.jpg';
    }

    public function has(string $key): bool
    {
        return is_file($this->path($key));
    }

    /**
     * Files for the given keys, in order. Missing keys are skipped, so a half-downloaded folder still seeds.
     *
     * @param  list<string>  $keys
     * @return list<UploadedFile>
     */
    public function files(array $keys): array
    {
        $files = [];

        foreach ($keys as $key) {
            if ($this->has($key)) {
                // WHY: test mode (last argument) lets a local file pass as an upload without an HTTP request.
                $files[] = new UploadedFile($this->path($key), $key.'.jpg', 'image/jpeg', null, true);
            }
        }

        return $files;
    }

    public function isEmpty(): bool
    {
        return (glob($this->directory.DIRECTORY_SEPARATOR.'*.jpg') ?: []) === [];
    }
}
