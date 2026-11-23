<?php

namespace App\Models;

use Database\Factories\CveEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['cve_id', 'title', 'url', 'cvss', 'kev', 'product_label', 'published_at', 'excerpt', 'narrative'])]
class CveEntry extends Model
{
    /** @use HasFactory<CveEntryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cvss' => 'decimal:1',
            'kev' => 'boolean',
            'published_at' => 'datetime',
            'narrative' => 'array',
        ];
    }

    /**
     * @return HasMany<Alert, $this>
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }
}
