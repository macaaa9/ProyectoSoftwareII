<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetMail;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Correos que piden otros microservicios. El API Gateway no publica estas rutas. */
class EmailController extends Controller
{
    // POST /api/emails/password-reset: código de recuperación, a solicitud de ms-identity (RF08)
    public function passwordReset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20'],
            'minutes' => ['required', 'integer', 'min:1'],
        ]);

        // Queda el registro del envío, pero nunca el código: /notifications lo puede leer cualquier rol
        $notification = Notification::create([
            'user_id' => $data['user_id'],
            'type' => 'password_reset',
            'title' => 'Recuperación de contraseña',
            'message' => 'Se solicitó un código para cambiar la contraseña.',
            'status' => 'pending',
        ]);

        try {
            Mail::to($data['email'])->send(new PasswordResetMail($data['name'], $data['code'], $data['minutes']));
        } catch (Throwable $e) {
            Log::error('No se pudo enviar el correo', ['notification_id' => $notification->id, 'error' => $e->getMessage()]);
            $notification->update(['status' => 'failed']);

            return response()->json(['message' => 'No se pudo enviar el correo'], 502);
        }

        $notification->update(['status' => 'sent', 'sent_at' => now()]);

        return response()->json(['message' => 'Correo enviado'], 201);
    }
}
