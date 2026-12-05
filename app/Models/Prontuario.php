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
        'agendamento_id',
        'data_consulta',
        'status',
        'motivo',
        'observacoes',
        'peso_kg',
        'temperatura_c',
        'prescricao',
    ];

    protected $attributes = [
        'status' => 'finalizado',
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

    // Novo relacionamento com a Agenda.
    public function agendamento()
    {
        return $this->belongsTo(Agendamento::class);
    }
}
