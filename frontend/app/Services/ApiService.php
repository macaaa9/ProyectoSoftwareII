<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ApiService
{
    protected $gateway;

    public function __construct()
    {
            $this->gateway = rtrim(
            config('services.papiers.gateway_url', 'http://127.0.0.1:8000'),
            '/'
        );
    }

    public function get($endpoint, $token = null)
    {
        return $this->request('GET', $endpoint, [], $token);
    }

    public function post($endpoint, $data = [], $token = null)
    {
        return $this->request('POST', $endpoint, $data, $token);
    }

    public function put($endpoint, $data = [], $token = null)
    {
        return $this->request('PUT', $endpoint, $data, $token);
    }

    public function patch($endpoint, $data = [], $token = null)
    {
        return $this->request('PATCH', $endpoint, $data, $token);
    }

    public function delete($endpoint, $token = null)
    {
        return $this->request('DELETE', $endpoint, [], $token);
    }

    private function request($method, $endpoint, $data = [], $token = null)
    {
        $request = Http::acceptJson()
            ->timeout(15);

        if ($token) {
            $request = $request->withToken($token);
        }

        $url = $this->gateway . '/api/' . ltrim($endpoint, '/');

        // Con GET/DELETE sin datos no se pasa el segundo argumento: un array vacio
        // reemplazaria el query string de la URL (?estado=...&pagina=...) y se perderian los filtros.
        if (in_array($method, ['GET', 'DELETE'], true) && empty($data)) {
            return $request->{$method}($url);
        }

        return $request->{$method}($url, $data);
    }
}
