<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class FusoHorarioAgenda
{
    public const FUSO_LOCAL = 'America/Sao_Paulo';

    public const FUSO_BANCO = 'UTC';

    /**
     * Interpreta uma data recebida pela API.
     *
     * Quando a data nao possui fuso explicito,
     * considera o horario local do VetFlow.
     */
    public static function receber(string $valor): Carbon
    {
        return Carbon::parse(
            $valor,
            self::FUSO_LOCAL
        )->setTimezone(self::FUSO_BANCO);
    }

    /**
     * Interpreta uma data armazenada em UTC.
     */
    public static function lerBanco(
        string $valor
    ): Carbon {
        return Carbon::parse(
            $valor,
            self::FUSO_BANCO
        )->setTimezone(self::FUSO_BANCO);
    }

    /**
     * Converte uma data para o horario local.
     */
    public static function paraLocal(
        CarbonInterface $data
    ): Carbon {
        return Carbon::instance($data)
            ->copy()
            ->setTimezone(self::FUSO_LOCAL);
    }

    /**
     * Formato utilizado pelo banco MySQL.
     */
    public static function paraBanco(
        CarbonInterface $data
    ): string {
        return Carbon::instance($data)
            ->copy()
            ->setTimezone(self::FUSO_BANCO)
            ->format('Y-m-d H:i:s');
    }

    /**
     * Formato utilizado nas respostas da API.
     *
     * Inclui a informacao explicita do fuso.
     */
    public static function paraApi(
        CarbonInterface $data
    ): string {
        return Carbon::instance($data)
            ->copy()
            ->setTimezone(self::FUSO_BANCO)
            ->toIso8601String();
    }

    /**
     * Retorna o inicio e o fim exclusivo
     * do dia local, convertidos para UTC.
     */
    public static function limitesDia(
        ?CarbonInterface $referencia = null
    ): array {
        $data = $referencia === null
            ? Carbon::now(self::FUSO_LOCAL)
            : self::paraLocal($referencia);

        $inicio = $data->copy()->startOfDay();

        $fim = $inicio->copy()->addDay();

        return [
            self::paraBanco($inicio),
            self::paraBanco($fim),
        ];
    }
}
