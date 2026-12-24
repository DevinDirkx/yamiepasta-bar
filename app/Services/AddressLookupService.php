<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AddressLookupService
{
    public function lookup(string $postcode, string $houseNumber): ?array
    {
        $postcode = strtoupper(str_replace(' ', '', trim($postcode)));
        $query = $postcode.' '.trim($houseNumber);

        $response = Http::connectTimeout(3)
            ->timeout(5)
            ->get('https://api.pdok.nl/bzk/locatieserver/search/v3_1/free', [
                'q' => $query,
                'rows' => 1,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $doc = data_get($response->json(), 'response.docs.0');

        if (! is_array($doc)) {
            return null;
        }

        preg_match('/POINT\(([-0-9.]+) ([-0-9.]+)\)/', (string) ($doc['centroide_ll'] ?? ''), $matches);

        if (count($matches) !== 3) {
            return null;
        }

        return [
            'postcode' => $postcode,
            'house_number' => trim($houseNumber),
            'street' => (string) ($doc['straatnaam'] ?? ''),
            'city' => (string) ($doc['woonplaatsnaam'] ?? $doc['gemeentenaam'] ?? ''),
            'longitude' => (float) $matches[1],
            'latitude' => (float) $matches[2],
        ];
    }
}
