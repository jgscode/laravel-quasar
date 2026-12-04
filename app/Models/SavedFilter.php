<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user's named advanced-search filter for one resource (e.g. "users"). */
#[Fillable(['resource', 'name', 'definition'])]
class SavedFilter extends Model
{
    protected function casts(): array
    {
        return ['definition' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
