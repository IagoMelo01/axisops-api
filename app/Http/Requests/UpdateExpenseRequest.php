<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $expense = $this->route('expense');

        return $expense && $this->user() && $this->user()->can('update', $expense);
    }

    public function rules(): array
    {
        return [
            'vehicle_id'   => 'sometimes|exists:vehicles,id',
            'type'         => 'sometimes|required|string|max:100',
            'amount'       => 'sometimes|required|numeric|min:0',
            'expense_date' => 'sometimes|required|date',
            'description'  => 'nullable|string',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('vehicle_id')) {
            $vehicle = Vehicle::find($this->input('vehicle_id'));
            $expense = $this->route('expense');

            if (! $vehicle || ! $expense) {
                return;
            }

            if ($vehicle->entity_id !== $expense->entity_id) {
                abort(403, 'Veículo não pertence à mesma entidade.');
            }
        }
    }
}
