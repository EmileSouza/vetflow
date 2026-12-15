<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HorarioVeterinario extends Model
{
    use HasFactory;

    protected $table = 'veterinario_horarios';

    protected $fillable = [
        'veterinario_id',
        'dia_semana',
        'hora_inicio',
        'hora_fim',
    ];

    protected $casts = [
        'dia_semana' => 'integer',
    ];

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class);
    }
}
