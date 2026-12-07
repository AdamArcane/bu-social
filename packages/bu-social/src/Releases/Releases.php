<?php

declare(strict_types=1);

namespace bu\Social\Releases;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * The version this code is, and what changed in each one.
 *
 * The VERSION file is the only place the number is written. Each release has one Markdown file in
 * the releases directory, named for its version, that begins with a `title` and a `date`. A
 * missing or malformed file throws, so the mistake surfaces in the tests rather than in the pop-up.
 */
final class Releases
{
    /** @var Collection<int, Release>|null */
    private ?Collection $all = null;

    public function __construct(
        private readonly string $versionFile,
        private readonly string $directory,
    ) {}

    public function version(): string
    {
        $version = trim((string) file_get_contents($this->versionFile));

        if (! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            throw new RuntimeException("{$this->versionFile} must hold a version such as 1.2.3, found [{$version}].");
        }

        return $version;
    }

    public function current(): Release
    {
        $version = $this->version();

        return $this->all()->first(fn (Release $release): bool => $release->version === $version)
            ?? throw new RuntimeException("No release notes for {$version}: add {$this->directory}/{$version}.md.");
    }

    /**
     * Every release before the current one, newest first. Notes drafted for a later version stay out
     * of sight until VERSION catches up.
     *
     * @return Collection<int, Release>
     */
    public function previous(): Collection
    {
        $version = $this->version();

        return $this->all()->filter(fn (Release $release): bool => version_compare($release->version, $version, '<'))->values();
    }

    /** @return Collection<int, Release> */
    private function all(): Collection
    {
        return $this->all ??= collect(glob($this->directory.'/*.md') ?: [])
            ->map(fn (string $path): Release => $this->read($path))
            ->sort(fn (Release $a, Release $b): int => version_compare($b->version, $a->version))
            ->values();
    }

    private function read(string $path): Release
    {
        $version = basename($path, '.md');

        if (! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            throw new RuntimeException("{$path} must be named for its version, such as 1.2.3.md.");
        }

        if (! preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', (string) file_get_contents($path), $parts)) {
            throw new RuntimeException("{$path} must begin with a --- block holding a title and a date.");
        }

        preg_match('/^title:\s*(.+)$/m', $parts[1], $title);
        preg_match('/^date:\s*(\d{4}-\d{2}-\d{2})$/m', $parts[1], $date);

        if (! isset($title[1], $date[1])) {
            throw new RuntimeException("{$path} needs a title: and a date: (YYYY-MM-DD) in its --- block.");
        }

        return new Release($version, trim($title[1]), Carbon::parse($date[1]), trim($parts[2]));
    }
}
