<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenFoodFactsService
{
    public function lookup(string $barcode): ?string
    {
        $barcode = preg_replace('/[^0-9]/', '', trim($barcode)) ?? '';

        if (strlen($barcode) < 8) {
            return null;
        }

        $response = Http::connectTimeout(3)
            ->timeout(8)
            ->withHeaders(['User-Agent' => 'YamiePastaBar/1.0 (restaurant inventory)'])
            ->get("https://world.openfoodfacts.org/api/v2/product/{$barcode}.json");

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();

        if (($payload['status'] ?? 0) !== 1) {
            return null;
        }

        $name = trim((string) data_get($payload, 'product.product_name'));

        return $name !== '' ? $name : null;
    }
}
