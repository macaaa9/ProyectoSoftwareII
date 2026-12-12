<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

// Llamada REST a ms-purchase, dueño de los proveedores: ¿existe y está activo?
class SupplierClient
{
    public function assertActive(int $supplierId): void
    {
        $url = rtrim(config('services.purchase.url'), '/').'/api/suppliers/'.$supplierId;

        try {
            $response = Http::acceptJson()->timeout(5)->get($url);
        } catch (ConnectionException $e) {
            $response = null;
        }

        if ($response?->status() === 404 || $response?->json('active') === false) {
            throw ValidationException::withMessages(['supplier_id' => 'El proveedor no existe o está inactivo.']);
        }

        if (! $response?->successful()) {
            throw new HttpResponseException(response()->json([
                'message' => 'No se pudo comprobar el proveedor. Inténtalo de nuevo en unos segundos.',
            ], 503));
        }
    }
}
