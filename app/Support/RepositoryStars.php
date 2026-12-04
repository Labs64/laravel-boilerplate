<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The number of stars of the GitHub repository in app.repository, for the badge
 * in the top bar. Asked at most every six hours; when GitHub does not answer,
 * the badge shows without a number and GitHub is asked again after an hour.
 */
class RepositoryStars
{
    public function count(): ?int
    {
        $path = $this->path();

        if ($path === null) {
            return null;
        }

        $key = 'repository.stars.'.$path;
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached === false ? null : (int) $cached;
        }

        try {
            $stars = Http::timeout(2)->acceptJson()->get("https://api.github.com/repos/{$path}")->throw()->json('stargazers_count');
        } catch (Throwable) {
            $stars = null;
        }

        is_int($stars)
            ? Cache::put($key, $stars, now()->addHours(6))
            : Cache::put($key, false, now()->addHour());

        return is_int($stars) ? $stars : null;
    }

    /** A short form: 950, 1.2k, 12k. */
    public static function short(int $stars): string
    {
        if ($stars < 1000) {
            return (string) $stars;
        }

        return $stars < 10000 ? rtrim(rtrim(number_format($stars / 1000, 1), '0'), '.').'k' : intdiv($stars, 1000).'k';
    }

    /** "owner/name" of a github.com address, or null for any other host. */
    private function path(): ?string
    {
        $url = (string) config('app.repository');

        return preg_match('#^https://github\.com/([\w.-]+/[\w.-]+?)/?$#', $url, $matches) ? $matches[1] : null;
    }
}
