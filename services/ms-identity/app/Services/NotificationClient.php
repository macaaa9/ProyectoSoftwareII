<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

// Llamada REST a ms-notifications, que es quien envía los correos
class NotificationClient
{
    public function sendPasswordResetCode(User $user, string $code, int $minutes): bool
    {
        $url = rtrim(config('services.notifications.url'), '/').'/api/emails/password-reset';

        try {
            Http::acceptJson()->timeout(10)->post($url, [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'code' => $code,
                'minutes' => $minutes,
            ])->throw();

            return true;
        } catch (Throwable $e) {
            // Sin el mensaje de la excepción, que podría incluir datos de la petición
            Log::error('No se pudo enviar el correo de recuperación', ['user_id' => $user->id, 'error' => $e::class]);

            return false;
        }
    }
}
