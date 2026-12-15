<?php

namespace Tests\Unit;

use App\Services\FusoHorarioAgenda;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class FusoHorarioAgendaTest extends TestCase
{
    public function test_converte_horario_local_para_utc(): void
    {
        $data = FusoHorarioAgenda::receber(
            '2026-12-20T09:00:00'
        );

        $this->assertSame(
            '2026-12-20 12:00:00',
            FusoHorarioAgenda::paraBanco($data)
        );

        $this->assertSame(
            'UTC',
            $data->timezoneName
        );
    }

    public function test_respeita_fuso_explicito_brasileiro(): void
    {
        $data = FusoHorarioAgenda::receber(
            '2026-12-20T09:00:00-03:00'
        );

        $this->assertSame(
            '2026-12-20 12:00:00',
            FusoHorarioAgenda::paraBanco($data)
        );
    }

    public function test_nao_converte_utc_duas_vezes(): void
    {
        $data = FusoHorarioAgenda::receber(
            '2026-12-20T12:00:00Z'
        );

        $this->assertSame(
            '2026-12-20 12:00:00',
            FusoHorarioAgenda::paraBanco($data)
        );
    }

    public function test_respeita_outro_fuso_explicito(): void
    {
        $data = FusoHorarioAgenda::receber(
            '2026-12-20T14:00:00+02:00'
        );

        $this->assertSame(
            '2026-12-20 12:00:00',
            FusoHorarioAgenda::paraBanco($data)
        );
    }

    public function test_converte_horario_do_banco_para_local(): void
    {
        $data = FusoHorarioAgenda::lerBanco(
            '2026-12-20 12:00:00'
        );

        $local = FusoHorarioAgenda::paraLocal($data);

        $this->assertSame(
            '2026-12-20 09:00:00',
            $local->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            'America/Sao_Paulo',
            $local->timezoneName
        );
    }

    public function test_conversao_para_utc_pode_alterar_o_dia(): void
    {
        $data = FusoHorarioAgenda::receber(
            '2026-12-20T23:00:00'
        );

        $this->assertSame(
            '2026-12-21 02:00:00',
            FusoHorarioAgenda::paraBanco($data)
        );
    }

    public function test_conversao_para_local_pode_retornar_dia_anterior(): void
    {
        $data = FusoHorarioAgenda::lerBanco(
            '2026-12-21 02:00:00'
        );

        $local = FusoHorarioAgenda::paraLocal($data);

        $this->assertSame(
            '2026-12-20 23:00:00',
            $local->format('Y-m-d H:i:s')
        );
    }

    public function test_resposta_api_inclui_fuso_explicito(): void
    {
        $data = FusoHorarioAgenda::receber(
            '2026-12-20T09:00:00'
        );

        $this->assertSame(
            '2026-12-20T12:00:00+00:00',
            FusoHorarioAgenda::paraApi($data)
        );
    }

    public function test_calcula_limites_do_dia_brasileiro(): void
    {
        $referencia = Carbon::parse(
            '2026-12-20T15:00:00Z'
        );

        [$inicio, $fim] =
            FusoHorarioAgenda::limitesDia($referencia);

        $this->assertSame(
            '2026-12-20 03:00:00',
            $inicio
        );

        $this->assertSame(
            '2026-12-21 03:00:00',
            $fim
        );
    }

    public function test_dia_local_difere_do_dia_utc(): void
    {
        $referencia = Carbon::parse(
            '2026-12-21T01:00:00Z'
        );

        [$inicio, $fim] =
            FusoHorarioAgenda::limitesDia($referencia);

        $this->assertSame(
            '2026-12-20 03:00:00',
            $inicio
        );

        $this->assertSame(
            '2026-12-21 03:00:00',
            $fim
        );
    }

    public function test_conversoes_nao_alteram_data_original(): void
    {
        $original = Carbon::parse(
            '2026-12-20T12:00:00Z'
        );

        // Guarda os valores antes das conversoes.
        $dataOriginal = $original->format('Y-m-d H:i:s');
        $fusoOriginal = $original->timezoneName;
        $timestampOriginal = $original->getTimestamp();
        $offsetOriginal = $original->getOffset();

        // Executa todas as conversoes.
        FusoHorarioAgenda::paraLocal($original);
        FusoHorarioAgenda::paraBanco($original);
        FusoHorarioAgenda::paraApi($original);

        // Confirma que o horario foi preservado.
        $this->assertSame(
            $dataOriginal,
            $original->format('Y-m-d H:i:s')
        );

        // Confirma que o fuso original foi preservado.
        $this->assertSame(
            $fusoOriginal,
            $original->timezoneName
        );

        // Confirma que o instante original foi preservado.
        $this->assertSame(
            $timestampOriginal,
            $original->getTimestamp()
        );

        // Confirma que o deslocamento foi preservado.
        $this->assertSame(
            $offsetOriginal,
            $original->getOffset()
        );
    }
}
