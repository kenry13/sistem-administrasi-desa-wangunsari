<?php

namespace App\Livewire\Forms;

use App\Enums\RoleKode;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Form;

final class PenggunaForm extends Form
{
    public string $name = '';

    public ?string $email = null;

    public ?string $nik = null;

    public ?int $pendudukId = null;

    /** @var list<string> */
    public array $roleNames = [];

    public ?string $temporaryPassword = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(?int $ignoreUserId = null): array
    {
        $roleNames = array_map(
            static fn (RoleKode $role): string => $role->label(),
            RoleKode::cases(),
        );

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'required_without_all:nik,pendudukId',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($ignoreUserId),
            ],
            'nik' => [
                'nullable',
                'required_without_all:email,pendudukId',
                'regex:/\A[0-9]{16}\z/',
                Rule::unique('users', 'nik')->ignore($ignoreUserId),
            ],
            'pendudukId' => ['nullable', 'integer', Rule::exists('penduduks', 'id')],
            'roleNames' => ['required', 'array', 'min:1'],
            'roleNames.*' => ['required', 'string', Rule::in($roleNames)],
            'temporaryPassword' => ['nullable', 'string', Password::defaults(), 'max:255'],
        ];
    }
}
