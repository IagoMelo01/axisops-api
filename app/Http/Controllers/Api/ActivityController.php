<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelActivityRequest;
use App\Http\Requests\CompleteActivityRequest;
use App\Http\Requests\StartActivityRequest;
use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\UpdateActivityRequest;
use App\Models\Activity;
use App\Support\EntityContext;
use App\Support\ValidatesActivityPayload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityController extends Controller
{
    use ValidatesActivityPayload;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(Activity::class, 'activity');
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->buildFilteredQuery($request);

        return response()->json($query->get());
    }

    public function paginated(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Activity::class);

        $query = $this->buildFilteredQuery($request);
        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        return response()->json(
            $query->paginate($perPage)->appends($request->query())
        );
    }

    public function store(StoreActivityRequest $request): JsonResponse
    {
        $data = $request->validated();
        $entityId = EntityContext::resolve($request, $request->user()->isSuperAdmin());

        $existingActivity = Activity::query()
            ->where('entity_id', $entityId)
            ->where('client_uuid', $data['uuid'])
            ->with($this->activityRelations())
            ->first();

        if ($existingActivity) {
            return response()->json($existingActivity, 200);
        }

        Validator::make(
            ['uuid' => $data['uuid']],
            [
                'uuid' => [
                    'required',
                    'uuid',
                    Rule::unique('activities', 'client_uuid')->where(fn ($query) => $query->where('entity_id', $entityId)),
                ],
            ]
        )->validate();

        $data['status'] = $data['status'] ?? Activity::STATUS_PENDING;
        $data['priority'] = $data['priority'] ?? Activity::PRIORITY_NORMAL;

        $this->validateActivityPayloadReferences($data, $entityId);
        $data = $this->normalizeActivityDateFields($data);

        $data['client_uuid'] = $data['uuid'];
        $data['entity_id'] = $entityId;
        unset($data['uuid']);

        $activity = Activity::create($data)->load($this->activityRelations());

        return response()->json($activity, 201);
    }

    public function show(Activity $activity): JsonResponse
    {
        return response()->json($activity->load($this->activityRelations()));
    }

    public function update(UpdateActivityRequest $request, Activity $activity): JsonResponse
    {
        $data = $request->validated();

        $this->validateActivityPayloadReferences($data, $activity->entity_id, $activity);
        $data = $this->normalizeActivityDateFields($data);

        $activity->update($data);

        return response()->json($activity->load($this->activityRelations()));
    }

    public function destroy(Activity $activity): JsonResponse
    {
        $activity->delete();

        return response()->json(null, 204);
    }

    public function start(StartActivityRequest $request, Activity $activity): JsonResponse
    {
        if (in_array($activity->status, [Activity::STATUS_COMPLETED, Activity::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'status' => ['Atividade finalizada nao pode ser iniciada.'],
            ]);
        }

        $data = $request->validated();
        $data['status'] = Activity::STATUS_IN_PROGRESS;
        $data['start_at'] = $data['start_at'] ?? Carbon::now()->toIso8601String();

        $this->validateActivityPayloadReferences($data, $activity->entity_id, $activity);
        $data = $this->normalizeActivityDateFields($data);

        $activity->update($data);

        return response()->json($activity->load($this->activityRelations()));
    }

    public function complete(CompleteActivityRequest $request, Activity $activity): JsonResponse
    {
        if ($activity->status === Activity::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                'status' => ['Atividade cancelada nao pode ser concluida.'],
            ]);
        }

        $data = $request->validated();
        $data['status'] = Activity::STATUS_COMPLETED;
        $data['completed_at'] = $data['completed_at'] ?? Carbon::now()->toIso8601String();

        $this->validateActivityPayloadReferences($data, $activity->entity_id, $activity);
        $data = $this->normalizeActivityDateFields($data);

        $activity->update($data);

        return response()->json($activity->load($this->activityRelations()));
    }

    public function cancel(CancelActivityRequest $request, Activity $activity): JsonResponse
    {
        if ($activity->status === Activity::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'status' => ['Atividade concluida nao pode ser cancelada.'],
            ]);
        }

        $data = $request->validated();
        $data['status'] = Activity::STATUS_CANCELLED;
        $data['completed_at'] = $data['completed_at'] ?? Carbon::now()->toIso8601String();

        $this->validateActivityPayloadReferences($data, $activity->entity_id, $activity);
        $data = $this->normalizeActivityDateFields($data);

        $activity->update($data);

        return response()->json($activity->load($this->activityRelations()));
    }

    private function buildFilteredQuery(Request $request)
    {
        $validated = $request->validate([
            'entity_id' => 'sometimes|integer|exists:entities,id',
            'status' => ['sometimes', Rule::in(Activity::statuses())],
            'priority' => ['sometimes', Rule::in(Activity::priorities())],
            'activity_type_id' => 'sometimes|integer|exists:activity_types,id',
            'assigned_user_id' => 'sometimes|integer|exists:users,id',
            'vehicle_id' => 'sometimes|integer|exists:vehicles,id',
            'contract_id' => 'sometimes|integer|exists:contracts,id',
            'checklist_id' => 'sometimes|integer|exists:checklists,id',
            'due_from' => 'sometimes|date',
            'due_to' => 'sometimes|date',
        ]);

        $query = EntityContext::scope(
            Activity::with($this->activityRelations())->orderByDesc('created_at'),
            $request
        );

        foreach (['status', 'priority', 'activity_type_id', 'assigned_user_id', 'vehicle_id', 'contract_id', 'checklist_id'] as $field) {
            if (array_key_exists($field, $validated)) {
                $query->where($field, $validated[$field]);
            }
        }

        if (array_key_exists('due_from', $validated)) {
            $query->where('due_at', '>=', Carbon::parse($validated['due_from'])->startOfDay());
        }

        if (array_key_exists('due_to', $validated)) {
            $query->where('due_at', '<=', Carbon::parse($validated['due_to'])->endOfDay());
        }

        return $query;
    }
}
