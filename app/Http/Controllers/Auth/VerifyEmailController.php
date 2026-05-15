<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator; // ✅
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\TesteTemplateMail;
use App\Models\User;

class VerifyEmailController extends Controller
{
    /** Handle GET /api/email/verify/{id}/{hash} */
    public function __invoke(Request $request, $id, $hash)
    {
        // 1) Assinatura/expiração (middleware 'signed' já checa, mas reforçamos):
        if (! $request->hasValidSignature()) {
            return response()->json(['message' => 'INVALID SIGNATURE'], 403);
        }

        // 2) Usuário
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'USER NOT FOUND'], 404);
        }

        // 3) Hash do e-mail precisa bater
        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json(['message' => 'INVALID HASH'], 403);
        }

        // 4) Já verificado
        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'EMAIL ALREADY VERIFIED'], 200);
        }

        // 5) Marca como verificado
        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        // 6) Resposta (pode trocar por uma view HTML se quiser)
        return response()->json(['message' => 'EMAIL VERIFIED'], 200);
    }

    /** Opcional: POST /api/email/verification-notification (reenvio) */

    /**
     * Reenvia o e-mail de verificação
     *
     * @OA\Post(
     *     path="/api/email/verification-notification",
     *     summary="Reenviar e-mail de verificação",
     *     description="Envia novamente o link de verificação para o e-mail informado",
     *     tags={"Autenticação"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="usuario@dominio.com")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Link enviado com sucesso"),
     *     @OA\Response(response=404, description="Usuário não encontrado"),
     *     @OA\Response(response=400, description="E-mail já verificado")
     * )
     */
    public function resend(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $email = $request->input('email');
        $user  = User::where('email', $email)->first();

        if (!$user) {
            return response()->json(['message' => 'USER NOT FOUND'], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'EMAIL ALREADY VERIFIED'], 400);
        }

        try {
            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(120),
                ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
            );

            Mail::to($user->email)->send(new TesteTemplateMail(
                'Verifique seu endereço de e-mail',
                'Clique no botão abaixo para confirmar seu e-mail e ativar sua conta.',
                $verificationUrl,
                'Confirmar E-mail'
            ));

            return response()->json(['message' => 'VERIFICATION LINK SENT'], 200);
        } catch (\Throwable $e) {
            Log::error('verify.resend_failed', ['email' => $email, 'err' => $e->getMessage()]);
            return response()->json(['message' => 'INTERNAL ERROR'], 500);
        }
    }
}
