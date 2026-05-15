<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use App\Mail\TesteTemplateMail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    //
    /**
     * @OA\Post(
     *     path="/api/forgot-password",
     *     tags={"Auth"},
     *     summary="Enviar e-mail com link para reset de senha",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", example="joao@exemplo.com")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Link enviado para o e-mail"),
     *     @OA\Response(response=422, description="Erro de validação")
     * )
     */
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = \App\Models\User::where('email', $request->email)->first();

        $response = ['message' => 'Se o e-mail estiver cadastrado, enviaremos um link de redefinição.'];

        if (! $user) {
            return response()->json($response);
        }

        // 1) cria um token no password broker
        $token = Password::getRepository()->create($user);

        // 2) monta link de reset (frontend ou rota API)
        $resetUrl = config('app.frontend_url', env('APP_URL'))
            . "/reset-password?token={$token}&email={$user->email}";

        // 3) envia e-mail usando seu template
        Mail::to($user->email)
            ->send(new TesteTemplateMail(
                'Redefinição de Senha',
                'Recebemos um pedido para redefinir a sua senha. Clique no botão abaixo para continuar.',
                $resetUrl,
                'Redefinir Senha'
            ));

        return response()->json($response);
    }

    // 2) Reseta a senha usando token

    /**
     * @OA\Post(
     *     path="/api/reset-password",
     *     tags={"Auth"},
     *     summary="Resetar senha usando token de e-mail",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"token","email","password","password_confirmation"},
     *             @OA\Property(property="token", type="string", example="token-abc123"),
     *             @OA\Property(property="email", type="string", example="joao@exemplo.com"),
     *             @OA\Property(property="password", type="string", example="novaSenha123"),
     *             @OA\Property(property="password_confirmation", type="string", example="novaSenha123")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Senha alterada com sucesso"),
     *     @OA\Response(response=422, description="Erro de validação ou token inválido")
     * )
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => 'required|string|confirmed|min:8',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => bcrypt($password)
                ])->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => __($status)]);
        }

        throw ValidationException::withMessages([
            'email' => [trans($status)],
        ]);
    }


    /**
     * @OA\Post(
     *   path="/api/forgot-password",
     *   tags={"Auth"},
     *   summary="Enviar link de redefinição de senha",
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"email"},
     *       @OA\Property(property="email", type="string", example="joao@exemplo.com")
     *     )
     *   ),
     *   @OA\Response(response=200, description="Link enviado por e-mail"),
     *   @OA\Response(response=422, description="Erro de validação")
     * )
     */

    /**
     * @OA\Post(
     *   path="/api/reset-password",
     *   tags={"Auth"},
     *   summary="Redefinir senha usando token",
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"token","email","password","password_confirmation"},
     *       @OA\Property(property="token", type="string", example="token123"),
     *       @OA\Property(property="email", type="string", example="joao@exemplo.com"),
     *       @OA\Property(property="password", type="string", example="novaSenha123"),
     *       @OA\Property(property="password_confirmation", type="string", example="novaSenha123")
     *     )
     *   ),
     *   @OA\Response(response=200, description="Senha redefinida com sucesso"),
     *   @OA\Response(response=422, description="Erro de validação")
     * )
     */

    /**
     * @OA\Post(
     *   path="/api/register",
     *   tags={"Auth"},
     *   summary="Registrar e enviar e-mail de verificação",
     *   ...
     * )
     */

    /**
     * @OA\Get(
     *   path="/api/email/verify/{id}/{hash}",
     *   security={{}},
     *   tags={"Auth"},
     *   summary="Verificar e-mail com link assinado",
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Parameter(name="hash", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="E-mail verificado com sucesso"),
     *   @OA\Response(response=403, description="Link inválido ou expirado")
     * )
     */
}
