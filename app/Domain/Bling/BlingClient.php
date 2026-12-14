<?php

namespace App\Domain\Bling;

use App\Models\BlingConnection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente da Bling API v3 com OAuth2 (authorization code + refresh).
 * Credenciais do aplicativo vêm de BLING_CLIENT_ID/BLING_CLIENT_SECRET;
 * os tokens da loja ficam criptografados em bling_connections.
 */
class BlingClient
{
    public function credentialsConfigured(): bool
    {
        return filled(config('pos.bling.client_id')) && filled(config('pos.bling.client_secret'));
    }

    public function authorizeUrl(string $redirectUri, string $state): string
    {
        return config('pos.bling.auth_url').'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('pos.bling.client_id'),
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]);
    }

    /**
     * Troca o código OAuth por tokens e grava na conexão da loja.
     */
    public function exchangeCode(BlingConnection $connection, string $code, string $redirectUri): void
    {
        $response = Http::asForm()
            ->withBasicAuth((string) config('pos.bling.client_id'), (string) config('pos.bling.client_secret'))
            ->timeout(15)
            ->post((string) config('pos.bling.token_url'), [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
            ]);

        $this->storeTokens($connection, $response);
        $connection->update(['connected_at' => now()]);
    }

    private function refresh(BlingConnection $connection): void
    {
        if (! filled($connection->refresh_token)) {
            throw new RuntimeException('Token do Bling expirado e sem refresh token. Conecte novamente.');
        }

        $response = Http::asForm()
            ->withBasicAuth((string) config('pos.bling.client_id'), (string) config('pos.bling.client_secret'))
            ->timeout(15)
            ->post((string) config('pos.bling.token_url'), [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->refresh_token,
            ]);

        $this->storeTokens($connection, $response);
    }

    private function storeTokens(BlingConnection $connection, Response $response): void
    {
        if (! $response->successful() || ! filled($response->json('access_token'))) {
            throw new RuntimeException('Bling recusou a autorização (HTTP '.$response->status().'). Confira as credenciais do aplicativo.');
        }

        $connection->update([
            'access_token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token') ?: $connection->refresh_token,
            'expires_at' => now()->addSeconds((int) ($response->json('expires_in') ?: 3600)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(BlingConnection $connection, string $path, array $payload): array
    {
        return $this->request($connection, 'post', $path, $payload);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(BlingConnection $connection, string $path, array $query = []): array
    {
        return $this->request($connection, 'get', $path, $query);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function request(BlingConnection $connection, string $method, string $path, array $data): array
    {
        if ($connection->tokenExpired()) {
            $this->refresh($connection);
        }

        $response = Http::withToken((string) $connection->access_token)
            ->acceptJson()
            ->timeout(20)
            ->{$method}(rtrim((string) config('pos.bling.base_url'), '/').$path, $data);

        if ($response->status() === 401 && filled($connection->refresh_token)) {
            $this->refresh($connection);
            $response = Http::withToken((string) $connection->access_token)
                ->acceptJson()
                ->timeout(20)
                ->{$method}(rtrim((string) config('pos.bling.base_url'), '/').$path, $data);
        }

        if (! $response->successful()) {
            $detail = $response->json('error.description') ?: $response->json('error.message') ?: $response->body();
            throw new RuntimeException('Bling respondeu HTTP '.$response->status().': '.mb_substr((string) $detail, 0, 300));
        }

        return (array) $response->json();
    }
}
