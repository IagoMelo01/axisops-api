<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityTypeRequest;
use App\Http\Requests\UpdateActivityTypeRequest;
use App\Models\ActivityType;
use App\Support\EntityContext;
use App\Support\ValidatesActivityPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ActivityTypeController extends Controller
{
    use ValidatesActivityPayload;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->authorizeResource(ActivityType::class, 'activity_type');
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'active' => 'sometimes|boolean',
            'entity_id' => 'sometimes|integer|exists:entities,id',
        ]);

        $query = EntityContext::scope(
            ActivityType::with('checklistTemplate')->orderBy('name'),
            $request
        );

        if (array_key_exists('active', $validated)) {
            $query->where('active', (bool) $validated['active']);
        }

        return response()->json($query->get());
    }

    public function store(StoreActivityTypeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $entityId = EntityContext::resolve($request, $request->user()->isSuperAdmin());

        $this->validateUniqueName($data['name'], $entityId);
        $this->validateActivityTypePayloadReferences($data, $entityId);

        $data['entity_id'] = $entityId;
        $data['active'] = $data['active'] ?? true;

        $activityType = ActivityType::create($data)->load('checklistTemplate');

        return response()->json($activityType, 201);
    }

    public function show(ActivityType $activityType): JsonResponse
    {
        return response()->json($activityType->load('checklistTemplate'));
    }

    public function update(UpdateActivityTypeRequest $request, ActivityType $activityType): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('name', $data)) {
            $this->validateUniqueName($data['name'], $activityType->entity_id, $activityType->id);
        }

        $this->validateActivityTypePayloadReferences($data, $activityType->entity_id);

        $activityType->update($data);

        return response()->json($activityType->load('checklistTemplate'));
    }

    public function destroy(ActivityType $activityType): JsonResponse
    {
        if ($activityType->activities()->exists()) {
            return response()->json([
                'message' => 'Tipo de atividade possui atividades vinculadas.',
            ], 409);
        }

        $activityType->delete();

        return response()->json(null, 204);
    }

    private function validateUniqueName(string $name, int $entityId, ?int $ignoreId = null): void
    {
        Validator::make(
            ['name' => $name],
            [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('activity_types', 'name')
                        ->where(fn ($query) => $query->where('entity_id', $entityId))
                        ->ignore($ignoreId),
                ],
            ]
        )->validate();
    }
}
