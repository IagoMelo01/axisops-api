<?php

namespace App\Http\Requests;

use App\Models\Refuel;
use App\Models\Vehicle;
use App\Support\EntityContext;
use Illuminate\Foundation\Http\FormRequest;

class StoreRefuelRequest extends FormRequest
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

        if (! $this->user()->can('create', Refuel::class)) {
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
            'refueled_at'  => 'required|date',
            'litres'       => 'required|numeric|min:0',
            'station'      => 'nullable|string',
            'fuel_type'    => 'nullable|string|max:100',
            'recorded_km'  => 'nullable|integer|min:0',
            'total_amount' => 'required|numeric|min:0',
            'receipt_photo_path'  => 'nullable|string',
            'odometer_photo_path' => 'nullable|string',
        ];
    }
}
