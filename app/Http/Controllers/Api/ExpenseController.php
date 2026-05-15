<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\Expense;
use App\Support\EntityContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenApi\Annotations as OA;

class ExpenseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(Expense::class, 'expense');
    }

    /**
     * @OA\Get(
     *     path="/api/expenses",
     *     tags={"Expenses"},
     *     summary="Listar despesas da empresa",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de despesas",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Expense"))
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        $entityId = EntityContext::resolve($request);

        $query = Expense::with(['vehicle', 'user'])
            ->where('entity_id', $entityId)
            ->orderByDesc('expense_date');

        $companyId = $request->user()->isSuperAdmin()
            ? $request->query('company_id')
            : $request->user()->company_id;

        if ($companyId) {
            $query->whereHas('vehicle', fn ($builder) => $builder->where('company_id', $companyId));
        }

        $expenses = $query->get();

        return response()->json($expenses);
    }

    /**
     * @OA\Get(
     *     path="/api/expenses/paginated",
     *     tags={"Expenses"},
     *     summary="Listar despesas com paginação",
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
     *         description="Filtrar despesas por veículo",
     *         @OA\Schema(type="integer", example=3)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista paginada de despesas",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Expense")),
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
        $this->authorize('viewAny', Expense::class);

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $entityId = EntityContext::resolve($request);

        $companyId = $request->user()->isSuperAdmin()
            ? $request->query('company_id')
            : $request->user()->company_id;

        $query = Expense::with(['vehicle', 'user'])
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
     *     path="/api/expenses",
     *     tags={"Expenses"},
     *     summary="Registrar uma nova despesa",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"vehicle_id","type","amount","expense_date"},
     *             @OA\Property(property="vehicle_id", type="integer", example=1),
     *             @OA\Property(property="type", type="string", example="maintenance"),
     *             @OA\Property(property="amount", type="number", format="float", example=250.75),
     *             @OA\Property(property="expense_date", type="string", format="date", example="2025-06-01"),
     *             @OA\Property(property="description", type="string", example="Alinhamento")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Despesa criada", @OA\JsonContent(ref="#/components/schemas/Expense")),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $data = $request->validated();
        $entityId = EntityContext::resolve($request);

        $existingExpense = Expense::query()
            ->where('entity_id', $entityId)
            ->where('client_uuid', $data['uuid'])
            ->with(['vehicle', 'user'])
            ->first();

        if ($existingExpense) {
            return response()->json($existingExpense, 200);
        }

        Validator::make(
            ['uuid' => $data['uuid']],
            [
                'uuid' => [
                    'required',
                    'uuid',
                    Rule::unique('expenses', 'client_uuid')->where(fn ($query) => $query->where('entity_id', $entityId)),
                ],
            ]
        )->validate();

        $data['client_uuid'] = $data['uuid'];
        unset($data['uuid']);
        $data['user_id'] = $request->user()->id;
        $data['entity_id'] = $entityId;

        $expense = Expense::create($data)->load(['vehicle', 'user']);

        return response()->json($expense, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/expenses/{id}",
     *     tags={"Expenses"},
     *     summary="Exibir detalhes de uma despesa",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *     @OA\Response(response=200, description="Despesa encontrada", @OA\JsonContent(ref="#/components/schemas/Expense")),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(Expense $expense)
    {
        return response()->json($expense->load(['vehicle', 'user']));
    }

    /**
     * @OA\Put(
     *     path="/api/expenses/{id}",
     *     tags={"Expenses"},
     *     summary="Atualizar uma despesa",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="vehicle_id", type="integer", example=1),
     *             @OA\Property(property="type", type="string", example="toll"),
     *             @OA\Property(property="amount", type="number", format="float", example=120.00),
     *             @OA\Property(property="expense_date", type="string", format="date"),
     *             @OA\Property(property="description", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Despesa atualizada"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(UpdateExpenseRequest $request, Expense $expense)
    {
        $expense->update($request->validated());

        return response()->json($expense->load(['vehicle', 'user']));
    }

    /**
     * @OA\Delete(
     *     path="/api/expenses/{id}",
     *     tags={"Expenses"},
     *     summary="Remover uma despesa",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(Expense $expense)
    {
        $expense->delete();

        return response()->json(null, 204);
    }
}
