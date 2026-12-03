<?php

declare(strict_types=1);

namespace Modules\Calibration\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Calibration\Presentation\Http\Requests\Concerns\CalibrationCenterRules;
use Modules\Core\Enums\Permission;

final class StoreCalibrationCenterRequest extends FormRequest
{
    use CalibrationCenterRules;

    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::CalibrationCentersCreate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->centerRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->centerMessages();
    }
}
