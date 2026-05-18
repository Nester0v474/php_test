<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class WbApiClient
{
    public function fetch(string $endpoint, array $query = []): array
    {
        $query['key'] = config('wb_api.key');
        $query['limit'] = $query['limit'] ?? config('wb_api.limit');

        $attempt = 0;

        while (true) {
            try {
                $response = $this->client()
                    ->get($this->url($endpoint), $query)
                    ->throw();

                return $response->json();
            } catch (RequestException $exception) {
                if ($exception->response?->status() === 429 && $attempt < 10) {
                    $attempt++;
                    sleep(min(30, 2 ** $attempt));

                    continue;
                }

                throw $exception;
            }
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('wb_api.base_url'), '/'))
            ->acceptJson()
            ->timeout(120)
            ->retry(3, 1000, function (\Exception $exception) {
                return $exception instanceof RequestException
                    && $exception->response?->serverError();
            });
    }

    private function url(string $endpoint): string
    {
        return '/api/'.ltrim($endpoint, '/');
    }
}
