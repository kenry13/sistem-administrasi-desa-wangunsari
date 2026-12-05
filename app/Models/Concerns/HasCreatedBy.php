<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait HasCreatedBy
{
    protected static function bootHasCreatedBy(): void
    {
        static::creating(function (Model $model): void {
            if (($userId = Auth::id()) !== null) {
                $model->setAttribute('created_by', $userId);
            }
        });
    }
}
