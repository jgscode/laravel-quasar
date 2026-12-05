<?php

namespace App\Models;

use Database\Factories\GuineapigFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** RBAC test subject: exists only where database/migrations/sandbox is loaded (local, testing). */
#[Fillable(['name', 'description'])]
class Guineapig extends Model
{
    /** @use HasFactory<GuineapigFactory> */
    use HasFactory;
}
