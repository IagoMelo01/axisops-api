<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        // Sempre retorne JSON 401, não redirecione
        return response()->json([
            'message' => 'Unauthenticated or authentication failure.'
        ], 401);
    }

    protected function invalid($request, ValidationException $exception)
    {
        if ($request->is('api/*')) {
            return $this->invalidJson($request, $exception);
        }

        return parent::invalid($request, $exception);
    }
}
