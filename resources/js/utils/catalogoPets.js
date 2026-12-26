export const catalogoPets = {
  Cachorro: [
    'Shih Tzu',
    'Golden Retriever',
    'Labrador',
    'Poodle',
    'Yorkshire',
    'Pinscher',
    'Pitbull',
    'Pastor Alemão',
    'Bulldog Francês',
    'Bulldog Inglês',
    'Dachshund',
    'Beagle',
    'Border Collie',
    'Husky Siberiano',
    'Pug',
    'Spitz Alemão',
    'Chihuahua',
    'Rottweiler',
    'Maltês',
    'SRD'
  ],

  Gato: [
    'Persa',
    'Siamês',
    'Maine Coon',
    'Ragdoll',
    'Neva Masquerade',
    'Bengal',
    'Sphynx',
    'Angorá',
    'British Shorthair',
    'SRD'
  ],

  Coelho: [
    'Mini Lop',
    'Angorá',
    'Lionhead',
    'Netherland Dwarf',
    'Rex',
    'Fuzzy Lop'
  ],

  Hamster: [
    'Sírio',
    'Anão-russo',
    'Roborovski',
    'Chinês'
  ],

  'Porquinho-da-índia': [
    'Abissínio',
    'Peruano',
    'Americano',
    'Silkie',
    'Teddy'
  ],

  Ave: [
    'Calopsita',
    'Periquito',
    'Canário',
    'Papagaio',
    'Agapornis',
    'Diamante-mandarim'
  ],

  Tartaruga: [
    'Tigre-d’água'
  ],

  Jabuti: [],
  Peixe: ['Betta', 'Kinguio', 'Guppy'],
  Furão: [],
  Chinchila: [],
  Rato: [],
  Lagarto: [],
  Serpente: [],
  Outro: []
}

export function normalizarPet(valor) {
  return String(valor ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLocaleLowerCase('pt-BR')
    .trim()
}

export function opcoesUnicas(valores = []) {
  const unicos = new Map()

  valores.filter(Boolean).forEach(valor => {
    const texto = String(valor).trim()
    const chave = normalizarPet(texto)

    if (chave && !unicos.has(chave)) {
      unicos.set(chave, texto)
    }
  })

  return [...unicos.values()].sort(
    (a, b) => a.localeCompare(b, 'pt-BR')
  )
}

export const sugestoesEspecies = opcoesUnicas(
  Object.keys(catalogoPets)
)

export function sugestoesRacas(especie = '') {
  const termo = normalizarPet(especie)

  return opcoesUnicas(
    Object.entries(catalogoPets)
      .filter(([nome]) =>
        normalizarPet(nome).includes(termo)
      )
      .flatMap(([, racas]) => racas)
  )
}