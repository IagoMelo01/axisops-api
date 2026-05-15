<?php

namespace App\Support;

use App\Models\Contract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait ValidatesRouteAdditionalData
{
    protected function prepareAdditionalData(?Contract $contract, $payload, string $stage, bool $enforceRequired = true): ?array
    {
        if (is_null($payload)) {
            return null;
        }

        if (! is_array($payload)) {
            throw ValidationException::withMessages([
                $stage . '_additional_data' => ['Os dados adicionais devem ser enviados como objeto.'],
            ]);
        }

        if (! $contract || empty($contract->route_additional_fields)) {
            return empty($payload) ? null : $payload;
        }

        $fields = collect($contract->route_additional_fields)
            ->filter(function ($field) use ($stage) {
                $fieldStage = $field['stage'] ?? 'closing';

                return in_array($fieldStage, [$stage, 'both'], true);
            })
            ->values();

        if ($payload && $fields->isEmpty()) {
            throw ValidationException::withMessages([
                $stage . '_additional_data' => ['O contrato não possui campos adicionais para este momento.'],
            ]);
        }

        $allowedKeys = $fields->pluck('key')->filter()->all();
        $unknownKeys = array_diff(array_keys($payload), $allowedKeys);

        if (! empty($unknownKeys)) {
            throw ValidationException::withMessages([
                $stage . '_additional_data' => [
                    'Campos adicionais não reconhecidos: ' . implode(', ', $unknownKeys),
                ],
            ]);
        }

        $rules = [];
        foreach ($fields as $field) {
            $rules[$field['key']] = $this->buildAdditionalFieldRules($field, $enforceRequired);
        }

        $validated = Validator::make($payload, $rules)->validate();

        return empty($validated) ? null : $validated;
    }

    protected function buildAdditionalFieldRules(array $field, bool $enforceRequired = true): array
    {
        $isRequired = ($field['is_required'] ?? false) && $enforceRequired;
        $rules = [$isRequired ? 'required' : 'nullable'];

        $type = $field['type'] ?? 'text';

        switch ($type) {
            case 'number':
                $rules[] = 'numeric';
                break;
            case 'date':
                $rules[] = 'date';
                break;
            case 'select':
                $rules[] = 'string';
                if (! empty($field['options']) && is_array($field['options'])) {
                    $rules[] = Rule::in($field['options']);
                }
                break;
            default:
                $rules[] = 'string';
                break;
        }

        return $rules;
    }
}
