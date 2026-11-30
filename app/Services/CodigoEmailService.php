<?php

namespace App\Services;

use App\Mail\CodigoVetflowMail;
use App\Models\Veterinario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CodigoEmailService
{
    public const VERIFICACAO = 'verificacao';
    public const RECUPERACAO = 'recuperacao';

    private const VALIDADE_MINUTOS = 10;
    private const INTERVALO_REENVIO = 60;
    private const MAX_TENTATIVAS = 5;

    public function enviar(
        Veterinario $veterinario,
        string $finalidade
    ): bool {
        $codigo = DB::transaction(function () use (
            $veterinario,
            $finalidade
        ) {
            $consulta = DB::table('veterinario_codigos_email')
                ->where('veterinario_id', $veterinario->id)
                ->where('finalidade', $finalidade);

            $registro = (clone $consulta)
                ->lockForUpdate()
                ->first();

            if ($registro) {
                $liberadoEm = Carbon::parse(
                    $registro->created_at
                )->addSeconds(self::INTERVALO_REENVIO);

                if (now()->lessThan($liberadoEm)) {
                    return null;
                }
            }

            $codigo = str_pad(
                (string) random_int(0, 999999),
                6,
                '0',
                STR_PAD_LEFT
            );

            $dados = [
                'codigo_hash' => $this->hashCodigo($codigo),
                'tentativas' => 0,
                'expires_at' => now()
                    ->addMinutes(self::VALIDADE_MINUTOS),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($registro) {
                (clone $consulta)->update($dados);
            } else {
                DB::table('veterinario_codigos_email')
                    ->insert([
                        'veterinario_id' => $veterinario->id,
                        'finalidade' => $finalidade,
                        ...$dados,
                    ]);
            }

            return $codigo;
        });

        if ($codigo === null) {
            return false;
        }

        Mail::to($veterinario->email)->send(
            new CodigoVetflowMail($codigo, $finalidade)
        );

        return true;
    }

    public function validarEConsumir(
        Veterinario $veterinario,
        string $finalidade,
        string $codigo
    ): bool {
        return DB::transaction(function () use (
            $veterinario,
            $finalidade,
            $codigo
        ) {
            $consulta = DB::table('veterinario_codigos_email')
                ->where('veterinario_id', $veterinario->id)
                ->where('finalidade', $finalidade);

            $registro = (clone $consulta)
                ->lockForUpdate()
                ->first();

            if (! $registro) {
                return false;
            }

            if (
                now()->greaterThanOrEqualTo(
                    Carbon::parse($registro->expires_at)
                )
            ) {
                (clone $consulta)->delete();

                return false;
            }

            if (
                $registro->tentativas >= self::MAX_TENTATIVAS
            ) {
                (clone $consulta)->delete();

                return false;
            }

            $codigoCorreto = hash_equals(
                $registro->codigo_hash,
                $this->hashCodigo($codigo)
            );

            if (! $codigoCorreto) {
                $tentativas = $registro->tentativas + 1;

                if ($tentativas >= self::MAX_TENTATIVAS) {
                    (clone $consulta)->delete();
                } else {
                    (clone $consulta)->update([
                        'tentativas' => $tentativas,
                        'updated_at' => now(),
                    ]);
                }

                return false;
            }

            // Código de uso único.
            (clone $consulta)->delete();

            return true;
        });
    }

    private function hashCodigo(string $codigo): string
    {
        return hash_hmac(
            'sha256',
            $codigo,
            (string) config('app.key')
        );
    }
}
