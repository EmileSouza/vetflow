<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Veterinario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const CRMV_PENDENTE = 'pendente';
    public const CRMV_APROVADO = 'aprovado';
    public const CRMV_REJEITADO = 'rejeitado';

    protected $table = 'veterinarios';

    protected $fillable = [
        'nome',
        'email',
        'password',
        'crmv',
        'telefone',
        'especialidade',
        'cidade',
        'uf',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'ativo' => 'boolean',
        'crmv_verificado_em' => 'datetime',
        'duracao_consulta_minutos' => 'integer',
        'disponibilidade_configurada' => 'boolean',
    ];

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }

    public function horariosDisponiveis(): HasMany
    {
        return $this->hasMany(HorarioVeterinario::class);
    }

    public function bloqueios(): HasMany
    {
        return $this->hasMany(BloqueioVeterinario::class);
    }

    public function verificadoPor()
    {
        return $this->belongsTo(User::class, 'crmv_verificado_por');
    }
}
