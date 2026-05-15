<?php

namespace App\Http\Requests;

use App\Models\Expense;
use App\Models\Vehicle;
use App\Support\EntityContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('uuid') && is_string($this->input('client_uuid'))) {
            $this->merge(['uuid' => $this->input('client_uuid')]);
        }
    }

    public function authorize(): bool
    {
        if (! $this->user()) {
            return false;
        }

        if (! $this->user()->can('create', Expense::class)) {
            return false;
        }

        $vehicleId = $this->input('vehicle_id');
        if (! $vehicleId) {
            return false;
        }

        $vehicle = Vehicle::find($vehicleId);

        if (! $vehicle) {
            return false;
        }

        $entityId = EntityContext::resolve($this);

        return (int) $vehicle->entity_id === $entityId;
    }

    public function rules(): array
    {
        return [
            'uuid'         => 'required|uuid',
            'vehicle_id'   => 'required|exists:vehicles,id',
            'type'         => 'required|string|max:100',
            'amount'       => 'required|numeric|min:0',
            'expense_date' => 'required|date',
            'description'  => 'nullable|string',
        ];
    }
}
