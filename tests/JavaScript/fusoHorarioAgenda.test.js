import test from 'node:test'
import assert from 'node:assert/strict'

import {
  FUSO_HORARIO_AGENDA,
  interpretarDataApi,
  partesDataHora,
  formatarData,
  formatarHora,
  formatarDataHora,
  dataAtual,
  formatarDataAtual,
  montarDataHoraLocal,
  horarioFuturo,
  formatarDataCalendario
} from '../../resources/js/utils/fusoHorarioAgenda.js'

// Referencia fixa para evitar testes dependentes
// da data e hora em que forem executados.
const referencia = new Date('2026-12-22T01:00:00Z')

// ==========================================
// CONFIGURACAO DO FUSO HORARIO
// ==========================================

test('CT-JS-001 - utiliza o fuso operacional do VetFlow', () => {
  assert.equal(
    FUSO_HORARIO_AGENDA,
    'America/Sao_Paulo'
  )
})

// ==========================================
// INTERPRETACAO DAS DATAS DA API
// ==========================================

test('CT-JS-002 - interpreta uma data UTC', () => {
  const data = interpretarDataApi(
    '2026-12-22T01:00:00Z'
  )

  assert.ok(data instanceof Date)

  assert.equal(
    data.toISOString(),
    '2026-12-22T01:00:00.000Z'
  )
})

test('CT-JS-003 - reconhece instantes iguais com offsets diferentes', () => {
  const utc = interpretarDataApi(
    '2026-12-22T01:00:00Z'
  )

  const local = interpretarDataApi(
    '2026-12-21T22:00:00-03:00'
  )

  assert.equal(utc.getTime(), local.getTime())
})

test('CT-JS-004 - interpreta microssegundos retornados pelo Laravel', () => {
  const data = interpretarDataApi(
    '2026-12-22T01:00:00.123456Z'
  )

  assert.equal(
    data.toISOString(),
    '2026-12-22T01:00:00.123Z'
  )
})

test('CT-JS-005 - rejeita datas sem fuso explicito', () => {
  assert.equal(
    interpretarDataApi('2026-12-21T22:00:00'),
    null
  )
})

test('CT-JS-006 - rejeita datas inexistentes', () => {
  assert.equal(
    interpretarDataApi('2026-02-31T10:00:00Z'),
    null
  )
})

test('CT-JS-007 - rejeita horarios inexistentes', () => {
  assert.equal(
    interpretarDataApi('2026-12-21T25:00:00Z'),
    null
  )
})

test('CT-JS-008 - rejeita valores invalidos', () => {
  for (const valor of [
    null,
    undefined,
    '',
    'texto',
    123,
    {},
    new Date('invalida')
  ]) {
    assert.equal(interpretarDataApi(valor), null)
  }
})

test('CT-JS-009 - copia objetos Date sem modificar o original', () => {
  const original = new Date(
    '2026-12-22T01:00:00Z'
  )

  const copia = interpretarDataApi(original)

  assert.notEqual(copia, original)
  assert.equal(copia.getTime(), original.getTime())

  copia.setUTCFullYear(2030)

  assert.equal(original.getUTCFullYear(), 2026)
})

// ==========================================
// CONVERSAO PARA O HORARIO BRASILEIRO
// ==========================================

test('CT-JS-010 - converte corretamente a virada de dia', () => {
  assert.equal(
    formatarDataHora('2026-12-22T01:00:00Z'),
    '21/12/2026 às 22:00'
  )
})

test('CT-JS-011 - extrai as partes da data brasileira', () => {
  assert.deepEqual(
    partesDataHora('2026-12-22T01:00:00Z'),
    {
      ano: '2026',
      mes: '12',
      dia: '21',
      hora: '22',
      minuto: '00',
      segundo: '00',
      data: '2026-12-21',
      horario: '22:00'
    }
  )
})

test('CT-JS-012 - formata apenas a data', () => {
  assert.equal(
    formatarData('2026-12-22T01:00:00Z'),
    '21/12/2026'
  )
})

test('CT-JS-013 - formata apenas o horario', () => {
  assert.equal(
    formatarHora('2026-12-22T01:00:00Z'),
    '22:00'
  )
})

test('CT-JS-014 - representa meia-noite como 00:00', () => {
  assert.equal(
    formatarHora('2026-12-22T03:00:00Z'),
    '00:00'
  )
})

test('CT-JS-015 - converte corretamente a virada de ano', () => {
  assert.equal(
    formatarDataHora('2027-01-01T01:00:00Z'),
    '31/12/2026 às 22:00'
  )
})

test('CT-JS-016 - apresenta alternativa para datas invalidas', () => {
  assert.equal(formatarData(null), '—')
  assert.equal(formatarHora(null), '—')
  assert.equal(formatarDataHora(null), '—')
  assert.equal(partesDataHora(null), null)
})

// ==========================================
// DATA ATUAL BRASILEIRA
// ==========================================

test('CT-JS-017 - identifica o dia atual brasileiro', () => {
  assert.equal(
    dataAtual(referencia),
    '2026-12-21'
  )
})

test('CT-JS-018 - identifica a mudanca do dia brasileiro', () => {
  assert.equal(
    dataAtual('2026-12-22T02:59:59Z'),
    '2026-12-21'
  )

  assert.equal(
    dataAtual('2026-12-22T03:00:00Z'),
    '2026-12-22'
  )
})

test('CT-JS-019 - formata a data brasileira por extenso', () => {
  assert.equal(
    formatarDataAtual(referencia),
    'segunda-feira, 21 de dezembro de 2026'
  )
})

test('CT-JS-020 - trata referencia de data invalida', () => {
  assert.equal(dataAtual(null), '')
  assert.equal(formatarDataAtual(null), '—')
})

// ==========================================
// FORMULARIOS DE AGENDAMENTO
// ==========================================

test('CT-JS-021 - monta a data local esperada pelo Laravel', () => {
  assert.equal(
    montarDataHoraLocal('2026-12-21', '22:30'),
    '2026-12-21T22:30:00'
  )
})

test('CT-JS-022 - rejeita datas invalidas no formulario', () => {
  assert.equal(
    montarDataHoraLocal('2026-02-30', '10:00'),
    null
  )
})

test('CT-JS-023 - rejeita horarios invalidos no formulario', () => {
  assert.equal(
    montarDataHoraLocal('2026-12-21', '24:00'),
    null
  )

  assert.equal(
    montarDataHoraLocal('2026-12-21', '10:60'),
    null
  )
})

test('CT-JS-024 - rejeita formatos incorretos', () => {
  assert.equal(
    montarDataHoraLocal('21/12/2026', '10:00'),
    null
  )

  assert.equal(
    montarDataHoraLocal('2026-12-21', '9:00'),
    null
  )
})

test('CT-JS-025 - aceita data valida de ano bissexto', () => {
  assert.equal(
    montarDataHoraLocal('2028-02-29', '10:00'),
    '2028-02-29T10:00:00'
  )
})

test('CT-JS-026 - rejeita fevereiro invalido em ano nao bissexto', () => {
  assert.equal(
    montarDataHoraLocal('2027-02-29', '10:00'),
    null
  )
})

// ==========================================
// VALIDACAO DE HORARIOS FUTUROS
// ==========================================

test('CT-JS-027 - aceita horario futuro no mesmo dia', () => {
  assert.equal(
    horarioFuturo('2026-12-21', '22:30', referencia),
    true
  )
})

test('CT-JS-028 - rejeita horario passado', () => {
  assert.equal(
    horarioFuturo('2026-12-21', '21:30', referencia),
    false
  )
})

test('CT-JS-029 - rejeita horario igual ao atual', () => {
  assert.equal(
    horarioFuturo('2026-12-21', '22:00', referencia),
    false
  )
})

test('CT-JS-030 - aceita horario futuro no dia seguinte', () => {
  assert.equal(
    horarioFuturo('2026-12-22', '00:00', referencia),
    true
  )
})

test('CT-JS-031 - rejeita data anterior', () => {
  assert.equal(
    horarioFuturo('2026-12-20', '23:59', referencia),
    false
  )
})

test('CT-JS-032 - rejeita valores invalidos na comparacao', () => {
  assert.equal(
    horarioFuturo('2026-02-31', '10:00', referencia),
    false
  )

  assert.equal(
    horarioFuturo('2026-12-22', '10:00', null),
    false
  )
})

// ==========================================
// DATAS DE CALENDARIO
// ==========================================

test('CT-JS-033 - preserva datas de nascimento', () => {
  assert.equal(
    formatarDataCalendario('2020-05-15'),
    '15/05/2020'
  )
})

test('CT-JS-034 - preserva a data de calendario na virada do ano', () => {
  assert.equal(
    formatarDataCalendario('2027-01-01'),
    '01/01/2027'
  )
})

test('CT-JS-035 - rejeita datas de calendario inexistentes', () => {
  assert.equal(
    formatarDataCalendario('2026-02-30'),
    '—'
  )
})

test('CT-JS-036 - rejeita instantes em campos de calendario', () => {
  assert.equal(
    formatarDataCalendario('2026-12-22T01:00:00Z'),
    '—'
  )
})
