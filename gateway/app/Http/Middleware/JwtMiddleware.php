<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Autenticacion centralizada en el API Gateway (RNF07).
 *
 * Verifica el JWT que emite ms-identity (HS256, mismo JWT_SECRET) en el encabezado
 * Authorization: Bearer <token>. Si es valido, guarda sus claims en la peticion para
 * que ProxyController envie X-User-Id y X-User-Role a los microservicios.
 *
 * Ademas pregunta a ms-identity si la sesion sigue vigente (RF08): un token deja de servir al
 * cerrar sesion, al inactivar o eliminar al usuario, o al cambiar su contrasena o su rol.
 *
 * Uso en rutas:
 *   ->middleware('jwt')                  cualquier usuario autenticado
 *   ->middleware('jwt:Administrator')    solo los roles indicados (separados por coma)
 */
class JwtMiddleware
{
    /**
     * Rutas que no exigen token: salud y documentacion de los microservicios Flask.
     * Las usan Kubernetes, el monitoreo y Swagger, y no exponen datos del negocio.
     */
    private const RUTAS_PUBLICAS = [
        'api/reportes/health',
        'api/reportes/health/live',
        'api/reportes/docs',
        'api/reportes/openapi.yaml',
        'api/auditoria/health',
        'api/auditoria/health/live',
        'api/auditoria/docs',
        'api/auditoria/openapi.yaml',
    ];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (empty($roles) && $request->is(...self::RUTAS_PUBLICAS)) {
            return $next($request);
        }

        $secreto = config('gateway.jwt_secret');

        if (! $secreto) {
            return response()->json([
                'message' => 'El gateway no tiene JWT_SECRET configurado',
            ], 500);
        }

        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'message' => 'Token no enviado. Inicie sesion en POST /api/auth/login',
            ], 401);
        }

        try {
            $claims = JWT::decode($token, new Key($secreto, 'HS256'));
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Token invalido o expirado',
            ], 401);
        }

        if (! empty($roles) && ! in_array($claims->role ?? null, $roles, true)) {
            return response()->json([
                'message' => 'No tiene permisos para esta operacion',
                'rol_requerido' => $roles,
            ], 403);
        }

        // Una ruta puede pasar dos veces por aqui (jwt y jwt:Administrator): se pregunta una sola vez
        if (! $request->attributes->has('jwt')) {
            if ($rechazo = $this->comprobarSesion($request, $token)) {
                return $rechazo;
            }
            $request->attributes->set('jwt', $claims);
        }

        $respuesta = $next($request);

        if ($request->is('api/auth/*')) {
            $this->cache()->forget($this->clave($token));
        }

        return $respuesta;
    }

    /**
     * Las escrituras se comprueban siempre. En las consultas se recuerda la respuesta unos segundos,
     * para no duplicar el trafico hacia ms-identity.
     *
     * Si ms-identity no responde, las consultas siguen (la firma del token ya es valida), pero las
     * escrituras se rechazan.
     */
    private function comprobarSesion(Request $request, string $token): ?Response
    {
        $esConsulta = $request->isMethodSafe();

        if ($esConsulta && $this->cache()->has($this->clave($token))) {
            return null;
        }

        try {
            $estado = Http::acceptJson()->withToken($token)->timeout(5)
                ->get(rtrim(config('gateway.services.identity'), '/') . '/api/auth/session')
                ->status();
        } catch (ConnectionException $e) {
            $estado = 503;
        }

        if ($estado === 200) {
            $this->cache()->put($this->clave($token), true, config('gateway.session_ttl'));

            return null;
        }

        if ($estado === 401) {
            return response()->json([
                'message' => 'La sesion ya no es valida. Inicie sesion de nuevo.',
            ], 401);
        }

        return $esConsulta ? null : response()->json([
            'message' => 'No se pudo comprobar la sesion. Intentelo de nuevo en unos segundos.',
        ], 503);
    }

    // En archivo: la comparten los procesos de un mismo pod (CACHE_STORE es "array", que dura una peticion)
    private function cache(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store('file');
    }

    private function clave(string $token): string
    {
        return 'sesion:' . hash('sha256', $token);
    }
}
