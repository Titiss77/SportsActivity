<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

class IntervalsService
{
    private const AUTHORIZE_URL = 'https://intervals.icu/oauth/authorize';
    private const TOKEN_URL = 'https://intervals.icu/api/oauth/token';
    private const API_URL = 'https://intervals.icu/api/v1';

    public function authorizationUrl(string $state): string
    {
        $clientId = (string) env('INTERVALS_CLIENT_ID');
        $redirectUri = (string) env('INTERVALS_REDIRECT_URI');

        if ($clientId === '' || $redirectUri === '') {
            throw new RuntimeException('La configuration OAuth Intervals.icu est incomplète.');
        }

        return self::AUTHORIZE_URL . '?' . http_build_query([
            'client_id'    => $clientId,
            'redirect_uri' => $redirectUri,
            'scope'        => 'ACTIVITY:READ',
            'state'        => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeAuthorizationCode(string $code): array
    {
        $clientId = (string) env('INTERVALS_CLIENT_ID');
        $clientSecret = (string) env('INTERVALS_CLIENT_SECRET');

        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException('Les identifiants OAuth Intervals.icu ne sont pas configurés.');
        }

        $response = service('curlrequest')->post(self::TOKEN_URL, [
            'form_params' => [
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'code'          => $code,
            ],
            'http_errors' => false,
            'timeout'     => 20,
        ]);

        $data = $this->decodeResponse($response->getBody());

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new RuntimeException('Intervals.icu a refusé la connexion OAuth.');
        }

        return $data;
    }

    public function listActivities(string $accessToken, string $oldest, string $newest): array
    {
        $response = service('curlrequest')->get(self::API_URL . '/athlete/0/activities', [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Accept'        => 'application/json',
            ],
            'query' => [
                'oldest' => $oldest,
                'newest' => $newest,
            ],
            'http_errors' => false,
            'timeout'     => 30,
        ]);

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            if ($response->getStatusCode() === 401) {
                throw new RuntimeException('L’autorisation Intervals.icu est invalide. Reconnecte le compte.');
            }

            if ($response->getStatusCode() === 403) {
                throw new RuntimeException('Intervals.icu a refusé l’accès aux activités. Vérifie le droit ACTIVITY:READ.');
            }

            throw new RuntimeException('Erreur lors de la lecture des activités Intervals.icu.');
        }

        $data = $this->decodeResponse($response->getBody());

        if (!array_is_list($data)) {
            throw new RuntimeException('La réponse Intervals.icu ne contient pas une liste d’activités valide.');
        }

        return $data;
    }

    public function revokeAccess(string $accessToken): void
    {
        $response = service('curlrequest')->delete(self::API_URL . '/disconnect-app', [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
            ],
            'http_errors' => false,
            'timeout'     => 20,
        ]);

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new RuntimeException('Intervals.icu n’a pas confirmé la révocation de l’accès.');
        }
    }

    private function decodeResponse(string $body): array
    {
        $data = json_decode($body, true);

        if (!is_array($data)) {
            throw new RuntimeException('Réponse JSON invalide reçue d’Intervals.icu.');
        }

        return $data;
    }
}
