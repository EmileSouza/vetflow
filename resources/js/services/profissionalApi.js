import { useAuthStore } from '../stores/auth'

export async function profissionalApi(
  caminho,
  { method = 'GET', body = null } = {}
) {
  const auth = useAuthStore()

  if (!auth.token) {
    throw new Error('Sua sessão expirou. Entre novamente.')
  }

  const headers = {
    Accept: 'application/json',
    Authorization: `Bearer ${auth.token}`
  }

  const ehFormulario = body instanceof FormData

  if (body !== null && !ehFormulario) {
    headers['Content-Type'] = 'application/json'
  }

  const resposta = await fetch(
    `/api/${caminho.replace(/^\/+/, '')}`,
    {
      method,
      headers,
      body: body === null
        ? undefined
        : ehFormulario
          ? body
          : JSON.stringify(body)
    }
  )

  if (resposta.status === 204) {
    return null
  }

  const resultado = await resposta.json().catch(() => null)

  if (!resposta.ok) {
    const mensagemValidacao = resultado?.errors
      ? Object.values(resultado.errors).flat()[0]
      : null

    let mensagem =
      mensagemValidacao ||
      resultado?.message ||
      'Não foi possível concluir a operação.'

    if (resposta.status === 401) {
      mensagem = 'Sua sessão expirou. Faça login novamente.'
    }

    if (resposta.status >= 500) {
      mensagem = 'O servidor apresentou um problema. Tente novamente.'
    }

    const erro = new Error(mensagem)
    erro.status = resposta.status
    erro.errors = resultado?.errors || {}

    throw erro
  }

  return resultado
}
