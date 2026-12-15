export const FUSO_HORARIO_AGENDA = 'America/Sao_Paulo'

const formatadorPartes = new Intl.DateTimeFormat('en-GB', {
  timeZone: FUSO_HORARIO_AGENDA,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  hour: '2-digit',
  minute: '2-digit',
  second: '2-digit',
  hourCycle: 'h23',
})

const formatadorDataAtual = new Intl.DateTimeFormat('pt-BR', {
  timeZone: FUSO_HORARIO_AGENDA,
  dateStyle: 'full',
})

/**
 * Valida uma data e hora de calendario.
 *
 * Evita aceitar datas inexistentes, como
 * 31 de fevereiro ou horarios invalidos.
 */
function calendarioValido(
  ano,
  mes,
  dia,
  hora = 0,
  minuto = 0,
  segundo = 0
) {
  if (
    ano < 1000 ||
    ano > 9999 ||
    mes < 1 ||
    mes > 12 ||
    dia < 1 ||
    dia > 31 ||
    hora < 0 ||
    hora > 23 ||
    minuto < 0 ||
    minuto > 59 ||
    segundo < 0 ||
    segundo > 59
  ) {
    return false
  }

  const data = new Date(
    Date.UTC(ano, mes - 1, dia, hora, minuto, segundo)
  )

  return (
    data.getUTCFullYear() === ano &&
    data.getUTCMonth() === mes - 1 &&
    data.getUTCDate() === dia &&
    data.getUTCHours() === hora &&
    data.getUTCMinutes() === minuto &&
    data.getUTCSeconds() === segundo
  )
}

/**
 * Interpreta uma data retornada pela API.
 *
 * Datas com Z ou offset explicito representam
 * um instante absoluto.
 *
 * Datas sem fuso nao sao interpretadas
 * automaticamente como UTC.
 */
export function interpretarDataApi(valor) {
  if (valor instanceof Date) {
    return Number.isNaN(valor.getTime())
      ? null
      : new Date(valor.getTime())
  }

  if (typeof valor !== 'string') {
    return null
  }

  const texto = valor.trim()

  const partes = texto.match(
    /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2}):(\d{2})(?:\.(\d{1,6}))?(Z|[+-]\d{2}:\d{2})$/i
  )

  if (!partes) {
    return null
  }

  const [
    ,
    ano,
    mes,
    dia,
    hora,
    minuto,
    segundo,
    fracao,
    fuso,
  ] = partes

  if (
    !calendarioValido(
      Number(ano),
      Number(mes),
      Number(dia),
      Number(hora),
      Number(minuto),
      Number(segundo)
    )
  ) {
    return null
  }

  // JavaScript trabalha com milissegundos.
  // Laravel pode retornar seis casas decimais.
  const milissegundos = (fracao || '')
    .padEnd(3, '0')
    .slice(0, 3)

  const normalizada =
    `${ano}-${mes}-${dia}T` +
    `${hora}:${minuto}:${segundo}.` +
    `${milissegundos}${fuso.toUpperCase()}`

  const data = new Date(normalizada)

  return Number.isNaN(data.getTime())
    ? null
    : data
}

/**
 * Extrai as partes de uma data no
 * horario operacional do VetFlow.
 */
export function partesDataHora(valor) {
  const data = interpretarDataApi(valor)

  if (!data) {
    return null
  }

  const partes = Object.fromEntries(
    formatadorPartes
      .formatToParts(data)
      .filter((parte) => parte.type !== 'literal')
      .map((parte) => [parte.type, parte.value])
  )

  return {
    ano: partes.year,
    mes: partes.month,
    dia: partes.day,
    hora: partes.hour,
    minuto: partes.minute,
    segundo: partes.second,

    data:
      `${partes.year}-${partes.month}-${partes.day}`,

    horario:
      `${partes.hour}:${partes.minute}`,
  }
}

/**
 * Formata uma data da API para DD/MM/AAAA.
 */
export function formatarData(valor) {
  const partes = partesDataHora(valor)

  if (!partes) {
    return '—'
  }

  return `${partes.dia}/${partes.mes}/${partes.ano}`
}

/**
 * Formata um horario da API para HH:mm.
 */
export function formatarHora(valor) {
  const partes = partesDataHora(valor)

  if (!partes) {
    return '—'
  }

  return `${partes.hora}:${partes.minuto}`
}

/**
 * Formata data e hora no horario brasileiro.
 */
export function formatarDataHora(valor) {
  const partes = partesDataHora(valor)

  if (!partes) {
    return '—'
  }

  return (
    `${partes.dia}/${partes.mes}/${partes.ano}` +
    ` às ${partes.hora}:${partes.minuto}`
  )
}

/**
 * Retorna o dia atual brasileiro em AAAA-MM-DD.
 *
 * Util para campos do tipo date.
 */
export function dataAtual(referencia = new Date()) {
  const partes = partesDataHora(referencia)

  return partes ? partes.data : ''
}

/**
 * Retorna a data atual brasileira por extenso.
 */
export function formatarDataAtual(
  referencia = new Date()
) {
  const data = interpretarDataApi(referencia)

  if (!data) {
    return '—'
  }

  return formatadorDataAtual.format(data)
}

/**
 * Monta uma data local para enviar ao Laravel.
 *
 * O backend interpreta esse valor utilizando
 * America/Sao_Paulo.
 */
export function montarDataHoraLocal(data, hora) {
  if (
    typeof data !== 'string' ||
    typeof hora !== 'string'
  ) {
    return null
  }

  const partesData = data.match(
    /^(\d{4})-(\d{2})-(\d{2})$/
  )

  const partesHora = hora.match(
    /^(\d{2}):(\d{2})$/
  )

  if (!partesData || !partesHora) {
    return null
  }

  const [, ano, mes, dia] = partesData
  const [, horas, minutos] = partesHora

  if (
    !calendarioValido(
      Number(ano),
      Number(mes),
      Number(dia),
      Number(horas),
      Number(minutos)
    )
  ) {
    return null
  }

  return `${data}T${hora}:00`
}

/**
 * Verifica se um horario informado no formulario
 * esta no futuro, considerando America/Sao_Paulo.
 *
 * Nao depende do fuso horario do navegador.
 */
export function horarioFuturo(
  data,
  hora,
  referencia = new Date()
) {
  const dataEscolhida = montarDataHoraLocal(
    data,
    hora
  )

  const agora = partesDataHora(referencia)

  if (!dataEscolhida || !agora) {
    return false
  }

  const agoraLocal =
    `${agora.data}T${agora.hora}:` +
    `${agora.minuto}:${agora.segundo}`

  return dataEscolhida > agoraLocal
}

/**
 * Formata datas que representam apenas
 * um dia do calendario.
 *
 * Nao realiza conversao de fuso horario.
 *
 * Exemplo: nascimento de um pet.
 */
export function formatarDataCalendario(valor) {
  if (typeof valor !== 'string') {
    return '—'
  }

  const partes = valor.trim().match(
    /^(\d{4})-(\d{2})-(\d{2})$/
  )

  if (!partes) {
    return '—'
  }

  const [, ano, mes, dia] = partes

  if (
    !calendarioValido(
      Number(ano),
      Number(mes),
      Number(dia)
    )
  ) {
    return '—'
  }

  return `${dia}/${mes}/${ano}`
}
