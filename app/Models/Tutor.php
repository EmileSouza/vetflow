<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tutor extends Model
{
    use HasFactory;

    protected $table = 'tutores';

    // O veterinario_id NÃO é preenchível em massa:
    // ele será atribuído pelo backend autenticado.
    protected $fillable = [
        'nome',
        'cpf',
        'telefone',
        'email',
        'endereco',
    ];

    public function veterinario()
    {
        return $this->belongsTo(Veterinario::class);
    }

    public function pets()
    {
        return $this->hasMany(Pet::class);
    }
}
