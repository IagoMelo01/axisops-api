<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Models\City;
use App\Models\Company;
use App\Models\Contract;
use App\Support\EntityContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;

class ContractController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(Contract::class, 'contract');
    }

    // GET /api/contracts
    /**
     * @OA\Get(
     *     path="/api/contracts",
     *     tags={"Contracts"},
     *     summary="Listar todos os contratos",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de contratos retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/Contract")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $query = EntityContext::scope(Contract::query()->orderBy('name'), $request);

        return response()->json($query->get());
    }

    // GET /api/contracts/{contract}
    /**
     * @OA\Get(
     *     path="/api/contracts/{id}",
     *     tags={"Contracts"},
     *     summary="Obter detalhes de um contrato",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Contrato encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/Contract")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(Contract $contract)
    {
        return response()->json($contract);
    }

    // POST /api/contracts
    /**
     * @OA\Post(
     *     path="/api/contracts",
     *     tags={"Contracts"},
     *     summary="Criar um novo contrato",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","address","city_id","contractor_id","contracted_id"},
     *             @OA\Property(property="name",          type="string", example="Contrato A"),
     *             @OA\Property(property="address",       type="string", example="Serviços de transporte"),
     *             @OA\Property(property="city_id",       type="integer", example=1),
     *             @OA\Property(property="contractor_id", type="integer", example=1),
     *             @OA\Property(property="contracted_id", type="integer", example=2),
     *             @OA\Property(
     *                 property="route_additional_fields",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="key", type="string", example="recebedor"),
     *                     @OA\Property(property="label", type="string", example="Recebedor"),
     *                     @OA\Property(property="type", type="string", example="text"),
     *                     @OA\Property(property="stage", type="string", example="closing"),
     *                     @OA\Property(property="is_required", type="boolean", example=true),
     *                     @OA\Property(property="options", type="array", @OA\Items(type="string"))
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Contrato criado",
     *         @OA\JsonContent(ref="#/components/schemas/Contract")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreContractRequest $request)
    {
        $data = $request->validated();

        $entityId = EntityContext::resolve($request, true);

        $city = City::query()->find($data['city_id']);
        $contractor = Company::query()->find($data['contractor_id']);
        $contracted = Company::query()->find($data['contracted_id']);

        $this->ensureEntityMatch($entityId, $city?->entity_id, 'city_id');
        $this->ensureEntityMatch($entityId, $contractor?->entity_id, 'contractor_id');
        $this->ensureEntityMatch($entityId, $contracted?->entity_id, 'contracted_id');

        $data['entity_id'] = $entityId;

        $c = Contract::create($data);
        return response()->json($c, 201);
    }

    // PUT/PATCH /api/contracts/{contract}
    /**
     * @OA\Put(
     *     path="/api/contracts/{id}",
     *     tags={"Contracts"},
     *     summary="Atualizar um contrato",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name",          type="string", example="Contrato B"),
     *             @OA\Property(property="address",       type="string", example="Serviço revisado"),
     *             @OA\Property(property="city_id",       type="integer", example=2),
     *             @OA\Property(property="contractor_id", type="integer", example=1),
     *             @OA\Property(property="contracted_id", type="integer", example=3),
     *             @OA\Property(
     *                 property="route_additional_fields",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="key", type="string"),
     *                     @OA\Property(property="label", type="string"),
     *                     @OA\Property(property="type", type="string"),
     *                     @OA\Property(property="stage", type="string"),
     *                     @OA\Property(property="is_required", type="boolean"),
     *                     @OA\Property(property="options", type="array", @OA\Items(type="string"))
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Contrato atualizado"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateContractRequest $request, Contract $contract)
    {
        $data = $request->validated();

        $entityId = $contract->entity_id;

        if ($request->user()->isSuperAdmin() && array_key_exists('entity_id', $data)) {
            $entityId = EntityContext::resolve($request, true);
        }

        if (array_key_exists('city_id', $data)) {
            $city = City::query()->find($data['city_id']);
            $this->ensureEntityMatch($entityId, $city?->entity_id, 'city_id');
        }

        if (array_key_exists('contractor_id', $data)) {
            $contractor = Company::query()->find($data['contractor_id']);
            $this->ensureEntityMatch($entityId, $contractor?->entity_id, 'contractor_id');
        }

        if (array_key_exists('contracted_id', $data)) {
            $contracted = Company::query()->find($data['contracted_id']);
            $this->ensureEntityMatch($entityId, $contracted?->entity_id, 'contracted_id');
        }

        $data['entity_id'] = $entityId;

        $contract->update($data);
        return response()->json($contract);
    }

    /**
     * @OA\Get(
     *     path="/api/contracts/{id}/route-additional-data",
     *     tags={"Contracts"},
     *     summary="Listar respostas dos campos adicionais de rotas por contrato",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de rotas com respostas dos campos adicionais",
     *         @OA\JsonContent(
     *             @OA\Property(property="contract", type="object",
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="route_additional_fields", type="array", @OA\Items(type="object"))
     *             ),
     *             @OA\Property(property="routes", type="array",
     *                 @OA\Items(type="object",
     *                     @OA\Property(property="id", type="integer"),
     *                     @OA\Property(property="contract_id", type="integer", nullable=true),
     *                     @OA\Property(property="vehicle", type="object",
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="plate", type="string")
     *                     ),
     *                     @OA\Property(property="driver", type="object",
     *                         @OA\Property(property="id", type="integer"),
     *                         @OA\Property(property="name", type="string")
     *                     ),
     *                     @OA\Property(property="start_date", type="string", format="date-time"),
     *                     @OA\Property(property="end_date", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="opening_additional_data", type="object", nullable=true),
     *                     @OA\Property(property="closing_additional_data", type="object", nullable=true)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function routeAdditionalData(Request $request, Contract $contract)
    {
        $this->authorize('view', $contract);

        $routes = $contract->routes()
            ->with(['vehicle:id,plate', 'user:id,name'])
            ->orderByDesc('start_date')
            ->get();

        $response = [
            'contract' => [
                'id' => $contract->id,
                'name' => $contract->name,
                'route_additional_fields' => $contract->route_additional_fields,
            ],
            'routes' => $routes->map(function ($route) {
                return [
                    'id' => $route->id,
                    'contract_id' => $route->contract_id,
                    'vehicle' => [
                        'id' => $route->vehicle_id,
                        'plate' => optional($route->vehicle)->plate,
                    ],
                    'driver' => [
                        'id' => $route->user_id,
                        'name' => optional($route->user)->name,
                    ],
                    'start_date' => $route->start_date,
                    'end_date' => $route->end_date,
                    'opening_additional_data' => $route->opening_additional_data,
                    'closing_additional_data' => $route->closing_additional_data,
                    'created_at' => $route->created_at,
                ];
            })->values(),
        ];

        return response()->json($response);
    }

    // DELETE /api/contracts/{contract}
    /**
     * @OA\Delete(
     *     path="/api/contracts/{id}",
     *     tags={"Contracts"},
     *     summary="Excluir um contrato",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(Request $request, Contract $contract)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Somente ADMIN pode excluir contratos.');
        }
        $contract->delete();
        return response()->json(null, 204);
    }

    private function ensureEntityMatch(int $expectedEntityId, ?int $actualEntityId, string $attribute): void
    {
        if ($actualEntityId !== $expectedEntityId) {
            throw ValidationException::withMessages([
                $attribute => __('validation.in', ['attribute' => $attribute]),
            ]);
        }
    }
}
