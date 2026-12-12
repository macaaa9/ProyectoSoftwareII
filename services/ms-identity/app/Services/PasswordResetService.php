<?php

namespace App\Services;

use App\Models\PasswordResetCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Recuperación de contraseña (RF08) con un código que llega por correo, enviado por ms-notifications.
 * El código sirve una vez, vence y admite pocos intentos; en la base de datos solo queda su hash.
 */
class PasswordResetService
{
    public const MINUTOS = 30;
    private const INTENTOS = 5;
    private const SEGUNDOS_ENTRE_CORREOS = 60;
    private const LETRAS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // sin 0/O ni 1/I, que se confunden

    public function __construct(private NotificationClient $notifications)
    {
    }

    /** Envía un código nuevo, que anula el anterior. No informa si el correo existe: quien llama no debe saberlo. */
    public function request(string $email): void
    {
        $user = User::where('email', $email)->where('active', true)->first();

        if (! $user) {
            return;
        }

        $reciente = PasswordResetCode::where('user_id', $user->id)
            ->where('updated_at', '>', now()->subSeconds(self::SEGUNDOS_ENTRE_CORREOS))->exists();

        if ($reciente) {
            return; // evita llenarle el buzón a alguien
        }

        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= self::LETRAS[random_int(0, strlen(self::LETRAS) - 1)];
        }

        $reset = PasswordResetCode::updateOrCreate(['user_id' => $user->id], [
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::MINUTOS),
            'attempts' => 0,
        ]);

        if (! $this->notifications->sendPasswordResetCode($user, substr($code, 0, 4).'-'.substr($code, 4), self::MINUTOS)) {
            $reset->delete(); // no llegó: se puede pedir otro sin esperar
        }
    }

    /** Cambia la contraseña si el código es correcto. No distingue por qué falla, para no dar pistas. */
    public function reset(string $email, string $code, string $password): bool
    {
        $code = preg_replace('/[^0-9A-Z]/', '', strtoupper($code));

        return DB::transaction(function () use ($email, $code, $password) {
            $user = User::where('email', $email)->where('active', true)->first();
            $reset = $user ? PasswordResetCode::where('user_id', $user->id)->lockForUpdate()->first() : null;

            if (! $reset || $reset->expires_at->isPast() || $reset->attempts >= self::INTENTOS) {
                return false;
            }

            if (! Hash::check($code, $reset->code_hash)) {
                $reset->increment('attempts');

                return false;
            }

            $user->update(['password' => Hash::make($password)]);
            $reset->delete();

            return true;
        });
    }
}
