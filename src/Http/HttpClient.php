<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Http;

use CurlHandle;
use RuntimeException;

/**
 * Small cURL wrapper for server-to-server calls (DOKU, RajaOngkir).
 */
final class HttpClient
{
    /**
     * @param list<string> $headers
     */
    public function send(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 20): HttpResponse
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Unable to initialize cURL.');
        }

        $responseHeaders = [];
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $curl, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $name = strtolower(trim($parts[0]));
                    $value = trim($parts[1]);
                    // Combine duplicate headers (HTTP allows comma-joining) so no value is lost.
                    if (isset($responseHeaders[$name])) {
                        $responseHeaders[$name] .= ', ' . $value;
                    } else {
                        $responseHeaders[$name] = $value;
                    }
                }

                return strlen($line);
            },
        ]);

        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($handle);
        if ($raw === false) {
            $error = curl_error($handle);
            throw new RuntimeException('HTTP request failed: ' . ($error !== '' ? $error : 'unknown cURL error'));
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        return new HttpResponse($status, $responseHeaders, (string) $raw);
    }
}
