<?php

// app/Http/Controllers/Api/UserController.php
namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Company;
use App\Models\User;
use App\Support\EntityContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;


class UserController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(User::class, 'user');
    }

    /**
     * @OA\Get(
     *     path="/api/users",
     *     tags={"Users"},
     *     summary="Listar todos os usuários da empresa",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de usuários retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function index(Request $request)
    {
        $authUser = $request->user();

        $query = EntityContext::scope(User::query(), $request);

        if ($authUser->isSuperAdmin()) {
            if ($companyId = $request->query('company_id')) {
                $query->where('company_id', $companyId);
            }
        } elseif ($authUser->entity_id) {
            $query->where('entity_id', $authUser->entity_id);
        }

        $users = $query->get();

        return response()->json($users);
    }

    /**
     * @OA\Post(
     *     path="/api/users",
     *     tags={"Users"},
     *     summary="Criar um novo usuário",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","email","password","role"},
     *             @OA\Property(property="name", type="string", example="João Silva"),
     *             @OA\Property(property="email", type="string", example="joao@exemplo.com"),
     *             @OA\Property(property="password", type="string", example="secret123"),
     *             @OA\Property(property="password_confirmation", type="string", example="secret123"),
     *             @OA\Property(property="role", type="string", enum={"ADMIN","DRIVER","MECHANIC"}, example="DRIVER")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Usuário criado",
     *         @OA\JsonContent(ref="#/components/schemas/User")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $authUser = $request->user();

        $entityId = EntityContext::resolve($request);
        $companyId = $authUser->isSuperAdmin()
            ? ($data['company_id'] ?? null)
            : $authUser->company_id;

        if ($companyId) {
            $company = Company::query()->find($companyId);

            if (! $company) {
                throw ValidationException::withMessages([
                    'company_id' => __('validation.exists', ['attribute' => 'company_id']),
                ]);
            }

            if ($company->entity_id !== $entityId) {
                throw ValidationException::withMessages([
                    'company_id' => __('validation.in', ['attribute' => 'company_id']),
                ]);
            }
        }

        $data['entity_id'] = $entityId;
        $data['company_id'] = $companyId;
        $data['role'] = UserRole::from($data['role']);
        $data['password']   = Hash::make($data['password']);

        $user = User::create($data);
        return response()->json($user, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Obter detalhes de um usuário",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true, description="ID do usuário",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Usuário encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/User")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(User $user)
    {
        return response()->json($user);
    }

    /**
     * @OA\Put(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Atualizar um usuário",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true, @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="Novo Nome"),
     *             @OA\Property(property="email", type="string", example="novo@exemplo.com"),
     *             @OA\Property(property="password", type="string", example="novasenha"),
     *             @OA\Property(property="password_confirmation", type="string", example="novasenha"),
     *             @OA\Property(property="role", type="string", example="ADMIN")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Usuário atualizado"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        if (isset($data['role'])) {
            $data['role'] = UserRole::from($data['role']);
        }
        if (! $request->user()->isSuperAdmin()) {
            unset($data['entity_id'], $data['company_id']);
        } else {
            if (array_key_exists('entity_id', $data)) {
                $data['entity_id'] = EntityContext::resolve($request, true);
            }

            if (array_key_exists('company_id', $data)) {
                $companyId = $data['company_id'];

                if ($companyId) {
                    $company = Company::query()->find($companyId);

                    if (! $company) {
                        throw ValidationException::withMessages([
                            'company_id' => __('validation.exists', ['attribute' => 'company_id']),
                        ]);
                    }

                    $targetEntity = $data['entity_id'] ?? $user->entity_id;

                    if ($company->entity_id !== $targetEntity) {
                        throw ValidationException::withMessages([
                            'company_id' => __('validation.in', ['attribute' => 'company_id']),
                        ]);
                    }
                }
            }
        }

        $user->update($data);

        return response()->json($user);
    }

    /**
     * @OA\Delete(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Excluir um usuário",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true, @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(User $user)
    {
        $user->delete();
        return response()->json(null, 204);
    }
}
