<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Exige un token vigente: firma válida, no anulado al cerrar sesión, y de un usuario activo cuya
 * contraseña, rol y estado no han cambiado desde que se emitió.
 */
class VerifyJwt
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $claims = $this->jwt->decode((string) $request->bearerToken());
        } catch (Throwable $e) {
            return $this->rechazar();
        }

        $user = User::with('role')->find($claims->sub ?? 0);

        if (! $user || ! $user->active
            || $user->token_version !== (int) ($claims->ver ?? 0)
            || DB::table('revoked_tokens')->where('jti', $claims->jti ?? '')->exists()) {
            return $this->rechazar();
        }

        $request->attributes->set('jwt', $claims);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function rechazar(): Response
    {
        return response()->json(['message' => 'La sesión ya no es válida. Inicie sesión de nuevo.'], 401);
    }
}
