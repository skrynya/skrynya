<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class SpatialPositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // The shared layout writer authorizes the actual organization, surface and placement.
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'regex:/^(container|equipment|item_equipment|item_shelf|item_container|item_room):[0-9]+$/D'],
            'epoch' => ['required', 'string', 'max:64'],
            'generation' => ['present', 'nullable', 'string', 'max:64'],
            'revision' => ['present', 'nullable', 'string', 'max:64'],
            'position' => ['present', 'nullable', 'array:x,z,y_mm,yaw,pitch', 'required_array_keys:x,z,y_mm,yaw,pitch'],
            'position.x' => ['required_with:position', 'integer', 'between:0,10000'],
            'position.z' => ['required_with:position', 'integer', 'between:0,10000'],
            'position.y_mm' => ['required_with:position', 'integer', 'between:0,10000'],
            'position.yaw' => ['required_with:position', 'integer', 'in:0,90,180,270'],
            'position.pitch' => ['required_with:position', 'integer', 'in:0,90,180,270'],
        ];
    }

    /** @return array<array-key,mixed> */
    public function poseInput(): array
    {
        $data = $this->validated();
        $position = $data['position'];
        $base = ['key' => $data['key'], 'epoch' => $data['epoch'], 'generation' => $data['generation'], 'revision' => $data['revision']];

        return $position === null ? [...$base, 'clear' => true] : [...$base, 'x' => $position['x'], 'z' => $position['z'], 'yMm' => $position['y_mm'], 'yaw' => $position['yaw'], 'pitch' => $position['pitch']];
    }
}
