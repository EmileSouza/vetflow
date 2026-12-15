<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloqueioVeterinario extends Model
{
    use HasFactory;

    protected $table = 'veterinario_bloqueios';

    protected $fillable = [
        'veterinario_id',
        'inicio_em',
        'fim_em',
        'motivo',
    ];

    protected $casts = [
        'inicio_em' => 'datetime',
        'fim_em' => 'datetime',
    ];

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class);
    }
}
