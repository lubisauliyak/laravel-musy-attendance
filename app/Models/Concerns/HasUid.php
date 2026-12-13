<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasUid
{
    public static function bootHasUid(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->uid)) {
                $model->uid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uid';
    }
}
