<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Modules\Listings\Data\database\seeders\DemoImageLibrary;
use Modules\Listings\Data\database\seeders\DemoImageManifest;

// MODULE: Listings | LAYER: Presentation (console)
// WHY: Real photos are fetched on demand and kept out of git. The repository only stores the list of titles.
final class FetchDemoImagesCommand extends Command
{
    protected $signature = 'massah:fetch-demo-images {--force : Download files that already exist}';

    protected $description = 'Download freely licensed demo photos from Wikimedia Commons for the listings seeder (local testing only)';

    private const API = 'https://commons.wikimedia.org/w/api.php';

    // WHY: Wikimedia asks every client to identify itself.
    private const USER_AGENT = 'MassahDemoSeeder/1.0 (local development; https://massah.test)';

    public function handle(DemoImageLibrary $library): int
    {
        $directory = $library->directory();

        if (! is_dir($directory) && ! mkdir($directory, 0777, true) && ! is_dir($directory)) {
            $this->error("Cannot create {$directory}");

            return self::FAILURE;
        }

        $credits = ["# Demo photo credits\n", "Downloaded from Wikimedia Commons for local testing only. Not part of the repository.\n"];
        $failed = [];

        foreach (DemoImageManifest::FILES as $key => $title) {
            $target = $library->path($key);

            $info = $this->lookup($title);

            if ($info === null) {
                $failed[] = $title;
                $this->warn("missing on Commons: {$title}");

                continue;
            }

            $credits[] = sprintf(
                "- `%s.jpg`: [%s](%s) by %s, %s\n",
                $key,
                $title,
                $info['page'],
                $info['author'],
                $info['license'],
            );

            if (is_file($target) && ! $this->option('force')) {
                $this->line("skip  {$key}");

                continue;
            }

            if (! $this->download($info['url'], $target)) {
                $failed[] = $title;
                $this->warn("failed {$key}");

                continue;
            }

            $this->info("saved {$key}");
            // Be polite to the Wikimedia servers.
            usleep(300_000);
        }

        file_put_contents($directory.DIRECTORY_SEPARATOR.'CREDITS.md', implode('', $credits));

        $this->newLine();
        $this->info(count(DemoImageManifest::FILES) - count($failed).' of '.count(DemoImageManifest::FILES).' photos ready in '.$directory);

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array{url: string, page: string, author: string, license: string}|null
     */
    private function lookup(string $title): ?array
    {
        $response = Http::withUserAgent(self::USER_AGENT)->retry(3, 1000, throw: false)->get(self::API, [
            'action' => 'query',
            'format' => 'json',
            'titles' => 'File:'.$title,
            'prop' => 'imageinfo',
            'iiprop' => 'url|mime|extmetadata',
            'iiurlwidth' => 1600,
            'iiextmetadatafilter' => 'LicenseShortName|Artist',
        ]);

        if (! $response->successful()) {
            return null;
        }

        // WHY: The API body is untrusted input; check its shape before reading into it.
        $pages = $response->json('query.pages');

        if (! is_array($pages)) {
            return null;
        }

        $page = Arr::first($pages);
        $info = is_array($page) ? ($page['imageinfo'][0] ?? null) : null;

        // WHY: Only JPEGs are used, because the seeder hands them to the same upload pipeline as real photos.
        if (! is_array($info) || ($info['mime'] ?? '') !== 'image/jpeg') {
            return null;
        }

        return [
            'url' => (string) ($info['thumburl'] ?? $info['url']),
            'page' => (string) ($info['descriptionurl'] ?? ''),
            'author' => trim(strip_tags((string) ($info['extmetadata']['Artist']['value'] ?? 'unknown'))),
            'license' => (string) ($info['extmetadata']['LicenseShortName']['value'] ?? 'unknown'),
        ];
    }

    private function download(string $url, string $target): bool
    {
        $response = Http::withUserAgent(self::USER_AGENT)->retry(3, 2000, throw: false)->timeout(60)->get($url);

        if (! $response->successful() || $response->body() === '') {
            return false;
        }

        file_put_contents($target, $response->body());

        return true;
    }
}
