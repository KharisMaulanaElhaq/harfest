<?php

namespace App\Services;

class VideoEmbedService
{
    /**
     * Resolve a public video link (YouTube, Instagram Reel/Post, or direct MP4/WebM file)
     * into the data needed to embed it on the landing page.
     *
     * @return array{type: 'youtube'|'instagram'|'file', id: ?string, url: string, embed_url: string, thumbnail_url: ?string}|null
     */
    public function resolve(?string $url): ?array
    {
        $url = trim((string) $url);

        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        if ($youtubeId = $this->youtubeId($url)) {
            return [
                'type' => 'youtube',
                'id' => $youtubeId,
                'url' => $url,
                'embed_url' => "https://www.youtube-nocookie.com/embed/{$youtubeId}",
                'thumbnail_url' => "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg",
            ];
        }

        if ($instagramCode = $this->instagramCode($url)) {
            return [
                'type' => 'instagram',
                'id' => $instagramCode,
                'url' => "https://www.instagram.com/reel/{$instagramCode}/",
                'embed_url' => "https://www.instagram.com/reel/{$instagramCode}/embed",
                'thumbnail_url' => null,
            ];
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (in_array($scheme, ['http', 'https'], true) && preg_match('/\.(mp4|webm)$/i', $path)) {
            return [
                'type' => 'file',
                'id' => null,
                'url' => $url,
                'embed_url' => $url,
                'thumbnail_url' => null,
            ];
        }

        return null;
    }

    /**
     * Determine whether a link is a video link the landing page can embed.
     */
    public function isSupported(?string $url): bool
    {
        return $this->resolve($url) !== null;
    }

    /**
     * Extract the video id from any common YouTube link format.
     */
    protected function youtubeId(string $url): ?string
    {
        $pattern = '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~i';

        return preg_match($pattern, $url, $matches) ? $matches[1] : null;
    }

    /**
     * Extract the shortcode from an Instagram reel or post link.
     */
    protected function instagramCode(string $url): ?string
    {
        $pattern = '~^https?://(?:www\.)?instagram\.com/(?:[A-Za-z0-9._]+/)?(?:reel|reels|p|tv)/([A-Za-z0-9_-]+)~i';

        return preg_match($pattern, $url, $matches) ? $matches[1] : null;
    }
}
