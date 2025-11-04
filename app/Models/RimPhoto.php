<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RimPhoto extends Model
{
    use HasFactory, SoftDeletes;

    // fillable
    protected $fillable = [
        'rim_id',
        'photo',

    ];

    public function rim(): BelongsTo
    {
        return $this->belongsTo(Rim::class, 'rim_id');
    }
}
