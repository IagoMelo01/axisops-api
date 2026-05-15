<?php

// app/Http/Controllers/Auth/ResetPasswordWebController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordWebController extends Controller
{
    public function showForm(Request $request)
    {
        $token = (string) $request->query('token', '');
        $email = (string) $request->query('email', '');

        if ($token === '' || $email === '') {
            abort(404, 'Link inválido.');
        }

        $user = User::where('email', $email)->first();
        $repo = Password::getRepository(); // TokenRepositoryInterface
        $valid = $user && $repo->exists($user, $token);

        if (! $valid) {
            abort(404, 'Link inválido ou expirado.');
        }

        return view('auth.reset-password', compact('token', 'email'));
    }

    public function submit(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ], [
            'password.confirmed' => 'A confirmação da senha não confere.',
            'password.min' => 'A senha deve ter ao menos 8 caracteres.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user)); // importante
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->view('auth.reset-success');
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
