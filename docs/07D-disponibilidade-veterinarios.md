
# VetFlow — Missão 07D
## Disponibilidade dos veterinários e integridade da agenda

## 1. Identificação

- Projeto: VetFlow
- Missão: 07D
- Período planejado: 07/12/2026 a 12/12/2026
- Encerramento da integração: 15/12/2026
- Branch original: feat/disponibilidade-veterinarios
- Branch de integração: main
- Pull Request: #12
- Situação: implementação integrada à main, com pendências complementares documentadas.

## 2. Objetivo

Implementar a estrutura de disponibilidade dos veterinários,
fortalecer as regras de negócio da agenda, prevenir conflitos
entre consultas e padronizar o tratamento de datas e horários
em todo o sistema.

A missão também busca garantir a integridade dos registros,
a segurança das operações e a compatibilidade com as
funcionalidades existentes do VetFlow.

## 3. Tecnologias utilizadas

- Laravel
- PHP
- Vue.js
- JavaScript
- MySQL
- Docker
- Cypress
- PHPUnit
- Node.js
- Vite
- Git
- GitHub

## 4. Funcionalidades implementadas

### 4.1. Disponibilidade semanal

- Configuração dos dias de atendimento pela API.
- Configuração de múltiplos períodos de atendimento.
- Configuração da duração das consultas.
- Validação de horários invertidos.
- Validação de períodos sobrepostos.
- Validação da duração mínima dos períodos.
- Proteção dos agendamentos existentes.
- Isolamento das configurações por veterinário.
- Compatibilidade com profissionais que ainda não
  configuraram sua disponibilidade.

### 4.2. Bloqueios de disponibilidade

- Cadastro de períodos indisponíveis pela API.
- Listagem dos bloqueios cadastrados.
- Exclusão de bloqueios próprios.
- Validação de períodos inválidos.
- Prevenção de bloqueios sobrepostos.
- Prevenção de conflitos com consultas ativas.
- Armazenamento das datas dos bloqueios em UTC.
- Proteção contra acesso aos bloqueios de outro profissional.

### 4.3. Integração com a agenda

- Validação do expediente semanal.
- Validação da duração das consultas.
- Prevenção de consultas sobrepostas.
- Validação de bloqueios de disponibilidade.
- Validação de reagendamentos.
- Proteção de consultas futuras.
- Proteção de consultas em andamento.
- Impedimento de agendamentos no passado.
- Preservação do histórico de remarcações.

### 4.4. Reutilização de horários cancelados

- Liberação dos horários de consultas canceladas.
- Preservação dos registros cancelados.
- Permissão de múltiplos registros cancelados no mesmo horário.
- Prevenção de duplicidade entre horários reservados.
- Restrição de unicidade no banco de dados.
- Ocultação da coluna interna horario_reservado na API.

### 4.5. Padronização de fuso horário

- Laravel configurado em UTC.
- PHP configurado em UTC.
- MySQL utilizando UTC no ambiente validado.
- Armazenamento dos agendamentos em UTC.
- Horário operacional America/Sao_Paulo.
- Conversão centralizada no back-end.
- Conversão centralizada no front-end.
- Tratamento de datas ISO 8601 com fuso explícito.
- Preservação de instantes recebidos com offset.
- Validação de viradas de dia e de ano.
- Tratamento do dia brasileiro nos indicadores.
- Exibição dos horários da agenda independentemente
  do fuso configurado no navegador.

### 4.6. Integração com o front-end

Componentes revisados:

- Agenda profissional.
- Formulário de novo agendamento.
- Formulário de reagendamento.
- Histórico de reagendamentos.
- Dashboard profissional.
- Prontuário.
- Dashboard administrativo.
- Listagem administrativa de veterinários.

Foi criado um utilitário JavaScript compartilhado
para interpretação, conversão e formatação de datas.

A interface específica de configuração de disponibilidade
semanal e bloqueios ainda não foi implementada.

### 4.7. Integridade temporal

- Impedimento de consultas no passado.
- Impedimento de consultas no instante atual.
- Proteção de consultas durante seu período previsto.
- Impedimento de alterações de duração durante consultas ativas.
- Validação das alterações de expediente.
- Prevenção de conflitos ao aumentar a duração global.
- Preservação dos registros após operações recusadas.
- Revalidação do horário após aquisição do bloqueio
  transacional na criação e no reagendamento.

### 4.8. Concorrência e transações

Utilização de transações e bloqueios de registros
com lockForUpdate() nas operações relevantes:

- Criação de agendamentos.
- Reagendamento de consultas.
- Alteração da disponibilidade semanal.
- Criação de bloqueios.
- Exclusão de bloqueios.
- Criação de rascunhos de prontuário.
- Finalização de atendimentos.

As operações protegidas compartilham o bloqueio inicial
do veterinário para coordenar alterações concorrentes.

A finalização do atendimento preserva a atualização
do prontuário e do agendamento na mesma transação.

A proteção foi revisada no código e validada por testes
funcionais. Testes com requisições realmente simultâneas
permanecem pendentes.

## 5. Regras de negócio

### RN-01 — Conflito entre consultas

Um veterinário não pode possuir consultas sobrepostas
em horários reservados, considerando a duração configurada.

### RN-02 — Expediente semanal

Uma consulta deve respeitar integralmente o expediente
configurado pelo profissional.

### RN-03 — Bloqueios

Uma consulta não pode invadir um período de indisponibilidade.

### RN-04 — Consultas canceladas

Consultas canceladas não reservam horários.

Os registros cancelados devem permanecer no histórico.

### RN-05 — Alteração de expediente

Alterações de expediente não podem prejudicar consultas
futuras ou consultas ativas em andamento.

### RN-06 — Duração das consultas

A duração deve estar entre 15 e 240 minutos.

A duração global não pode ser alterada durante uma
consulta ativa em andamento.

A ampliação da duração também deve considerar possíveis
conflitos com consultas recentes e futuras.

### RN-07 — Agendamentos no passado

Não é permitido criar agendamentos no passado
ou no mesmo instante atual.

A proteção deve existir no front-end e no back-end.

### RN-08 — Reagendamento

Somente consultas pendentes ou confirmadas podem
ser reagendadas.

O novo horário deve estar no futuro, respeitar as regras
da agenda e ser diferente do horário anterior.

O motivo e o histórico de remarcação devem ser preservados.

### RN-09 — Fuso horário

Agendamentos são armazenados em UTC e apresentados
no horário operacional America/Sao_Paulo.

Datas recebidas com offset explícito devem preservar
o instante originalmente informado.

### RN-10 — Isolamento profissional

Cada veterinário pode acessar e modificar somente
seus próprios dados profissionais, respeitando
as autorizações existentes.

### RN-11 — Agenda configurada sem expediente

Uma agenda configurada sem períodos disponíveis
não aceita novos agendamentos.

### RN-12 — Compatibilidade

Veterinários que ainda não configuraram a disponibilidade
mantêm a compatibilidade com o fluxo anterior.

As demais validações de conflitos e bloqueios
continuam sendo aplicadas.

### RN-13 — Prontuário vinculado

Um prontuário vinculado deve corresponder ao pet
do agendamento e ao veterinário autenticado.

Não é permitido criar dois prontuários para
o mesmo agendamento.

### RN-14 — Finalização do atendimento

A finalização do prontuário vinculado deve atualizar
o status do agendamento na mesma transação.

## 6. Estrutura do banco de dados

### 6.1. Tabelas adicionadas

- veterinario_horarios
- veterinario_bloqueios

### 6.2. Campos relacionados

- duracao_consulta_minutos
- disponibilidade_configurada
- horario_reservado

### 6.3. Migrations adicionadas

- 2026_12_07_120000_create_veterinario_disponibilidades_tables.php
- 2026_12_08_120000_add_disponibilidade_configurada_to_veterinarios_table.php
- 2026_12_09_120000_permitir_reutilizacao_horarios_cancelados.php

### 6.4. Situação das migrations

No ambiente de desenvolvimento:

- Total de migrations: 22.
- Migrations executadas: 22.
- Migrations pendentes: 0.
- As três migrations da missão foram executadas no lote 10.

## 7. Arquitetura e arquivos principais

### 7.1. Controllers

- DisponibilidadeController.php
- BloqueioDisponibilidadeController.php
- AgendamentoController.php
- ProntuarioController.php
- DashboardProfissionalController.php
- AdminDashboardController.php

### 7.2. Models

- Veterinario.php
- Agendamento.php
- HorarioVeterinario.php
- BloqueioVeterinario.php

### 7.3. Serviços do back-end

FusoHorarioAgenda.php:

Responsável por centralizar as conversões entre
UTC e America/Sao_Paulo, interpretar datas recebidas
e calcular os limites dos dias locais.

VerificadorHorarioAgendamento.php:

Responsável por verificar conflitos, sobreposições,
bloqueios e compatibilidade com o expediente semanal.

### 7.4. Utilitário do front-end

resources/js/utils/fusoHorarioAgenda.js

Responsável por interpretar datas da API,
formatar horários no fuso brasileiro e auxiliar
nas validações dos formulários de agendamento.

## 8. Estratégia de qualidade e testes

### 8.1. Resultados consolidados

| Suíte | Total | Aprovados | Falhas |
|---|---:|---:|---:|
| Laravel | 240 | 240 | 0 |
| Cypress | 84 | 84 | 0 |
| JavaScript | 36 | 36 | 0 |
| Total | 360 | 360 | 0 |

Informações complementares:

- Laravel: 913 assertions.
- Cypress: 19 arquivos de testes.
- JavaScript: 180 execuções em cinco rodadas.
- Validação manual da Agenda em quatro fusos.
- Build do front-end aprovado.
- Sintaxe PHP aprovada.
- Git diff --check aprovado.

Os resultados representam as últimas execuções
de cada suíte antes da integração na main.

### 8.2. Testes de disponibilidade

- DisponibilidadeTest.php
- DisponibilidadeIntegridadeTest.php
- BloqueioDisponibilidadeTest.php
- IntegracaoAgendaDisponibilidadeTest.php

### 8.3. Testes de integridade temporal

Arquivo:

tests/Feature/IntegridadeTemporalAgendaTest.php

Cenários aprovados:

| ID | Cenário | Resultado |
|---|---|---|
| TEMP-001 | Fechar agenda durante consulta | Aprovado |
| TEMP-002 | Reduzir duração durante consulta | Aprovado |
| TEMP-003 | Aumentar duração durante consulta | Aprovado |
| TEMP-004 | Preservar consulta em andamento | Aprovado |
| TEMP-005 | Fechar expediente após término previsto | Aprovado |
| TEMP-006 | Criar consulta no passado | Aprovado |
| TEMP-007 | Criar consulta no instante atual | Aprovado |
| TEMP-008 | Criar consulta futura válida | Aprovado |
| TEMP-009 | Horário passado com fuso explícito | Aprovado |
| TEMP-010 | Consulta cancelada não impede fechamento | Aprovado |
| TEMP-011 | Ampliação de duração com conflito recente | Aprovado |
| TEMP-012 | Reagendamento para o passado | Aprovado |

Total: 12 testes e 60 assertions.

### 8.4. Testes de reutilização de horários

Arquivo:

tests/Feature/ReutilizacaoHorarioCanceladoTest.php

Total: 9 testes aprovados.

Valida a reutilização dos horários cancelados,
a prevenção de duplicidades e a restrição
de unicidade no banco de dados.

### 8.5. Testes de fuso horário

Arquivos:

- tests/Unit/FusoHorarioAgendaTest.php
- tests/JavaScript/fusoHorarioAgenda.test.js
- cypress/e2e/fuso-horario-agenda.cy.js

Resultados:

- PHP: 11 testes unitários aprovados.
- JavaScript: 36 testes aprovados.
- Cypress: 6 testes específicos aprovados.

Cenários cobertos:

- Conversão entre UTC e horário brasileiro.
- Instantes equivalentes com offsets diferentes.
- Virada de dia.
- Virada de ano.
- Datas inválidas.
- Datas sem informação explícita de fuso.
- Validação de horários futuros.
- Formatação de datas e horários.

### 8.6. Regressão do prontuário

- AtendimentoProntuarioTest.php
- ProntuarioProfissionalTest.php
- ProntuarioVinculoEstruturaTest.php

Resultado: 18 testes aprovados e 85 assertions.

### 8.7. Responsividade

Testes automatizados de responsividade profissional,
pública, formulários e navegação mobile aprovados.

Também foi integrado o arquivo:

cypress/e2e/diagnostico-home-mobile.cy.js

Resultado: 2 testes aprovados.

## 9. Limitações e pendências conhecidas

### 9.1. Dados anteriores à padronização de fuso

Foram identificados três agendamentos antigos,
todos com status concluído.

Existe a possibilidade de seus horários terem sido
originalmente gravados sem conversão para UTC.

Os registros foram preservados.

Nenhuma alteração automática foi realizada sem
confirmação dos horários originalmente informados.

### 9.2. Concorrência

As transações e os bloqueios foram revisados.

Ainda são necessários testes com requisições
realmente simultâneas para comprovar os cenários
de concorrência.

### 9.3. Interface de disponibilidade

O back-end da disponibilidade semanal e dos
bloqueios está implementado.

Permanece pendente o desenvolvimento das telas
para configuração pelo veterinário.

### 9.4. Duração das consultas

A duração das consultas é configurada globalmente
por veterinário.

Ainda não existe armazenamento individual da
duração prevista de cada agendamento.

### 9.5. Contratos da API

A API de bloqueios mantém o formato local
Y-m-d H:i por compatibilidade.

Os agendamentos utilizam datas ISO 8601
com informação explícita de fuso.

A serialização dos modelos de prontuário e
veterinário foi analisada.

A inspeção complementar das respostas reais
dos demais endpoints permanece pendente.

### 9.6. Validação manual

A Agenda foi inspecionada visualmente.

A validação manual de fuso horário foi aprovada
nas seguintes configurações do navegador:

- America/Sao_Paulo
- Asia/Tokyo
- Europe/London
- America/Los_Angeles

Os horários exibidos permaneceram consistentes
independentemente do fuso configurado no navegador.

A inspeção visual complementar dos demais componentes
permanece pendente.

## 10. Histórico de desenvolvimento

| Data planejada | Atividade | Situação |
|---|---|---|
| 07/12/2026 | Estrutura de disponibilidade | Executada |
| 08/12/2026 | Integração com a agenda | Executada |
| 09/12/2026 | Correções de regras de negócio | Executada |
| 10/12/2026 | Integração do fuso no front-end | Executada |
| 11/12/2026 | Integridade temporal e transações | Executada |
| 12/12/2026 | Revisão, documentação e publicação | Integração finalizada em 15/12 |

As datas acima representam o planejamento original.

Parte das atividades foi finalizada posteriormente
devido à reorganização do cronograma.

## 11. Versionamento e integração

### 11.1. Commit principal

Hash: 875e33c

Mensagem:

feat: implementa disponibilidade veterinaria e integridade temporal da agenda

Resultado:

- 42 arquivos modificados ou adicionados.
- 5.931 linhas adicionadas.
- 558 linhas removidas.

### 11.2. Commit complementar

Hash: 6f802c2

Mensagem:

test: adiciona diagnostico de responsividade da home mobile

Resultado:

- 1 arquivo adicionado.
- 72 linhas adicionadas.

### 11.3. Pull Request

Pull Request: #12

Endereço:

https://github.com/EmileSouza/vetflow/pull/12

Branch de origem:

feat/disponibilidade-veterinarios

Branch de destino:

main

Commit de merge:

3e6990a

Situação:

Merge realizado com sucesso.

### 11.4. Resultado da integração

- 43 arquivos integrados.
- 6.003 linhas adicionadas.
- 558 linhas removidas.
- Branch main local sincronizada com origin/main.
- Nenhuma alteração local pendente após a integração.

Esses indicadores correspondem ao merge do Pull
Request nº 12, antes da complementação deste documento.

## 12. Próximas atividades propostas

1. Implementar a interface de disponibilidade semanal.
2. Implementar a interface de bloqueios.
3. Integrar as telas com as APIs existentes.
4. Validar mensagens de sucesso e erro.
5. Validar a responsividade das novas telas.
6. Criar testes Cypress para as novas funcionalidades.
7. Avaliar a integração com a busca pública.
8. Realizar testes complementares de concorrência.
9. Investigar os horários dos registros antigos.
10. Completar as validações visuais e dos contratos da API.

## 13. Conclusão

A missão 07D estabeleceu a estrutura de disponibilidade
dos veterinários, fortaleceu a integridade da agenda
e padronizou o tratamento de datas e horários no VetFlow.

As últimas execuções das suítes automatizadas
totalizaram 360 casos de teste aprovados, sem falhas.

A implementação foi publicada no GitHub e integrada
à branch main por meio do Pull Request nº 12.

A estrutura do back-end está disponível para a próxima
etapa de desenvolvimento das interfaces profissionais.

As limitações conhecidas foram registradas neste
documento para acompanhamento nas próximas missões.

A integração da missão está concluída, sem representar
a conclusão integral do módulo de disponibilidade
ou uma certificação de prontidão para produção.
