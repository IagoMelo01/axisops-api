<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRefuelRequest;
use App\Http\Requests\UpdateRefuelRequest;
use App\Models\Refuel;
use App\Support\EntityContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenApi\Annotations as OA;

class RefuelController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(Refuel::class, 'refuel');
    }

    /**
     * @OA\Get(
     *     path="/api/refuels",
     *     tags={"Refuels"},
     *     summary="Listar abastecimentos da empresa",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de abastecimentos",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Refuel"))
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $entityId = EntityContext::resolve($request);

        $companyId = $request->user()->isSuperAdmin()
            ? $request->query('company_id')
            : $request->user()->company_id;

        $query = Refuel::with(['vehicle', 'user'])
            ->where('entity_id', $entityId)
            ->orderByDesc('refueled_at');

        if ($companyId) {
            $query->whereHas('vehicle', fn ($builder) => $builder->where('company_id', $companyId));
        }

        $refuels = $query->get();

        return response()->json($refuels);
    }

    /**
     * @OA\Get(
     *     path="/api/refuels/paginated",
     *     tags={"Refuels"},
     *     summary="Listar abastecimentos com paginação",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Número da página a ser retornada",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Quantidade de registros por página (máx. 100)",
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="vehicle_id",
     *         in="query",
     *         description="Filtrar abastecimentos por veículo",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista paginada de abastecimentos",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Refuel")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="last_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer"),
     *             @OA\Property(property="links", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function paginated(Request $request)
    {
        $this->authorize('viewAny', Refuel::class);

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $entityId = EntityContext::resolve($request);

        $companyId = $request->user()->isSuperAdmin()
            ? $request->query('company_id')
            : $request->user()->company_id;

        $query = Refuel::with(['vehicle', 'user'])
            ->where('entity_id', $entityId)
            ->orderByDesc('created_at');

        if ($companyId) {
            $query->whereHas('vehicle', fn ($builder) => $builder->where('company_id', $companyId));
        }

        if ($vehicleId = $request->query('vehicle_id')) {
            $query->where('vehicle_id', $vehicleId);
        }

        $paginated = $query
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json($paginated);
    }

    /**
     * @OA\Post(
     *     path="/api/refuels",
     *     tags={"Refuels"},
     *     summary="Registrar um abastecimento",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"vehicle_id","refueled_at","litres","total_amount"},
     *             @OA\Property(property="vehicle_id", type="integer", example=1),
     *             @OA\Property(property="refueled_at", type="string", format="date", example="2025-06-01"),
     *             @OA\Property(property="litres", type="number", format="float", example=60.5),
     *             @OA\Property(property="station", type="string", example="Posto Central"),
     *             @OA\Property(property="fuel_type", type="string", example="Diesel S10"),
     *             @OA\Property(property="recorded_km", type="integer", example=105000),
     *             @OA\Property(property="total_amount", type="number", format="float", example=420.00)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Abastecimento criado", @OA\JsonContent(ref="#/components/schemas/Refuel")),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreRefuelRequest $request): JsonResponse
    {
        $data = $request->validated();
        $entityId = EntityContext::resolve($request);

        $existingRefuel = Refuel::query()
            ->where('entity_id', $entityId)
            ->where('client_uuid', $data['uuid'])
            ->with(['vehicle', 'user'])
            ->first();

        if ($existingRefuel) {
            return response()->json($existingRefuel, 200);
        }

        Validator::make(
            ['uuid' => $data['uuid']],
            [
                'uuid' => [
                    'required',
                    'uuid',
                    Rule::unique('refuels', 'client_uuid')->where(fn ($query) => $query->where('entity_id', $entityId)),
                ],
            ]
        )->validate();

        $data['client_uuid'] = $data['uuid'];
        unset($data['uuid']);
        $data['user_id'] = $request->user()->id;
        $data['entity_id'] = $entityId;

        $refuel = Refuel::create($data)->load(['vehicle', 'user']);

        return response()->json($refuel, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/refuels/{id}",
     *     tags={"Refuels"},
     *     summary="Exibir detalhes de um abastecimento",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *     @OA\Response(response=200, description="Abastecimento encontrado", @OA\JsonContent(ref="#/components/schemas/Refuel")),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(Refuel $refuel)
    {
        return response()->json($refuel->load(['vehicle', 'user']));
    }

    /**
     * @OA\Put(
     *     path="/api/refuels/{id}",
     *     tags={"Refuels"},
     *     summary="Atualizar um abastecimento",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="vehicle_id", type="integer", example=1),
     *             @OA\Property(property="refueled_at", type="string", format="date"),
     *             @OA\Property(property="litres", type="number", format="float", example=60.5),
     *             @OA\Property(property="station", type="string"),
     *             @OA\Property(property="fuel_type", type="string", example="Diesel"),
     *             @OA\Property(property="recorded_km", type="integer", example=105200),
     *             @OA\Property(property="total_amount", type="number", format="float", example=410.00)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Abastecimento atualizado"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateRefuelRequest $request, Refuel $refuel)
    {
        $refuel->update($request->validated());

        return response()->json($refuel->load(['vehicle', 'user']));
    }

    /**
     * @OA\Delete(
     *     path="/api/refuels/{id}",
     *     tags={"Refuels"},
     *     summary="Remover um abastecimento",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(Refuel $refuel)
    {
        $refuel->delete();

        return response()->json(null, 204);
    }
}
