export function somenteNumeros(valor) {
  return String(valor ?? '').replace(/\D/g, '')
}

export function formatarCpf(valor) {
  const d = somenteNumeros(valor).slice(0, 11)

  return d
    .replace(/^(\d{3})(\d)/, '$1.$2')
    .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
    .replace(/\.(\d{3})(\d)/, '.$1-$2')
}

export function cpfValido(valor) {
  const cpf = somenteNumeros(valor)

  if (
    cpf.length !== 11 ||
    /^(\d)\1{10}$/.test(cpf)
  ) {
    return false
  }

  for (let tamanho = 9; tamanho <= 10; tamanho++) {
    let soma = 0

    for (let i = 0; i < tamanho; i++) {
      soma += Number(cpf[i]) * (tamanho + 1 - i)
    }

    let digito = (soma * 10) % 11

    if (digito === 10) digito = 0

    if (digito !== Number(cpf[tamanho])) {
      return false
    }
  }

  return true
}

export function formatarCelular(valor) {
  const d = somenteNumeros(valor).slice(0, 11)

  if (d.length <= 2) {
    return d.length === 2 ? `(${d}) ` : d
  }

  if (d.length <= 7) {
    return `(${d.slice(0, 2)}) ${d.slice(2)}`
  }

  return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`
}

export function celularValido(valor) {
  const d = somenteNumeros(valor)

  // DDD com dois dígitos e celular com
  // nove dígitos, começando por 9.
  return /^[1-9]\d9\d{8}$/.test(d)
}

export function formatarCep(valor) {
  const d = somenteNumeros(valor).slice(0, 8)

  return d.length > 5
    ? `${d.slice(0, 5)}-${d.slice(5)}`
    : d
}

export function cepValido(valor) {
  return /^\d{8}$/.test(somenteNumeros(valor))
}
