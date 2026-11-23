<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['bootstrapped_at', 'last_run_at'])]
class SyncState extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bootstrapped_at' => 'datetime',
            'last_run_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        $state = static::query()->first();

        if ($state instanceof self) {
            return $state;
        }

        return static::query()->create();
    }
}
