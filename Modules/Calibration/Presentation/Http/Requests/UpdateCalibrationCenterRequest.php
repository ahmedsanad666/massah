<?php

declare(strict_types=1);

namespace Modules\Calibration\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Calibration\Presentation\Http\Requests\Concerns\CalibrationCenterRules;
use Modules\Core\Enums\Permission;

final class UpdateCalibrationCenterRequest extends FormRequest
{
    use CalibrationCenterRules;

    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::CalibrationCentersEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->centerRules(),
            'is_active' => ['required', 'boolean'],
            'remove_logo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->centerMessages(),
            'is_active.required' => 'يرجى تحديد حالة المركز.',
        ];
    }
}
