<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait HasUserAudit
{
    use HasCreatedBy;

    protected static function bootHasUserAudit(): void
    {
        static::updating(function (Model $model): void {
            if (($userId = Auth::id()) !== null) {
                $model->setAttribute('updated_by', $userId);
            }
        });
    }
}
