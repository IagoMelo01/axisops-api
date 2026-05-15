<?php

// app/Http/Controllers/Api/ChecklistController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Checklist;
use App\Models\Vehicle;
use App\Support\EntityContext;
use App\Support\ParsesBase64Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;


class ChecklistController extends Controller
{
    use ParsesBase64Photo;

    public function __construct()
    {
        // Apenas ADMIN pode criar checklists
        // $this->middleware(function ($request, $next) {
        //     if (! $request->user()->isAdmin()) {
        //         abort(403, 'Acesso negado: somente ADMIN pode criar checklists.');
        //     }
        //     return $next($request);
        // })->only('store');

        $this->middleware('auth:sanctum');
        $this->authorizeResource(Checklist::class, 'checklist');
    }


    /**
     * @OA\Get(
     *     path="/api/checklists",
     *     tags={"Checklists"},
     *     summary="Listar todas as instâncias de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de checklists retornada",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/Checklist")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function index(Request $request)
    {
        // opcional: filtrar por empresa do usuário ou por query string
        $query = EntityContext::scope(Checklist::query()->orderByDesc('created_at'), $request);

        // Exemplo: filtrar por vehicle_id se passado
        if ($vehicleId = $request->query('vehicle_id')) {
            $query->where('vehicle_id', $vehicleId);
        }

        return response()->json($query->get());
    }

    /**
     * @OA\Get(
     *     path="/api/checklists/paginated",
     *     tags={"Checklists"},
     *     summary="Listar checklists com paginação",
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
     *         description="Filtrar por veículo específico",
     *         @OA\Schema(type="integer", example=5)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista paginada de checklists",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Checklist")),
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
        $this->authorize('viewAny', Checklist::class);

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $query = EntityContext::scope(Checklist::query()->orderByDesc('created_at'), $request);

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
     *     path="/api/checklists",
     *     tags={"Checklists"},
     *     summary="Criar uma nova instância de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"vehicle_id","date","status","vehicle_mileage"},
     *                 @OA\Property(property="vehicle_id",         type="integer", example=1),
     *                 @OA\Property(property="date",               type="string", format="date", example="2025-05-14"),
     *                 @OA\Property(property="status",             type="string", enum={"OK","NOT_OK","DAMAGED"}, example="OK"),
     *                 @OA\Property(property="observations",       type="string", example="Sem observações"),
     *                 @OA\Property(property="vehicle_mileage",    type="integer", example=45000),
     *                 @OA\Property(property="photo_odometer",     type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Checklist criado",
     *         @OA\JsonContent(ref="#/components/schemas/Checklist")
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

        $this->mergeBase64OdometerPhoto($request);

        $uuidData = $request->validate([
            'uuid' => ['required', 'uuid'],
        ]);

        $entityId = EntityContext::resolve($request);

        $existingChecklist = Checklist::query()
            ->where('entity_id', $entityId)
            ->where('client_uuid', $uuidData['uuid'])
            ->first();

        if ($existingChecklist) {
            $existingChecklist->odometer_photo_url = $existingChecklist->odometer_photo_path
                ? asset('storage/' . $existingChecklist->odometer_photo_path)
                : null;

            return response()->json($existingChecklist, 200);
        }

        $data = $request->validate([
            'uuid' => [
                'required',
                'uuid',
                Rule::unique('checklists', 'client_uuid')->where(fn ($query) => $query->where('entity_id', $entityId)),
            ],
            'vehicle_id' => 'required|exists:vehicles,id',
            'date' => 'required|date',
            'status' => ['required', Rule::in(['OK', 'NOT_OK', 'DAMAGED'])],
            'observations' => 'nullable|string',
            'vehicle_mileage' => 'required|numeric',
            'photo_odometer' => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif|max:5120',
            'entity_id' => 'sometimes|integer|exists:entities,id',
        ]);

        if ($request->hasFile('photo_odometer')) {
            $data['odometer_photo_path'] = $request
                ->file('photo_odometer')
                ->store('checklist_odometer', 'public');
        }

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        if ($vehicle->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'vehicle_id' => __('validation.in', ['attribute' => 'vehicle_id']),
            ]);
        }

        $data['client_uuid'] = $data['uuid'];
        unset($data['uuid']);
        $data['checklist_template_id'] = $vehicle->checklist_template_id;
        $data['user_id'] = $request->user()->id;
        $data['entity_id'] = $entityId;

        $checklist = Checklist::create($data);

        $checklist->odometer_photo_url = $checklist->odometer_photo_path
            ? asset('storage/' . $checklist->odometer_photo_path)
            : null;

        return response()->json($checklist, 201);
    }
    /**
     * @OA\Put(
     *     path="/api/checklists/{id}",
     *     tags={"Checklists"},
     *     summary="Atualizar instância de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="date",            type="string", format="date", example="2025-05-14"),
     *                 @OA\Property(property="status",          type="string", enum={"OK","NOT_OK","DAMAGED"}, example="NOT_OK"),
     *                 @OA\Property(property="observations",    type="string", example="Tudo ok"),
     *                 @OA\Property(property="vehicle_mileage", type="integer", example=46000),
     *                 @OA\Property(property="photo_odometer",  type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Checklist atualizado"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(Request $request, Checklist $checklist)
    {
        $this->mergeBase64OdometerPhoto($request);

        // 1) Validações básicas
        $data = $request->validate([
            'date'                   => 'sometimes|required|date',
            'status'                 => ['sometimes', 'required', Rule::in(['OK', 'NOT_OK', 'DAMAGED'])],
            'observations'           => 'nullable|string',
            'vehicle_mileage'        => 'sometimes|required|numeric',
            'photo_odometer'         => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif|max:5120',
        ]);

        // 2) Se enviou nova foto, processa igual no store
        if ($request->hasFile('photo_odometer')) {
            $data['odometer_photo_path'] = $request
                ->file('photo_odometer')
                ->store('checklist_odometer', 'public');
        }
        
        // 3) Atualiza e retorna
        $checklist->update($data);
        $checklist->odometer_photo_url = $checklist->odometer_photo_path
            ? asset('storage/' . $checklist->odometer_photo_path)
            : null;

        return response()->json($checklist);
    }

    /**
     * @OA\Get(
     *     path="/api/checklists/{id}",
     *     tags={"Checklists"},
     *     summary="Obter detalhes de uma instância de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Checklist encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/Checklist")
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(Checklist $checklist)
    {
        return response()->json($checklist);
    }

    // public function update(Request $request, Checklist $checklist)
    // {
    //     $data = $request->validate([
    //         'date'         => 'sometimes|required|date',
    //         'status'       => ['sometimes', 'required', Rule::in(['OK', 'NOT_OK', 'DAMAGED'])],
    //         'observations' => 'nullable|string',
    //     ]);

    //     $checklist->update($data);
    //     return response()->json($checklist);
    // }

    /**
     * @OA\Delete(
     *     path="/api/checklists/{id}",
     *     tags={"Checklists"},
     *     summary="Excluir instância de checklist",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(response=204, description="No Content"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function destroy(Checklist $checklist)
    {
        $checklist->delete();
        return response()->json(null, 204);
    }

    private function mergeBase64OdometerPhoto(Request $request): void
    {
        if ($request->hasFile('photo_odometer')) {
            return;
        }

        $file = $this->convertBase64PhotoToUploadedFile($request->input('photo_odometer'));

        if (! $file) {
            return;
        }

        $request->merge(['photo_odometer' => $file]);
        $request->files->set('photo_odometer', $file);
    }
}

