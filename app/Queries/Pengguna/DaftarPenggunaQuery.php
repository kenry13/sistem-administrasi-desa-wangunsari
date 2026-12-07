<?php

declare(strict_types=1);

namespace App\Queries\Pengguna;

use App\DataTransferObjects\Pengguna\PenggunaListFilter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final readonly class DaftarPenggunaQuery
{
    /** @return Builder<User> */
    public function handle(PenggunaListFilter $filter): Builder
    {
        return User::query()
            ->select(['id', 'name', 'email', 'nik', 'penduduk_id', 'is_active', 'created_at'])
            ->with([
                'roles:id,name',
                'penduduk:id,nik,nama',
            ])
            ->when($filter->search !== '', function (Builder $query) use ($filter): void {
                $term = '%'.$filter->search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('nik', 'like', $term);
                });
            })
            ->when($filter->roleName !== null, function (Builder $query) use ($filter): void {
                $query->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', $filter->roleName));
            })
            ->when($filter->isActive !== null, fn (Builder $query): Builder => $query->where('is_active', $filter->isActive))
            ->orderBy('name')
            ->orderBy('id');
    }
}
