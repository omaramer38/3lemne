<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BunnyStreamService
{
    private const API_BASE = 'https://video.bunnycdn.com';
    private const TUS_ENDPOINT = 'https://video.bunnycdn.com/tusupload';
    private const EMBED_BASE = 'https://iframe.mediadelivery.net/embed';

    public function isConfigured(): bool
    {
        return (bool) config('services.bunny_stream.enabled')
            && !empty(config('services.bunny_stream.library_id'))
            && !empty(config('services.bunny_stream.api_key'))
            && !empty(config('services.bunny_stream.token_key'));
    }

    public function libraryId(): string
    {
        return (string) config('services.bunny_stream.library_id', '');
    }

    /**
     * Create a video entry on Bunny Stream and return signed TUS direct upload credentials.
     * The video file uploads directly from the teacher's browser to Bunny (zero load on Hostinger).
     *
     * @return array{video_id:string,library_id:string,tus_endpoint:string,authorization_signature:string,authorization_expire:int}
     */
    public function createVideoWithDirectUpload(string $title, int $uploadTtlSeconds = 3600): array
    {
        $this->ensureConfigured();

        $libraryId = $this->libraryId();
        $apiKey = (string) config('services.bunny_stream.api_key');

        $response = Http::withHeaders([
            'AccessKey' => $apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
            ->timeout(20)
            ->post(self::API_BASE . "/library/{$libraryId}/videos", [
                'title' => mb_substr(trim($title), 0, 200),
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Failed to create video on Bunny Stream (HTTP ' . $response->status() . ').');
        }

        $videoId = (string) $response->json('guid');
        if ($videoId === '') {
            throw new RuntimeException('Bunny Stream returned an empty video ID.');
        }

        $expires = time() + max(300, $uploadTtlSeconds);
        // Official Bunny TUS Signature: sha256(library_id + api_key + expiration_time + video_id)
        $signature = hash('sha256', $libraryId . $apiKey . $expires . $videoId);

        return [
            'video_id' => $videoId,
            'library_id' => $libraryId,
            'tus_endpoint' => self::TUS_ENDPOINT,
            'authorization_signature' => $signature,
            'authorization_expire' => $expires,
        ];
    }

    /**
     * Build a signed, time-limited Bunny Stream Embed URL (Token Authentication).
     * Fail-closed: throws if token_key is missing so an unsigned URL is never leaked.
     */
    public function buildSignedEmbedUrl(string $videoId, ?int $ttlSeconds = null): string
    {
        $this->ensureConfigured();

        $libraryId = $this->libraryId();
        $tokenKey = (string) config('services.bunny_stream.token_key');
        $ttl = $ttlSeconds ?? (int) config('services.bunny_stream.embed_ttl_seconds', 1800);
        $expires = time() + max(60, min($ttl, 7200));

        // Official Bunny Embed View Token Auth: sha256_hex(token_security_key + video_id + expiration)
        $token = hash('sha256', $tokenKey . $videoId . $expires);

        $query = http_build_query([
            'token' => $token,
            'expires' => $expires,
            'autoplay' => 'false',
            'preload' => 'false',
            'responsive' => 'true',
        ]);

        return self::EMBED_BASE . "/{$libraryId}/{$videoId}?{$query}";
    }

    /**
     * Fetch encoded video metadata (duration, real storage size, encoding status).
     *
     * @return array{duration_seconds:int,storage_bytes:int,status:int}|null
     */
    public function getVideoDetails(string $videoId): ?array
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $response = Http::withHeaders([
            'AccessKey' => (string) config('services.bunny_stream.api_key'),
            'Accept' => 'application/json',
        ])
            ->timeout(15)
            ->get(self::API_BASE . "/library/{$this->libraryId()}/videos/{$videoId}");

        if (!$response->successful()) {
            return null;
        }

        return [
            'duration_seconds' => (int) ($response->json('length') ?? 0),
            'storage_bytes' => (int) ($response->json('storageSize') ?? 0),
            'status' => (int) ($response->json('status') ?? 0),
        ];
    }

    /**
     * Delete a video from Bunny Stream when a teacher deletes the material.
     */
    public function deleteVideo(string $videoId): bool
    {
        if (!$this->isConfigured() || $videoId === '') {
            return false;
        }

        $response = Http::withHeaders([
            'AccessKey' => (string) config('services.bunny_stream.api_key'),
            'Accept' => 'application/json',
        ])
            ->timeout(15)
            ->delete(self::API_BASE . "/library/{$this->libraryId()}/videos/{$videoId}");

        return $response->successful() || $response->status() === 404;
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Bunny Stream is not enabled or missing required credentials.');
        }
    }
}
