<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Checklist;
use App\Models\ChecklistAnswer;
use App\Models\ChecklistQuestion;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\Refuel;
use App\Models\Vehicle;
use App\Models\VehicleRoute;
use App\Support\EntityContext;
use App\Support\ParsesBase64Photo;
use App\Support\ValidatesActivityPayload;
use App\Support\ValidatesRouteAdditionalData;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;

class OfflineSyncController extends Controller
{
    use ParsesBase64Photo;
    use ValidatesActivityPayload;
    use ValidatesRouteAdditionalData;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function push(Request $request)
    {
        $entityId = EntityContext::resolve($request);

        $payload = $request->validate([
            'checklists' => 'sometimes|array|max:500',
            'checklist_answers' => 'sometimes|array|max:2000',
            'routes' => 'sometimes|array|max:500',
            'activities' => 'sometimes|array|max:500',
            'expenses' => 'sometimes|array|max:500',
            'refuels' => 'sometimes|array|max:500',
        ]);

        $results = [
            'checklists' => [],
            'checklist_answers' => [],
            'routes' => [],
            'activities' => [],
            'expenses' => [],
            'refuels' => [],
        ];

        $errors = [];
        $checklistMap = [];
        $touchedChecklistIds = [];

        $this->processBatch(
            $payload['checklists'] ?? [],
            'checklists',
            function (array $item) use ($entityId, $request, &$checklistMap): array {
                $result = $this->upsertChecklist($item, $entityId, $request);
                if (! empty($result['client_uuid'])) {
                    $checklistMap[$result['client_uuid']] = $result['id'];
                }

                return $result;
            },
            $results,
            $errors
        );

        $this->processBatch(
            $payload['checklist_answers'] ?? [],
            'checklist_answers',
            function (array $item) use ($entityId, $checklistMap, &$touchedChecklistIds): array {
                $result = $this->upsertChecklistAnswer($item, $entityId, $checklistMap);
                $touchedChecklistIds[] = $result['checklist_id'];

                return $result;
            },
            $results,
            $errors
        );

        if (! empty($touchedChecklistIds)) {
            Checklist::query()
                ->whereIn('id', array_values(array_unique($touchedChecklistIds)))
                ->get()
                ->each(function (Checklist $checklist): void {
                    $checklist->recalculateStatus();
                });
        }

        $this->processBatch(
            $payload['routes'] ?? [],
            'routes',
            function (array $item) use ($entityId, $request): array {
                return $this->upsertRoute($item, $entityId, $request);
            },
            $results,
            $errors
        );

        $this->processBatch(
            $payload['activities'] ?? [],
            'activities',
            function (array $item) use ($entityId, $request, $checklistMap): array {
                return $this->upsertActivity($item, $entityId, $request, $checklistMap);
            },
            $results,
            $errors
        );

        $this->processBatch(
            $payload['expenses'] ?? [],
            'expenses',
            function (array $item) use ($entityId, $request): array {
                return $this->upsertExpense($item, $entityId, $request);
            },
            $results,
            $errors
        );

        $this->processBatch(
            $payload['refuels'] ?? [],
            'refuels',
            function (array $item) use ($entityId, $request): array {
                return $this->upsertRefuel($item, $entityId, $request);
            },
            $results,
            $errors
        );

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'results' => $results,
            'errors' => $errors,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/sync/push/checklists",
     *     tags={"OfflineSync"},
     *     summary="Sincronizar checklist offline (fila 1 a 1)",
     *     description="Recebe um checklist por requisição e realiza upsert idempotente por client_uuid (ou id).",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"client_uuid","vehicle_id","date","status","vehicle_mileage"},
     *             @OA\Property(property="id", type="integer", example=123, nullable=true),
     *             @OA\Property(property="client_uuid", type="string", format="uuid", example="3d15e66e-cde3-4e6f-9487-e6b6d53e33d3"),
     *             @OA\Property(property="vehicle_id", type="integer", example=10),
     *             @OA\Property(property="date", type="string", format="date", example="2026-03-30"),
     *             @OA\Property(property="status", type="string", enum={"OK","NOT_OK","DAMAGED"}, example="OK"),
     *             @OA\Property(property="observations", type="string", example="Checklist offline"),
     *             @OA\Property(property="vehicle_mileage", type="number", example=123456),
     *             @OA\Property(property="photo_odometer", type="string", description="Imagem base64 (opcional)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Checklist processado",
     *         @OA\JsonContent(
     *             @OA\Property(property="server_time", type="string", format="date-time"),
     *             @OA\Property(
     *                 property="results",
     *                 type="object",
     *                 @OA\Property(
     *                     property="checklists",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=987),
     *                         @OA\Property(property="client_uuid", type="string", format="uuid"),
     *                         @OA\Property(property="status", type="string", example="created"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="checklist_answers", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="routes", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="expenses", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="refuels", type="array", @OA\Items(type="object"))
     *             ),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function pushChecklist(Request $request): JsonResponse
    {
        return $this->pushSingleResource($request, 'checklists');
    }

    /**
     * @OA\Post(
     *     path="/api/sync/push/checklist-answers",
     *     tags={"OfflineSync"},
     *     summary="Sincronizar resposta de checklist offline (fila 1 a 1)",
     *     description="Recebe uma resposta por requisição e realiza upsert idempotente por client_uuid (ou id).",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"client_uuid","question_id","answer"},
     *             @OA\Property(property="id", type="integer", example=321, nullable=true),
     *             @OA\Property(property="client_uuid", type="string", format="uuid", example="28ee02b6-aa71-4afb-b6ec-95a302bfe5ef"),
     *             @OA\Property(property="checklist_id", type="integer", example=987, nullable=true),
     *             @OA\Property(property="checklist_client_uuid", type="string", format="uuid", nullable=true),
     *             @OA\Property(property="question_id", type="integer", example=55),
     *             @OA\Property(property="answer", type="string", enum={"OK","NOT_OK","DAMAGED","NA"}, example="NOT_OK"),
     *             @OA\Property(property="comment", type="string", example="Pneu danificado"),
     *             @OA\Property(property="photo", type="string", description="Imagem base64 (opcional)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Resposta processada",
     *         @OA\JsonContent(
     *             @OA\Property(property="server_time", type="string", format="date-time"),
     *             @OA\Property(
     *                 property="results",
     *                 type="object",
     *                 @OA\Property(property="checklists", type="array", @OA\Items(type="object")),
     *                 @OA\Property(
     *                     property="checklist_answers",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=654),
     *                         @OA\Property(property="client_uuid", type="string", format="uuid"),
     *                         @OA\Property(property="checklist_id", type="integer", example=987),
     *                         @OA\Property(property="status", type="string", example="created"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="routes", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="expenses", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="refuels", type="array", @OA\Items(type="object"))
     *             ),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function pushChecklistAnswer(Request $request): JsonResponse
    {
        return $this->pushSingleResource($request, 'checklist_answers');
    }

    /**
     * @OA\Post(
     *     path="/api/sync/push/routes",
     *     tags={"OfflineSync"},
     *     summary="Sincronizar rota legada offline (fila 1 a 1)",
     *     description="Recebe uma rota legada por requisição e realiza upsert idempotente por client_uuid (ou id).",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"client_uuid","vehicle_id","start_date","origin","destination","mileage_start"},
     *             @OA\Property(property="id", type="integer", example=111, nullable=true),
     *             @OA\Property(property="client_uuid", type="string", format="uuid", example="fd5e7538-f058-4af0-8ed2-b9a3f3384a0f"),
     *             @OA\Property(property="vehicle_id", type="integer", example=10),
     *             @OA\Property(property="contract_id", type="integer", nullable=true, example=22),
     *             @OA\Property(property="start_date", type="string", format="date-time", example="2026-03-30T09:00:00-03:00"),
     *             @OA\Property(property="end_date", type="string", format="date-time", nullable=true),
     *             @OA\Property(property="origin", type="string", example="Garagem"),
     *             @OA\Property(property="destination", type="string", example="Cliente A"),
     *             @OA\Property(property="mileage_start", type="integer", example=123456),
     *             @OA\Property(property="mileage_end", type="integer", nullable=true, example=123500),
     *             @OA\Property(property="opening_additional_data", type="object", nullable=true),
     *             @OA\Property(property="closing_additional_data", type="object", nullable=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Route processada",
     *         @OA\JsonContent(
     *             @OA\Property(property="server_time", type="string", format="date-time"),
     *             @OA\Property(
     *                 property="results",
     *                 type="object",
     *                 @OA\Property(property="checklists", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="checklist_answers", type="array", @OA\Items(type="object")),
     *                 @OA\Property(
     *                     property="routes",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=432),
     *                         @OA\Property(property="client_uuid", type="string", format="uuid"),
     *                         @OA\Property(property="status", type="string", example="created"),
     *                         @OA\Property(property="updated_at", type="string", format="date-time")
     *                     )
     *                 ),
     *                 @OA\Property(property="expenses", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="refuels", type="array", @OA\Items(type="object"))
     *             ),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function pushRoute(Request $request): JsonResponse
    {
        return $this->pushSingleResource($request, 'routes');
    }

    public function pushActivity(Request $request): JsonResponse
    {
        return $this->pushSingleResource($request, 'activities');
    }

    public function pull(Request $request)
    {
        $entityId = EntityContext::resolve($request);

        $validated = $request->validate([
            'since' => 'sometimes|date',
            'limit' => 'sometimes|integer|min:1|max:2000',
        ]);

        $since = isset($validated['since'])
            ? Carbon::parse($validated['since'])
            : null;

        $limit = $validated['limit'] ?? 500;

        $loadChanges = function (string $modelClass) use ($entityId, $since, $limit) {
            $query = $modelClass::query()
                ->where('entity_id', $entityId)
                ->orderBy('updated_at')
                ->limit($limit);

            if ($since) {
                $query->where('updated_at', '>', $since);
            }

            return $query->get();
        };

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'checklists' => $loadChanges(Checklist::class),
            'checklist_answers' => $loadChanges(ChecklistAnswer::class),
            'routes' => $loadChanges(VehicleRoute::class),
            'activity_types' => $loadChanges(ActivityType::class),
            'activities' => $loadChanges(Activity::class),
            'expenses' => $loadChanges(Expense::class),
            'refuels' => $loadChanges(Refuel::class),
        ]);
    }

    private function pushSingleResource(Request $request, string $resource): JsonResponse
    {
        $item = $request->all();

        if (array_key_exists($resource, $item)) {
            return $this->push($request);
        }

        $payload = [
            $resource => [$item],
        ];

        if ($request->has('entity_id')) {
            $payload['entity_id'] = $request->input('entity_id');
        }

        $request->replace($payload);

        return $this->push($request);
    }

    private function processBatch(array $items, string $resource, callable $handler, array &$results, array &$errors): void
    {
        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                $errors[] = [
                    'resource' => $resource,
                    'index' => $index,
                    'client_uuid' => null,
                    'message' => 'Item de sincronizacao invalido.',
                    'fields' => [],
                ];

                continue;
            }

            $item = $this->normalizeSyncItemUuid($item);

            try {
                $results[$resource][] = $handler($item);
            } catch (ValidationException $exception) {
                $errors[] = [
                    'resource' => $resource,
                    'index' => $index,
                    'client_uuid' => $item['client_uuid'] ?? null,
                    'message' => $exception->getMessage(),
                    'fields' => $exception->errors(),
                ];
            } catch (\Throwable $exception) {
                report($exception);

                $errors[] = [
                    'resource' => $resource,
                    'index' => $index,
                    'client_uuid' => $item['client_uuid'] ?? null,
                    'message' => 'Falha inesperada ao sincronizar item.',
                    'fields' => [],
                ];
            }
        }
    }

    private function upsertChecklist(array $item, int $entityId, Request $request): array
    {
        $existing = $this->resolveExistingRecord(Checklist::class, $entityId, $item);

        $rules = [
            'id' => ['sometimes', 'integer', 'exists:checklists,id'],
            'client_uuid' => [$existing ? 'sometimes' : 'required', 'uuid'],
            'vehicle_id' => [$existing ? 'sometimes' : 'required', 'integer', 'exists:vehicles,id'],
            'date' => [$existing ? 'sometimes' : 'required', 'date'],
            'status' => [$existing ? 'sometimes' : 'required', Rule::in(['OK', 'NOT_OK', 'DAMAGED'])],
            'observations' => ['sometimes', 'nullable', 'string'],
            'vehicle_mileage' => [$existing ? 'sometimes' : 'required', 'numeric'],
            'photo_odometer' => ['sometimes', 'nullable', 'string'],
        ];

        $data = Validator::make($item, $rules)->validate();

        if ($existing) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', Checklist::class);
        }

        $vehicleId = $data['vehicle_id'] ?? $existing?->vehicle_id;
        $vehicle = Vehicle::query()->find($vehicleId);

        if (! $vehicle || (int) $vehicle->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'vehicle_id' => [__('validation.in', ['attribute' => 'vehicle_id'])],
            ]);
        }

        $checklist = $existing ?? new Checklist();

        $attributes = [
        ];

        if (array_key_exists('client_uuid', $data) || ! $existing) {
            $attributes['client_uuid'] = $data['client_uuid'];
        }

        if (! $existing) {
            $attributes['entity_id'] = $entityId;
            $attributes['user_id'] = $request->user()->id;
        }

        if (array_key_exists('vehicle_id', $data) || ! $existing) {
            $attributes['vehicle_id'] = $vehicle->id;
            $attributes['checklist_template_id'] = $vehicle->checklist_template_id;
        }

        $this->copyKeys($data, ['date', 'status', 'observations', 'vehicle_mileage'], $attributes);

        if (array_key_exists('photo_odometer', $item)) {
            $photoStem = $data['client_uuid'] ?? $existing?->client_uuid ?? ('checklist_' . ($existing?->id ?? Str::uuid()->toString()));
            $attributes['odometer_photo_path'] = $item['photo_odometer']
                ? $this->storeBase64Photo($item['photo_odometer'], 'checklist_odometer', $photoStem, 'photo_odometer')
                : null;
        }

        $checklist->fill($attributes);
        $checklist->save();

        return [
            'id' => $checklist->id,
            'client_uuid' => $checklist->client_uuid,
            'status' => $existing ? 'updated' : 'created',
            'updated_at' => optional($checklist->updated_at)->toIso8601String(),
        ];
    }

    private function upsertChecklistAnswer(array $item, int $entityId, array $checklistMap): array
    {
        $existing = $this->resolveExistingRecord(ChecklistAnswer::class, $entityId, $item);
        $checklistIdRule = $existing ? 'sometimes' : 'required_without:checklist_client_uuid';
        $checklistClientRule = $existing ? 'sometimes' : 'required_without:checklist_id';

        $rules = [
            'id' => ['sometimes', 'integer', 'exists:checklist_answers,id'],
            'client_uuid' => [$existing ? 'sometimes' : 'required', 'uuid'],
            'checklist_id' => [$checklistIdRule, 'nullable', 'integer', 'exists:checklists,id'],
            'checklist_client_uuid' => [$checklistClientRule, 'nullable', 'uuid'],
            'question_id' => [$existing ? 'sometimes' : 'required', 'integer', 'exists:checklist_questions,id'],
            'answer' => [$existing ? 'sometimes' : 'required', Rule::in(['OK', 'NOT_OK', 'DAMAGED', 'NA'])],
            'comment' => ['sometimes', 'nullable', 'string'],
            'photo' => ['sometimes', 'nullable', 'string'],
        ];

        $data = Validator::make($item, $rules)->validate();

        if ($existing) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', ChecklistAnswer::class);
        }

        $checklist = $this->resolveChecklistForAnswer($data, $entityId, $checklistMap, $existing);
        $questionId = $data['question_id'] ?? $existing?->question_id;
        $answerValue = $data['answer'] ?? $existing?->answer;
        $question = ChecklistQuestion::query()->find($questionId);

        if (! $questionId || ! $question || (int) $question->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'question_id' => [__('validation.in', ['attribute' => 'question_id'])],
            ]);
        }

        if (! $answerValue) {
            throw ValidationException::withMessages([
                'answer' => [__('validation.required', ['attribute' => 'answer'])],
            ]);
        }

        if ($checklist->checklist_template_id && $question->checklist_template_id !== $checklist->checklist_template_id) {
            throw ValidationException::withMessages([
                'question_id' => ['Pergunta nao pertence ao template do checklist.'],
            ]);
        }

        $photoPath = $existing?->photo_path;
        if (array_key_exists('photo', $item)) {
            $photoStem = $data['client_uuid'] ?? $existing?->client_uuid ?? ('answer_' . ($existing?->id ?? Str::uuid()->toString()));
            $photoPath = $item['photo']
                ? $this->storeBase64Photo($item['photo'], 'checklist_photos', $photoStem, 'photo')
                : null;
        }

        if ($answerValue === 'OK' && $question->require_photo_ok && empty($photoPath)) {
            throw ValidationException::withMessages([
                'photo' => ['Foto obrigatoria quando resposta for OK.'],
            ]);
        }

        if ($answerValue === 'NOT_OK' && $question->require_photo_not_ok && empty($photoPath)) {
            throw ValidationException::withMessages([
                'photo' => ['Foto obrigatoria quando resposta for NOT_OK.'],
            ]);
        }

        $answer = $existing ?? new ChecklistAnswer();

        $attributes = [
            'answer' => $answerValue,
        ];

        if (array_key_exists('client_uuid', $data) || ! $existing) {
            $attributes['client_uuid'] = $data['client_uuid'];
        }

        if (array_key_exists('checklist_id', $data) || array_key_exists('checklist_client_uuid', $data) || ! $existing) {
            $attributes['checklist_id'] = $checklist->id;
        }

        if (array_key_exists('question_id', $data) || ! $existing) {
            $attributes['question_id'] = $question->id;
        }

        if (! $existing) {
            $attributes['entity_id'] = $entityId;
        }

        if (array_key_exists('comment', $data)) {
            $attributes['comment'] = $data['comment'];
        }

        if (array_key_exists('photo', $item)) {
            $attributes['photo_path'] = $photoPath;
        }

        $answer->fill($attributes);
        $answer->save();

        return [
            'id' => $answer->id,
            'client_uuid' => $answer->client_uuid,
            'checklist_id' => $answer->checklist_id,
            'status' => $existing ? 'updated' : 'created',
            'updated_at' => optional($answer->updated_at)->toIso8601String(),
        ];
    }

    private function upsertRoute(array $item, int $entityId, Request $request): array
    {
        $existing = $this->resolveExistingRecord(VehicleRoute::class, $entityId, $item);

        $rules = [
            'id' => ['sometimes', 'integer', 'exists:vehicle_routes,id'],
            'client_uuid' => [$existing ? 'sometimes' : 'required', 'uuid'],
            'vehicle_id' => [$existing ? 'sometimes' : 'required', 'integer', 'exists:vehicles,id'],
            'contract_id' => ['sometimes', 'nullable', 'integer', 'exists:contracts,id'],
            'start_date' => [$existing ? 'sometimes' : 'required', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
            'origin' => [$existing ? 'sometimes' : 'required', 'string'],
            'destination' => [$existing ? 'sometimes' : 'required', 'string'],
            'mileage_start' => [$existing ? 'sometimes' : 'required', 'integer', 'min:0'],
            'mileage_end' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'opening_additional_data' => ['sometimes', 'nullable', 'array'],
            'closing_additional_data' => ['sometimes', 'nullable', 'array'],
        ];

        $data = Validator::make($item, $rules)->validate();

        if ($existing) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', VehicleRoute::class);
        }

        $vehicleId = $data['vehicle_id'] ?? $existing?->vehicle_id;
        $vehicle = Vehicle::query()->find($vehicleId);

        if (! $vehicle || (int) $vehicle->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'vehicle_id' => [__('validation.in', ['attribute' => 'vehicle_id'])],
            ]);
        }

        if (array_key_exists('contract_id', $data)) {
            $contractId = $data['contract_id'] ?: ($existing ? null : $vehicle->contract_id);
        } else {
            $contractId = $existing?->contract_id ?? $vehicle->contract_id;
        }

        if ($contractId && $vehicle->contract_id && (int) $vehicle->contract_id !== (int) $contractId) {
            throw ValidationException::withMessages([
                'contract_id' => ['O contrato informado nao corresponde ao contrato associado ao veiculo.'],
            ]);
        }

        $contract = null;
        if ($contractId) {
            $contract = Contract::query()->find($contractId);

            if (! $contract || (int) $contract->entity_id !== $entityId) {
                throw ValidationException::withMessages([
                    'contract_id' => [__('validation.in', ['attribute' => 'contract_id'])],
                ]);
            }
        }

        if (array_key_exists('opening_additional_data', $data) || ! $existing) {
            $data['opening_additional_data'] = $this->prepareAdditionalData(
                $contract,
                $data['opening_additional_data'] ?? [],
                'opening',
                ! $existing
            );
        }

        if (array_key_exists('closing_additional_data', $data) || ! $existing) {
            $data['closing_additional_data'] = $this->prepareAdditionalData(
                $contract,
                $data['closing_additional_data'] ?? [],
                'closing',
                (bool) $existing
            );
        }

        $route = $existing ?? new VehicleRoute();

        $attributes = [
            'vehicle_id' => $vehicle->id,
            'contract_id' => $contractId,
        ];

        if (array_key_exists('client_uuid', $data) || ! $existing) {
            $attributes['client_uuid'] = $data['client_uuid'];
        }

        if (! $existing) {
            $attributes['entity_id'] = $entityId;
            $attributes['user_id'] = $request->user()->id;
        }

        if (array_key_exists('start_date', $data)) {
            $attributes['start_date'] = $this->normalizeDateTime($data['start_date'], 'start_date');
        }

        if (array_key_exists('end_date', $data)) {
            $attributes['end_date'] = $data['end_date']
                ? $this->normalizeDateTime($data['end_date'], 'end_date')
                : null;
        }

        $this->copyKeys(
            $data,
            ['origin', 'destination', 'mileage_start', 'mileage_end', 'opening_additional_data', 'closing_additional_data'],
            $attributes
        );

        $route->fill($attributes);
        $route->save();

        return [
            'id' => $route->id,
            'client_uuid' => $route->client_uuid,
            'status' => $existing ? 'updated' : 'created',
            'updated_at' => optional($route->updated_at)->toIso8601String(),
        ];
    }

    private function upsertActivity(array $item, int $entityId, Request $request, array $checklistMap = []): array
    {
        $existing = $this->resolveExistingRecord(Activity::class, $entityId, $item);

        $rules = [
            'id' => ['sometimes', 'integer', 'exists:activities,id'],
            'client_uuid' => [$existing ? 'sometimes' : 'required', 'uuid'],
            'activity_type_id' => [$existing ? 'sometimes' : 'required', 'integer', 'exists:activity_types,id'],
            'title' => [$existing ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', Rule::in(Activity::statuses())],
            'priority' => ['sometimes', Rule::in(Activity::priorities())],
            'assigned_user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'vehicle_id' => ['sometimes', 'nullable', 'integer', 'exists:vehicles,id'],
            'contract_id' => ['sometimes', 'nullable', 'integer', 'exists:contracts,id'],
            'checklist_id' => ['sometimes', 'nullable', 'integer', 'exists:checklists,id'],
            'checklist_client_uuid' => ['sometimes', 'nullable', 'uuid'],
            'start_at' => ['sometimes', 'nullable', 'date'],
            'completed_at' => ['sometimes', 'nullable', 'date'],
            'due_at' => ['sometimes', 'nullable', 'date'],
            'location_start' => ['sometimes', 'nullable', 'string', 'max:255'],
            'location_end' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mileage_start' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'mileage_end' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'custom_data' => ['sometimes', 'nullable', 'array'],
            'completion_data' => ['sometimes', 'nullable', 'array'],
        ];

        $data = Validator::make($item, $rules)->validate();

        if ($existing) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', Activity::class);
        }

        if (
            ! array_key_exists('checklist_id', $data)
            && ! empty($data['checklist_client_uuid'])
        ) {
            $data['checklist_id'] = $this->resolveChecklistIdFromClientUuid(
                $data['checklist_client_uuid'],
                $entityId,
                $checklistMap
            );
        }

        unset($data['checklist_client_uuid']);

        if (! $existing) {
            $data['status'] = $data['status'] ?? Activity::STATUS_PENDING;
            $data['priority'] = $data['priority'] ?? Activity::PRIORITY_NORMAL;
        }

        $this->validateActivityPayloadReferences($data, $entityId, $existing);
        $data = $this->normalizeActivityDateFields($data);

        $activity = $existing ?? new Activity();

        $attributes = [];

        if (array_key_exists('client_uuid', $data) || ! $existing) {
            $attributes['client_uuid'] = $data['client_uuid'];
        }

        if (! $existing) {
            $attributes['entity_id'] = $entityId;
        }

        $this->copyKeys(
            $data,
            [
                'activity_type_id',
                'title',
                'description',
                'status',
                'priority',
                'assigned_user_id',
                'vehicle_id',
                'contract_id',
                'checklist_id',
                'start_at',
                'completed_at',
                'due_at',
                'location_start',
                'location_end',
                'mileage_start',
                'mileage_end',
                'custom_data',
                'completion_data',
            ],
            $attributes
        );

        $activity->fill($attributes);
        $activity->save();

        return $this->activityResult($activity, (bool) $existing);
    }

    private function upsertExpense(array $item, int $entityId, Request $request): array
    {
        $existing = $this->resolveExistingRecord(Expense::class, $entityId, $item);

        $rules = [
            'id' => ['sometimes', 'integer', 'exists:expenses,id'],
            'client_uuid' => [$existing ? 'sometimes' : 'required', 'uuid'],
            'vehicle_id' => [$existing ? 'sometimes' : 'required', 'integer', 'exists:vehicles,id'],
            'type' => [$existing ? 'sometimes' : 'required', 'string', 'max:100'],
            'amount' => [$existing ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'expense_date' => [$existing ? 'sometimes' : 'required', 'date'],
            'description' => ['sometimes', 'nullable', 'string'],
        ];

        $data = Validator::make($item, $rules)->validate();

        if ($existing) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', Expense::class);
        }

        $vehicleId = $data['vehicle_id'] ?? $existing?->vehicle_id;
        $vehicle = Vehicle::query()->find($vehicleId);

        if (! $vehicle || (int) $vehicle->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'vehicle_id' => [__('validation.in', ['attribute' => 'vehicle_id'])],
            ]);
        }

        $expense = $existing ?? new Expense();

        $attributes = [
            'vehicle_id' => $vehicle->id,
        ];

        if (array_key_exists('client_uuid', $data) || ! $existing) {
            $attributes['client_uuid'] = $data['client_uuid'];
        }

        if (! $existing) {
            $attributes['entity_id'] = $entityId;
            $attributes['user_id'] = $request->user()->id;
        }

        $this->copyKeys($data, ['type', 'amount', 'description'], $attributes);

        if (array_key_exists('expense_date', $data)) {
            $attributes['expense_date'] = $this->normalizeDate($data['expense_date'], 'expense_date');
        }

        $expense->fill($attributes);
        $expense->save();

        return [
            'id' => $expense->id,
            'client_uuid' => $expense->client_uuid,
            'status' => $existing ? 'updated' : 'created',
            'updated_at' => optional($expense->updated_at)->toIso8601String(),
        ];
    }

    private function upsertRefuel(array $item, int $entityId, Request $request): array
    {
        $existing = $this->resolveExistingRecord(Refuel::class, $entityId, $item);

        $rules = [
            'id' => ['sometimes', 'integer', 'exists:refuels,id'],
            'client_uuid' => [$existing ? 'sometimes' : 'required', 'uuid'],
            'vehicle_id' => [$existing ? 'sometimes' : 'required', 'integer', 'exists:vehicles,id'],
            'refueled_at' => [$existing ? 'sometimes' : 'required', 'date'],
            'litres' => [$existing ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'station' => ['sometimes', 'nullable', 'string'],
            'fuel_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'recorded_km' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'total_amount' => [$existing ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'receipt_photo' => ['sometimes', 'nullable', 'string'],
            'odometer_photo' => ['sometimes', 'nullable', 'string'],
        ];

        $data = Validator::make($item, $rules)->validate();

        if ($existing) {
            $this->authorize('update', $existing);
        } else {
            $this->authorize('create', Refuel::class);
        }

        $vehicleId = $data['vehicle_id'] ?? $existing?->vehicle_id;
        $vehicle = Vehicle::query()->find($vehicleId);

        if (! $vehicle || (int) $vehicle->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'vehicle_id' => [__('validation.in', ['attribute' => 'vehicle_id'])],
            ]);
        }

        $refuel = $existing ?? new Refuel();

        $attributes = [
            'vehicle_id' => $vehicle->id,
        ];

        if (array_key_exists('client_uuid', $data) || ! $existing) {
            $attributes['client_uuid'] = $data['client_uuid'];
        }

        if (! $existing) {
            $attributes['entity_id'] = $entityId;
            $attributes['user_id'] = $request->user()->id;
        }

        $this->copyKeys($data, ['litres', 'station', 'fuel_type', 'recorded_km', 'total_amount'], $attributes);

        if (array_key_exists('refueled_at', $data)) {
            $attributes['refueled_at'] = $this->normalizeDate($data['refueled_at'], 'refueled_at');
        }

        if (array_key_exists('receipt_photo', $item)) {
            $receiptStem = $data['client_uuid'] ?? $existing?->client_uuid ?? ('refuel_' . ($existing?->id ?? Str::uuid()->toString()));
            $attributes['receipt_photo_path'] = $item['receipt_photo']
                ? $this->storeBase64Photo($item['receipt_photo'], 'refuel_receipts', $receiptStem . '_receipt', 'receipt_photo')
                : null;
        }

        if (array_key_exists('odometer_photo', $item)) {
            $odometerStem = $data['client_uuid'] ?? $existing?->client_uuid ?? ('refuel_' . ($existing?->id ?? Str::uuid()->toString()));
            $attributes['odometer_photo_path'] = $item['odometer_photo']
                ? $this->storeBase64Photo($item['odometer_photo'], 'refuel_odometers', $odometerStem . '_odometer', 'odometer_photo')
                : null;
        }

        $refuel->fill($attributes);
        $refuel->save();

        return [
            'id' => $refuel->id,
            'client_uuid' => $refuel->client_uuid,
            'status' => $existing ? 'updated' : 'created',
            'updated_at' => optional($refuel->updated_at)->toIso8601String(),
        ];
    }

    private function resolveChecklistForAnswer(array $data, int $entityId, array $checklistMap, ?ChecklistAnswer $existing): Checklist
    {
        $checklist = null;

        if (! empty($data['checklist_client_uuid'])) {
            $checklistId = $checklistMap[$data['checklist_client_uuid']] ?? null;

            if ($checklistId) {
                $checklist = Checklist::query()
                    ->where('entity_id', $entityId)
                    ->find($checklistId);
            }

            if (! $checklist) {
                $checklist = Checklist::query()
                    ->where('entity_id', $entityId)
                    ->where('client_uuid', $data['checklist_client_uuid'])
                    ->first();
            }
        }

        if (! $checklist && ! empty($data['checklist_id'])) {
            $checklist = Checklist::query()
                ->where('entity_id', $entityId)
                ->find($data['checklist_id']);
        }

        if (! $checklist && $existing) {
            $checklist = Checklist::query()
                ->where('entity_id', $entityId)
                ->find($existing->checklist_id);
        }

        if (! $checklist) {
            throw ValidationException::withMessages([
                'checklist_id' => [__('validation.exists', ['attribute' => 'checklist_id'])],
            ]);
        }

        return $checklist;
    }

    private function resolveChecklistIdFromClientUuid(string $clientUuid, int $entityId, array $checklistMap): int
    {
        $checklistId = $checklistMap[$clientUuid] ?? null;

        $checklist = null;

        if ($checklistId) {
            $checklist = Checklist::query()
                ->where('entity_id', $entityId)
                ->find($checklistId);
        }

        if (! $checklist) {
            $checklist = Checklist::query()
                ->where('entity_id', $entityId)
                ->where('client_uuid', $clientUuid)
                ->first();
        }

        if (! $checklist) {
            throw ValidationException::withMessages([
                'checklist_client_uuid' => [__('validation.exists', ['attribute' => 'checklist_client_uuid'])],
            ]);
        }

        return $checklist->id;
    }

    private function resolveExistingRecord(string $modelClass, int $entityId, array $item): ?Model
    {
        $clientUuid = $item['client_uuid'] ?? $item['uuid'] ?? null;

        if (is_string($clientUuid) && trim($clientUuid) !== '') {
            $existing = $modelClass::query()
                ->where('entity_id', $entityId)
                ->where('client_uuid', $clientUuid)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $id = $item['id'] ?? null;
        if (! is_numeric($id)) {
            return null;
        }

        return $modelClass::query()
            ->where('entity_id', $entityId)
            ->whereKey((int) $id)
            ->first();
    }

    private function normalizeSyncItemUuid(array $item): array
    {
        if (
            (! array_key_exists('client_uuid', $item) || ! is_string($item['client_uuid']) || trim($item['client_uuid']) === '')
            && array_key_exists('uuid', $item)
            && is_string($item['uuid'])
            && trim($item['uuid']) !== ''
        ) {
            $item['client_uuid'] = $item['uuid'];
        }

        return $item;
    }

    private function storeBase64Photo(mixed $value, string $directory, string $fileStem, string $field): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw ValidationException::withMessages([
                $field => ['Imagem em base64 invalida.'],
            ]);
        }

        $file = $this->convertBase64PhotoToUploadedFile($value);

        if (! $file) {
            throw ValidationException::withMessages([
                $field => ['Imagem em base64 invalida.'],
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $path = $file->storeAs($directory, $fileStem . '.' . $extension, 'public');

        if (! $path) {
            throw ValidationException::withMessages([
                $field => ['Nao foi possivel salvar a imagem enviada.'],
            ]);
        }

        return $path;
    }

    private function normalizeDate(string $value, string $field): string
    {
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $field => ['Data invalida.'],
            ]);
        }
    }

    private function normalizeDateTime(string $value, string $field): string
    {
        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $field => ['Data/hora invalida.'],
            ]);
        }
    }

    private function copyKeys(array $source, array $keys, array &$target): void
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $source)) {
                $target[$key] = $source[$key];
            }
        }
    }
}
