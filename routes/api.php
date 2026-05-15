<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\ActivityTypeController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\{
    VehicleController,
    ChecklistController,
    VehicleRouteController,
    ExpenseController,
    RefuelController
};
use App\Http\Controllers\Api\ChecklistQuestionController;
use App\Http\Controllers\Api\ChecklistAnswerController;
use App\Http\Controllers\Api\ChecklistTemplateController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Api\EntityController;
use App\Http\Controllers\Api\OfflineSyncController;

use Illuminate\Foundation\Auth\EmailVerificationRequest;


Route::post('forgot-password',  [PasswordResetController::class, 'sendResetLink']);
Route::post('reset-password',   [PasswordResetController::class, 'resetPassword']);

Route::get('/health', function () {
    return response('conectado e funcionando', 200);
});



Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout',  [AuthController::class, 'logout']);
    Route::get('/profile',  [AuthController::class, 'profile']);
    Route::apiResource('answers', ChecklistAnswerController::class);
    Route::apiResource('companies', CompanyController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::apiResource('entities', EntityController::class);
    Route::apiResource('users', UserController::class)
        ->middleware([
            'index' => 'role:ADMIN',
            'show' => 'role:ADMIN',
            'store' => 'role:ADMIN',
            'update' => 'role:ADMIN',
            'destroy' => 'role:ADMIN',
        ]);
    Route::get('vehicles/paginated', [VehicleController::class, 'paginated']);
    Route::apiResource('vehicles', VehicleController::class);
    Route::get('checklists/paginated', [ChecklistController::class, 'paginated']);
    Route::get('expenses/paginated', [ExpenseController::class, 'paginated']);
    Route::apiResource('expenses', ExpenseController::class);
    Route::get('refuels/paginated', [RefuelController::class, 'paginated']);
    Route::apiResource('refuels', RefuelController::class);
    Route::apiResource('checklists', ChecklistController::class);
    Route::apiResource('activity-types', ActivityTypeController::class)
        ->parameters(['activity-types' => 'activity_type']);
    Route::get('activities/paginated', [ActivityController::class, 'paginated']);
    Route::post('activities/{activity}/start', [ActivityController::class, 'start']);
    Route::post('activities/{activity}/complete', [ActivityController::class, 'complete']);
    Route::post('activities/{activity}/cancel', [ActivityController::class, 'cancel']);
    Route::apiResource('activities', ActivityController::class);
    Route::get('routes/paginated', [VehicleRouteController::class, 'paginated']);
    Route::apiResource('routes', VehicleRouteController::class);
    Route::apiResource('questions', ChecklistQuestionController::class);
    Route::apiResource('checklist-templates', ChecklistTemplateController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::apiResource('cities', CityController::class);
    Route::get('contracts/{contract}/route-additional-data', [ContractController::class, 'routeAdditionalData']);
    Route::apiResource('contracts', ContractController::class);
    Route::post('/checklists/{checklist}/answers/bulk', [ChecklistAnswerController::class, 'bulkStore']);
    Route::post('sync/push', [OfflineSyncController::class, 'push']);
    Route::post('sync/push/checklists', [OfflineSyncController::class, 'pushChecklist']);
    Route::post('sync/push/checklist-answers', [OfflineSyncController::class, 'pushChecklistAnswer']);
    Route::post('sync/push/routes', [OfflineSyncController::class, 'pushRoute']);
    Route::post('sync/push/activities', [OfflineSyncController::class, 'pushActivity']);
    Route::get('sync/pull', [OfflineSyncController::class, 'pull']);
});


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// Route::get('email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
//     $request->fulfill();
//     return response()->json(['message' => 'E-mail verificado com sucesso!']);
// })->middleware(['signed'])->name('verification.verify');

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/**
 * @OA\Get(
 *     path="/api/email/verify/{id}/{hash}",
 *     summary="Verificar endereço de e-mail",
 *     description="Confirma o e-mail do usuário utilizando link assinado enviado por e-mail",
 *     tags={"Autenticação"},
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         description="ID do usuário",
 *         @OA\Schema(type="integer", example=1)
 *     ),
 *     @OA\Parameter(
 *         name="hash",
 *         in="path",
 *         required=true,
 *         description="Hash SHA1 do e-mail do usuário",
 *         @OA\Schema(type="string", example="5f2a3c1db8f09eb26957671b5b80c3d79a7a714b")
 *     ),
 *     @OA\Response(response=200, description="E-mail verificado com sucesso"),
 *     @OA\Response(response=403, description="Assinatura inválida ou link expirado"),
 *     @OA\Response(response=404, description="Usuário não encontrado")
 * )
 */
Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

/**
 * @OA\Post(
 *     path="/api/email/verification-notification",
 *     summary="Reenviar e-mail de verificação",
 *     description="Envia novamente o link de verificação de e-mail para o usuário",
 *     tags={"Autenticação"},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"email"},
 *             @OA\Property(property="email", type="string", format="email", example="usuario@dominio.com")
 *         )
 *     ),
 *     @OA\Response(response=200, description="Link de verificação enviado"),
 *     @OA\Response(response=404, description="Usuário não encontrado"),
 *     @OA\Response(response=400, description="E-mail já verificado")
 * )
 */
Route::post('/email/verification-notification', [VerifyEmailController::class, 'resend'])
    ->middleware(['throttle:6,1'])
    ->name('verification.send');
