<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prontuario extends Model
{
    use HasFactory;

    protected $table = 'prontuarios';

    protected $fillable = [
        'pet_id',
        'data_consulta',
        'motivo',
        'observacoes',
        'peso_kg',
        'temperatura_c',
        'prescricao',
    ];

    protected $casts = [
        'data_consulta' => 'datetime',
        'peso_kg' => 'decimal:2',
        'temperatura_c' => 'decimal:1',
    ];

    public function pet()
    {
        return $this->belongsTo(Pet::class);
    }

    public function veterinario()
    {
        return $this->belongsTo(Veterinario::class);
    }
}
