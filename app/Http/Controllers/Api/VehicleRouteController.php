<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehicleRoute;
use App\Models\Vehicle;
use App\Models\Contract;
use App\Support\EntityContext;
use App\Support\ValidatesRouteAdditionalData;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VehicleRouteController extends Controller
{
    use ValidatesRouteAdditionalData;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(VehicleRoute::class, 'route');
    }

    /**
     * @OA\Get(
     *     path="/api/routes",
     *     tags={"Routes"},
     *     summary="Listar todas as rotas de veículos",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="entity_id",
     *         in="query",
     *         description="Filtrar rotas por entidade (apenas para super administradores)",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de rotas retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/VehicleRoute")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $entityIdFilter = null;

        if ($user->isSuperAdmin()) {
            $entityValidation = Validator::make(
                ['entity_id' => $request->query('entity_id')],
                ['entity_id' => 'nullable|integer|exists:entities,id']
            )->validate();

            $entityIdFilter = $entityValidation['entity_id'] ?? null;
        }

        if (! $user->isSuperAdmin() && ! $user->company_id) {
            return response()->json([]);
        }

        $query = EntityContext::scope(
            VehicleRoute::with(['vehicle', 'user', 'contract'])->orderByDesc('start_date'),
            $request
        );

        if ($user->isSuperAdmin()) {
            if ($companyId = $request->query('company_id')) {
                $query->whereHas('vehicle', fn ($builder) => $builder->where('company_id', $companyId));
            }

            if ($entityIdFilter !== null) {
                $query->where('entity_id', $entityIdFilter);
            }
        } else {
            $query->whereHas('vehicle', fn ($builder) => $builder->where('company_id', $user->company_id));
        }

        return response()->json($query->get());
    }

    /**
     * @OA\Get(
     *     path="/api/routes/paginated",
     *     tags={"Routes"},
     *     summary="Listar rotas de veículos com paginação",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Quantidade de itens por página (1-100)",
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="vehicle_id",
     *         in="query",
     *         description="Filtrar por veículo específico",
     *         @OA\Schema(type="integer", example=3)
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="Filtrar por motorista responsável",
     *         @OA\Schema(type="integer", example=5)
     *     ),
     *     @OA\Parameter(
     *         name="contract_id",
     *         in="query",
     *         description="Filtrar por contrato associado",
     *         @OA\Schema(type="integer", example=7)
     *     ),
     *     @OA\Parameter(
     *         name="entity_id",
     *         in="query",
     *         description="Filtrar rotas por entidade (apenas para super administradores)",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Parameter(
     *         name="start_date_from",
     *         in="query",
     *         description="Filtrar rotas com início a partir desta data (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-01-01")
     *     ),
     *     @OA\Parameter(
     *         name="start_date_to",
     *         in="query",
     *         description="Filtrar rotas com início até esta data (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-12-31")
     *     ),
     *     @OA\Parameter(
     *         name="end_date_from",
     *         in="query",
     *         description="Filtrar rotas com término a partir desta data (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-01-01")
     *     ),
     *     @OA\Parameter(
     *         name="end_date_to",
     *         in="query",
     *         description="Filtrar rotas com término até esta data (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-12-31")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista paginada de rotas",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/VehicleRoute")),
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
        $this->authorize('viewAny', VehicleRoute::class);

        $validated = $request->validate([
            'per_page'        => 'sometimes|integer|min:1|max:100',
            'vehicle_id'      => 'sometimes|integer|exists:vehicles,id',
            'user_id'         => 'sometimes|integer|exists:users,id',
            'contract_id'     => 'sometimes|integer|exists:contracts,id',
            'entity_id'       => 'sometimes|integer|exists:entities,id',
            'start_date_from' => 'sometimes|date',
            'start_date_to'   => 'sometimes|date',
            'end_date_from'   => 'sometimes|date',
            'end_date_to'     => 'sometimes|date',
        ]);

        $perPage = $validated['per_page'] ?? 15;

        $user = $request->user();

        if (! $user->isSuperAdmin() && ! $user->company_id) {
            return response()->json(
                VehicleRoute::query()
                    ->whereRaw('1 = 0')
                    ->paginate($perPage)
                    ->appends($request->query())
            );
        }

        $query = EntityContext::scope(
            VehicleRoute::with(['vehicle', 'user', 'contract'])->orderByDesc('created_at'),
            $request
        );

        if ($user->isSuperAdmin()) {
            if ($companyId = $request->query('company_id')) {
                $query->whereHas('vehicle', fn ($builder) => $builder->where('company_id', $companyId));
            }

            if (isset($validated['entity_id'])) {
                $query->where('entity_id', $validated['entity_id']);
            }
        } else {
            $query->whereHas('vehicle', fn ($builder) => $builder->where('company_id', $user->company_id));
        }

        if (isset($validated['vehicle_id'])) {
            $query->where('vehicle_id', $validated['vehicle_id']);
        }

        if (isset($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        if (isset($validated['contract_id'])) {
            $query->where('contract_id', $validated['contract_id']);
        }

        if (isset($validated['start_date_from'])) {
            $query->where('start_date', '>=', Carbon::parse($validated['start_date_from'])->startOfDay());
        }

        if (isset($validated['start_date_to'])) {
            $query->where('start_date', '<=', Carbon::parse($validated['start_date_to'])->endOfDay());
        }

        if (isset($validated['end_date_from'])) {
            $query->whereNotNull('end_date')
                ->where('end_date', '>=', Carbon::parse($validated['end_date_from'])->startOfDay());
        }

        if (isset($validated['end_date_to'])) {
            $query->whereNotNull('end_date')
                ->where('end_date', '<=', Carbon::parse($validated['end_date_to'])->endOfDay());
        }

        $paginated = $query
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json($paginated);
    }

    /**
     * @OA\Post(
     *     path="/api/routes",
     *     tags={"Routes"},
     *     summary="Criar uma nova rota de veículo",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"vehicle_id","start_date","origin","destination","mileage_start"},
     *             @OA\Property(property="vehicle_id",     type="integer", format="int64", example=1),
     *             @OA\Property(property="contract_id",   type="integer", format="int64", example=10, nullable=true),
     *             @OA\Property(property="start_date",     type="string",  format="date-time", example="2025-05-11T08:00:00Z"),
     *             @OA\Property(property="end_date",       type="string",  format="date-time", example="2025-05-11T12:00:00Z"),
     *             @OA\Property(property="origin",         type="string",  example="Depósito"),
     *             @OA\Property(property="destination",    type="string",  example="Cliente X"),
     *             @OA\Property(property="mileage_start",  type="integer", example=10000),
     *             @OA\Property(property="mileage_end",    type="integer", example=10050),
     *             @OA\Property(property="opening_additional_data", type="object", example={"recebedor":"Fulano"}),
     *             @OA\Property(property="closing_additional_data", type="object", example={"numero_passageiras":40})
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Rota criada",
     *         @OA\JsonContent(ref="#/components/schemas/VehicleRoute")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        if (! $request->filled('uuid') && is_string($request->input('client_uuid'))) {
            $request->merge(['uuid' => $request->input('client_uuid')]);
        }

        $entityId = EntityContext::resolve($request, $request->user()->isSuperAdmin());

        $uuidData = $request->validate([
            'uuid' => ['required', 'uuid'],
        ]);

        $existingRoute = VehicleRoute::query()
            ->where('entity_id', $entityId)
            ->where('client_uuid', $uuidData['uuid'])
            ->first();

        if ($existingRoute) {
            return response()->json($existingRoute->load(['vehicle', 'user', 'contract']), 200);
        }

        $data = $request->validate([
            'uuid' => [
                'required',
                'uuid',
                Rule::unique('vehicle_routes', 'client_uuid')->where(fn ($query) => $query->where('entity_id', $entityId)),
            ],
            'vehicle_id'    => 'required|exists:vehicles,id',
            'contract_id'   => 'nullable|exists:contracts,id',
            'start_date'    => 'required|date',
            'end_date'      => 'nullable|date',
            'origin'        => 'required|string',
            'destination'   => 'required|string',
            'mileage_start' => 'required|integer',
            'mileage_end'   => 'nullable|integer',
            'opening_additional_data' => 'nullable|array',
            'closing_additional_data' => 'nullable|array',
        ]);

        $vehicle = Vehicle::with('contract')->findOrFail($data['vehicle_id']);
        $contract = $vehicle->contract;

        if ($vehicle->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'vehicle_id' => __('validation.in', ['attribute' => 'vehicle_id']),
            ]);
        }

        $vehicleContractId = optional($contract)->id;
        $contractId = $data['contract_id'] ?? null;

        if ($contractId && $vehicleContractId && $contractId !== $vehicleContractId) {
            throw ValidationException::withMessages([
                'contract_id' => ['O contrato informado não corresponde ao contrato associado ao veículo.'],
            ]);
        }

        if (! $contractId && $vehicleContractId) {
            $contractId = $vehicleContractId;
        } elseif ($contractId && (! $contract || $contract->id !== $contractId)) {
            $contract = Contract::find($contractId);
        }

        $data['contract_id'] = $contractId;

        $data['opening_additional_data'] = $this->prepareAdditionalData(
            $contract,
            $data['opening_additional_data'] ?? [],
            'opening'
        );

        $data['closing_additional_data'] = $this->prepareAdditionalData(
            $contract,
            $data['closing_additional_data'] ?? [],
            'closing',
            false
        );

        if ($contract && $contract->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'contract_id' => __('validation.in', ['attribute' => 'contract_id']),
            ]);
        }

        $data['user_id'] = $request->user()->id;
        $data['entity_id'] = $entityId;
        $data['client_uuid'] = $data['uuid'];
        $data['start_date'] = $this->normalizeRouteDateTime($data['start_date']);
        $data['end_date'] = isset($data['end_date']) && $data['end_date']
            ? $this->normalizeRouteDateTime($data['end_date'])
            : null;
        unset($data['uuid']);
        $route = VehicleRoute::create($data);

        return response()->json($route->load(['vehicle', 'user', 'contract']), 201);
    }

    /**
     * @OA\Get(
     *     path="/api/routes/{id}",
     *     tags={"Routes"},
     *     summary="Mostrar detalhes de uma rota",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true,
     *         @OA\Schema(type="integer", format="int64", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Rota encontrada",
     *         @OA\JsonContent(ref="#/components/schemas/VehicleRoute")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(VehicleRoute $route)
    {
        return response()->json($route->load(['vehicle', 'user', 'contract']));
    }

    /**
     * @OA\Put(
     *     path="/api/routes/{id}",
     *     tags={"Routes"},
     *     summary="Atualizar uma rota de veículo",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", format="int64", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="end_date",      type="string",  format="date-time"),
     *             @OA\Property(property="origin",        type="string"),
     *             @OA\Property(property="destination",   type="string"),
     *             @OA\Property(property="mileage_end",   type="integer"),
     *             @OA\Property(property="opening_additional_data", type="object"),
     *             @OA\Property(property="closing_additional_data", type="object"),
     *             @OA\Property(property="contract_id",   type="integer", format="int64", nullable=true)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Rota atualizada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(Request $request, VehicleRoute $route)
    {
        $route->loadMissing(['vehicle', 'contract']);

        $data = $request->validate([
            'end_date'      => 'sometimes|date',
            'origin'        => 'sometimes|required|string',
            'destination'   => 'sometimes|required|string',
            'mileage_end'   => 'nullable|integer',
            'opening_additional_data' => 'nullable|array',
            'closing_additional_data' => 'nullable|array',
            'contract_id'   => 'sometimes|nullable|exists:contracts,id',
        ]);

        $vehicleContractId = optional($route->vehicle)->contract_id;
        $contract = $route->contract ?? optional($route->vehicle)->contract;

        $entityId = $route->entity_id;

        if ($request->has('contract_id')) {
            $contractId = $data['contract_id'] ?? null;

            if ($contractId && $vehicleContractId && $contractId !== $vehicleContractId) {
                throw ValidationException::withMessages([
                    'contract_id' => ['O contrato informado não corresponde ao contrato associado ao veículo.'],
                ]);
            }

            if ($contractId) {
                $contract = Contract::find($contractId);

                if (! $contract || $contract->entity_id !== $entityId) {
                    throw ValidationException::withMessages([
                        'contract_id' => __('validation.in', ['attribute' => 'contract_id']),
                    ]);
                }
            } else {
                $contract = null;
            }
        } else {
            unset($data['contract_id']);
        }

        if ($request->has('opening_additional_data')) {
            $openingPayload = $request->input('opening_additional_data');
            $data['opening_additional_data'] = is_null($openingPayload)
                ? null
                : $this->prepareAdditionalData($contract, $openingPayload, 'opening');
        }

        if ($request->has('closing_additional_data')) {
            $closingPayload = $request->input('closing_additional_data');
            $data['closing_additional_data'] = is_null($closingPayload)
                ? null
                : $this->prepareAdditionalData($contract, $closingPayload, 'closing');
        }

        if (array_key_exists('end_date', $data) && $data['end_date']) {
            $data['end_date'] = $this->normalizeRouteDateTime($data['end_date']);
        }

        $route->update($data);
        return response()->json($route->load(['vehicle', 'user', 'contract']));
    }

    /**
     * @OA\Delete(
     *     path="/api/routes/{id}",
     *     tags={"Routes"},
     *     summary="Excluir uma rota de veículo",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", format="int64", example=1)
     *     ),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(VehicleRoute $route)
    {
        $route->delete();
        return response()->json(null, 204);
    }

    private function normalizeRouteDateTime(string $value): string
    {
        return Carbon::parse($value)->format('Y-m-d H:i:s');
    }
}
