<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Autenticacion centralizada en el API Gateway (RNF07).
 *
 * Verifica el JWT que emite ms-identity (HS256, mismo JWT_SECRET) en el encabezado
 * Authorization: Bearer <token>. Si es valido, guarda sus claims en la peticion para
 * que ProxyController envie X-User-Id y X-User-Role a los microservicios.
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

        $request->attributes->set('jwt', $claims);

        return $next($request);
    }
}
