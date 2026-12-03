<?php

declare(strict_types=1);

namespace Modules\Accounts\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Core\Enums\Permission;

final class AccountFiltersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::AccountsView->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'account_type' => ['nullable', Rule::enum(AccountType::class)],
            'verified' => ['nullable', Rule::in(['yes', 'no'])],
            'active' => ['nullable', Rule::in(['active', 'inactive'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
