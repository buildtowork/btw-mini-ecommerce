<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Service;

use Btw\Ecommerce\Http\HttpClient;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Logger;
use DomainException;
use RuntimeException;
use Throwable;

/**
 * RajaOngkir (Komerce API v2) shipping cost lookup.
 * Supports the legacy "rajaongkir.results" response shape as well.
 * When the API is not configured or fails, an optional flat-rate fallback is used.
 */
final class RajaOngkirService
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    public function configured(): bool
    {
        return $this->apiKey() !== '' && trim((string) Config::get('rajaongkir.origin', '')) !== '';
    }

    public function fallbackEnabled(): bool
    {
        return (bool) Config::get('rajaongkir.fallback_enabled', false);
    }

    /**
     * @return array{courier: string, service: string, description: string, cost: int, etd: string, is_fallback: bool}
     */
    public function fallbackOption(): array
    {
        return [
            'courier' => 'REG',
            'service' => 'Reguler',
            'description' => 'Tarif tetap',
            'cost' => (int) Config::get('rajaongkir.fallback_cost', 20000),
            'etd' => '',
            'is_fallback' => true,
        ];
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    public function searchDestinations(string $query): array
    {
        $query = trim($query);
        if (!$this->configured() || mb_strlen($query) < 3) {
            return [];
        }

        $url = (string) Config::get('rajaongkir.base_url', '')
            . '/destination/domestic-destination?'
            . http_build_query(['search' => $query, 'limit' => 10, 'offset' => 0]);

        try {
            $response = $this->http->send('GET', $url, ['key: ' . $this->apiKey(), 'Accept: application/json'], null, 15);
        } catch (Throwable $e) {
            Logger::warning('RajaOngkir destination search error', ['error' => $e->getMessage()]);

            return [];
        }

        $json = $response->json();
        if ($response->status !== 200 || $json === null) {
            Logger::warning('RajaOngkir destination search failed', ['status' => $response->status]);

            return [];
        }

        $rows = is_array($json['data'] ?? null) ? $json['data'] : [];
        $items = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                $parts = array_filter([
                    (string) ($row['subdistrict_name'] ?? $row['district_name'] ?? ''),
                    (string) ($row['city_name'] ?? ''),
                    (string) ($row['province_name'] ?? ''),
                ], static fn (string $part): bool => $part !== '');
                $label = implode(', ', $parts);
            }
            if ($label === '') {
                continue;
            }
            $items[] = ['id' => $id, 'label' => $label];
        }

        return $items;
    }

    /**
     * @return list<array{courier: string, service: string, description: string, cost: int, etd: string, is_fallback: bool}>
     */
    public function cost(string $destinationId, int $weight, string $courier): array
    {
        $weight = max(1, $weight);
        $destinationId = trim($destinationId);

        if (!$this->configured() || $destinationId === '') {
            if ($this->fallbackEnabled()) {
                return [$this->fallbackOption()];
            }
            throw new DomainException('Layanan ongkos kirim belum dikonfigurasi atau kota tujuan belum dipilih.');
        }

        try {
            $url = (string) Config::get('rajaongkir.base_url', '') . '/calculate/domestic-cost';
            $body = http_build_query([
                'origin' => trim((string) Config::get('rajaongkir.origin', '')),
                'destination' => $destinationId,
                'weight' => $weight,
                'courier' => $courier,
            ]);
            $response = $this->http->send(
                'POST',
                $url,
                ['key: ' . $this->apiKey(), 'Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
                $body,
                20
            );

            $options = $this->parseCost($response->json());
            if ($response->status !== 200 || $options === []) {
                throw new RuntimeException('Unexpected RajaOngkir response (HTTP ' . $response->status . ').');
            }

            return $options;
        } catch (Throwable $e) {
            Logger::warning('RajaOngkir cost lookup failed', ['error' => $e->getMessage(), 'courier' => $courier]);
            if ($this->fallbackEnabled()) {
                return [$this->fallbackOption()];
            }
            throw new DomainException('Gagal menghitung ongkos kirim. Silakan coba lagi beberapa saat lagi.');
        }
    }

    /**
     * @param array<string, mixed>|null $json
     *
     * @return list<array{courier: string, service: string, description: string, cost: int, etd: string, is_fallback: bool}>
     */
    private function parseCost(?array $json): array
    {
        if ($json === null) {
            return [];
        }

        $rows = [];
        if (is_array($json['data'] ?? null)) {
            $rows = $json['data'];
        } elseif (is_array($json['rajaongkir']['results'] ?? null)) {
            foreach ($json['rajaongkir']['results'] as $result) {
                if (!is_array($result)) {
                    continue;
                }
                foreach ((array) ($result['costs'] ?? []) as $costRow) {
                    if (!is_array($costRow)) {
                        continue;
                    }
                    foreach ((array) ($costRow['cost'] ?? []) as $costValue) {
                        if (!is_array($costValue)) {
                            continue;
                        }
                        $rows[] = [
                            'code' => $result['code'] ?? '',
                            'service' => $costRow['service'] ?? '',
                            'description' => $costRow['description'] ?? '',
                            'cost' => $costValue['value'] ?? 0,
                            'etd' => $costValue['etd'] ?? '',
                        ];
                    }
                }
            }
        }

        $options = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $cost = (int) ($row['cost'] ?? 0);
            if ($cost <= 0) {
                continue;
            }
            $options[] = [
                'courier' => strtolower((string) ($row['code'] ?? $row['courier'] ?? '')),
                'service' => (string) ($row['service'] ?? $row['name'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'cost' => $cost,
                'etd' => (string) ($row['etd'] ?? ''),
                'is_fallback' => false,
            ];
        }

        return $options;
    }

    private function apiKey(): string
    {
        return trim((string) Config::get('rajaongkir.api_key', ''));
    }
}
