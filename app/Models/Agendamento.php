<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agendamento extends Model
{
    use HasFactory;

    protected $table = 'agendamentos';

    protected $fillable = [
        'data_hora',
        'veterinario_id',
        'status',
        'pet_id',
        'tipo',
        'observacao',
    ];

    // Campos internos que nao devem aparecer
    // nas respostas JSON da API.
    protected $hidden = [
        'horario_reservado',
    ];

    // O cast datetime padrao do Laravel
    // serializa a data em ISO 8601 e UTC.
    protected $casts = [
        'data_hora' => 'datetime',
    ];

    public function pet()
    {
        return $this->belongsTo(Pet::class);
    }

    public function veterinario()
    {
        return $this->belongsTo(Veterinario::class);
    }

    // Cada agendamento pode possuir um prontuario.
    public function prontuario()
    {
        return $this->hasOne(Prontuario::class);
    }
}
