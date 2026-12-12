<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

// Llamada REST a ms-inventory para mover el stock de una recepción o de una devolución a proveedor
class InventoryClient
{
    public const APLICADA = 'aplicada';
    public const RECHAZADA = 'rechazada';
    public const SIN_RESPUESTA = 'sin_respuesta'; // no se sabe si se aplicó: hay que reintentar

    /** @return array{0: string, 1: ?string} resultado y mensaje */
    public function apply(array $payload, ?int $userId): array
    {
        $url = rtrim(config('purchase.inventory_url'), '/').'/api/inventory/operations';

        try {
            $response = Http::acceptJson()->timeout(8)
                ->withHeaders($userId ? ['X-User-Id' => (string) $userId] : [])
                ->post($url, $payload);
        } catch (ConnectionException $e) {
            return [self::SIN_RESPUESTA, null];
        }

        return match (true) {
            $response->successful() => [self::APLICADA, null],
            $response->status() === 422 => [self::RECHAZADA, $response->json('message')],
            default => [self::SIN_RESPUESTA, null],
        };
    }
}
