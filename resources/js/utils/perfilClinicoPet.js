export const camposHistoricoClinico = [
  {
    campo: 'alergias',
    titulo: 'Alergias',
    ausencia: 'Nenhuma conhecida',
    alerta: true,
    placeholder: 'Informe alergias conhecidas...'
  },
  {
    campo: 'contraindicacoes',
    titulo: 'Contraindicações',
    ausencia: 'Nenhuma conhecida',
    alerta: true,
    placeholder: 'Informe contraindicações conhecidas...'
  },
  {
    campo: 'restricoes_clinicas',
    titulo: 'Restrições clínicas',
    ausencia: 'Nenhuma conhecida',
    alerta: true,
    placeholder: 'Informe restrições clínicas...'
  },
  {
    campo: 'doencas_cronicas',
    titulo: 'Doenças crônicas',
    ausencia: 'Nenhuma conhecida',
    alerta: false,
    placeholder: 'Informe doenças e condições crônicas...'
  },
  {
    campo: 'medicamentos_em_uso',
    titulo: 'Medicamentos em uso',
    ausencia: 'Nenhum conhecido',
    alerta: false,
    placeholder: 'Informe os medicamentos em uso...'
  },
  {
    campo: 'historico_cirurgico',
    titulo: 'Histórico cirúrgico',
    ausencia: 'Nenhuma cirurgia conhecida',
    alerta: false,
    placeholder: 'Informe cirurgias anteriores...'
  },
  {
    campo: 'observacoes_clinicas',
    titulo: 'Observações clínicas',
    alerta: false,
    placeholder: 'Outras informações clínicas relevantes...'
  }
]

export function criarPerfilClinico(pet = {}) {
  pet = pet || {}

  const castrado = pet.castrado

  const perfil = {
    sexo: pet.sexo || '',

    castrado:
      [true, 1, '1'].includes(castrado)
        ? '1'
        : [false, 0, '0'].includes(castrado)
          ? '0'
          : '',

    peso_inicial_kg: pet.peso_inicial_kg ?? '',

    peso_inicial_data: pet.peso_inicial_data
      ? String(pet.peso_inicial_data).slice(0, 10)
      : ''
  }

  for (const item of camposHistoricoClinico) {
    perfil[item.campo] = String(
      pet[item.campo] ?? ''
    )
  }

  return perfil
}

export function anexarPerfilClinico(dados, perfil) {
  const campos = criarPerfilClinico(perfil)

  for (const [campo, valor] of Object.entries(campos)) {
    dados.append(
      campo,
      valor == null ? '' : String(valor).trim()
    )
  }
}

export function extrairErrosClinicos(error) {
  const campos = criarPerfilClinico()
  const resultado = {}

  for (const [campo, mensagens] of Object.entries(error?.errors || {})) {
    if (Object.hasOwn(campos, campo)) {
      resultado[campo] = Array.isArray(mensagens)
        ? mensagens[0]
        : mensagens
    }
  }

  return resultado
}

export function erroGeralPerfilClinico(error) {
  const campos = criarPerfilClinico()

  const mensagens = Object.entries(error?.errors || {})
    .filter(([campo]) => !Object.hasOwn(campos, campo))
    .flatMap(([, mensagem]) => mensagem)
    .filter(Boolean)

  if (mensagens.length) {
    return [...new Set(mensagens)].join(' ')
  }

  if (Object.keys(extrairErrosClinicos(error)).length) {
    return ''
  }

  return error?.message ||
    'Não foi possível salvar o paciente.'
}