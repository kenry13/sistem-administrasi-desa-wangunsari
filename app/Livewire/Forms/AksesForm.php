<?php

namespace App\Livewire\Forms;

use App\Enums\RoleKode;
use Illuminate\Validation\Rule;
use Livewire\Form;

final class AksesForm extends Form
{
    public string $roleName = '';

    public string $permissionName = '';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $roleNames = array_map(
            static fn (RoleKode $role): string => $role->label(),
            RoleKode::cases(),
        );

        return [
            'roleName' => ['required', 'string', Rule::in($roleNames)],
            'permissionName' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ];
    }
}
