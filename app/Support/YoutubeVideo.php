<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Parse YouTube URLs/IDs and build embed/thumbnail URLs.
 */
final class YoutubeVideo
{
    public static function parseId(?string $urlOrId): ?string
    {
        if ($urlOrId === null) {
            return null;
        }

        $input = trim($urlOrId);
        if ($input === '') {
            return null;
        }

        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $input)) {
            return $input;
        }

        $patterns = [
            '~(?:youtube\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts|live)/|.*[?&]v=)|youtu\.be/)([a-zA-Z0-9_-]{11})~',
            '~youtube\.com/embed/([a-zA-Z0-9_-]{11})~',
            '~youtube-nocookie\.com/embed/([a-zA-Z0-9_-]{11})~',
            '~[?&]v=([a-zA-Z0-9_-]{11})~',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    public static function watchUrl(string $videoId): string
    {
        return 'https://www.youtube.com/watch?v='.$videoId;
    }

    public static function thumbnailUrl(string $videoId, string $quality = 'hqdefault'): string
    {
        return 'https://img.youtube.com/vi/'.$videoId.'/'.$quality.'.jpg';
    }

    /**
     * @param  array<string, scalar|null>  $params
     */
    public static function embedUrl(string $videoId, array $params = []): string
    {
        $query = http_build_query(array_merge([
            'rel' => 0,
            'modestbranding' => 1,
            'playsinline' => 1,
        ], $params));

        return 'https://www.youtube.com/embed/'.$videoId.'?'.$query;
    }

    public static function fetchTitle(string $videoId): ?string
    {
        try {
            $response = Http::timeout(5)->get('https://www.youtube.com/oembed', [
                'url' => self::watchUrl($videoId),
                'format' => 'json',
            ]);

            if (! $response->successful()) {
                return null;
            }

            $title = $response->json('title');

            return is_string($title) && trim($title) !== '' ? trim($title) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  list<array{url?: string, title?: string|null, video_id?: string}>|null  $rows
     * @return list<array{video_id: string, url: string, title: string, thumbnail_url: string, embed_url: string}>
     */
    public static function normalizeTutorialRows(?array $rows): array
    {
        if ($rows === null || $rows === []) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $videoId = filled($row['video_id'] ?? null)
                ? (string) $row['video_id']
                : self::parseId((string) ($row['url'] ?? ''));
            if ($videoId === null) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                $title = 'YouTube video';
            }
            $url = filled($row['url'] ?? null) ? (string) $row['url'] : self::watchUrl($videoId);
            $out[] = [
                'video_id' => $videoId,
                'url' => $url,
                'title' => $title,
                'thumbnail_url' => self::thumbnailUrl($videoId),
                'embed_url' => self::embedUrl($videoId, ['autoplay' => 0]),
            ];
        }

        return $out;
    }
}
