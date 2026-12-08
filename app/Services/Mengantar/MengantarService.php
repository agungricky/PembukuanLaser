<?php

namespace App\Services\Mengantar;
use Illuminate\Support\Facades\Http;

class MengantarService
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.mengantar.base_url'), '/');
        $this->apiKey = config('services.mengantar.api_key') ?? '';
    }

    private function endpoint(string $endpoint): string
    {
        return "{$this->baseUrl}/api/public/{$this->apiKey}/{$endpoint}";
    }

    public function saldo()
    {
        return Http::acceptJson()
            ->timeout(30)
            ->get($this->endpoint('invoices'))
            ->throw()
            ->json();
    }
}
