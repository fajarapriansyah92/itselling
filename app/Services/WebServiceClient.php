<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * HTTP Client resmi untuk Web Control Panel (Admin) agar berkomunikasi
 * dengan RESTful Web Service (/api/v1/*) menggunakan JWT Bearer Token.
 */
class WebServiceClient
{
    public function baseUrl(): ?string
    {
        $url = trim((string) config('services.web_service.url', ''));

        return $url !== '' ? rtrim($url, '/') : null;
    }

    public function isRemoteEnabled(): bool
    {
        return ! app()->runningUnitTests() && $this->baseUrl() !== null;
    }

    public function token(): ?string
    {
        $token = session('api_jwt_token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function setToken(?string $token): void
    {
        if ($token === null || $token === '') {
            session()->forget('api_jwt_token');
        } else {
            session(['api_jwt_token' => $token]);
        }
    }

    public function http(?string $overrideToken = null): PendingRequest
    {
        $token = $overrideToken ?? $this->token();

        $request = Http::baseUrl($this->baseUrl().'/api/v1')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->withHeaders([
                'X-Client-Platform' => 'Web Control Panel (Admin)',
            ]);

        if ($token !== null && $token !== '') {
            $request = $request->withToken($token);
        }

        return $request;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public function get(string $endpoint, array $query = []): Response
    {
        return $this->http()->get(ltrim($endpoint, '/'), $query);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function post(string $endpoint, array $payload = []): Response
    {
        return $this->http()->post(ltrim($endpoint, '/'), $payload);
    }

    /**
     * Kirim HTTP PUT ke Web Service dengan JWT Bearer Token.
     *
     * @param  array<string, mixed>  $payload
     */
    public function put(string $endpoint, array $payload = []): Response
    {
        return $this->http()->put(ltrim($endpoint, '/'), $payload);
    }

    /**
     * Kirim HTTP PATCH ke Web Service dengan JWT Bearer Token.
     *
     * @param  array<string, mixed>  $payload
     */
    public function patch(string $endpoint, array $payload = []): Response
    {
        return $this->http()->patch(ltrim($endpoint, '/'), $payload);
    }

    /**
     * Kirim HTTP DELETE ke Web Service dengan JWT Bearer Token.
     */
    public function delete(string $endpoint): Response
    {
        return $this->http()->delete(ltrim($endpoint, '/'));
    }
}
