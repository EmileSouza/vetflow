<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    use HasFactory;

    protected $table = 'pets';

    protected $fillable = [
        'nome',
        'especie',
        'raca',
        'data_nascimento',
        'tutor_id',
        'foto_url',
    ];

    protected $casts = [
        'data_nascimento' => 'date:Y-m-d',
    ];

    public function tutor()
    {
        return $this->belongsTo(Tutor::class);
    }

    public function agendamentos()
    {
        return $this->hasMany(Agendamento::class);
    }

    // Relacionamento com os historicos clinicos.
    public function prontuarios()
    {
        return $this->hasMany(Prontuario::class);
    }
}
