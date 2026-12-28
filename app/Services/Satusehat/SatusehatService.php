<?php

namespace App\Services\Satusehat;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SatusehatService
{
    private const TIMEOUT = 30;

    private const CONNECT_TIMEOUT = 10;

    public function __construct(
        private SatusehatAuthService $authService
    ) {
    }

    private function baseUrl(): string
    {
        $environment = setting('satusehat_environment');

        return $environment === 'production'
            ? 'https://api-satusehat.kemkes.go.id/fhir-r4/v1'
            : 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1';
    }

    private function request()
    {
        return Http::withToken(
            $this->authService->getAccessToken()
        )
            ->accept('application/fhir+json')
            ->withHeaders([
                'Content-Type' => 'application/fhir+json',
            ])
            ->timeout(self::TIMEOUT)
            ->connectTimeout(self::CONNECT_TIMEOUT);
    }

    private function endpoint(string $endpoint): string
    {
        return rtrim($this->baseUrl(), '/')
            . '/'
            . ltrim($endpoint, '/');
    }

    public function get(
        string $endpoint,
        array $query = []
    ): Response {
        return $this->request()->get(
            $this->endpoint($endpoint),
            $query
        );
    }

    public function getNextPage(
        string $endpoint,
        string $nextUrl,
    ): Response {
        $baseUrl = $this->baseUrl();

        $baseParts = parse_url($baseUrl);
        $nextParts = parse_url($nextUrl);

        if (
            ! is_array($baseParts)
            || ! is_array($nextParts)
            || ! isset(
                $baseParts['scheme'],
                $baseParts['host'],
                $baseParts['path'],
                $nextParts['scheme'],
                $nextParts['host'],
                $nextParts['path'],
            )
        ) {
            throw new \RuntimeException(
                'URL pagination SATUSEHAT tidak valid.'
            );
        }

        $sameOrigin =
            strtolower($baseParts['scheme']) === strtolower($nextParts['scheme'])
            && strtolower($baseParts['host']) === strtolower($nextParts['host'])
            && ($baseParts['port'] ?? null) === ($nextParts['port'] ?? null);

        $expectedPath = rtrim($baseParts['path'], '/')
            . '/'
            . ltrim($endpoint, '/');

        if (
            ! $sameOrigin
            || rtrim($nextParts['path'], '/') !== rtrim($expectedPath, '/')
            || isset($nextParts['user'])
            || isset($nextParts['pass'])
            || isset($nextParts['fragment'])
        ) {
            throw new \RuntimeException(
                'URL pagination berada di luar endpoint SATUSEHAT yang diizinkan.'
            );
        }

        $query = [];

        parse_str($nextParts['query'] ?? '', $query);

        if ($query === []) {
            throw new \RuntimeException(
                'Parameter pagination SATUSEHAT tidak tersedia.'
            );
        }

        return $this->get($endpoint, $query);
    }

    public function post(
        string $endpoint,
        array $payload = []
    ): Response {
        return $this->request()->post(
            $this->endpoint($endpoint),
            $payload
        );
    }

    public function put(
        string $endpoint,
        array $payload = []
    ): Response {
        return $this->request()->put(
            $this->endpoint($endpoint),
            $payload
        );
    }
}
