<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\JwtService;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    // Contraseñas incorrectas seguidas para un mismo correo, y segundos de espera (RNF07)
    private const INTENTOS = 5;

    private const ESPERA = 60;

    public function __construct(private JwtService $jwt, private PasswordResetService $resets)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Por correo y no por IP: detrás del gateway y del frontend todos llegan con la misma.
        // También con correos que no existen, para no revelar cuáles están registrados
        $clave = 'login:'.sha1(mb_strtolower($data['email']));

        if (RateLimiter::tooManyAttempts($clave, self::INTENTOS)) {
            $segundos = RateLimiter::availableIn($clave);

            return response()->json([
                'message' => "Demasiados intentos. Espera $segundos segundos y vuelve a intentarlo.",
            ], 429, ['Retry-After' => $segundos]);
        }

        $user = User::with('role')->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($clave, self::ESPERA);

            return response()->json(['message' => 'Credenciales Invalidas'], 401);
        }

        RateLimiter::clear($clave);

        if (! $user->active) {
            return response()->json(['message' => 'Usuario Inactivo'], 403);
        }

        $result = $this->jwt->issue($user);

        return response()->json([
            'access_token' => $result['token'],
            'token_type' => 'Bearer',
            'expires_in' => $result['expires_in'],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->name,
            ],
        ]);
    }

    // GET /api/auth/session: el gateway pregunta si el token sigue vigente (lo comprueba VerifyJwt)
    public function session(): JsonResponse
    {
        return response()->json(['active' => true]);
    }

    // POST /api/auth/logout: anula solo este token; las sesiones en otros equipos siguen abiertas
    public function logout(Request $request): JsonResponse
    {
        $claims = $request->attributes->get('jwt');

        DB::table('revoked_tokens')->where('expires_at', '<', now())->delete();

        if (! empty($claims->jti)) {
            DB::table('revoked_tokens')->insertOrIgnore([
                'jti' => $claims->jti,
                'expires_at' => now()->setTimestamp($claims->exp),
            ]);
        }

        return response()->json(['message' => 'Sesión cerrada']);
    }

    // PUT /api/auth/password: cada usuario cambia la suya. Cierra sus otras sesiones y devuelve un token nuevo
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'different:current_password'],
        ], ['password.different' => 'La contraseña nueva debe ser distinta de la actual.']);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'La contraseña actual no es correcta.',
                'errors' => ['current_password' => ['La contraseña actual no es correcta.']],
            ], 422);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        $result = $this->jwt->issue($user);

        return response()->json([
            'message' => 'Contraseña actualizada',
            'access_token' => $result['token'],
            'token_type' => 'Bearer',
            'expires_in' => $result['expires_in'],
        ]);
    }

    // POST /api/auth/forgot-password: envía un código por correo. Responde igual exista o no el usuario
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $this->resets->request($data['email']);

        return response()->json(['message' => 'Si el correo está registrado, recibirás un código en unos minutos.']);
    }

    // POST /api/auth/reset-password: contraseña nueva con el código que llegó por correo
    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if (! $this->resets->reset($data['email'], $data['code'], $data['password'])) {
            return response()->json(['message' => 'El código no es válido o ya venció. Pide uno nuevo.'], 422);
        }

        return response()->json(['message' => 'Contraseña actualizada. Ya puedes iniciar sesión.']);
    }
}