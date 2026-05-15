<?php

namespace App\Http\Requests;

use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRefuelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $refuel = $this->route('refuel');

        return $refuel && $this->user() && $this->user()->can('update', $refuel);
    }

    public function rules(): array
    {
        return [
            'vehicle_id'   => 'sometimes|exists:vehicles,id',
            'refueled_at'  => 'sometimes|required|date',
            'litres'       => 'sometimes|required|numeric|min:0',
            'station'      => 'nullable|string',
            'fuel_type'    => 'nullable|string|max:100',
            'recorded_km'  => 'nullable|integer|min:0',
            'total_amount' => 'sometimes|required|numeric|min:0',
            'receipt_photo_path'  => 'nullable|string',
            'odometer_photo_path' => 'nullable|string',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('vehicle_id')) {
            $vehicle = Vehicle::find($this->input('vehicle_id'));
            $refuel = $this->route('refuel');

            if (! $vehicle || ! $refuel) {
                return;
            }

            if ($vehicle->entity_id !== $refuel->entity_id) {
                abort(403, 'Veículo não pertence à mesma entidade.');
            }
        }
    }
}
