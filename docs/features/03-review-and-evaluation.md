# Feature 3 — Review e avaliação

## Objetivo

O **fluxo completo de um review**: abrir um PR numa tela parecida com a do GitHub, comentar linhas, finalizar com os botões do GitHub, ver a **consequência simulada**, responder a **pergunta de porquê** e receber uma **avaliação rigorosa** com nota e métricas.

## Antes de começar

- Pré-requisito: feature 2 concluída (existem PRs `ready` no banco).
- Leia em `docs/spec.md`: seções **3**, **3.1**, **6**, em **9.2** as entidades `Review`, `ReviewComment` e `ConceptQuestion`, e em **10** as telas 3, 4 e 5.

## Etapas

1. **Models**
   - `Review`: pull_request_id, comentário geral, ação (`approve_and_merge`, `request_changes`, `comment` — enum `ReviewAction`), consequência exibida, tempo gasto, métricas da seção 6 (`depth_score` fica nulo por enquanto), `final_score`, `passed`, feedback, status.
   - `ReviewComment`: review_id, arquivo, linha inicial e final, gravidade, texto, correção sugerida, `matched_issue_id`, `is_false_positive`, `explanation_correct`, `severity_correct`.
   - `ConceptQuestion`: review_id, pergunta, resposta, nota.
2. **Início do review**
   - Botão "Novo PR" no `Dashboard` usa o `PullRequestPicker`, agora informando os PRs que eu já revisei.
3. **Tela de review** (React)
   - Título, descrição e diff (`react-diff-view` — leia o pacote antes de usar).
   - Clicar numa linha (ou selecionar um trecho) abre a caixa de comentário com gravidade, texto e correção sugerida. Dá para editar e apagar comentários antes de enviar.
   - Cronômetro do tempo gasto (seção 6.1): para de contar quando a aba fica muito tempo sem interação.
   - Caixa de **comentário geral do review**, obrigatória para `request_changes`.
   - Botões **Approve and merge**, **Request changes** e **Comment**.
   - **As props da página nunca incluem o gabarito.** Teste as props do Inertia.
4. **Envio e consequência** (`SubmitReview`)
   - Salva o review e os comentários.
   - Mostra a consequência simulada que já vem no gabarito (seção 3.1), conforme a ação e se o PR tinha erro. Sem chamada extra ao LLM.
5. **Pergunta de porquê**
   - Tela com a pergunta do gabarito (`concept_question`) e uma caixa de resposta.
6. **Avaliação** (`EvaluateReview`, em job)
   - **Em PHP:** casar cada comentário com um problema do gabarito por arquivo e sobreposição de linhas (tolerância configurável, ex.: ±2 linhas). Comentário sem casamento com problema nem com achado alternativo → falso positivo.
   - **No LLM** (tarefa de avaliar review): só o que exige linguagem — se a explicação de cada comentário casado está correta, a qualidade do comentário (clareza, sugestão de correção, tom), se o comentário geral destaca o problema mais grave (`prioritization_score`) e a nota da resposta da pergunta de porquê. Resposta em JSON.
   - **Em PHP** (`ReviewScoreCalculator`): um problema só conta como encontrado se a linha casar **e** a explicação estiver correta; `detection_rate`, `false_positive_count`, `severity_accuracy`, `verdict_correct`, `noise_ratio`, `actionability_score` e `final_score` com pesos de `config/scoring.php`.
   - `noise_ratio`: comentários `nit` em relação aos relevantes, com penalidade maior quando o PR tem problema `blocker` ou `major` (seção 6, "Julgamento").
   - `actionability_score`: comentários relevantes com correção sugerida em relação ao total de relevantes.
   - **Tempo** (seção 6.1): `ReferenceTimeCalculator` (PHP) calcula o tempo de referência pelo tamanho do diff, nível e dificuldade; `speed_ratio` = tempo gasto ÷ referência. Peso do tempo começa em **zero** em `config/scoring.php`; quando ligado, só conta a favor em review aprovado.
   - Veredito correto, em PHP: PR com problema `blocker` ou `major` → `request_changes`; PR sem erro → `approve_and_merge`; os demais casos conforme a configuração.
   - `passed = final_score >= nota mínima` (configurável, ex.: 7).
   - Ao terminar, dispara o evento `ReviewEvaluated` (as features 5 e 6 vão ouvir esse evento).
7. **Tela de resultado**
   - Nota, métricas, gabarito revelado (problemas, distratores e achados alternativos) e o feedback de cada comentário, marcando acerto, falso positivo e problema não encontrado.

## Fora do escopo

- Modo Ensino (feature 5). Na tela de resultado, não crie botão para ele ainda.
- Dashboard com gráficos e progresso por tópico (feature 6).
- Aprofundamento do Dev 3 (feature 7).
- Modo Git (feature 11).

## Critérios de aceite

- [x] O gabarito nunca aparece nas props das telas de review e de pergunta (testado).
- [x] Cada ação mostra a consequência certa para PR com e sem erro (testado).
- [x] O casamento por linhas e os falsos positivos são calculados em PHP (testes unitários, incluindo tolerância e achados alternativos).
- [x] Comentário na linha certa com explicação errada não conta como encontrado (testado).
- [x] O veredito correto é calculado em PHP (um teste por caso).
- [x] `noise_ratio` e `actionability_score` são calculados em PHP, incluindo a penalidade maior quando há problema grave (testes unitários).
- [x] A nota final usa os pesos de `config/scoring.php`, incluindo as métricas de julgamento (testado).
- [x] O tempo de referência e o `speed_ratio` são calculados em PHP; com peso zero, o tempo não muda a nota; com peso ligado, só ajuda em review aprovado (um teste por caso).
- [x] A tela de resultado mostra o meu tempo e o tempo de referência.
- [x] O evento `ReviewEvaluated` é disparado (testado).
- [x] Fluxo completo em feature test: abrir PR → comentar → ação → consequência → pergunta → resultado.

## Como testar manualmente

1. Gerar alguns PRs (feature 2) e clicar em "Novo PR".
2. Fazer um review bom, um review com falso positivo, um aprovando um PR com erro e um cheio de comentários de estilo num PR com problema grave.
3. Conferir a consequência, a nota, as métricas e o feedback de cada caso.
