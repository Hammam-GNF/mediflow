<?php

namespace App\Services\Satusehat;

use App\Models\SatusehatToken;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SatusehatAuthService
{
    public function getAccessToken(): string
    {
        $token = SatusehatToken::query()
            ->latest()
            ->first();

        if (
            $token
            && $token->expires_at
            && $token->expires_at->isFuture()
        ) {
            return $token->access_token;
        }

        return $this->generateToken();
    }

    private function generateToken(): string
    {
        $settings = Setting::query()
            ->pluck('value', 'key');

        $clientKey = $settings->get(
            'satusehat_client_key'
        );

        $clientSecret = $settings->get(
            'satusehat_client_secret'
        );

        if (
            blank($clientKey)
            || blank($clientSecret)
        ) {
            throw new RuntimeException(
                'SATUSEHAT credentials are not configured.'
            );
        }

        $baseUrl = $settings->get(
            'satusehat_environment'
        ) === 'production'
            ? 'https://api-satusehat.kemkes.go.id'
            : 'https://api-satusehat-stg.dto.kemkes.go.id';

        $response = Http::asForm()
            ->acceptJson()
            ->timeout(15)
            ->connectTimeout(10)
            ->post(
                $baseUrl
                    . '/oauth2/v1/accesstoken?grant_type=client_credentials',
                [
                    'client_id' => $clientKey,
                    'client_secret' => $clientSecret,
                ]
            );

        $response->throw();

        $data = $response->json();

        if (
            ! is_array($data)
            || blank($data['access_token'] ?? null)
            || ! is_numeric($data['expires_in'] ?? null)
        ) {
            throw new RuntimeException(
                'SATUSEHAT returned an invalid access token response.'
            );
        }

        $expiresIn = (int) $data['expires_in'];

        if ($expiresIn <= 0) {
            throw new RuntimeException(
                'SATUSEHAT returned an invalid token expiration.'
            );
        }

        $token = SatusehatToken::create([
            'access_token' => $data['access_token'],
            'expires_at' => Carbon::now()->addSeconds(
                max(1, $expiresIn - 60)
            ),
        ]);

        SatusehatToken::query()
            ->whereKeyNot($token->id)
            ->delete();

        return $token->access_token;
    }
}
