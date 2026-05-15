<?php

// app/Http/Controllers/Api/VehicleController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Vehicle;
use App\Support\EntityContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;

class VehicleController extends Controller
{
    public function __construct()
    {
        // Garante que apenas admin pode qualquer ação
        // $this->middleware(function ($request, $next) {
        //     if (! $request->user()->isAdmin()) {
        //         abort(403, 'Acesso negado: somente ADMIN pode gerir veículos.');
        //     }
        //     return $next($request);
        // });
        $this->middleware('auth:sanctum');
        $this->authorizeResource(Vehicle::class, 'vehicle');
    }

    /**
     * @OA\Get(
     *     path="/api/vehicles",
     *     tags={"Vehicles"},
     *     summary="Listar veículos da empresa do ADMIN",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de veículos",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/Vehicle")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function index(Request $request)
    {
        $authUser = $request->user();

        $query = EntityContext::scope(Vehicle::query(), $request);

        if ($authUser->isSuperAdmin()) {
            if ($companyId = $request->query('company_id')) {
                $query->where('company_id', $companyId);
            }
        } elseif ($authUser->company_id) {
            $query->where('company_id', $authUser->company_id);
        }

        $vehicles = $query->get();

        return response()->json($vehicles);
    }

    /**
     * @OA\Get(
     *     path="/api/vehicles/paginated",
     *     tags={"Vehicles"},
     *     summary="Listar veículos com paginação",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Quantidade de itens por página (1-100)",
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Buscar por placa, marca ou modelo",
     *         @OA\Schema(type="string", example="ABC")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista paginada de veículos",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Vehicle")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="last_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer"),
     *             @OA\Property(property="links", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function paginated(Request $request)
    {
        $this->authorize('viewAny', Vehicle::class);

        $validated = $request->validate([
            'per_page' => 'sometimes|integer|min:1|max:100',
            'search'   => 'sometimes|string|max:255',
        ]);

        $perPage = $validated['per_page'] ?? 15;
        $search = $validated['search'] ?? null;

        $companyId = $request->user()->isSuperAdmin()
            ? ($request->query('company_id') ?? null)
            : $request->user()->company_id;

        $query = EntityContext::scope(Vehicle::with(['contract', 'checklistTemplate']), $request)
            ->orderByDesc('created_at');

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        if ($search) {
            $query->where(function ($builder) use ($search) {
                $builder->where('plate', 'like', "%{$search}%")
                    ->orWhere('make', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        $paginated = $query
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json($paginated);
    }

    /**
     * @OA\Post(
     *     path="/api/vehicles",
     *     tags={"Vehicles"},
     *     summary="Criar um novo veículo",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"plate","checklist_template_id"},
     *             @OA\Property(property="plate",                 type="string", example="ABC-1234"),
     *             @OA\Property(property="make",                  type="string", example="Ford"),
     *             @OA\Property(property="model",                 type="string", example="Fiesta"),
     *             @OA\Property(property="year",                  type="integer", example=2018),
     *             @OA\Property(property="mileage",               type="integer", example=45000),
     *             @OA\Property(property="fuel_type",             type="string", example="Diesel"),
     *             @OA\Property(property="tank_capacity",         type="number", format="float", example=60),
     *             @OA\Property(property="contract_id",           type="integer", example=1),
     *             @OA\Property(property="checklist_template_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Veículo criado",
     *         @OA\JsonContent(ref="#/components/schemas/Vehicle")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(Request $request)
    {
        $authUser = $request->user();

        $data = $request->validate([
            'plate'   => 'required|string|unique:vehicles,plate',
            'make'    => 'nullable|string',
            'model'   => 'nullable|string',
            'year'    => 'nullable|digits:4|integer',
            'mileage' => 'nullable|integer',
            'fuel_type' => 'nullable|string|max:100',
            'tank_capacity' => 'nullable|numeric|min:0',
            'contract_id'           => 'nullable|exists:contracts,id',
            'checklist_template_id' => 'nullable|exists:checklist_templates,id',
            'entity_id' => [
                Rule::requiredIf(fn () => $authUser->isSuperAdmin()),
                'nullable',
                'exists:entities,id',
            ],
            'company_id' => [
                Rule::requiredIf(fn () => $authUser->isSuperAdmin()),
                'nullable',
                'exists:companies,id',
            ],
        ]);

        $entityId = EntityContext::resolve($request);
        $companyId = $authUser->isSuperAdmin()
            ? ($data['company_id'] ?? null)
            : $authUser->company_id;

        if (! $companyId) {
            throw ValidationException::withMessages([
                'company_id' => __('validation.required', ['attribute' => 'company_id']),
            ]);
        }

        $company = Company::query()->find($companyId);

        if (! $company || $company->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'company_id' => __('validation.in', ['attribute' => 'company_id']),
            ]);
        }

        if (! empty($data['contract_id'])) {
            $contract = Contract::query()->find($data['contract_id']);

            if (! $contract || $contract->entity_id !== $entityId) {
                throw ValidationException::withMessages([
                    'contract_id' => __('validation.in', ['attribute' => 'contract_id']),
                ]);
            }
        }

        if (! empty($data['checklist_template_id'])) {
            $template = ChecklistTemplate::query()->find($data['checklist_template_id']);

            if (! $template || $template->entity_id !== $entityId) {
                throw ValidationException::withMessages([
                    'checklist_template_id' => __('validation.in', ['attribute' => 'checklist_template_id']),
                ]);
            }
        }

        $data['entity_id'] = $entityId;
        $data['company_id'] = $companyId;
        $vehicle = Vehicle::create($data);

        return response()->json($vehicle, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/vehicles/{id}",
     *     tags={"Vehicles"},
     *     summary="Mostrar detalhes de um veículo",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Veículo encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/Vehicle")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(Vehicle $vehicle)
    {
        return response()->json($vehicle);
    }

    /**
     * @OA\Put(
     *     path="/api/vehicles/{id}",
     *     tags={"Vehicles"},
     *     summary="Atualizar um veículo",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="plate",                 type="string", example="ABC-9999"),
     *             @OA\Property(property="make",                  type="string", example="Chevrolet"),
     *             @OA\Property(property="model",                 type="string", example="Onix"),
     *             @OA\Property(property="year",                  type="integer", example=2020),
     *             @OA\Property(property="mileage",               type="integer", example=30000),
     *             @OA\Property(property="fuel_type",             type="string", example="Diesel"),
     *             @OA\Property(property="tank_capacity",         type="number", format="float", example=60),
     *             @OA\Property(property="contract_id",           type="integer", example=2),
     *             @OA\Property(property="checklist_template_id", type="integer", example=2)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Veículo atualizado"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $authUser = $request->user();

        $data = $request->validate([
            'plate'   => ['sometimes', 'required', 'string', Rule::unique('vehicles', 'plate')->ignore($vehicle->id)],
            'make'    => 'nullable|string',
            'model'   => 'nullable|string',
            'year'    => 'nullable|digits:4|integer',
            'mileage' => 'nullable|integer',
            'fuel_type' => 'nullable|string|max:100',
            'tank_capacity' => 'nullable|numeric|min:0',
            'contract_id'           => 'sometimes|nullable|exists:contracts,id',
            'checklist_template_id' => 'sometimes|nullable|exists:checklist_templates,id',
            'entity_id' => [
                'sometimes',
                Rule::prohibitedIf(fn () => ! $authUser->isSuperAdmin()),
                'integer',
                'exists:entities,id',
            ],
            'company_id' => [
                'sometimes',
                'nullable',
                Rule::prohibitedIf(fn () => ! $authUser->isSuperAdmin()),
                'integer',
                'exists:companies,id',
            ],
        ]);

        $entityId = $vehicle->entity_id;
        $companyId = $vehicle->company_id;

        if ($authUser->isSuperAdmin()) {
            if (array_key_exists('entity_id', $data)) {
                $entityId = EntityContext::resolve($request, true);
            }

            if (array_key_exists('company_id', $data)) {
                $companyId = $data['company_id'];
            }

            if ($companyId) {
                $company = Company::query()->find($companyId);

                if (! $company || $company->entity_id !== $entityId) {
                    throw ValidationException::withMessages([
                        'company_id' => __('validation.in', ['attribute' => 'company_id']),
                    ]);
                }
            } elseif (array_key_exists('company_id', $data)) {
                $companyId = null;
            }
        } else {
            unset($data['entity_id'], $data['company_id']);
        }

        if (array_key_exists('contract_id', $data)) {
            $contractId = $data['contract_id'] ?? null;

            if ($contractId) {
                $contract = Contract::query()->find($contractId);

                if (! $contract || $contract->entity_id !== $entityId) {
                    throw ValidationException::withMessages([
                        'contract_id' => __('validation.in', ['attribute' => 'contract_id']),
                    ]);
                }
            }
        }

        if (array_key_exists('checklist_template_id', $data)) {
            $templateId = $data['checklist_template_id'] ?? null;

            if ($templateId) {
                $template = ChecklistTemplate::query()->find($templateId);

                if (! $template || $template->entity_id !== $entityId) {
                    throw ValidationException::withMessages([
                        'checklist_template_id' => __('validation.in', ['attribute' => 'checklist_template_id']),
                    ]);
                }
            }
        }

        $data['entity_id'] = $entityId;

        if ($authUser->isSuperAdmin()) {
            $data['company_id'] = $companyId;
        }

        $vehicle->update($data);

        return response()->json($vehicle->refresh());
    }

    /**
     * @OA\Delete(
     *     path="/api/vehicles/{id}",
     *     tags={"Vehicles"},
     *     summary="Excluir um veículo",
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
    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();
        return response()->json(null, 204);
    }
}
