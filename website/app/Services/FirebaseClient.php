<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseClient
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SCOPES = 'https://www.googleapis.com/auth/firebase.database https://www.googleapis.com/auth/userinfo.email';

    private const CUSTOM_TOKEN_AUD = 'https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit';

    private ?array $credentials = null;

    public function configured(): bool
    {
        return filled(config('firebase.database_url'))
            && filled(config('firebase.web.apiKey'))
            && is_file(config('firebase.credentials'));
    }

    public function get(string $path): mixed
    {
        return $this->request('get', $path)->json();
    }

    public function set(string $path, array $data): void
    {
        $this->request('put', $path, $data);
    }

    public function update(string $path, array $data): void
    {
        $this->request('patch', $path, $data);
    }

    /** Token sekali pakai agar browser operator bisa membaca data realtime lewat aturan Firebase. */
    public function customToken(string $uid, array $claims = []): string
    {
        $c = $this->credentials();
        $now = time();
        $payload = [
            'iss' => $c['client_email'],
            'sub' => $c['client_email'],
            'aud' => self::CUSTOM_TOKEN_AUD,
            'iat' => $now,
            'exp' => $now + 3600,
            'uid' => $uid,
        ];
        if ($claims !== []) {
            $payload['claims'] = $claims;
        }

        return $this->jwt($payload, $c['private_key']);
    }

    private function request(string $method, string $path, ?array $body = null): Response
    {
        $url = rtrim(config('firebase.database_url'), '/').'/'.ltrim($path, '/').'.json';
        $http = Http::withToken($this->accessToken())->acceptJson()->timeout(10);

        $response = $body === null ? $http->get($url) : $http->{$method}($url, $body);

        return $response->throw();
    }

    private function accessToken(): string
    {
        return Cache::remember('firebase.access_token', 3000, function () {
            $c = $this->credentials();
            $now = time();
            $assertion = $this->jwt([
                'iss' => $c['client_email'],
                'scope' => self::SCOPES,
                'aud' => self::TOKEN_URL,
                'iat' => $now,
                'exp' => $now + 3600,
            ], $c['private_key']);

            return Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ])->throw()->json('access_token');
        });
    }

    private function credentials(): array
    {
        return $this->credentials ??= json_decode(file_get_contents(config('firebase.credentials')), true, 512, JSON_THROW_ON_ERROR);
    }

    private function jwt(array $claims, string $privateKey): string
    {
        $input = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
            .'.'.$this->base64Url(json_encode($claims));

        if (! openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani token Firebase. Periksa private_key di file kredensial.');
        }

        return $input.'.'.$this->base64Url($signature);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
