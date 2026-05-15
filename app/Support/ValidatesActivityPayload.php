<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\Checklist;
use App\Models\ChecklistTemplate;
use App\Models\Contract;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

trait ValidatesActivityPayload
{
    protected function activityRelations(): array
    {
        return ['type', 'assignedUser', 'vehicle', 'contract', 'checklist'];
    }

    protected function validateActivityTypePayloadReferences(array $data, int $entityId): void
    {
        if (! array_key_exists('checklist_template_id', $data) || $data['checklist_template_id'] === null) {
            return;
        }

        $template = ChecklistTemplate::query()->find($data['checklist_template_id']);

        if (! $template || (int) $template->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'checklist_template_id' => [__('validation.in', ['attribute' => 'checklist_template_id'])],
            ]);
        }
    }

    protected function validateActivityPayloadReferences(array $data, int $entityId, ?Activity $activity = null): ActivityType
    {
        $activity?->loadMissing(['type', 'checklist']);

        $type = array_key_exists('activity_type_id', $data)
            ? ActivityType::query()->find($data['activity_type_id'])
            : $activity?->type;

        if (! $type || (int) $type->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'activity_type_id' => [__('validation.in', ['attribute' => 'activity_type_id'])],
            ]);
        }

        $this->validateOptionalEntityReference(User::class, $data, 'assigned_user_id', $entityId);
        $this->validateOptionalEntityReference(Vehicle::class, $data, 'vehicle_id', $entityId);
        $this->validateOptionalEntityReference(Contract::class, $data, 'contract_id', $entityId);
        $this->validateOptionalChecklistReference($data, $entityId, $type, $activity);
        $this->validateActivityTypeRequirements($type, $data, $activity);

        return $type;
    }

    protected function normalizeActivityDateFields(array $data): array
    {
        foreach (['start_at', 'completed_at', 'due_at'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $data[$field] = $this->normalizeActivityDateTime($data[$field], $field);
            }
        }

        return $data;
    }

    protected function normalizeActivityDateTime(string $value, string $field): string
    {
        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $field => ['Data/hora invalida.'],
            ]);
        }
    }

    protected function activityResult(Activity $activity, bool $existing): array
    {
        return [
            'id' => $activity->id,
            'client_uuid' => $activity->client_uuid,
            'status' => $existing ? 'updated' : 'created',
            'activity_status' => $activity->status,
            'updated_at' => optional($activity->updated_at)->toIso8601String(),
        ];
    }

    private function validateOptionalEntityReference(string $modelClass, array $data, string $field, int $entityId): void
    {
        if (! array_key_exists($field, $data) || $data[$field] === null) {
            return;
        }

        $model = $modelClass::query()->find($data[$field]);

        if (! $model || (int) $model->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                $field => [__('validation.in', ['attribute' => $field])],
            ]);
        }
    }

    private function validateOptionalChecklistReference(array $data, int $entityId, ActivityType $type, ?Activity $activity): void
    {
        if (array_key_exists('checklist_id', $data)) {
            if ($data['checklist_id'] === null) {
                return;
            }

            $checklist = Checklist::query()->find($data['checklist_id']);
        } elseif ($activity?->checklist_id) {
            $checklist = $activity->checklist;
        } else {
            return;
        }

        if (! $checklist || (int) $checklist->entity_id !== $entityId) {
            throw ValidationException::withMessages([
                'checklist_id' => [__('validation.in', ['attribute' => 'checklist_id'])],
            ]);
        }

        if ($type->checklist_template_id && (int) $checklist->checklist_template_id !== (int) $type->checklist_template_id) {
            throw ValidationException::withMessages([
                'checklist_id' => ['Checklist nao pertence ao template configurado para o tipo de atividade.'],
            ]);
        }
    }

    private function validateActivityTypeRequirements(ActivityType $type, array $data, ?Activity $activity): void
    {
        $status = $this->activityValue($data, $activity, 'status', Activity::STATUS_PENDING);
        $vehicleId = $this->activityValue($data, $activity, 'vehicle_id');
        $mileageStart = $this->activityValue($data, $activity, 'mileage_start');
        $mileageEnd = $this->activityValue($data, $activity, 'mileage_end');
        $checklistId = $this->activityValue($data, $activity, 'checklist_id');

        $errors = [];

        if ($type->requires_vehicle && $vehicleId === null) {
            $errors['vehicle_id'][] = 'Veiculo obrigatorio para este tipo de atividade.';
        }

        if (
            $type->requires_start_mileage
            && in_array($status, [Activity::STATUS_IN_PROGRESS, Activity::STATUS_COMPLETED], true)
            && $mileageStart === null
        ) {
            $errors['mileage_start'][] = 'Hodometro inicial obrigatorio para iniciar este tipo de atividade.';
        }

        if ($status === Activity::STATUS_COMPLETED) {
            if ($type->requires_end_mileage && $mileageEnd === null) {
                $errors['mileage_end'][] = 'Hodometro final obrigatorio para concluir este tipo de atividade.';
            }

            if ($type->requires_checklist && $checklistId === null) {
                $errors['checklist_id'][] = 'Checklist obrigatorio para concluir este tipo de atividade.';
            }
        }

        if ($mileageStart !== null && $mileageEnd !== null && (int) $mileageEnd < (int) $mileageStart) {
            $errors['mileage_end'][] = 'Hodometro final nao pode ser menor que o inicial.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function activityValue(array $data, ?Activity $activity, string $field, mixed $default = null): mixed
    {
        if (array_key_exists($field, $data)) {
            return $data[$field];
        }

        if ($activity) {
            return $activity->{$field};
        }

        return $default;
    }
}
