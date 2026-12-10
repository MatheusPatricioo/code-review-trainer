# Progresso do projeto

> Este arquivo é a memória do projeto entre uma sessão e outra. Leia no início de cada sessão e atualize ao fim de cada etapa e de cada feature.

## Status das features

| # | Feature | Status |
|---|---|---|
| 0 | MVP: Leitura e Review mínimos | ✅ concluída |
| 1 | Fundação: projeto, Docker e camada de LLM | ✅ concluída (back-end; front Inertia adiado na branch `feature/1-inertia-frontend`) |
| 2 | Geração e validação de PRs | ✅ concluída (back-end; treino do MVP adaptado em Blade) |
| 3 | Review e avaliação | ✅ concluída (back-end; telas mínimas em Blade) |
| 4 | Modo Leitura | ✅ concluída (back-end; telas em Blade, sem Monaco) |
| 5 | Modo Ensino | ✅ concluída (back-end; telas em Blade, editor em textarea) |
| 6 | Métricas, dashboard e relatórios | ✅ concluída (back-end; dashboard em Blade + Chart.js) |
| 7 | Níveis, prova de nível e Dev 3 | ✅ concluída (back-end; telas em Blade) |
| 8 | Nivelamento, perfil e tema | ✅ concluída (back-end; telas em Blade + Chart.js) |
| 9 | Trilha Dev IA | ✅ concluída (front na 9a; falta o seu teste manual) |
| 9a | Front em React | ✅ concluída (falta o seu teste manual) |
| 10 | Projeto de treino e bugs reais | ✅ concluída (falta o seu teste manual) |
| 11 | Modo Git | ⏸️ pausada depois da etapa 4 (a 12 veio antes, a seu pedido) |
| 12 | Exercícios com andaime | ✅ concluída na branch `feature/scaffolded-exercises` (falta a sua revisão e o merge) |
| 13 | Técnicas de aprendizado com comprovação | ✅ concluída (técnicas 1 a 4 na `feature/evidence-based-learning`, 5 a 7 na `feature/visual-identity`; falta a sua revisão e o merge) |

Legenda: ⬜ não iniciada · 🟨 em andamento · ✅ concluída

## Etapa atual

Pausado em 10/12/2026. A feature 13 foi concluída e enviada na `feature/visual-identity`. O que falta está em "Próximos passos" logo abaixo: seus testes manuais, a revisão, o merge e as etapas 5 a 7 da feature 11.

## Próximos passos (passagem de bastão, 10/12/2026)

> O que falta para o projeto ficar pronto. Pausado aqui para você mexer em outro projeto.

### Estado atual
- Features 0 a 10, 12 e 13 concluídas. A 11 (Modo Git) está pausada depois da etapa 4.
- Testes: 1937 na aplicação, todos passando, e o Pint limpo (na `feature/visual-identity`).
- Tudo enviado ao GitHub. As branches ficam em cadeia, cada uma saindo da anterior, e nenhuma foi para o `main`:
  - `main` (até a feature 10 e o plano da 12)
  - → `feature/scaffolded-exercises` (feature 12)
  - → `feature/evidence-based-learning` (técnicas 1 a 4 da 13)
  - → `feature/visual-identity` (visual novo, RPG, revisão de UX e técnicas 5 a 7 da 13)
  - A `feature/1-inertia-frontend` é antiga e pode ser apagada.

### O que falta, em ordem
1. **Seus testes manuais**, pelo roteiro "Como testar" de cada seção abaixo:
   - Feature 9 (trilha IA), 9a (front em React) e 10 (projeto de treino e bugs reais).
   - Feature 12 (exercícios com andaime) e feature 13 (as 7 técnicas).
   - O visual novo e o RPG (temas, títulos, avatar), na `feature/visual-identity`.
2. **Revisar as minhas decisões da feature 13:** os domínios de cada item do checklist (técnica 7) e a área do radar como preferência, não como filtro (técnica 6).
3. **Merge no `main`**, depois da revisão. Como as branches estão em cadeia, basta levar a `feature/visual-identity` para o `main`; ela já contém as outras.
4. **Construir o resto da feature 11 (Modo Git)**, numa branch nova a partir da `feature/visual-identity` (ou do `main`, depois do merge):
   - **Etapa 5 — Ler o review:** o botão "Já revisei, buscar review" e o comando `git:fetch-reviews`. Os comentários e a ação do GitHub viram `Review` e `ReviewComment` e seguem o fluxo normal.
   - **Etapa 6 — Lado do autor nos exercícios:** a branch base, o "Enviar solução", o `AuthorWorkflowEvaluator`, o `AuthorSubmission`, as notas no dashboard e o contador no perfil.
   - **Etapa 7 — Segunda opinião externa:** opcional.
   - **Antes de começar:** configurar no `.env` o token de uma **segunda conta** do GitHub (`GIT_TOKEN`, `GIT_REPOSITORY`). O repositório de treino precisa ter pelo menos um commit. Detalhes na seção da feature 11.
5. **Fim:** rodar todos os testes e o Pint, e marcar a 11 como concluída. Com isso, todas as features da especificação ficam prontas.

### Como começar a próxima sessão
1. Abrir o Docker Desktop e rodar `docker compose up -d`. Se o container `app` foi recriado, rodar `docker compose restart web`.
2. Fazer checkout da `feature/visual-identity` (é a mais nova).
3. Ler este arquivo. Para a feature 11, ler `docs/features/11-git-mode.md` e a seção "Feature 11" abaixo.
4. Apresentar o plano e esperar a confirmação, como manda o `CLAUDE.md`.

### O que a feature 8 deixou para a 9 reaproveitar
- **Área "IA" do radar:** já existe (`SkillArea::Ai`) e recebe qualquer resultado com `Track::Ai` (`SkillProfileCalculator::areaOf`). Basta os reviews da trilha IA existirem.
- **Contadores do perfil:** `ActivityCountersCalculator` já separa por trilha; a página só mostra a principal (`BuildProfilePage` passa `Track::Main` e `Level::cases()`). A trilha IA precisa dos níveis dela.
- **Títulos:** `TitlePosition` e `config/themes.php` só têm a trilha principal. A seção 8.7 pede títulos próprios da trilha IA.
- **XP:** já é por trilha e nível (`xp_transactions.track/level`, `XpTransactionRepository::balance`). Faltam os tamanhos de barra dos níveis da IA em `config/xp.php`.
- **Nivelamento:** `PlacementTest.track` existe, mas só a trilha principal é usada; o da IA usa as experiências com IA do currículo (fora do escopo da 8).

### Lições das features 4 a 7 (para não repetir)
- **Escapes no Python:** editar PHP com regex ou barra invertida dentro de heredoc de Python estragou arquivos (`\b` virou backspace, `\x00` virou byte nulo; aconteceu até neste arquivo). Para essas edições, usar a ferramenta Edit, ou Python com string crua (`r'...'`). No fim de cada etapa, procurar caracteres de controle: `grep -rlP '[\x00-\x08\x0B\x0C\x0E-\x1F]' app tests config resources routes database docs`.
- **Constantes de teste com `$`:** usar nowdoc (`<<<'PHP'`), nunca string com aspas duplas.
- **TrimStrings:** o Laravel tira os espaços das pontas dos campos enviados. Testes de código postado devem esperar o texto sem a quebra de linha final.
- **jsonb do PostgreSQL:** reordena as chaves. Em testes de JSON salvo, usar `assertEquals`, não `assertSame`.
- **`qwen2.5:7b`:** cai em chinês com a chave `what_to_know`, copia exemplos do prompt e erra conteúdo técnico. Sempre testar um prompt novo de verdade (tinker com `DB::beginTransaction()` e `rollBack()`) antes de fechar a etapa.
- **Depois de mudar código de job:** `docker compose restart queue-worker`.
- **CRLF:** o Pint deixa alguns arquivos com quebra de linha do Windows. Regex que lê texto colado precisa aceitar `\r` antes do fim da linha (bug achado no `HumanAuditParser`).
- **`php artisan tinker arquivo.php` fica preso no modo interativo.** Use `docker compose exec -T app php artisan tinker < arquivo.php`.
- **Blade:** não misturar `@php(...)` em linha com blocos `@php ... @endphp` no mesmo arquivo: o compilador quebra ("unexpected token @"). Usar sempre o bloco.
- **Registro novo e coluna com default do banco:** o model criado não traz o default da coluna (ex.: `difficulty_streak`); passar o valor explícito no `create`.
- **No banco de dev** há só um review avaliado (id 1, aprovado), útil para testar prompts. Não deixar aula nem review reprovado criado por teste manual, senão a aula obrigatória trava o "Próximo PR".

### Dívidas técnicas abertas (detalhes nas seções das features 4 a 7)
- O fluxo completo do Modo Ensino com provedores reais (reprovar → aula → PR final) ainda não foi feito de ponta a ponta. Vale fazer no teste manual.
- Os prompts do aprofundamento (`ask_follow_up_question`, `evaluate_deep_dive`) só foram testados com fakes (feature 7).

**Resolvidas em 10/12/2026:**
- ~~Sem limpeza para conteúdo `rejected`~~: `php artisan content:prune-rejected` (agendado aos domingos, 5h) apaga PRs, exercícios de leitura, exercícios de aula e desafios rejeitados há mais de 30 dias (`--days` muda). O que eu já respondi fica, e os mais recentes também, para ler o motivo e ajustar os prompts. Uma tela para eles não fez falta: o motivo continua no `pull-requests:show`.
- ~~O consolidado que falha só vai para o log~~: ele se recupera sozinho. Como nada foi salvo, a próxima reprovação já encontra as 3 últimas fora de um consolidado e pede de novo. Agora há um teste para isso.
- ~~Variáveis sem uso no `.env`~~: `CODE_RUNNER_IMAGE` e `CODE_RUNNER_MEMORY_LIMIT` foram removidas.

## Decisões gerais

- **Front todo em React (09/12/2026):** substitui o "foco no back-end" abaixo. Todas as telas viram Inertia + React + TypeScript; Blade só onde faz sentido (PDF do relatório). Migração por contexto, sem mudar comportamento, e as bibliotecas da spec (Recharts, Monaco, `react-diff-view`) entram numa etapa própria no fim. Plano em `docs/features/09a-react-frontend.md`.
- **Foco no back-end (07/12/2026):** as próximas features priorizam o back-end. O front só é feito quando for essencial para a etapa (as telas em Blade do MVP seguem como interface mínima). O front com Inertia + React + TypeScript continua guardado na branch `feature/1-inertia-frontend` e só volta quando uma etapa precisar dele.
- **Avaliar o review usa o validador (Groq), não o local (08/12/2026):** desvio da tabela 9.1, que mandava essa tarefa para o modelo local. Motivo: no MVP o Groq julgou bem as explicações, e um modelo de 7B tende a julgar pior. Dá para trocar para o local pelo `.env`.
- **Config do LLM por provedor e por tarefa (08/12/2026):** `config/llm.php` lista os provedores (cada um com o modelo padrão: `GEMINI_MODEL`, `GROQ_MODEL`, `OPENROUTER_MODEL`, `ANTHROPIC_MODEL`, `OLLAMA_MODEL`) e o provedor de cada tarefa (`LLM_<TAREFA>_PROVIDER`, com `LLM_<TAREFA>_MODEL` opcional). Substitui os papéis "gerador/validador" do MVP. As regras de segurança ficam no código (`LlmTask`): só local, quem confere quem (`checkedTasks`) e sem fallback nas validações.
- **Auditoria usa o OpenRouter por padrão (08/12/2026):** a auditoria confere a avaliação do review, que agora roda no Groq; por isso não pode usar o Groq. Precisa de `OPENROUTER_MODEL` (um modelo `:free`) e `OPENROUTER_API_KEY` quando a auditoria for implementada.
- **Modelo local: `qwen2.5:7b` (08/12/2026):** é o modelo já instalado no Ollama da máquina (o `qwen2.5-coder:7b` da spec não está instalado). Trocar é só `ollama pull qwen2.5-coder:7b` e mudar `OLLAMA_MODEL` no `.env`. A primeira chamada leva ~1 min para carregar o modelo na GPU.
- **Testes bloqueiam qualquer HTTP real (08/12/2026):** `Http::preventStrayRequests()` no `tests/TestCase.php`; os clientes do Prism são testados com `Http::fake`.
- **Fallback só para falhas conhecidas (08/12/2026):** o roteador cai no local apenas com `LlmRequestFailedException` (sem chave, timeout, conexão, erro do provedor). Erros de configuração (`LlmConfigurationException`, incluindo `SameModelValidationException`) e bugs não são escondidos pelo fallback. O fallback é registrado com `Log::warning`.
- **Limites dos planos gratuitos (08/12/2026):** contados com o `RateLimiter` do Laravel no cache (Redis, banco 1), em janelas de 1 min e 24 h corridas a partir da primeira chamada (não no horário de reset do provedor). Os valores padrão (Gemini 15/min e 1000/dia, Groq 30/min e 1000/dia, OpenRouter 20/min e 50/dia) são referências: conferir na página de cada provedor e ajustar no `.env`. Um 429 com espera curta (até `LLM_MAX_RATE_LIMIT_WAIT_SECONDS`, 20 s) ainda espera e tenta uma vez, como no MVP; acima disso (ou sem espera informada, tratada como 60 s) vira `LlmRateLimitedException`.
- **Jobs que chamam o LLM usam o middleware `RetryWhenLlmRateLimited` (08/12/2026):** ele marca a chamada como "dentro da fila" (`LlmCallContext`), e o roteador então repassa o limite em vez de cair no local; o job volta à fila com a espera. Ainda não há jobs (a geração do MVP é síncrona); a feature 2 passa a usar.
- **Feature 2: decisões aprovadas (08/12/2026):**
  - **Adaptar o treino do MVP ao PR novo (desvio do "fora do escopo"):** botão "novo PR" usa o picker; sem PR pronto, dispara a geração e mostra uma página de espera que se atualiza; tela mostra cada arquivo com números de linha; comentário com arquivo + linha. Motivo: sem isso o treino quebra até a feature 3.
  - **Geração sob demanda refaz o PR rejeitado** automaticamente, até 5 tentativas; na geração em lote, os rejeitados só ficam `rejected`.
  - **O gerador cita o trecho de código** de cada problema, alternativa e distrator, e o PHP calcula `line_start`/`line_end` no arquivo `after` (desvio pequeno do JSON da spec; LLMs erram contagem de linhas).
  - **Variedade: evita os tópicos dos últimos 5 PRs** (a spec fala em 3; configurável).
  - **Nível padrão do treino: `dev_1`, dificuldade sorteada entre 1 e 3** (configurável), até existirem níveis do usuário (feature 7).
- **Feature 3: decisões aprovadas (08/12/2026):**
  - **Telas em Blade, não React/Inertia** (foco no back-end). O critério "props sem gabarito" vira teste de que o HTML e os dados da view não trazem o gabarito.
  - **Reviews do MVP apagados** na migration (formato novo; eram dados de teste). Os PRs ficam e voltam a ficar disponíveis.
  - **Veredito certo (configurável):** PR com `blocker`/`major` → só `request_changes`; sem problema → só `approve_and_merge`; só `minor`/`nit` → `request_changes` ou `comment`.
  - **Pesos da nota (soma 10):** detecção 3,0; veredito 2,0; pergunta de porquê 1,5; gravidade 1,0; qualidade dos comentários 0,75; priorização 0,75; acionabilidade 0,5; ruído 0,5; tempo 0. Falso positivo: −1,0 cada. Mínimo 0.
  - **Métricas:** `noise_ratio` = `nit` ÷ relevantes, penalidade dobrada quando o PR tem problema grave; `severity_accuracy` compara a gravidade exata dos comentários que acharam o problema; nota mínima para passar: 7; tolerância de linhas sobe de 1 para 2.
  - **Tempo de referência:** 120 s + 6 s por linha alterada + 60 s por arquivo, × nível (1,0 / 1,2 / 1,4) × (1 + 0,1 × (dificuldade − 1)). Com peso ligado, bônus só em review aprovado e mais rápido que a referência.
  - **Casamento dos comentários com precedência (descoberto no teste real):** 1) problema coberto exatamente; 2) distrator coberto exatamente → falso positivo; 3) problema dentro da tolerância; 4) achado alternativo. Sem isso, um comentário errado num distrator vizinho de um problema virava "linha certa, explicação errada" e não descontava nada.
  - **Uma chamada ao LLM na avaliação** (Groq): explicação certa, qualidade e feedback por comentário casado, `prioritization_score` e nota da resposta de porquê.
- **Feature 4: decisões aprovadas (08/12/2026):**
  - **Rastreamento por injeção com `nikic/php-parser`** (já no `composer.lock`), não Xdebug: o app insere uma captura de linha + `get_defined_vars()` depois de cada instrução; PHP puro e testável.
  - **Exercícios de Leitura do MVP apagados** na migration; a tabela vira `reading_exercises` + `reading_attempts` (seção 9.2).
  - **Tela em Blade, sem Monaco** (foco no back-end): código numerado como na tela de PR.
  - **Botão "Ir para o Dev 1" grava a passagem** numa tabela mínima `reading_level_passages` (data + números dos critérios), para a feature 7 absorver.
  - **Valores padrão (config):** passagem com acerto ≥ 85% nos últimos 30; cada construção ≥ 70% (só as com ≥ 5 tentativas, sobre todas as tentativas de treino); média ≥ 7 nas últimas 5 `explain_function`. Aquecimento não conta para os critérios. Geração em job com página de espera, como no PR.
  - **Depois de passar para o Dev 1, toda resposta de Leitura é aquecimento** (não mexe no estágio nem nos critérios).
- **Feature 5: decisões aprovadas (08/12/2026):**
  - **Editor: textarea monoespaçada** (Tab indenta), sem Monaco; o Monaco entra quando o front React voltar.
  - **Aula obrigatória:** com aula pendente, "Novo PR" leva para a aula; o treino normal volta quando o tópico for dominado (PR final aprovado).
  - **"Acertar" um exercício = resolver em até 2 tentativas** (configurável). Depois de 3 tentativas erradas, mostra a solução e conta como erro. Domínio: 4 de 5, com os 2 últimos certos (configurável).
  - **Exercícios de leitura na aula:** quando o resumo indica que o erro foi não entender o que o código faz, um dos exercícios que não são de código vira um exercício de leitura (fluxo da feature 4).
  - **Nova tarefa `LlmTask::CheckTeachingExercise` (Groq):** o validador independente confere enunciado e gabarito dos exercícios (a feature pede, mas a tarefa não existia); fica em `checkedTasks` de `GenerateTeachingExercise`.
  - **Rampa:** dificuldades de `max(1, d − 2)` até `d` (a do PR em que errei), sem nunca descer.
  - **Explicação e correção dos exercícios no Groq, não no modelo local (aprovado em 08/12/2026):** no teste real, o `qwen2.5:7b` ensinou o conceito errado (sugeriu `groupBy`/`SELECT * GROUP BY` em vez de `sum()` no banco); o Groq acertou em 1,8 s. O resumo do erro continua local (ficou bom). Troca pelo `.env` (`LLM_EXPLAIN_CONCEPT_PROVIDER`, `LLM_CORRECT_EXERCISE_PROVIDER`).
- **Feature 6: decisões aprovadas (08/12/2026):**
  - **Dashboard em Blade com Chart.js por CDN** (não React + Recharts), seguindo o foco no back-end.
  - **PDF com `barryvdh/laravel-dompdf`**, a partir de uma view Blade.
  - **Serviço `scheduler` no `compose.yaml`** rodando `php artisan schedule:work`: relatório semanal na segunda, mensal no dia 1, auditoria semanal com amostra de 20.
  - **Só a aula dominada marca o tópico como dominado** (evento `LessonMastered`, disparado pelo `ConcludeLessonFinalReview`).
  - **O `PullRequestPicker` também prefere PRs prontos dos tópicos prioritários** (revisão vencida e fracos), não só o `TopicSelector` na geração.
  - **"Treinar este tópico":** `POST /pull-requests` com domínio e tópico, que reaproveita um PR pronto do tópico ou gera um.
  - **Tópico fraco:** menor nota média entre os tópicos com pelo menos 2 reviews; empate pelo maior número de erros (configurável).
  - **Texto do relatório no modelo local**, testado de verdade na etapa 6; se escrever mal, perguntar se troca para o Groq.
- **Feature 9: decisões (09/12/2026, tomadas por mim com autorização para seguir o recomendado; RPG fica para depois, a pedido):**
  - **Progresso separado por trilha:** a trilha ativa usa as colunas de `training_settings`; as outras ficam em `track_states` (jsonb) e `levels`. `SwitchTrack` troca os estados. Provas de nível, aulas, tópicos em aberto, títulos vistos e nivelamento também são por trilha.
  - **Tópicos da trilha IA em `config/tracks/ai.php`** (lidos por `domains.ai`), com as proporções de formato por etapa, as palavras-chave de IA do nivelamento e os pesos da nota dos desafios.
  - **Desafios conceituais e de cenário (`ConceptChallenge`):** o Gemini gera enunciado e gabarito (pontos-chave, explicação, pergunta do "por quê"); o Groq confere (aprova ou rejeita, até 3 tentativas). O gabarito fica oculto (`#[Hidden]`) até a resposta ser avaliada.
  - **Nota do desafio em PHP (`ConceptAnswerScorer`):** cobertura dos pontos-chave × 10; uma afirmação errada limita a resposta a 4; final = 0,7 × resposta + 0,3 × "por quê" (10/5/0). Aprovado a partir de 7. O LLM (Groq, validador) só diz quais pontos foram cobertos, quais afirmações estão erradas e se o "por quê" está certo.
  - **Mistura de formatos (`TrainingFormatDraw`):** sorteio com as proporções do config; `ai_architecture` usa o aprofundamento (`expectsDeepDive`).
  - **Respostas de desafio contam** para a dificuldade, as regras de nível, o XP, o radar (área IA) e os contadores do perfil, como "reviews" do nível com 0 falsos positivos. Não entram nas métricas do dashboard nem nos relatórios.
  - **Prova de nível da trilha IA só com PRs** (sem desafios), como a principal.
  - **Nivelamento da trilha IA:** usa só as tecnologias de IA da lista técnica (palavras-chave inteiras, `AiTechnologyFilter`); com alguma, começa em `ai_applied`; sem, em `ai_fundamentals`. Não há rodada de leitura: errar a maioria em `ai_fundamentals` começa lá, na dificuldade mais leve (`FirstStageMissed`). O resultado vale para a trilha do nivelamento mesmo se eu tiver trocado de trilha no meio; o retrato do nivelamento mantém as áreas da outra trilha.
  - **Área "IA" do radar:** recebe todos os domínios da trilha IA; "Treinar só esta área" troca para a trilha da área.
  - **Exercícios do Modo Ensino na trilha IA simulam o cliente de LLM em PHP puro** (o Prism não roda no `code-runner`).
  - **Títulos da trilha IA:** "Dev IA Iniciante", "Dev IA Aplicado", "Arquiteto de IA"; no RPG, os mesmos nomes com ícones (refinar depois).
- **Feature 8: decisões (08/12/2026, tomadas por mim com autorização para seguir o recomendado):**
  - **Telas em Blade + Chart.js (radar), não React + Recharts**, seguindo o foco no back-end. O radar com 8 pontas do Chart.js já é um octógono. O tema escuro vale só nas páginas que pedem (`@section('body-class', 'supports-dark')`, hoje só o perfil), para não estragar as outras telas.
  - **Avatar no disco privado**, servido por `GET /profile/avatar` (sem `storage:link`, que dá problema com os arquivos montados do Windows).
  - **Perfil de habilidades:** nota do review × 10 e acerto da Leitura (100/0, ou nota × 10 nas explicações) entram na média ponderada da área. O peso cai pela metade a cada 30 dias e o resultado de prova de nível pesa 2 (configurável em `config/profile.php`). Área sem resultado fica vazia (no gráfico, 0). "Mais melhorou" compara com o último retrato de pelo menos 30 dias atrás (ou o mais antigo).
  - **Camadas do radar vêm dos retratos (`SkillProfileSnapshot`):** o do nivelamento, o último até um mês atrás ou o último até o fim da data escolhida. O retrato do nivelamento usa o acerto das perguntas por área, não as métricas de review.
  - **Retratos também depois da prova de leitura** (origem `level_exam`), não só da prova de PRs.
  - **Títulos:** no `dev_1` e no `dev_2`, dificuldade 4 ou 5 é o "fim" do nível (`config/themes.php`, `late_from_difficulty`). A animação de subida aparece uma vez, comparando com o último título visto (`user_profiles.last_seen_title_rank`).
  - **Posição na trilha e o `reading`:** as configurações continuam só com níveis de PR. Quando o nivelamento manda para o `reading`, as configurações vão para `dev_1` na dificuldade 1 e o `LevelChange` registra `reading`; o título é "Iniciante"/"Novato" até passar na prova de leitura ou trocar de nível nas configurações (`FindTrackPosition`).
  - **XP (valores em `config/xp.php`):** review aprovado (≥ 7) ganha de 20 (nota 7) a 50 (nota 10); de 5 a 6,9 é neutro (registra 0); abaixo de 5 perde 20. Cada passo de dificuldade acima de 1 dá +10% no ganho e −10% na perda. Bônus: aprovar PR sem problema sem falso positivo +10 (só em review aprovado), exercício resolvido +5, tópico dominado +30, prova aprovada +100. Barra: 500 (`dev_1`), 800 (`dev_2`) e 1000 (`dev_3`).
  - **XP vai para o nível atual das configurações** (reviews, exercícios e aulas); o bônus da prova vai para o nível da prova. Qualquer troca de nível recomeça a barra (conta só desde `level_started_at`). Cada origem dá XP uma vez só.
  - **Reviews da prova de nível não mexem no XP:** a prova tem o próprio bônus, e reprovar nela não pode tirar XP. Exercício errado e prova reprovada não registram nada.
  - **Barra cheia libera a prova** como mais uma condição do `ExamUnlockEvaluator` (o reforço pendente continua travando). Não vale para a prova de leitura: o `reading` não tem barra de XP.
  - **Extração do currículo:** PDF com `smalot/pdfparser`; DOCX lendo o `word/document.xml` com `ZipArchive` (extensão do PHP, sem pacote). Roda num job com uma tentativa só (o modelo local pode levar ~40 s); o arquivo é apagado num `finally` e também no `failed()` do job.
  - **A validação recusa campos extras:** novo parâmetro `rejectUnknownKeys` no `JsonLlmService` para o nível de cima e a regra `array:name,years` em cada tecnologia. A resposta inválida da tarefa local nunca vai para o log (pode ter dado pessoal).
  - **Seniority → nível das perguntas:** júnior → `dev_1`, pleno → `dev_2`, sênior → `dev_3`; sem nível declarado → `dev_1`.
  - **Regras de ajuste (`PlacementRules`, `config/placement.php`):** acerto ≥ 80% → começa no nível com dificuldade 3; ≥ 50% → no nível com dificuldade 1; menos → rodada de 2 perguntas do nível abaixo (1 sobre o currículo e 1 de fundamentos). Abaixo do `dev_1` vêm 2 perguntas de leitura de código: acertar as 2 → `dev_1` na dificuldade 1; senão → `reading`. A primeira rodada tem 5 perguntas (3 do currículo e 2 de fundamentos; sem tecnologias, todas de fundamentos).
  - **Pular o nivelamento:** escolho o nível (o padrão do formulário é o `reading`, como manda a seção 4.0), começa na dificuldade 1 e grava um `LevelChange` de nivelamento com `skipped`.
  - **Apagar a lista técnica** fica nas configurações: apaga tecnologias, nível declarado e atuação de todos os nivelamentos, e mantém o resultado.
  - **Pontos fortes e fracos:** áreas com pelo menos metade das respostas certas são fortes; as outras, fracas. O motivo lista cada rodada e a decisão final (PHP).
- **Feature 7: decisões aprovadas (08/12/2026):**
  - **Núcleo da prova:** 6 PRs de 6 domínios diferentes, escolhendo primeiro os domínios menos cobertos nas provas anteriores (a trilha principal tem 12 domínios; ao longo das provas, todos aparecem).
  - **Passar na prova sempre promove** no modo recomendado. Os critérios de média, domínios e falsos positivos aparecem como barras e liberam a prova "normal". No modo manual, passar mostra "Subir para o próximo nível" em vez de subir sozinho.
  - **Reviews da prova:** um review reprovado não abre aula durante a prova. A prova reprovada cria uma aula por tópico que reprovou (reforço obrigatório). Os reviews da prova contam no progresso por tópico e nas métricas, mas não na média dos últimos 20 PRs da promoção.
  - **Aprovação na prova:** nota ≥ 8 no total e ≥ 7 na parte adaptativa (configurável).
  - **PRs da prova:** núcleo na dificuldade 3 (fixa, configurável); parte adaptativa nos tópicos mais fracos, na dificuldade atual. Faltou PR pronto: gera na fila e mostra uma página de espera. Sem limite de tempo total (só informativo).
  - **Rebaixamento:** "3 reprovações no Modo Ensino do mesmo tópico" = aula chegar à 4ª rodada. "40 PRs sem evolução" = com ≥ 40 PRs no nível, a média dos 20 últimos não supera a dos 20 anteriores. Quando um critério bate, a dificuldade cai para 1 e só rebaixa se o critério continuar valendo depois de mais 10 reviews. Período mínimo entre mudanças de nível: 15 PRs.
  - **Prova do `reading`:** 10 exercícios de leitura, 6 de núcleo (tipos de execução, construções liberadas) e 4 nas construções mais fracas. Aprova com acerto ≥ 85% no total e ≥ 70% na parte adaptativa. Libera pelos critérios da seção 4.0 ou como prova antecipada. Substitui o botão provisório "Ir para o Dev 1".
  - **Dev 3:** o Gemini faz os follow-ups (até 3, um por vez) e dá a nota de profundidade. O `depth_score` tem peso 2,0 só no `dev_3`, com os outros pesos reduzidos na mesma proporção (a soma continua 10).
  - **Dificuldade no modo manual:** fica fixa no valor das configurações (acaba o sorteio entre 1 e 3).
  - **Interpretações da etapa 3 (sem mudar a spec):** os critérios contam só os reviews do nível atual **desde a entrada nele** (`training_settings.level_started_at`, gravado em qualquer troca de nível, inclusive pela tela de configurações). O período mínimo (15 PRs) vale depois de uma troca de nível; no primeiro nível de uso, não há troca anterior. O rebaixamento automático para no `dev_1` (o `reading` nunca é imposto); no `dev_1` a dificuldade ainda cai, mas o nível fica. Depois de subir, a dificuldade vai para 1 (spec 4.3); depois de descer, para 3 (meio do nível de baixo), configurável. A taxa de falsos positivos é falsos positivos ÷ comentários nos últimos 20 PRs.
  - **Interpretações da etapa 4:** uma prova por vez. Os PRs reservados por uma prova ficam fora do treino normal e da aula final do Modo Ensino. Os reviews da prova também não mexem na dificuldade nem no rebaixamento (além de não entrarem na média da promoção). A parte adaptativa usa os tópicos fracos do `TopicProgress` e depois os tópicos dos resumos de erro não superados; faltando tópicos (ex.: primeira prova), completa com tópicos sorteados. A geração de um PR que falhou é pedida de novo depois do tempo de espera (`review.on_demand_wait_minutes`).
  - **Etapa 5 (decisão de 08/12/2026):** reforço da prova do `reading` reprovada = em cada construção que reprovou, acertar 4 dos últimos 5 exercícios dela feitos depois da prova (configurável em `reading.reinforcement`); a página do reading mostra um botão "Reforçar" por construção. Os exercícios da prova contam como aquecimento (não mexem no estágio nem nos critérios da seção 4.0). Passar na prova grava a passagem para o Dev 1 (`ReadingLevelPassage`), como fazia o botão provisório, que foi removido junto com `PassReadingLevel`. Na prova dos PRs, o reforço reaproveita o fluxo de aula obrigatória: um review reprovado por tópico vira `needs_lesson`, e a prova trava até essas aulas serem dominadas.
- **Aviso de fallback na tela fica para depois (08/12/2026):** o `usedFallback` é guardado agora; o aviso aparece quando o front for necessário (foco no back-end).
- **MVP antes da feature 1 completa (07/12/2026):** para começar a treinar em 1 a 2 dias. Telas em Blade, sem Inertia/React por enquanto. Regras do MVP em `docs/features/00-mvp.md`.
- **Composer e npm rodam como root nos containers (07/12/2026):** os arquivos montados do Windows só podem ser escritos por root. Depois do `composer`, devolver o `vendor/` ao `www-data` com `chown -R www-data:www-data vendor`.
<!-- Decisões que valem para o projeto todo (ex.: banco escolhido, versão do Laravel, bibliotecas). Uma linha por decisão, com o motivo. -->

- **Orçamento zero (07/12/2026):** nenhuma tarefa pode depender de API paga. Motivo: o projeto não tem orçamento. Isso muda a tabela da seção 9.1 da especificação, onde a API do Claude aparecia como provedor padrão.
- **Gerador remoto principal: Gemini, no plano gratuito.** Assume as tarefas que a seção 9.1 mandava para a API do Claude (gerar PR, gabarito, exercícios, perguntas de nivelamento, aprofundamento do `dev_3`).
- **Validador independente: Groq, no plano gratuito (07/12/2026).** O OpenRouter (modelos `:free`) fica configurado como segunda opção, trocável só pelo `.env`. Motivo: o plano gratuito do Groq é estável e usa modelos abertos de outra família, o que respeita "quem escreve não revisa". O suporte do Prism ao Groq foi conferido no repositório (v0.103.0) e precisa ser confirmado no `vendor/` na instalação.
- **Modelo local (Ollama, ~7B na RTX 4060):** resumo do erro, explicar conceito, corrigir exercícios, texto dos relatórios e extração do currículo (esta sempre local).
- **API do Claude: opcional e desligada por padrão.** Só é usada se eu ligar no `.env`.
- **Cliente remoto genérico em vez de um `ClaudeLlmClient` fixo:** um único cliente com Prism, configurado por provedor, para trocar de provedor só pelo `.env` e pelo `config/llm.php`. Isso substitui o `ClaudeLlmClient` citado na feature 1.
- **Limites dos planos gratuitos:** limites por minuto e por dia de cada provedor ficam em `config/llm.php`. A geração de PRs e exercícios acontece em lote e é reaproveitada (seção 9.1).
- **Erro 429 e fallback (07/12/2026):** num 429 dentro de um job, o job espera e tenta de novo mais tarde, **sem cair no local**, para não encher o banco de PRs com conteúdo de um modelo de 7B. O fallback para o local fica só para os outros erros (sem chave, timeout, erro do servidor) e para chamadas fora de fila. A validação e a auditoria **nunca** caem para o gerador, em nenhum caso.
- **Banco: PostgreSQL (07/12/2026).** Motivo: `jsonb` forte para o `answer_key` e as métricas.
- **Docker próprio em vez do Laravel Sail (07/12/2026):** `compose.yaml` com PHP 8.5-FPM (rodando como `www-data`), Nginx, PostgreSQL 18, Redis 8 e worker de fila. Motivo: o Sail depende de bash/WSL e de PHP na máquina, e o projeto roda tudo em container. Laravel 13.45.0.
- **`vendor/` num volume do Docker (07/12/2026):** ler o `vendor/` da pasta do Windows deixava cada requisição com 2 a 5 s. No volume, cai para ~0,1 s. Consequência: o PhpStorm precisa do interpretador remoto via Docker Compose para enxergar as bibliotecas. O `node_modules/` segue a mesma regra no passo 2.
- **Arquitetura em camadas, como no `CLAUDE.md` (07/12/2026):** Controller → Use Case → Contracts / Services / Repositories, com a infraestrutura (Prism, Ollama, Redis) só em `app/Infrastructure`. Prioridade para boas práticas e separação de responsabilidades. DDD completo (agregados, value objects, bounded contexts como módulos) fica para quando houver regra de negócio que justifique, a partir da feature 2.

---

## Registro por feature

### Feature 0 — MVP
- **Data:** 07/12/2026
- **O que foi feito:**
  - Camada de LLM mínima: `LlmClient`, `RemoteLlmClient` com Prism (um cliente para todos os provedores), `FakeLlmClient`, `JsonLlmService` (valida e tenta de novo uma vez), `PromptLoader` e `LlmModelResolver` (papel de gerador ou validador por tarefa).
  - `DockerCodeRunner`: `php:8.3-cli` descartável, sem rede, somente leitura, sem capabilities, usuário `nobody`, 128 MB, 0,5 CPU, 32 processos e 5 s de limite. O código entra pelo stdin.
  - **Leitura** (`/reading`): o Gemini gera função + chamada; o PHP confere o tamanho, roda no container e guarda a saída real. A resposta é comparada em PHP, aceitando formas equivalentes (`[1, 2]`, `[1,2]`, `'abc'`, `abc`, `TRUE`...).
  - **Review** (`/pull-requests`): o PHP sorteia se o PR tem erro (25% sem erro); o Gemini gera o PR e o gabarito; o Groq revisa às cegas; o PHP compara e descarta se não bater (até 3 tentativas). Na tela, código numerado, comentários (clicando no número da linha), Aprovar ou Pedir mudanças. O PHP casa as linhas, o Groq julga só as explicações, o PHP calcula a nota e mostra o gabarito.
- **Arquivos principais:** `app/Infrastructure/Llm/RemoteLlmClient.php`, `app/Infrastructure/CodeRunner/DockerCodeRunner.php`, `app/Services/Llm/*`, `app/Services/Reading/*`, `app/Services/PullRequests/*` (`LineMatcher`, `CodeExcerptLocator`, `AnswerKeyCrossCheck`), `app/Services/Reviews/*` (`CommentMatcher`, `ReviewGrader`, `ReviewScoreCalculator`), `app/UseCases/{Reading,PullRequests,Reviews}/*`, `resources/prompts/*.md`, `config/{llm,code_runner,reading,review,scoring}.php`.
- **Decisões (e por quê):**
  - **O gerador não informa números de linha:** ele cita o trecho de código de cada problema e o `CodeExcerptLocator` acha as linhas em PHP. Motivo: LLMs erram contagem de linhas. Já o validador recebe o código numerado e devolve as linhas.
  - **O papel de cada tarefa (gerar ou validar) fica no código** (`LlmTask::role()`), não no config: nenhuma configuração manda validação para o gerador. Mesmo provedor e modelo nos dois papéis lança `SameModelValidationException`.
  - **Nota do PR sem erro:** segue a mesma fórmula, ou seja, 7 pela detecção (não havia o que achar) + 3 pelo veredito − 1,5 por falso positivo. Exemplo: aprovar com um comentário indevido dá 8,5.
  - **Comentário na linha certa com explicação errada:** não conta como achado nem como falso positivo. Dois comentários certos no mesmo problema contam uma vez só. Comentário numa observação aceitável não conta nem desconta.
  - **Contexto novo `Reading`** em controllers, use cases e services (o `CLAUDE.md` não tinha um contexto para a Leitura).
  - **Pint também roda como root** (precisa gravar cache e arquivos montados do Windows).
- **Desvios da especificação:**
  - Sem Ollama, roteador, fallback e limites dos planos gratuitos (ficam na feature 1). O cliente remoto é chamado direto.
  - Geração síncrona, dentro da requisição (sem fila). Timeouts aumentados: PHP `max_execution_time = 300` e Nginx `fastcgi_read_timeout 300s`.
  - Telas em Blade com CSS embutido, sem Inertia/React.
  - Socket do Docker montado no container `app`, em vez do serviço `code-runner` isolado.
- **Teste com as APIs reais (07/12/2026):**
  - Modelos trocados: `gemini-2.5-flash` foi aposentado para contas novas e `llama-3.3-70b-versatile` saiu do Groq. Agora: gerador **`gemini-3.5-flash-lite`** e validador **`openai/gpt-oss-120b`** (Groq), de famílias diferentes. Os Gemini flash completos (3.5 a 3.8) não respondem em 40 s no plano gratuito.
  - Leitura: exercício gerado em ~6 s, respondido pela tela e conferido com a saída real.
  - Review: PRs aceitos em 10 a 30 s. O validador barra PRs com problemas fora do gabarito, como esperado. Review julgado pelo Groq com feedback em português.
  - Ajustes feitos depois do teste: checagem de sintaxe do PR em PHP antes do validador (`PhpSyntaxChecker`, que só analisa e não executa); prompt pedindo trecho mínimo (1 a 3 linhas) no gabarito; nova tentativa quando o provedor está sobrecarregado (só nesse erro, nunca no 429); log das respostas JSON inválidas; correção de um bug em que um comentário com UTF-8 inválido fazia o `json_encode` falhar em silêncio e o validador receber a lista vazia (agora usa `JSON_THROW_ON_ERROR`, e a entrada passa por `mb_scrub`).
- **Variedade dos PRs (07/12/2026):** o domínio é sorteado em PHP excluindo o do PR anterior (`DomainPicker`), e o gerador recebe os títulos dos problemas do PR anterior para não repeti-los nem usar variações próximas. Depois ampliado (pedido explícito): os problemas dos **últimos 5 PRs** vão para o prompt (`recent_pull_requests_to_avoid`). O domínio continua excluindo só o do PR anterior, porque excluir 5 de 8 domínios deixaria pouca escolha. Como o gerador lite não obedecia (o N+1 saiu em dois PRs seguidos), **o tópico passou a ser sorteado em PHP** (`TopicPicker`, coluna `topic`): `config/review.php` lista os tópicos de cada domínio (seção 5.2) e o sorteio evita os tópicos dos últimos 5 PRs e o domínio do anterior, relaxando nessa ordem se faltar opção. O prompt manda o problema ser só daquele tópico. Teste real: 6 PRs seguidos, 6 tópicos diferentes, todos gerados.
- **JSON do gerador:** o Gemini às vezes deixa sem escape as barras dos namespaces do PHP (`App\Models`) e escapa o cifrão (`\$this`). Quando o JSON não é válido, o `JsonLlmService` tenta uma segunda leitura, dobrando as barras soltas e lendo `\$` como `$`. A mensagem de erro de sintaxe passou a mostrar a linha com problema.
- **Testes não gravam mais no `storage/logs/laravel.log`** (`LOG_CHANNEL=null` no `phpunit.xml`).
- **Pendências / dívidas técnicas:**
  - Tentativas de geração subiram de 3 para **5** (`max_generation_attempts`): num teste, 5 de 5 cliques geraram PR, em 5 a 17 s.
  - **Limite por minuto do Groq gratuito:** gerar PRs seguidos estoura o limite. O `RemoteLlmClient` espera o `retry-after` e tenta de novo uma vez, se a espera for de até 20 s (`max_rate_limit_wait_seconds`); acima disso, falha com mensagem clara. Não é a regra de fila da feature 1, que continua valendo quando houver fila.
  - O gerador lite às vezes ainda cita trechos maiores que 3 linhas no gabarito (um PR veio com 6). Se incomodar, recusar em PHP trechos acima de 3 linhas, o que gera mais descartes.
  - Um comentário de estilo ("deveria ser readonly") conta como falso positivo (−1,5). Está de acordo com a regra do MVP, mas pode parecer duro.
  - **Socket do Docker no `app`** dá ao app controle total do Docker da máquina. Trocar por um serviço `code-runner` isolado.
  - ~~Banco de testes separado (PostgreSQL)~~ feito na feature 1 (`code_review_trainer_testing`).
  - Os use cases e o `DockerCodeRunner` não têm testes automatizados (o escopo do MVP pediu testes só na lógica). Foram verificados à mão, com o fake e o container de verdade.
  - Passo 2 da feature 1 (Inertia) está na branch `feature/1-inertia-frontend`. Ela vai precisar de rebase, porque a `main` mudou `routes/web.php`, `compose.yaml` e `bootstrap/app.php`.
- **Como testar manualmente:**
  1. Pôr `GEMINI_API_KEY` e `GROQ_API_KEY` no `.env` (gratuitas em aistudio.google.com e console.groq.com).
  2. `docker compose up -d --build`, `docker compose restart web` e `docker compose exec app php artisan migrate`.
  3. Abrir http://localhost:8080, ir em **Leitura**, gerar um exercício, responder e ver a saída real.
  4. Ir em **Review** e gerar um PR. Leva de 30 s a alguns minutos, porque pode descartar e gerar de novo. Comentar linhas clicando no número, escolher Aprovar ou Pedir mudanças e ver a nota e o gabarito.
  5. Se a geração falhar, a mensagem na tela diz o motivo; os PRs descartados ficam em `storage/logs/laravel.log`.

### Feature 1 — Fundação: projeto, Docker e camada de LLM
- **Data:** 07/12/2026 (passos 1 e 2) e 08/12/2026 (back-end, passos 3 a 10)
- **O que foi feito:**
  - **Testes no PostgreSQL:** a suíte roda no banco `code_review_trainer_testing`, separado do banco da aplicação, no lugar do SQLite em memória. O banco é criado por `docker/postgres/create-testing-database.sh` quando o volume nasce.
  - **`LlmTask` com as 16 tarefas da tabela 9.1** (mais `ping`, técnica). As regras de segurança ficam no código:
    - `isLocalOnly()`: só a extração do currículo;
    - `checkedTasks()`: quem confere quem. A revisão às cegas confere o PR, a auditoria confere o PR e a avaliação do review, e a conferência da descrição confere o exercício de Leitura;
    - `allowsFallback()`: falso para as validações.
  - **`config/llm.php` por provedor e por tarefa:** cada provedor tem o modelo padrão e os limites gratuitos. Cada tarefa diz o provedor, com o modelo como opção, e pode ser trocada pelo `.env` (`LLM_<TAREFA>_PROVIDER` e `LLM_<TAREFA>_MODEL`).
  - **`LlmModelResolver`:**
    - resolve o modelo de cada tarefa;
    - força o local nas tarefas só locais;
    - lança `SameModelValidationException` quando uma validação usa o mesmo provedor e modelo da tarefa que ela confere;
    - `localFor()` nunca falha por causa de config remoto quebrado.
  - **`OllamaLlmClient`** (local) e **`RemoteLlmClient`** (um cliente para Gemini, Groq, OpenRouter e Claude):
    - o remoto falha **antes** de chamar quando não há chave;
    - falhas de conexão e timeout viram `LlmRequestFailedException`, o que corrige um furo do MVP;
    - os dois têm `sendWith()` para testar um provedor direto.
  - **`LlmRouter`** é o `LlmClient` da aplicação:
    - manda cada tarefa ao provedor configurado;
    - cai no local quando o remoto falha, com `usedFallback = true` e `Log::warning`;
    - validação e auditoria nunca caem;
    - o currículo nunca vai à API.
  - **`generated_by` honesto:** o `JsonLlmService` devolve `JsonLlmResponse` (payload + resposta), e os geradores gravam o modelo que respondeu de fato, por exemplo `ollama/qwen2.5:7b` depois de um fallback.
  - **Limites gratuitos:**
    - `ProviderRateLimiter` conta as chamadas por provedor por minuto e por dia no Redis e recusa acima do config, lançando `LlmRateLimitedException`;
    - um 429 com espera longa (ou sem espera informada) também lança essa exceção;
    - o middleware de job `RetryWhenLlmRateLimited` devolve o job à fila com a espera, e o roteador não cai no local dentro da fila (`LlmCallContext`);
    - fora de fila, o limite cai no local.
  - **`php artisan llm:ping {provider}`:** pergunta curta direto ao modelo padrão do provedor, sem roteamento nem fallback. Mostra a resposta, o modelo e o tempo.
  - **Testes não chegam à rede:** `Http::preventStrayRequests()` no `tests/TestCase.php`. Os clientes do Prism são testados com `Http::fake`, e o resto com o `FakeLlmClient`, que agora também enfileira falhas.
- **Arquivos principais:**
  - `app/Enums/LlmTask.php`, `config/llm.php`;
  - `app/Services/Llm/{LlmModelResolver,LlmRouter,ProviderRateLimiter,LlmCallContext,JsonLlmService}.php`;
  - `app/Infrastructure/Llm/{OllamaLlmClient,RemoteLlmClient}.php`;
  - `app/Exceptions/{LlmRateLimitedException,LlmRequestFailedException,LlmConfigurationException,SameModelValidationException}.php`;
  - `app/Jobs/Middleware/RetryWhenLlmRateLimited.php`;
  - `app/UseCases/Llm/PingLlmProvider.php`, `app/Console/Commands/LlmPingCommand.php`;
  - `app/Data/JsonLlmResponse.php`;
  - `docker/postgres/create-testing-database.sh`, `phpunit.xml`, `tests/TestCase.php`.
- **Decisões (e por quê):**
  - **Só back-end:** foco pedido em 07/12/2026. O passo 2 (Inertia + React + TS) está pronto na branch e volta quando uma etapa precisar de front.
  - **Avaliar o review usa o Groq, não o local:** desvio da tabela 9.1. O Groq julgou bem no MVP, e um modelo de 7B tende a julgar pior. Dá para trocar pelo `.env`.
  - **A auditoria usa o OpenRouter por padrão,** porque confere a avaliação do review, que roda no Groq.
  - **Os clientes recebem o modelo do resolvedor** em vez de cada um ler o config. Assim, as regras de segurança ficam num lugar só.
  - **Fallback só para falhas conhecidas** (`LlmRequestFailedException`). Erros de configuração e bugs não são escondidos.
  - **429 com espera curta** (até 20 s) ainda espera e tenta uma vez, como no MVP, para a geração síncrona não falhar à toa.
  - **Tarefa técnica `ping`:** os logs e erros do `llm:ping` não fingem ser outra tarefa.
- **Desvios da especificação:**
  - Passo 2 (Inertia + React, layout base e `Dashboard`) não está na `main`: fica na branch. A página inicial em Blade do MVP cumpre "a página inicial abre".
  - Avaliar o review no validador remoto em vez do local (acima).
  - A janela do dia dos limites é de 24 h corridas a partir da primeira chamada, não o horário de reset de cada provedor.
- **Pendências:**
  - Conferir os limites gratuitos atuais de cada provedor e ajustar no `.env` (os valores padrão são referências).
  - Para a auditoria (feature futura): `OPENROUTER_MODEL` (um modelo `:free`) e `OPENROUTER_API_KEY`.
  - O middleware `RetryWhenLlmRateLimited` ainda não tem quem o use: não há jobs. A geração passa para jobs na feature 2.
  - O aviso de fallback na tela fica para quando o front for necessário. O dado (`usedFallback`) já existe, e o `generated_by` mostra o modelo local.
  - Modelo local: `qwen2.5:7b` (instalado). Para o `qwen2.5-coder:7b` da spec: `ollama pull qwen2.5-coder:7b` e trocar `OLLAMA_MODEL`.
  - A branch `feature/1-inertia-frontend` vai precisar de rebase quando voltar.
- **Como testar manualmente:**
  1. `docker compose up -d` e abrir http://localhost:8080 (Leitura e Review do MVP continuam funcionando, agora pelo roteador).
  2. `docker compose exec app php artisan llm:ping gemini`, depois `groq` e `ollama`: cada um mostra a resposta, o modelo e o tempo. Sem chave ou sem modelo, o comando diz o que falta no `.env`.
  3. Fallback: deixe `GEMINI_API_KEY` vazio no `.env` e gere um exercício de Leitura ou um PR. A geração vai para o Ollama (mais lenta e de qualidade menor; o `generated_by` no banco fica `ollama/...`), e o PR continua sendo validado pelo Groq. Se tirar também a `GROQ_API_KEY`, a geração do PR falha na validação, sem cair no local. Depois, devolva as chaves.
  4. `docker compose exec app php artisan test`: 167 testes, nenhum chama um LLM de verdade.

### Feature 2 — Geração e validação de PRs
- **Data:** 08/12/2026 (back-end, etapas 1 a 10)
- **O que foi feito:**
  - **Enums e config:** `Track` (main, ai), `Level` (dev_1 a dev_3, com `generationGuidelines()` e `expectsDeepDive()`), `Severity` (blocker, major, minor, nit; substitui o `IssueSeverity` do MVP; `isRelevant()` = blocker ou major), `PullRequestStatus` (validating, ready, rejected). `config/domains.php` com os 12 domínios da seção 5.2.
  - **Model `PullRequest` novo:** arquivos (jsonb), diff, linguagem, trilha, nível, domínio, tópico, dificuldade, `has_issues`, `answer_key`, status, motivo da rejeição, `generated_by`, `validated_by`, `validated_at`. O `answer_key` fica em `#[Hidden]` (testado em `toArray` e `toJson`). DTOs imutáveis para o gabarito (`AnswerKey`, `AnswerKeyIssue`, `AcceptableAlternative`, `Distractor`, `ConceptQuestion`, `PullRequestConsequences`).
  - **Diff em PHP:** `DiffBuilder` com `sebastian/diff` (`StrictUnifiedDiffOutputBuilder`), cabeçalhos estilo git e `/dev/null` para arquivo novo ou apagado.
  - **Gerador:** prompt `generate_pull_request.md` (regras da 5.3, nível, domínio, tópico, dificuldade, linguagem, com/sem erro, problemas a evitar, aprofundamento do `dev_3`). `AskGeneratorForPullRequest` valida o JSON com regras por nível (dev_1: até 2 arquivos e 2 problemas; demais: até 5 e 4), e o `GeneratedPullRequestParser` localiza cada trecho citado no `after`, confere a sintaxe dos `.php` e a coerência com o pedido (com erro exige um problema relevante; sem erro exige nenhum).
  - **Com ou sem erro decidido pelo código:** `IssuePresenceDraw`, com a proporção em `review.clean_pull_request_ratio` (0,25).
  - **Geração em fila:** `GeneratePullRequest` gera, monta o diff, salva como `validating` e dispara o `ValidateAnswerKeyJob`. `GeneratePullRequestJob` (sob demanda) refaz a geração inválida ou rejeitada até `review.max_generation_attempts` (5). Os dois jobs usam o middleware `RetryWhenLlmRateLimited`.
  - **Validação às cegas:** `ReviewPullRequestBlind` (validador de outro provedor, sem o gabarito, com cada arquivo numerado) e `AnswerKeyCrossCheck` em PHP, por arquivo e sobreposição de linhas (tolerância de 1 linha). `ValidateAnswerKey` recusa validar com o mesmo modelo do gerador, grava `validated_by` e marca `ready` ou `rejected` com o motivo.
  - **Reaproveitamento e variedade:** `PullRequestPicker` (PR `ready`, critérios de trilha/nível/domínio/tópico, fora da lista de revisados, prefere tópico não recente). Interface `TopicSelector` com `RandomTopicSelector` (evita os tópicos dos últimos 5 PRs, com filtro de domínio).
  - **Comandos:** `pull-requests:generate --track= --level= --domain= --topic= --difficulty= --count=` e `pull-requests:show {id} --with-answer-key`.
  - **Treino do MVP adaptado (mínimo):** "Novo PR" reaproveita um PR pronto ainda não revisado; sem PR pronto, dispara o job e abre `/pull-requests/waiting`, que se atualiza a cada 5 s e desiste depois de `review.on_demand_wait_minutes` (10). A tela mostra todos os arquivos; o comentário tem arquivo + linha no formulário, no `CommentMatcher` e no juiz das explicações. O loop síncrono antigo foi removido.
- **Arquivos principais:**
  - `app/Enums/{Track,Level,Severity,PullRequestStatus}.php`, `config/domains.php`, `config/review.php`;
  - `database/migrations/2026_12_08_000001_rework_pull_requests_for_generation.php`, `app/Models/PullRequest.php`, `app/Repositories/PullRequestRepository.php`;
  - `app/Data/{AnswerKey,AnswerKeyIssue,PullRequestFile,GeneratedPullRequest,PullRequestSpecification,PullRequestTarget,PullRequestCriteria,BlindReviewFinding}.php`;
  - `app/Services/PullRequests/{DiffBuilder,GeneratedPullRequestParser,AnswerKeyCrossCheck,IssuePresenceDraw,PullRequestPicker,RandomTopicSelector,PullRequestFilesText}.php`, `app/Contracts/TopicSelector.php`;
  - `app/UseCases/PullRequests/{AskGeneratorForPullRequest,GeneratePullRequest,ReviewPullRequestBlind,ValidateAnswerKey,FindPullRequestForTraining,RequestPullRequestForTraining}.php`;
  - `app/Jobs/{GeneratePullRequestJob,ValidateAnswerKeyJob}.php`;
  - `app/Console/Commands/{GeneratePullRequestsCommand,ShowPullRequestCommand}.php`;
  - `resources/prompts/{generate_pull_request,pull_request_blind_review}.md`, `resources/views/pull-requests/{show,waiting,index}.blade.php`.
- **Decisões (e por quê):**
  - **O gerador cita o trecho de código e o PHP calcula as linhas:** LLMs erram contagem de linhas; o trecho é localizado no `after`.
  - **Sob demanda refaz o rejeitado; em lote não:** no treino eu não fico sem PR; no lote, os rejeitados ficam registrados para análise.
  - **Prompt do gerador pede código de produção em volta dos problemas planejados** e avisa que um revisor sem gabarito vai conferir. Antes disso, 5 de 5 gerações reais foram rejeitadas (problemas não planejados, como valor negativo ou dinheiro em float); depois, cerca de 30% das gerações passam e 3 de 3 fluxos sob demanda chegaram a `ready` em ~2 min.
  - **Validador indisponível não rejeita:** o job falha e volta à fila; o PR continua `validating`. JSON inválido do validador vira rejeição com motivo.
  - **Recentes do picker no treino** = tópicos dos últimos PRs revisados; no gerador = tópicos e problemas dos últimos PRs gerados.
- **Desvios da especificação:**
  - Treino do MVP adaptado ao PR com vários arquivos, embora a tela de review esteja fora do escopo (sem isso o treino quebrava até a feature 3).
  - O JSON do gerador usa `code_excerpt` em vez de `line_start`/`line_end`; o gabarito salvo tem o formato da spec.
  - Variedade com os últimos 5 PRs, não 3 (configurável em `review.recent_pull_requests_to_avoid`).
  - Nível do treino vem de `review.default_level` (`dev_1`) e a dificuldade é sorteada em `review.difficulty_range` (1 a 3) até existirem os níveis do usuário.
- **Pendências / dívidas técnicas:**
  - A taxa de aprovação do gerador (Gemini flash-lite) ainda é baixa (~30%); vale testar outro modelo do Gemini ou ajustar o prompt com os motivos de rejeição registrados.
  - Os PRs `rejected` ficam no banco; ainda não há limpeza nem tela para eles (`pull-requests:show` mostra o motivo).
  - A página de espera é Blade com `meta refresh`; vira componente React quando o front voltar.
  - A feature 3 assume a tela de review e a avaliação completas (o picker já recebe os IDs revisados).
- **Como testar manualmente:**
  1. `docker compose restart queue-worker` (o worker precisa do código novo dos jobs).
  2. `docker compose exec app php artisan pull-requests:generate --level=dev_1 --domain=database --count=3`.
  3. Esperar ~1 min e conferir os status; depois `docker compose exec app php artisan pull-requests:show {id} --with-answer-key` num PR `ready` (e num `rejected`, para ver o motivo).
  4. Em http://localhost:8080/pull-requests, clicar em "Novo PR": abre um PR pronto ou a página de espera, que abre o PR sozinha quando ele for validado. Comentar clicando no número da linha (o arquivo vem junto), enviar e ver o gabarito com `arquivo:linhas`.
  5. `docker compose exec app php artisan test`: 291 testes, nenhum chama um LLM de verdade.

### Feature 3 — Review e avaliação
- **Data:** 08/12/2026 (back-end, telas mínimas em Blade)
- **O que foi feito:**
  - **Cálculos em PHP:**
    - `VerdictJudge` decide se a ação estava certa, pelas regras de `review.correct_actions`.
    - `JudgementMetricsCalculator` calcula o ruído (nits por comentário relevante) e a acionabilidade.
    - `ReferenceTimeCalculator` calcula o tempo de referência pelo diff, nível e dificuldade, e o `speed_ratio`.
    - `ReviewScoreCalculator` dá a nota final com os pesos de `config/scoring.php`. O ruído pesa o dobro com problema grave, e o tempo só ajuda review aprovado.
    - `ReviewGrader` monta as métricas da seção 6. Um problema só conta como encontrado com linha certa **e** explicação certa.
  - **Banco:**
    - `reviews` foi refeita: ação, comentário geral, consequência, tempo, referência, `speed_ratio`, status, métricas, `final_score`, `passed`, feedback, `evaluated_by` e erro da avaliação.
    - `review_comments`: arquivo, trecho, gravidade, texto, correção e o resultado da avaliação.
    - `concept_questions`: pergunta, resposta, nota e feedback.
    - Os reviews do MVP foram apagados.
  - **Fluxo:**
    1. Tela de review (`/pull-requests/{id}`) com comentário por arquivo e trecho (clique na linha; Shift + clique estende), gravidade, correção, remover antes de enviar, comentário geral (obrigatório no Request changes), os botões Approve and merge / Request changes / Comment e cronômetro que pausa após `review.idle_limit_seconds` (300) sem interação.
    2. O `SubmitReview` salva e mostra a consequência do gabarito (`ConsequenceSelector`), sem chamar o LLM.
    3. A pergunta de porquê é respondida pelo `AnswerConceptQuestion`.
    4. O `EvaluateReviewJob` faz uma chamada ao Groq (`AskValidatorToJudgeReview`, prompt `evaluate_review.md`) para julgar explicação, qualidade e feedback de cada comentário, a priorização e a nota da resposta, mais o feedback geral. O PHP calcula o resto e o evento `ReviewEvaluated` é disparado.
    5. A tela de resultado mostra nota, métricas, "Você levou X; a referência é Y", o gabarito (encontrado ou não, distratores, alternativos), o feedback por comentário e a resposta esperada.
  - **Falhas:** JSON inválido do validador (já com a nova tentativa) marca `evaluation_failed`, e a tela oferece "Avaliar de novo". Com o validador fora do ar, o job tenta de novo e só marca a falha na última tentativa.
- **Arquivos principais:**
  - `database/migrations/2026_12_08_000002_rework_reviews_for_evaluation.php`, `app/Models/{Review,ReviewComment,ConceptQuestion}.php`, `app/Repositories/ReviewRepository.php`;
  - `app/Enums/{ReviewAction,ReviewStatus}.php`;
  - `app/Data/{SubmittedComment,ReviewSubmission,ReviewMetrics,ScoringWeights,CommentJudgement,ReviewJudgement,GradedComment,GradedReview}.php`;
  - `app/Services/Reviews/{CommentMatcher,VerdictJudge,JudgementMetricsCalculator,ReferenceTimeCalculator,ReviewScoreCalculator,ReviewGrader,ConsequenceSelector,DurationLabel}.php`;
  - `app/UseCases/Reviews/{SubmitReview,AnswerConceptQuestion,AskValidatorToJudgeReview,EvaluateReview,EvaluateReviewAgain}.php`, `app/Jobs/EvaluateReviewJob.php`, `app/Events/ReviewEvaluated.php`;
  - `app/Http/Controllers/Reviews/ReviewController.php`, `app/Http/Requests/{SubmitReviewRequest,AnswerConceptQuestionRequest}.php`;
  - `resources/prompts/evaluate_review.md`, `resources/views/pull-requests/show.blade.php`, `resources/views/pull-requests/partials/comment-row.blade.php`, `resources/views/reviews/show.blade.php`;
  - `config/scoring.php`, `config/review.php`.
- **Decisões (e por quê):**
  - **Etapas reorganizadas:** os cálculos em PHP vieram antes da troca da tabela, e a tela de review entrou junto do `SubmitReview`. Assim os testes ficaram verdes a cada commit.
  - **Uma chamada ao LLM por avaliação,** para gastar menos do plano gratuito. A tarefa continua `judge_review_explanations` (Groq), porque o `.env` já a configura.
  - **Precedência no casamento** (problema exato → distrator exato → tolerância → alternativo). No teste real, um comentário errado num distrator vizinho virava "explicação errada" e não descontava nada. Com a correção, a nota foi de 9 para 8,3.
  - **Métricas sem nada para medir** (gravidade e qualidade sem comentário casado) ficam nulas. Na nota, contam cheias num PR limpo e zeradas num PR com problema.
  - **"Relevante" para ruído e acionabilidade** é todo comentário que não é `nit`.
  - **PR sem pergunta de porquê** (só gabaritos antigos) vai direto para a avaliação, e a resposta conta cheia.
  - As demais decisões aprovadas (pesos, veredito, tempo, tolerância 2) estão em "Decisões gerais".
- **Desvios da especificação:**
  - Telas em Blade, não React/Inertia, pelo foco no back-end. O critério "props sem gabarito" é testado no HTML e nos dados das views.
  - O botão "Novo PR" continua na lista de PRs do treino; ainda não há `Dashboard` (feature 6).
  - Seleção de trecho com Shift + clique no número da linha, em vez de arrastar sobre o diff do `react-diff-view`.
- **Pendências / dívidas técnicas:**
  - O peso do tempo começa em 0. Ligar só depois de N reviews no nível (seção 6.1) depende dos níveis (feature 7). Por enquanto é só o config.
  - `depth_score` fica nulo até o aprofundamento do `dev_3` (feature 7).
  - Ainda não há quem ouça o `ReviewEvaluated` (features 5 e 6).
  - A tela em React com `react-diff-view` fica para quando o front voltar.
- **Como testar manualmente:**
  1. `docker compose restart queue-worker` (o worker precisa do código novo do job de avaliação).
  2. Se não houver PR pronto, gere alguns: `docker compose exec app php artisan pull-requests:generate --level=dev_1 --count=3`.
  3. Em http://localhost:8080/pull-requests, clique em "Novo PR", comente clicando nos números das linhas, escolha a gravidade e envie com um dos três botões.
  4. Veja a consequência, responda à pergunta de porquê e espere a avaliação (a página se atualiza sozinha, ~5 s com o Groq).
  5. Faça os quatro casos da feature: um review bom, um com falso positivo, um aprovando PR com erro e um cheio de `nit` num PR com problema grave. Confira a nota, as métricas e o feedback.
  6. `docker compose exec app php artisan test`: 394 testes, nenhum chama um LLM de verdade.

### Feature 4 — Modo Leitura
- **Data:** 08/12/2026
- **O que foi feito:**
  - **`code-runner` isolado** (`docker/code-runner/`): serviço HTTP em PHP 8.5 numa rede `internal` (sem internet), somente leitura, sem root, `cap_drop: ALL`, 256 MB, 1 CPU e 64 processos. Rotas: `/run` (script, com as Collections do Laravel carregadas), `/lint` (`php -l`) e `/test` (PHPUnit com a solução e os testes enviados). Cada execução usa uma pasta nova em `/tmp` (tmpfs), apagada no fim, com tempo máximo, limite de saída, funções de shell bloqueadas e `open_basedir` na pasta. Tem a própria suíte (28 testes), que roda dentro do container e testa o isolamento de verdade. No app: `HttpCodeRunner`, `FakeCodeRunner` e `CodeRunnerUnavailableException`. O `DockerCodeRunner` e o socket do Docker saíram do `app`.
  - **Rastreamento:** `CodeInstrumenter` (php-parser) insere `__TraceRecorder::step(linha, função, get_defined_vars())` em cada instrução de funções, métodos e closures, com o número da linha original. O `TracedProgramBuilder` separa a saída em resultado + `ExecutionTrace`, que responde quantas vezes uma linha rodou, o valor de uma variável na N-ésima execução e quais linhas rodaram.
  - **Nível e config:** `Level::Reading` antes do `dev_1` (sem PRs; o lote recusa), `ReadingExerciseType` (6 tipos) e `config/reading.php` com as construções na ordem da seção 4.0, 6 estágios de tamanho (~5 → ~40 linhas, o último com classe), progressão adaptativa, critérios de passagem, nomes neutros e aquecimento.
  - **Banco:** `reading_exercises` refeita (tipo, construção, estágio, tamanho, código, chamada, pergunta, detalhes da pergunta, resposta certa, descrição de referência, rastreamento, amostras, status, motivo da rejeição, `generated_by`, `validated_by`) e `reading_attempts` (uma por exercício: resposta, certo, nota, feedback, tempo, aquecimento, status da correção). A resposta, o rastreamento e as amostras ficam `#[Hidden]`.
  - **Geração:** `AskGeneratorForReadingExercise` (Gemini) pede código + trechos citados por tipo. O `GeneratedReadingExerciseParser` confere tamanho e formato do estágio, troca o nome por um neutro em `explain_function` (`IdentifierRenamer`, por tokens), recusa nome neutro em `name_mismatch`, localiza as linhas e escreve a pergunta em português (`ReadingQuestionWriter`). Tipos de execução: a resposta vem do runner (`ExecutionAnswerResolver`); explicações: as amostras rodam no runner e o Groq confere a descrição com as saídas reais (`CheckReadingExerciseDescription`). Falhou, demorou ou ficou ambíguo: salvo como `rejected` com o motivo, e o `GenerateReadingExerciseJob` gera de novo (até 5).
  - **Treino:** "Novo exercício" reaproveita um pronto do estágio atual ou gera e espera (`/reading/waiting`). Dá para pedir um tipo específico. O estágio é calculado em PHP (`ReadingStageCalculator`): sobe com 4 acertos nos últimos 5, desce com 3 erros seguidos.
  - **Correção:** respostas curtas em PHP (`ShortAnswerChecker` + `ReadingAnswerMatcher`): valores com normalização de espaços, aspas e `TRUE`/`NULL`; contagem aceita "3" ou "3 vezes"; galho aceita "6" ou "linha 6". Explicações: `EvaluateReadingExplanationJob` com o modelo local, comparando com as saídas reais e a descrição conferida; certo com nota ≥ 7. Falha na correção mostra "Corrigir de novo".
  - **Passagem:** `ReadingPromotionCriteria` mostra cada critério na página; "Ir para o Dev 1" só libera com todos cumpridos e grava `reading_level_passages`. A home passa a apontar para "Novo PR" e oferece "Aquecer".
  - **Tela (Blade):** código numerado com as linhas da pergunta destacadas, cronômetro da seção 6.1 (script compartilhado com a tela de PR), campo por tipo (texto, opções de linha ou explicação) e, ao errar, o passo a passo com as variáveis de cada linha (dobrado quando acerta).
  - **Aquecimento:** "Aquecer: 5 exercícios" marca as tentativas como aquecimento.
- **Arquivos principais:**
  - `docker/code-runner/{Dockerfile,composer.json,public/index.php,src/*,tests/*}`, `compose.yaml`;
  - `app/Contracts/CodeRunner.php`, `app/Infrastructure/CodeRunner/HttpCodeRunner.php`, `tests/Fakes/FakeCodeRunner.php`;
  - `app/Services/Reading/{CodeInstrumenter,TracedProgramBuilder,IdentifierRenamer,ReadingQuestionWriter,ExecutionAnswerResolver,GeneratedReadingExerciseParser,ReadingExerciseSpecificationPicker,ReadingStageCalculator,ShortAnswerChecker,ReadingAnswerMatcher,ReadingPromotionCriteria}.php`;
  - `app/UseCases/Reading/{AskGeneratorForReadingExercise,GenerateReadingExercise,CheckReadingExerciseDescription,FindReadingExerciseForTraining,RequestReadingExercise,AnswerReadingExercise,EvaluateReadingExplanation,EvaluateReadingExplanationAgain,EvaluateReadingPromotion,PassReadingLevel}.php`;
  - `app/Jobs/{GenerateReadingExerciseJob,EvaluateReadingExplanationJob}.php`;
  - `app/Data/{ExecutionStep,ExecutionTrace,TracedProgram,TracedRun,ReadingQuestionDetails,ReadingExerciseSpecification,GeneratedReadingExercise,ReadingExerciseDraft,DescriptionVerdict,SampleRun,ReadingResult,ReadingPromotionReport}.php`;
  - `app/Enums/{ReadingExerciseType,ReadingExerciseStatus,ReadingAttemptStatus}.php`, `app/Models/{ReadingExercise,ReadingAttempt,ReadingLevelPassage}.php`, `app/Repositories/ReadingExerciseRepository.php`;
  - `database/migrations/2026_12_08_00000{3,4}_*.php`, `config/reading.php`, `config/code_runner.php`;
  - `resources/prompts/{generate_reading_exercise,check_function_description,correct_reading_explanation}.md`;
  - `app/Http/Controllers/{HomeController,Reading/ReadingExerciseController}.php`, `resources/views/reading/*`, `resources/views/partials/active-timer-script.blade.php`.
- **Decisões (e por quê):**
  - **Rastreamento:** em linha simples guarda o estado depois da linha; em `if`, loops, `return`, `throw`, `break` e `continue`, o estado na chegada, porque depois deles o código pode não seguir. `match` e ternário são expressões, não linhas: o `which_branch` usa só `if`/`elseif`/`else`/`switch`.
  - **O gerador cita trechos e o PHP acha as linhas** (como nos PRs). Um trecho que aparece mais de uma vez é recusado.
  - **A pergunta é escrita em PHP**, a partir das linhas localizadas, nunca pelo LLM.
  - **Exercícios rejeitados ficam no banco** com o motivo, como os PRs.
  - **O estágio adaptativo entrou na etapa 5** (adiantado da etapa 7), porque a geração precisa saber o estágio.
  - **Collections no runner:** a seção 4.0 inclui Collections do Laravel; o runner carrega `illuminate/collections` antes de cada script.
  - **Prompt da correção com regra objetiva:** no teste real, o `qwen2.5:7b` deu 7 a uma explicação errada. O prompt passou a mandar conferir a explicação contra cada saída real (divergiu, nota no máximo 4). Depois disso, errada = 4 e certa = 7.
  - **Valor do rastreamento sem forma JSON:** o `ReadingAnswerMatcher` compara pela escrita. Antes, uma resposta `null` passaria em qualquer `trace_variable`.
  - **Uma tentativa por exercício:** responder de novo mantém a primeira resposta.
- **Desvios da especificação:**
  - Tela em Blade, sem Monaco (foco no back-end).
  - Passagem gravada numa tabela mínima `reading_level_passages` em vez de `LevelChange` (feature 7); a prova de nível do `reading` fica para a feature 7.
  - Critério das construções calculado sobre todas as tentativas de treino; só contam construções com ≥ 5 tentativas.
- **Pendências / dívidas técnicas:**
  - O feedback do modelo local nas explicações às vezes erra detalhes (num teste, disse que os ímpares eram "removidos e re-adicionados"). Se incomodar, trocar `LLM_CORRECT_READING_EXPLANATION_PROVIDER` para `groq` no `.env`.
  - Os tamanhos dos estágios e a tolerância (`line_tolerance` = 2) podem gerar muitos descartes; ajustar com os motivos em `reading_exercises.rejection_reason`.
  - Ainda não há limpeza nem tela para os exercícios `rejected`.
  - No modo Ensino (feature 5), alguns exercícios de leitura quando o erro vier de não entender o código (seção 4.0) ainda não existem.
  - O `.env` local ainda tem `CODE_RUNNER_IMAGE` e `CODE_RUNNER_MEMORY_LIMIT`, que não são mais usados.
- **Como testar manualmente:**
  1. `docker compose up -d --build`, `docker compose restart web`, `docker compose exec app php artisan migrate` e `docker compose restart queue-worker`.
  2. `docker compose exec code-runner vendor/bin/phpunit` (isolamento de verdade: sem internet, sem root, tempo e pasta apagada).
  3. Em http://localhost:8080/reading, escolher cada tipo no seletor e clicar em "Novo exercício de leitura". A página de espera abre o exercício quando ele fica pronto (5 a 30 s com o Gemini).
  4. Errar de propósito um `predict_output` ou um `trace_variable` e conferir o passo a passo com os valores das variáveis.
  5. Num `explain_function`, descrever só o que o nome sugeriria e ver a correção (modelo local, ~30 s) apontar a diferença.
  6. Conferir os critérios na página de Leitura e o botão "Ir para o Dev 1" bloqueado. Clicar em "Aquecer" e ver "Aquecimento: N de 5".
  7. `docker compose exec app php artisan test`: 609 testes, nenhum chama um LLM ou o `code-runner` de verdade.

### Feature 5 — Modo Ensino
- **Data:** 08/12/2026
- **O que foi feito:**
  - **Banco:** `lessons` (uma por review reprovado: trilha, nível, domínio, tópico, dificuldade, status, rodada, explicação, reforço, PR final e a rodada dele, erro de preparo), `mistake_summaries` (ligados a um ou vários reviews pela `mistake_summary_review`, com `misread_code`, `overcome`, `consolidated` e plano de exercícios), `exercises` (rodada, posição, tipo, dificuldade, enunciado, código inicial, testes ocultos, solução, código corrigido, exercício de leitura, status, motivo da rejeição e a última resposta com a checagem e a correção) e `reviews.needs_lesson`. Testes ocultos e solução ficam `#[Hidden]`.
  - **Início da aula obrigatória:** o listener `MarkFailedReviewForLesson` (do `ReviewEvaluated`) marca o review reprovado. A tela de resultado troca "Próximo PR" por "Ir para o Modo Ensino", e o `StartLesson` cria a aula com o tópico e a dificuldade do PR. Com aula pendente ou em andamento, "Próximo PR" leva para a aula (`FindPendingLesson`).
  - **Preparo em jobs encadeados:** resumo do erro (`SummarizeLessonMistakeJob`, modelo local), depois explicação (`ExplainLessonConceptJob`, Groq), depois um `GenerateLessonExerciseJob` por exercício. Falhou: a aula guarda o erro e mostra "Tentar de novo", que continua da primeira peça que falta (`PrepareLessonRound`).
  - **Resumo do erro:** o `ReviewMistakeDescriber` escreve em PHP o que foi perdido, achado com explicação errada ou apontado à toa. O modelo devolve o formato da seção 7, item 2, e a aula mostra o resumo antes de tudo.
  - **Explicação:** em mensagens de chat, na profundidade do nível (`Level::explanationDepth`). Nas rodadas seguintes vem um reforço que vê a primeira explicação.
  - **Exercícios:** o `LessonRoundPlanner` planeja em PHP os tipos (`config('teaching.round_types')`: conceito, completar, corrigir, teste, corrigir) e a rampa de `max(1, d − 2)` até `d`. Cada exercício de código passa pelo `ExerciseCodeChecker` no runner: os testes falham com o código inicial e passam com a solução (no `write_test`, o teste de referência contra o código com bug e o corrigido). Depois, o validador Groq (`CheckTeachingExercise`) confere. Reprovado: salvo como `rejected` com o motivo e gerado de novo (até 5). Quando o erro foi de leitura (`misread_code`), o exercício de conceito vira um exercício de leitura da feature 4.
  - **Tela do exercício:** um de cada vez. Editor em textarea monoespaçada (Tab indenta), "Rodar checagem" (`php -l` e os testes no runner, sem contar tentativa) e "Enviar". Conceito usa caixa de texto.
  - **Correção (`AnswerExercise`):** checagem falhou = tentativa errada, sem LLM. Checagem passou (ou conceito) vai para o `EvaluateExerciseAnswerJob` (Groq), e o PHP decide: certo quando resolve e não cria outro problema. Errou: mostra o que faltou e deixa tentar de novo. Na 3ª errada, mostra a solução. Exercício de leitura: uma resposta, pelo Modo Leitura, como aquecimento.
  - **Domínio e PR final:** o `MasteryEvaluator` aplica em PHP 4 de 5 certos (em até 2 tentativas), com os 2 últimos seguidos. Dominou: "Ir para o PR final" reaproveita um PR pronto do mesmo tópico e dificuldade ou gera um (página de espera). O listener `ConcludeLessonFinalReview` decide: passou, aula `mastered` e resumos do tópico superados; reprovou, nova rodada. Não dominou: "Começar nova rodada". O novo resumo fala do PR final reprovado ou dos exercícios errados (`MissedExercisesDescriber`).
  - **Resumo consolidado:** o listener `ConsolidateRepeatedFailures` acha em PHP as 3 últimas reprovações seguidas que ainda não estão num consolidado (`FindRepeatedFailures`). O `ConsolidateMistakes` (público, para a feature 7) escreve padrões, conceitos e plano de exercícios.
  - **"Meus erros"** (`/mistakes`, no menu): resumos do mais novo ao mais antigo, com filtro por domínio, tópico e situação, marca de superado, consolidado com o plano e link para a aula.
- **Arquivos principais:**
  - `database/migrations/2026_12_08_00000{5,6,7,8}_*.php`, `config/teaching.php`, `config/llm.php` (`check_teaching_exercise`);
  - `app/Models/{Lesson,MistakeSummary,Exercise}.php`, `app/Enums/{ExerciseType,ExerciseStatus,ExerciseAnswerStatus,LessonStatus,LessonRoundState}.php`;
  - `app/Listeners/{MarkFailedReviewForLesson,ConcludeLessonFinalReview,ConsolidateRepeatedFailures}.php`;
  - `app/UseCases/Teaching/*.php` (`StartLesson`, `FindPendingLesson`, `PrepareLessonRound`, `SummarizeLessonMistake`, `ExplainLessonConcept`, `PrepareLessonExercises`, `AskGeneratorForTeachingExercise`, `CheckTeachingExercise`, `GenerateLessonExercise`, `ProvideLessonReadingExercise`, `RunExerciseCheck`, `AnswerExercise`, `EvaluateExerciseAnswer`, `EvaluateLessonRound`, `RequestFinalPullRequest`, `StartNextRound`, `FindRepeatedFailures`, `ConsolidateMistakes`);
  - `app/Services/Teaching/{ReviewMistakeDescriber,MissedExercisesDescriber,LessonRoundPlanner,ExerciseCodeChecker,ExerciseAnswerChecker,MasteryEvaluator}.php`;
  - `app/Jobs/{SummarizeLessonMistakeJob,ExplainLessonConceptJob,GenerateLessonExerciseJob,EvaluateExerciseAnswerJob,ConsolidateMistakesJob}.php`;
  - `app/Repositories/{LessonRepository,MistakeSummaryRepository,ExerciseRepository}.php`;
  - `resources/prompts/{summarize_mistake,explain_concept,generate_teaching_exercise,check_teaching_exercise,correct_exercise,summarize_consolidated_mistakes}.md`;
  - `app/Http/Controllers/Teaching/{LessonController,ExerciseController,MistakeController}.php`, `resources/views/{lessons,exercises,mistakes}/*`.
- **Decisões (e por quê):**
  - **Os tipos da rodada são escolhidos em PHP** (config), não pelo LLM, para garantir os 3 de código. A dificuldade nunca desce ao longo da rodada.
  - **Chaves JSON do resumo com nomes simples** (`mistakes`, `impact`, `key_concepts`, `warning_signs`): com `what_to_know`, o `qwen2.5:7b` passava a escrever em chinês logo depois de "what_to", nas três tentativas reais.
  - **O validador não é chamado quando a checagem no runner falha** (economiza chamadas). Ele também confere se o enunciado está em português: no teste real, um exercício gerado pelo fallback local veio em inglês.
  - **"Não está limpo" só entra no feedback**, não reprova. Reprovam "não resolve" e "cria outro problema".
  - **Exercício de leitura na aula:** só tipos respondidos pela execução (resultado na hora), uma única tentativa, como aquecimento (não mexe no estágio da Leitura). Exercícios de leitura usados por uma aula não aparecem no treino de Leitura.
  - **Resumo consolidado não se repete:** só sai quando nenhuma das N últimas reprovações já está num consolidado (3 → gera; 4ª e 5ª → não; 6ª → gera de novo).
  - **Texto do PHPUnit cortado em 2.000 caracteres** na tela da checagem.
- **Desvios da especificação:**
  - **Explicação e correção dos exercícios no Groq, não no modelo local** (aprovado): o `qwen2.5:7b` ensinou o conceito errado no teste real. O resumo do erro e o consolidado continuam locais.
  - **Editor em textarea, sem Monaco** (aprovado; foco no back-end).
  - **Nova tarefa `check_teaching_exercise`** para o validador independente, que a spec 9.1 não listava.
  - A explicação "em formato de conversa" é uma sequência de mensagens, sem eu poder fazer perguntas de volta.
- **Pendências / dívidas técnicas:**
  - O fluxo completo pela tela (reprovar → aula → 5 exercícios → PR final) foi testado com fakes. Com os provedores reais, rodei cada peça separadamente (resumo, explicação, geração dos 4 tipos, checagem e correção), mas não o caminho inteiro de uma vez.
  - O fallback de geração para o modelo local leva ~110 s por exercício e escreve pior; se acontecer muito, considerar limitar o fallback dessa tarefa.
  - Ainda não há tela nem limpeza para exercícios `rejected`, nem aviso quando o consolidado falha (só log).
  - O enunciado de `fix_code` às vezes já sugere a direção da correção (o validador aprovou); acompanhar.
- **Como testar manualmente:**
  1. `docker compose exec app php artisan migrate` e `docker compose restart queue-worker`.
  2. Revisar um PR de propósito mal (aprovar um PR com problema) e enviar a resposta conceitual.
  3. Na tela de resultado, clicar em "Ir para o Modo Ensino". A aula mostra o resumo (~5 s), a explicação (~2 s) e prepara os exercícios (cada um de 15 a 60 s).
  4. No exercício de código, clicar em "Rodar checagem" com o código inicial (os testes falham), enviar errado uma vez (tentativas restantes: 2) e depois acertar.
  5. Terminar os 5. Com 4 certos e os 2 últimos seguidos aparece "Ir para o PR final"; sem isso, "Começar nova rodada".
  6. Revisar o PR final. Passando, a aula fica "Tópico dominado" e o resumo aparece como "Superado" em "Meus erros". Reprovando, começa a rodada 2.
  7. `docker compose exec app php artisan test`: 799 testes, nenhum chama LLM ou `code-runner` de verdade.

### Feature 6 — Métricas, dashboard e relatórios
- **Data:** 08/12/2026
- **O que foi feito:**
  - **Progresso por tópico:**
    - Tabela `topic_progress` (trilha, nível, domínio, tópico, acertos, erros, nota média, último treino, próxima revisão, etapa da revisão e dominado).
    - O listener `UpdateTopicProgress` (do `ReviewEvaluated`) conta o review no tópico.
    - O `ConcludeLessonFinalReview` passou a disparar o evento novo `LessonMastered`, e o listener `MasterLessonTopic` marca o tópico como dominado.
  - **Cálculos em PHP puro** (`app/Services/Progress`), todos com teste unitário, inclusive sem dados:
    - linha do tempo com média móvel, velocidade vs precisão e detecção vs falsos positivos (`ReviewTimelineBuilder`);
    - desempenho por domínio, acerto de veredito e gravidade, tópicos mais fracos (`WeakTopicsRanker`), totais e tempo médio;
    - sequência de dias (`TrainingStreakCalculator`; vale até ontem enquanto o dia de hoje não acabou);
    - Leitura: acerto por tipo e por construção, e tempo médio, sem contar aquecimentos.
  - **Repetição espaçada** (`SpacedRepetitionScheduler`, intervalos 3, 7, 14 e 30 dias, configuráveis):
    - a aula dominada agenda a primeira revisão;
    - passar num PR de tópico com revisão vencida leva ao próximo intervalo (depois do último, fica nele);
    - errar um tópico dominado tira o domínio e deixa a revisão vencida "agora" (prioridade). A prioridade sai quando passo num PR do tópico ou quando uma aula o domina de novo.
  - **Prioridade no treino:**
    - O `TopicPrioritizer` separa as revisões vencidas (as mais antigas primeiro) dos tópicos fracos.
    - O `FindPreferredTopics` devolve as vencidas. Sem nenhuma vencida, devolve os fracos em 50% das vezes (`progress.weak_topic_chance`), para manter a variedade.
    - O `PrioritizedTopicSelector` substitui o `RandomTopicSelector` na geração (o aleatório virou o fallback).
    - O `PullRequestPicker` prefere os PRs prontos desses tópicos.
    - A interface `TopicSelector` ganhou o parâmetro `Level`.
  - **"Treinar este tópico":** `POST /pull-requests` aceita `domain` + `topic` (validados contra `config/domains.php`). O PR pronto e o gerado são do tópico, e a página de espera só abre um PR desse tópico. A aula pendente continua vindo antes.
  - **Dashboard** (`/dashboard`, no menu):
    - números (PRs, sequência, tempo médio, acerto de veredito e gravidade, confiabilidade da avaliação);
    - 4 gráficos em Chart.js: nota + média móvel, nota vs tempo ÷ referência, detecção vs falsos positivos, nota por domínio;
    - tópicos fracos com "Treinar este tópico", estatísticas de Leitura, "Novo PR", link para "Meus erros" e aviso de auditoria;
    - filtros por trilha, nível, domínio e período (7, 30 ou 90 dias, ou tudo).
  - **Relatórios** (`/reports`, no menu):
    - O comando `reports:generate --period=weekly|monthly` e o botão "Gerar agora" calculam os números em PHP (`ProgressReportCalculator`): o período contra o anterior, o que melhorou e o que piorou, os domínios, os tópicos dominados, os que precisam de atenção, a recomendação e a Leitura.
    - O `WriteReportTextJob` (modelo local) escreve as 5 seções do texto recebendo só o JSON dos números.
    - Exportação em Markdown (`ProgressReportMarkdown`) e em PDF (dompdf, a partir do mesmo Markdown).
    - O agendamento roda no serviço novo `scheduler`: semanal na segunda às 6h, mensal no dia 1 às 6h.
  - **Auditoria** (`/audits`, no menu):
    - **Comando:** `audit:evaluations --sample=20 [--answer-keys=5]` põe na fila `AuditReviewJob` (reviews ainda não auditados pelo validador) e `AuditAnswerKeyJob` (gabaritos ainda não auditados). Também roda toda semana, no domingo às 6h.
    - **Review:** o `AuditReview` manda ao validador (`audit_evaluation`, OpenRouter) o PR, o gabarito e o que eu fiz, sem nota, métricas, casamentos nem feedback, e resolve o modelo antes (recusa se for o mesmo do gerador ou do juiz).
    - **Comparação em PHP:** o `ReviewAuditComparator` considera que concorda quando a decisão é a mesma e a diferença de nota é de até 1 ponto. As diferenças em problemas achados, falsos positivos e veredito viram divergências para ler.
    - **Gabarito:** o `AnswerKeyAuditComparator` exige cada problema confirmado e nenhum problema grave fora do gabarito.
    - **Concordância:** o `AuditAgreementCalculator` calcula a geral, por nível e por domínio (reviews e gabaritos separados).
    - **Tela e aviso:** a tela lista as divergências. O dashboard e a tela avisam quando a concordância dos reviews fica abaixo de 85%.
    - **Calibração humana:** a tela exporta uma amostra em Markdown, sem a nota original, com a linha "Nota do auditor:". Ao importar o arquivo colado, o `HumanAuditParser` (aceita vírgula e quebras de linha do Windows) cria auditorias `human`, que entram na mesma concordância.
- **Arquivos principais:**
  - `database/migrations/2026_12_08_0000{09,10,11,12}_*.php`, `config/{progress,audit}.php`, `compose.yaml` (serviço `scheduler`), `routes/console.php`;
  - `app/Models/{TopicProgress,ProgressReport,EvaluationAudit}.php`, `app/Enums/{ReportPeriod,AuditKind}.php`, `app/Events/LessonMastered.php`, `app/Listeners/{UpdateTopicProgress,MasterLessonTopic}.php`;
  - `app/Services/Progress/*.php`, `app/Services/Audit/*.php`, `app/Services/PullRequests/PrioritizedTopicSelector.php`;
  - `app/UseCases/Progress/{RecordReviewInTopicProgress,MarkTopicMastered,FindPreferredTopics,BuildDashboard,GenerateProgressReport,WriteReportText}.php`, `app/UseCases/Audit/{AuditReview,AuditAnswerKey,BuildAuditOverview,ImportHumanAudits}.php`;
  - `app/Jobs/{WriteReportTextJob,AuditReviewJob,AuditAnswerKeyJob}.php`, `app/Console/Commands/{GenerateProgressReportCommand,AuditEvaluationsCommand}.php`;
  - `app/Repositories/{TopicProgressRepository,ProgressReportRepository,EvaluationAuditRepository}.php`;
  - `resources/prompts/{write_report_text,audit_review,audit_answer_key}.md`;
  - `app/Http/Controllers/Progress/{DashboardController,ReportController}.php`, `app/Http/Controllers/Audit/AuditController.php`, `resources/views/{dashboard,reports,audits}/*`.
- **Decisões (e por quê):**
  - **Aprovadas antes de começar:**
    - dashboard em Blade + Chart.js por CDN (`chart.js@4`, API conferida na documentação oficial);
    - dompdf para o PDF;
    - serviço `scheduler`;
    - só a aula dominada marca domínio;
    - o picker também prioriza;
    - "Treinar este tópico" no `POST /pull-requests`;
    - tópico fraco = menor nota média com pelo menos 2 reviews, empate pelo maior número de erros.
  - **O texto do relatório fica no modelo local:** no teste real, o `qwen2.5:7b` escreveu em português, sem inventar números, em 6,5 s (só um erro de concordância). Não precisou trocar para o Groq.
  - **O relatório cobre o período que termina na hora em que é gerado** (últimos 7 dias ou último mês) e compara com o período anterior de mesmo tamanho. Assim, gerar na hora e o agendado funcionam igual.
  - **Na geração, o seletor ignora um tópico prioritário** que saiu de `config/domains.php`, que é de outro domínio pedido ou que está entre os últimos PRs (variedade).
  - **O picker só reaproveita PRs prontos.** Uma revisão vencida sem PR pronto do tópico só vira geração quando não há nenhum PR pronto. Assim, não se gasta API gerando enquanto há estoque.
  - **A sequência de dias conta reviews e exercícios de Leitura** (aquecimentos incluídos), sem filtro. A confiabilidade da avaliação também ignora os filtros.
  - **A Leitura só aparece no dashboard** quando nenhum filtro a exclui (trilha principal, sem domínio, nível vazio ou `reading`).
  - **A taxa de detecção ignora PRs sem problema** (na avaliação ela vale 1,0 nesses PRs, o que distorceria o gráfico).
  - **Auditoria de review que volta JSON inválido** (já com a nova tentativa) só vai para o log e não cria auditoria: a próxima rodada pode pegar o mesmo review.
  - **Notas humanas importadas não são deduplicadas:** importar a mesma amostra duas vezes cria duas auditorias.
  - **Os horários do agendamento seguem o fuso da aplicação (UTC):** 6h UTC = 3h em Brasília.
- **Desvios da especificação:**
  - **Dashboard em Blade + Chart.js, não React + Recharts** (aprovado; foco no back-end).
  - **A interface `TopicSelector` ganhou o parâmetro de nível**, porque o progresso é por nível.
  - **O comando de auditoria ganhou `--answer-keys`** (padrão 5), para controlar a amostra de gabaritos separada da de reviews, por causa do limite diário do OpenRouter gratuito.
  - **Removi o comando de exemplo `inspire`** de `routes/console.php`.
- **Pendências / dívidas técnicas:**
  - **Auditoria real ainda não rodou:** o `.env` local não tem `OPENROUTER_API_KEY`. Para rodar: criar a chave, preencher `OPENROUTER_API_KEY` e um `OPENROUTER_MODEL` `:free`, e testar com `php artisan llm:ping openrouter` antes de `audit:evaluations --sample=5`. Os prompts `audit_review` e `audit_answer_key` só foram testados com fakes.
  - **O progresso por tópico começa vazio:** reviews avaliados antes desta feature não entram (no banco de dev há um só). Se fizer falta, criar um comando de recálculo.
  - **Tópicos fracos sem filtro de nível:** o mesmo tópico em dois níveis aparece duas vezes.
  - **Gráficos sem teste automatizado:** o feature test confere os dados enviados ao gráfico, não o desenho. Conferir no navegador.
- **Como testar manualmente:**
  1. `docker compose up -d --build` (sobe o `scheduler`), `docker compose exec app php artisan migrate` e `docker compose restart queue-worker`.
  2. Fazer alguns reviews, bons e ruins, em domínios diferentes. Abrir `/dashboard`, conferir números e gráficos e testar os filtros.
  3. Clicar em "Treinar este tópico" num tópico fraco: abre (ou gera) um PR desse tópico.
  4. Em `/reports`, clicar em "Gerar relatório semanal". A página se atualiza até o texto aparecer (~10 s com o modelo carregado). Exportar em Markdown e em PDF.
  5. `docker compose exec scheduler php artisan schedule:list` mostra os 3 agendamentos.
  6. Com a chave do OpenRouter configurada: `docker compose exec app php artisan audit:evaluations --sample=5` e, depois que a fila processar, ler as divergências em `/audits`.
  7. Em `/audits`, exportar uma amostra, preencher "Nota do auditor:" e colar de volta. A concordância passa a incluir as notas humanas.
  8. `docker compose exec app php artisan test`: 986 testes, nenhum chama LLM de verdade.

### Feature 7 — Níveis, prova de nível e Dev 3
- **Data:** 08/12/2026
- **O que foi feito:**
  - **Configurações de treino** (`/settings`, no menu): `TrainingSettings` com trilha, modo (manual ou recomendado), nível por trilha, dificuldade (1 a 5) e domínios do modo foco. O treino, a geração, o comando `pull-requests:generate` (sem `--level`) e o relatório leem o nível daqui; `review.default_level` saiu.
  - **Dificuldade adaptativa** (`DifficultyAdjuster`): no modo recomendado, sobe depois de 3 reviews aprovados seguidos e desce depois de 2 reprovados, só com reviews do nível atual. O picker e a geração usam a dificuldade atual (no manual, fica a escolhida).
  - **Modo foco:** o picker e a geração só usam os domínios escolhidos. "Treinar este tópico" ignora o foco e a dificuldade.
  - **Promoção e rebaixamento** (`LevelEvaluator`, `EvaluateLevelAfterReview`, `DemoteLevel`, `PromoteLevel`):
    - critérios de promoção medidos nos últimos 20 PRs do nível (média, domínio mais fraco e taxa de falsos positivos);
    - rebaixamento por média baixa, aula na 4ª rodada ou 40 PRs sem melhora: primeiro a dificuldade cai para 1 (vigilância), e só desce se o critério continuar valendo depois de mais 10 reviews; período mínimo de 15 PRs depois de uma troca de nível;
    - `LevelChange` guarda o motivo e um resumo. A página da mudança mostra o que dominei (promoção), ou o motivo, os tópicos para reforçar, o resumo consolidado e o que falta para voltar (rebaixamento). O resultado do review avisa quando ele causou uma mudança.
  - **Prova de nível** (`/level-exams`, no menu):
    - sempre 6 + 4 PRs: núcleo em 6 domínios diferentes (os menos cobertos antes primeiro) na dificuldade 3, parte adaptativa nos tópicos mais fracos (`TopicProgress`, depois resumos de erro abertos) na dificuldade atual;
    - nunca repete PR de outra prova e reserva os PRs (o treino normal e a aula final não os pegam); falta PR pronto, gera na fila e a página espera;
    - mesmo fluxo de review; os reviews da prova não abrem aula, não mexem na dificuldade nem no rebaixamento e ficam fora da média da promoção;
    - nota em PHP (`LevelExamGrader`): aprova com total ≥ 8 e adaptativa ≥ 7; a evolução compara só a nota do núcleo (`ExamEvolutionCalculator`);
    - passou: sobe na hora no modo recomendado; no manual, aparece "Subir para o próximo nível".
  - **Liberação e reforço** (`ExamUnlockEvaluator`): libera com 20 reviews no nível, ou antes com média ≥ 9 nos 5 primeiros; antes disso, "Fazer a prova antecipada". Reprovou: um review reprovado por tópico vira `needs_lesson` (aula obrigatória) e a prova trava até essas aulas serem dominadas.
  - **Prova do reading** (substitui o botão "Ir para o Dev 1"): 6 + 4 exercícios de execução nas construções liberadas (adaptativa nas de menor acerto); aprova com 85% no total e 70% na adaptativa e grava a passagem. Reprovou: em cada construção que reprovou, acertar 4 dos últimos 5 exercícios dela (botões "Reforçar" na página do reading).
  - **Dashboard:** bloco de nível com nível, modo, dificuldade e foco, uma barra por critério de promoção, aviso de vigilância de rebaixamento, botão da prova (normal, antecipada ou travada) e histórico de mudanças.
  - **Dev 3:** depois da pergunta de porquê, o review vai para o aprofundamento (texto) e para até 3 perguntas de follow-up, uma de cada vez, escritas pelo Gemini (tarefa `evaluate_deep_dive`). Na avaliação, o Gemini diz quais conceitos esperados cobri e dá notas de 0 a 10 (precisão, trade-offs e cada resposta); o `DepthScoreCalculator` calcula a profundidade em PHP e o `ReviewScoreCalculator` dá peso 2 a ela, encolhendo as outras métricas na mesma proporção. Outros níveis não passam por isso.
- **Arquivos principais:**
  - `database/migrations/2026_12_08_0000{13..19}_*.php`, `config/training.php`, `config/reading.php` (`exam`, `reinforcement`), `config/review.php` (`deep_dive`), `config/scoring.php` (`deep_dive`);
  - `app/Models/{TrainingSettings,LevelChange,LevelExamAttempt,LevelExamItem,ReadingExamAttempt,ReadingExamItem,DeepDive,FollowUpQuestion}.php`, `app/Enums/{TrainingMode,PromotionCriterion,DemotionReason,LevelChangeReason,LevelExamStatus,ExamPart,ExamAvailability}.php`;
  - `app/Services/Levels/*.php`, `app/Services/Reviews/DepthScoreCalculator.php`;
  - `app/UseCases/Levels/*.php`, `app/UseCases/Reviews/{SubmitDeepDive,AskFollowUpQuestion,AnswerFollowUpQuestion,EvaluateDeepDive}.php`, `app/Jobs/AskFollowUpQuestionJob.php`, `app/Listeners/{ApplyAdaptiveTraining,ConcludeLevelExamAfterReview}.php`;
  - `app/Repositories/{TrainingSettingsRepository,LevelChangeRepository,LevelExamRepository,ReadingExamRepository,DeepDiveRepository}.php`;
  - `resources/prompts/{ask_follow_up_question,evaluate_deep_dive}.md`;
  - `app/Http/Controllers/Levels/*.php`, `app/Http/Controllers/Reading/ReadingExamController.php`, `resources/views/{settings,levels,level-exams}/*`, `resources/views/reading/exam.blade.php`, `resources/views/dashboard/partials/level-progress.blade.php`.
- **Decisões (e por quê):** ver "Feature 7: decisões aprovadas" e as interpretações das etapas 3 a 5 em "Decisões gerais". A única decisão tomada no meio (reforço da prova do reading) foi perguntada e aprovada.
- **Desvios da especificação:**
  - **O núcleo não cobre todos os domínios numa prova só** (12 domínios, 6 PRs): cobre 6 diferentes por prova, e todos aparecem ao longo das tentativas (aprovado).
  - **O `reading` não é escolhível nas configurações:** a passagem continua no fluxo da Leitura (prova de leitura → `ReadingLevelPassage`). O rebaixamento nunca leva ao `reading`.
  - **O botão provisório "Ir para o Dev 1" e o `PassReadingLevel` foram removidos** (a spec manda a prova substituir o botão).
- **Pendências / dívidas técnicas:**
  - **Prompts do aprofundamento não testados de verdade:** `ask_follow_up_question` e `evaluate_deep_dive` (Gemini) só rodaram com fakes. Vale fazer um review `dev_3` no teste manual.
  - **A vigilância de rebaixamento e a prova não têm tela de histórico própria** além do dashboard e de `/level-exams`.
  - **Uma geração de PR para a prova pode ser pega pelo treino normal** se terminar antes de a prova reservá-la (a prova pede outra depois do tempo de espera).
- **Como testar manualmente:**
  1. `docker compose exec app php artisan migrate` e `docker compose restart queue-worker`.
  2. Em `/settings`, ativar o modo recomendado e fazer reviews bons seguidos: a dificuldade sobe (dashboard, bloco "Nível").
  3. Baixar `TRAINING_DEMOTION_WINDOW`/`TRAINING_DEMOTION_WATCH_REVIEWS` no `.env` e fazer reviews ruins no `dev_2`: a dificuldade cai, depois o nível desce, e o resultado do review leva à página da mudança.
  4. Em `/level-exams`, fazer a prova antecipada no `dev_1`, reprovar de propósito e conferir que ela trava e que o "Novo PR" leva às aulas de reforço.
  5. Em `/reading`, fazer a prova antecipada de leitura.
  6. Mudar para `dev_3` no modo manual e fazer um review: depois da pergunta de porquê, escrever o aprofundamento, responder as perguntas e ver a profundidade no resultado.
  7. `docker compose exec app php artisan test`: 1163 testes, nenhum chama LLM de verdade.

### Feature 8 — Nivelamento, perfil e tema
- **Data:** 08/12/2026
- **O que foi feito:**
  - **Perfil** (`/profile/edit`): `UserProfile` com nome de exibição, avatar (upload, disco privado) e tema.
  - **Perfil de habilidades** (`app/Services/Profile`): `SkillProfileCalculator` dá de 0 a 100 para as 8 áreas da seção 8.6, com mais peso para o recente e para a prova de nível. Retratos (`SkillProfileSnapshot`) depois de review avaliado (`regular`), prova de nível ou de leitura (`level_exam`) e nivelamento (`placement`).
  - **Página de perfil** (`/profile`, no menu e no dashboard): nome, avatar, título e barra de XP; radar em octógono com camada do nivelamento, de um mês atrás ou de uma data; destaques (mais forte, mais fraca, mais melhorou); clicar numa ponta (ou no botão da área) mostra os tópicos revisados e não revisados, os erros comuns e "Treinar só esta área" (liga o modo foco com os domínios da área); contadores por nível (reviews, aprovados e taxa, provas, exercícios resolvidos, tópicos dominados). Funciona no celular e no tema escuro do sistema.
  - **Títulos e tema:** `config/themes.php` (neutro e RPG, títulos, ícones e cores), `TitleResolver`, botão "Modo RPG" no perfil e nas configurações, animação uma vez ao subir de título.
  - **XP** (`config/xp.php`, `XpCalculator`, `XpTransaction`): listeners de review avaliado, exercício respondido (evento novo `ExerciseAnswered`), aula dominada e prova concluída (evento novo `LevelExamConcluded`). Barra discreta no tema neutro, completa com números e próximo título no RPG, "+XP"/"−XP"/"0 XP (neutro)" com animação no resultado do review, gráfico de XP no dashboard. Barra cheia libera a prova.
  - **Nivelamento** (`/placement`, no menu): currículo PDF/DOCX lido só pelo modelo local, lista técnica para conferir e editar, entrada manual ou pular; rodadas de perguntas (Gemini, só com a lista técnica), avaliação das respostas (Groq) e regras de ajuste em PHP até achar o nível, incluindo a rodada de leitura de código e o início no `reading`. O resultado mostra nível, dificuldade, pontos fortes e fracos e o motivo, grava o `LevelChange` (`placement`) e o retrato do nivelamento.
- **Arquivos principais:**
  - `database/migrations/2026_12_08_0000{20..24}_*.php`, `config/{profile,themes,xp,placement}.php`;
  - `app/Models/{UserProfile,SkillProfileSnapshot,XpTransaction,PlacementTest,PlacementQuestion}.php`, `app/Enums/{Theme,SkillArea,SnapshotOrigin,TitlePosition,XpSource,XpReason,DeclaredLevel,PlacementStatus,PlacementOutcome,QuestionOrigin,QuestionFormat}.php`;
  - `app/Services/Profile/{SkillProfileCalculator,ActivityCountersCalculator,TitleResolver,XpCalculator}.php`, `app/Services/Placement/{ResumeTextExtractor,PlacementRules,PlacementResultBuilder}.php`;
  - `app/UseCases/Profile/*.php`, `app/UseCases/Placement/*.php`, `app/Jobs/{ExtractResumeTechnologies,GeneratePlacementQuestions,EvaluatePlacementAnswers}Job.php`, `app/Listeners/{SaveSnapshotAfterReview,SaveSnapshotAfterLevelExam,GrantReviewXp,GrantExerciseXp,GrantLessonXp,GrantLevelExamXp}.php`;
  - `resources/prompts/{extract_resume_technologies,generate_placement_questions,evaluate_placement_answers}.md`;
  - `app/Http/Controllers/{Profile,Placement}/*.php`, `resources/views/{profile,placement}/*`, `resources/views/reviews/partials/xp-result.blade.php`.
- **Decisões (e por quê):** ver "Feature 8: decisões" em "Decisões gerais".
- **Desvios da especificação:**
  - **Avaliar as respostas do nivelamento usa o validador (Groq), não o Gemini** (a tabela 9.1 manda o remoto principal gerar e avaliar). Motivo: no teste real, o Gemini escreveu um gabarito errado (disse que `with()` com closure gera N+1), e o mesmo modelo avaliaria as respostas contra ele. Agora `EvaluatePlacementAnswers` fica em `checkedTasks` de `GeneratePlacementQuestions` ("quem escreve não revisa") e o prompt manda julgar pelo que é tecnicamente certo quando o gabarito estiver errado. Troca pelo `.env` (`LLM_EVALUATE_PLACEMENT_ANSWERS_PROVIDER`), mas nunca para o mesmo modelo do gerador.
  - **Radar com Chart.js, não Recharts** (sem React, pelo foco no back-end).
  - **As etapas 6 e 7 viraram um commit só:** a confirmação da lista (etapa 6) já dispara as perguntas (etapa 7).
- **Pendências / dívidas técnicas:**
  - **Linha de base nos relatórios:** a seção 4.4 diz que o nivelamento aparece também nos relatórios; a feature não pediu, e por enquanto ele só aparece no perfil (camada "Nivelamento").
  - **Bônus de bug real encontrado** (seção 8.8) entra com a feature 10.
  - **Gerador de perguntas ainda escorrega:** no teste real, um trecho de código veio com `end` no lugar de `}`. O prompt agora pede PHP válido e conferir o gabarito, mas não há checagem de sintaxe das perguntas.
  - **Reviews avaliados antes da feature 8 não têm XP nem retrato** (os listeners só valem daqui para frente).
- **Como testar manualmente:**
  1. `docker compose exec app php artisan migrate` e `docker compose restart queue-worker`.
  2. Em `/placement`, enviar um currículo de teste (PDF ou DOCX): esperar a extração (~40 s), conferir que a lista só tem dados técnicos e que `storage/app/private/placement/resumes` ficou vazio.
  3. Confirmar a lista, responder as 5 perguntas e ver o resultado (nível, dificuldade, motivo). Errar de propósito para ver a rodada do nível abaixo.
  4. Abrir `/profile`: trocar a camada (nivelamento, um mês atrás, data), clicar numa ponta e em "Treinar só esta área".
  5. Ligar e desligar o "Modo RPG" (perfil ou configurações) e ver título, cores e barra de XP.
  6. Fazer um review bom, um mediano e um ruim e conferir "+XP", "0 XP (neutro)" e "−XP" no resultado e a barra no dashboard.
  7. `docker compose exec app php artisan test`: 1379 testes, nenhum chama LLM de verdade.

### Feature 9 — Trilha Dev IA
- **Data:** 09/12/2026 (back-end; o front fica para a próxima sessão)
- **O que foi feito (back-end):**
  - **Trilha e níveis:** `Level` ganhou `ai_fundamentals`, `ai_applied`, `ai_architecture` (com `track()`, `ofTrack()`, `next()` dentro da trilha); `Track` tem rótulo, nível inicial, domínios e níveis com PR. Troca de trilha em `PUT /settings/track`.
  - **Desafios** (`app/UseCases/Challenges`): gerar e conferir em fila, responder, responder o "por quê", avaliar (evento `ConceptAnswerEvaluated`).
  - **PRs de integração de IA:** o prompt do gerador recebe as regras da trilha IA (`resources/prompts/ai_track_pull_request_rules.md`).
  - **Próximo item:** `RequestNextTrainingItem` sorteia conceito, cenário ou PR pelas proporções da etapa.
  - **Integração:** dificuldade e regras de nível com `TrainingOutcome` e `TrainingRecordRepository`; XP de desafio; retrato do radar; títulos e barras de XP da trilha IA; provas, aulas e nivelamento por trilha; dashboard, perfil e "Treinar este tópico" abrem na trilha ativa; `pull-requests:generate --track=ai`.
- **Arquivos principais:**
  - `config/tracks/ai.php`, migrations `2026_12_09_0000{25,26,27}_*.php`;
  - `app/Enums/{Level,Track,ChallengeType,ConceptAnswerStatus,WhyVerdict,TrainingFormat}.php`, `app/Models/{ConceptChallenge,ConceptAnswer}.php`, `app/Repositories/{ConceptChallengeRepository,TrainingRecordRepository}.php`;
  - `app/Services/Challenges/{ConceptAnswerScorer,TrainingFormatDraw}.php`, `app/Services/Placement/{AiTechnologyFilter,FirstRoundLevel}.php`;
  - `app/UseCases/Challenges/*.php`, `app/UseCases/Levels/SwitchTrack.php`, `app/Jobs/{GenerateConceptChallenge,EvaluateConceptAnswer}Job.php`, `app/Listeners/GrantConceptAnswerXp.php`;
  - `resources/prompts/{generate_concept_challenge,check_concept_challenge,evaluate_concept_answer,ai_track_pull_request_rules}.md`;
  - testes em `tests/Feature/AiTrack/` e `tests/Unit/Services/{Challenges,Placement}/`.
- **Decisões (e por quê):** ver "Feature 9: decisões" em "Decisões gerais".
- **Desvios da especificação:**
  - **A prova de nível da trilha IA só tem PRs** (o plano sugeria incluir desafios). Motivo: reaproveitar a prova que já existe e manter o núcleo simples.
  - **O RPG da trilha IA ficou mínimo** (mesmos nomes do tema neutro), a pedido: primeiro o fluxo principal.
- **Pendências / dívidas técnicas:**
  - **Front:** telas do desafio (responder, "por quê", aguardando, resultado), botão "Próximo" usando `RequestNextTrainingItem`, troca de trilha nas configurações e no dashboard.
  - **Desafio reprovado não abre aula** no Modo Ensino (só review de PR reprovado abre).
  - **Respostas de desafio não entram nas métricas do dashboard nem nos relatórios.**
  - **Palavras-chave de IA do nivelamento** são uma lista fixa no config; tecnologias com nomes fora dela não contam como experiência com IA.
- **Como testar manualmente (depois do front):**
  1. `docker compose exec app php artisan migrate` e `docker compose restart queue-worker scheduler`.
  2. Trocar para a trilha Dev IA; responder um conceito, um cenário e revisar um PR de integração de IA.
  3. Fazer o nivelamento da trilha IA com e sem tecnologias de IA na lista.
  4. Voltar para a trilha principal e conferir que nível, dificuldade e XP continuam separados.
  5. `docker compose exec app php artisan test`: 1519 testes, nenhum chama LLM de verdade.

### Feature 9a — Front em React (concluída em 10/12/2026)
- **Etapas 1 a 3 (09/12/2026):** base do Inertia + React + TS na `main`; layout com navegação e mensagens (props compartilhadas no `HandleInertiaRequests`); telas de PR (lista, espera, review) e do resultado do review em React.
- **Arquivos principais:** `app/Http/Presenters/{PullRequests,Reviews}/*`, `app/Services/PullRequests/DiffBuilder.php` (`buildForDisplay`), `resources/js/Components/{AppLayout.tsx,ui/,diff/,reviews/}`, `resources/js/Pages/{PullRequests,Reviews}/*`, `resources/css/app.css`, `tests/Support/InspectsInertiaPages.php`.
- **Decisões (e por quê):**
  - **Presenters em `app/Http/Presenters/<Contexto>`** montam as props (arrays simples, sem model). Controllers continuam finos e o gabarito só entra no presenter do resultado, depois da avaliação.
  - **Diff de exibição com o arquivo inteiro de contexto** (`DiffBuilder::buildForDisplay`), para o reviewer ver o arquivo todo como antes. O `diff` salvo (3 linhas de contexto) continua sendo o do tempo de referência.
  - **Comentário só em linhas que existem depois da mudança** (adicionadas ou de contexto), porque o gabarito e a comparação de linhas usam o arquivo "depois". Nada mudou no back-end.
  - **`refractor` 3.x**, como pede a documentação do `react-diff-view` (o 4+ mudou o formato). Só PHP está registrado; outra linguagem aparece sem cores.
  - **Visual GitHub (cores do Primer, fonte do sistema)**; a fonte Instrument Sans saiu.
  - **Convivência com o Blade:** a navegação usa links comuns e as ações que podem cair numa tela Blade (novo PR, Modo Ensino) usam `PlainPostForm` (POST de página inteira). Some quando tudo estiver em React.
  - **Testes de "sem gabarito"** procuram o texto no JSON da página (`assertPageDoesNotContain`), não no HTML.
- **Idioma dos PRs (09/12/2026, decidido por mim):** o gerador escreve em português do Brasil o título, a descrição e todo o gabarito (problemas, distratores, observações aceitáveis, pergunta de porquê e consequências). O código, os nomes e os comentários no código seguem em inglês. Os botões de ação do review ficam em inglês ("Approve and merge" etc.), como no GitHub. PRs gerados antes disso continuam em inglês no banco.
- **Etapa 3a, identidade visual e Modo RPG (09/12/2026):** pedida depois do retorno "funcional, mas grosseiro". Protótipo aprovado em https://claude.ai/artifact/R2CVdkjGHM6Pb4yam1aLD6 e implementado:
  - **Dados do jogador compartilhados** (`player` no `HandleInertiaRequests`, montado pelo `App\Http\Presenters\Profile\PlayerPresenter`): nome, avatar, nível (`Level::label()`), dificuldade, tema, título, próximo título, subida de título, cores do `config/themes.php` e barra de XP. A navegação virou `main` (treino) e `more` (menu "Mais").
  - **Base visual** em `resources/css/app.css`: variáveis por tema (`[data-theme='rpg']` troca as mesmas variáveis; variante `rpg:` do Tailwind), fontes por npm (`@fontsource`: Inter, Space Grotesk, JetBrains Mono e Cinzel no RPG), animações respeitando `prefers-reduced-motion`. O tema vai no `<html>` (no `app.blade.php` e no `AppLayout`).
  - **Componentes:** `ui/` (Button, Box, Alert, TextArea, Tag, Tabs, SegmentedControl, Logo), `player/` (Emblem, TitleBadge, XpBar, PlayerChip, Avatar, TitleUpNotice, XpGain), `pullRequests/` (PullRequestHeader, FileList, TimerChip), `reviews/` (SeverityPicker, ReviewPanel, ResultSummary, MetricTiles).
  - **Tela do PR:** abas Descrição/Arquivos (abre na Descrição, como o GitHub), lista de arquivos quando há mais de um, nome do arquivo fixo ao rolar (o `overflow-hidden` impedia o `sticky`), gravidade em etiquetas, painel "Finalizar review" com as três ações e o comentário geral (abre de novo se o servidor recusar). O PR passou a mandar a `difficulty`.
  - **Resultado:** nota em destaque ("Missão cumprida/falhou" no RPG), XP animado, métricas em cartões, gabarito com etiquetas de encontrado/não encontrado.
- **Decisões da 3a (e por quê):**
  - **Emblemas desenhados em SVG por posição do título**, no lugar dos emojis do `config/themes.php` (arte própria, como pede a 8.7). Os emojis continuam no config porque as telas Blade do perfil ainda usam; saem quando o perfil for para React (etapa 9).
  - **Cores do `config/themes.php` atualizadas para a paleta nova** e usadas no React como `--theme-*` (texto do título, moldura do emblema, borda e barra de XP); o resto da paleta fica no CSS. Nas telas Blade, o dourado do RPG sobre fundo branco fica com pouco contraste até elas migrarem.
  - **Sem ligaduras na fonte de código:** a JetBrains Mono trocava `->` por seta e `<=` por "≤"; num review é preciso ver o que foi digitado.
  - **O `PlayerPresenter` é o único lugar que chama o `PresentTitle` nas telas React**, porque ele marca o título como visto: uma página que chamasse de novo nunca veria a subida. As telas que migrarem (dashboard, perfil) devem ler o título de `player`.
  - **"Até +45 XP" no cabeçalho do PR (só no protótipo) ficou de fora:** esse valor não é calculado hoje.
  - `TitleBadge` e a versão completa do `XpBar` já existem e serão usados no dashboard e no perfil.
- **Testado no navegador (Chrome headless):** tela do PR (Descrição e Arquivos) e resultado, nos dois temas. O aviso de novo título e o painel aberto só foram conferidos no código (pedem clique ou mudança de dificuldade).
- **Etapa 4, início e dashboard (09/12/2026):** `HomeController` e `DashboardController` em Inertia; props montadas pelo `App\Http\Presenters\Progress\DashboardPagePresenter` (filtros, números, séries dos gráficos, tópicos fracos, Leitura, histórico de XP e progresso do nível, com textos e barras dos critérios calculados em PHP). Componentes em `resources/js/Components/dashboard/` e `charts/`; páginas `Home` e `Progress/Dashboard`.
  - **Recharts já na etapa 4** (no lugar do Chart.js por CDN), a pedido, para não refazer o dashboard na etapa 12. As cores dos gráficos seguem o tema (`--color-chart-2` é a segunda série).
  - **Título e XP do dashboard vêm do `player`** compartilhado (o `PresentTitle` marca o título como visto).
  - **Filtros recarregam a página a cada mudança** (`router.get`), sem botão "Filtrar"; trocar a trilha limpa nível e domínio.
  - `Level::label()` e `LevelChangeReason::label()` para os textos ("Dev 2", "promoção").
  - **Testes:** os números das props voltam do JSON sem a parte decimal quando são inteiros (8.0 vira 8); os testes esperam o valor que o front recebe.
- **Etapa 5, configurações e mudança de nível (09/12/2026):** presenters `App\Http\Presenters\Levels\{SettingsPagePresenter,LevelChangePresenter}`; páginas `Levels/Settings` e `Levels/LevelChange`.
  - **Configurações:** modo em cartões, dificuldade em botões de 1 a 5, modo foco em etiquetas, tema escolhido em dois cartões (neutro e RPG) e o nivelamento. Apagar a lista técnica pede confirmação.
  - **Correção:** uma mudança por **nivelamento** aparecia como "Você desceu para..." (caía no mesmo modelo do rebaixamento). Agora tem o próprio texto ("Nivelamento: o treino começa no ..."), com a dificuldade inicial e os pontos fortes e fracos.
  - A troca de trilha nas configurações continua para a etapa 13, como no plano.
- **Testado no navegador (Chrome headless):** início, dashboard e configurações nos dois temas. A página de mudança de nível só pelos testes (não há mudança de nível no banco de dev).
- **Etapa 6, Modo Leitura (09/12/2026):** páginas `Reading/{Index,Show,Exam,Waiting}` com props dos presenters `App\Http\Presenters\Reading\{ReadingIndexPresenter,ReadingExercisePresenter,ReadingExamPresenter}`. Componentes `code/CodeView` (código com número de linha e cores do refractor, linhas da pergunta em destaque), `reading/ReadingAnswerForm` e `reading/ReadingResultView` (veredito em verde ou vermelho, resposta certa ao lado da minha, passo a passo aberto quando erro e dobrado quando acerto).
  - **A resposta certa só entra nas props depois da resposta** (`result` é null antes); o teste que procura a resposta e o passo a passo no HTML inteiro continua valendo.
  - `ReadingExerciseType::label()` em português ("Prever a saída", "Nome que engana"...). Os nomes das construções continuam os do `config/reading.php` (em inglês, como antes).
  - O tipo escolhido também vale para o "Aquecer" (antes só o "Novo exercício" mandava o tipo).
  - Saíram as views `reading/*` e o `partials/active-timer-script` (o timer agora é o `useActiveTimer`). O `components/code-block` fica para as telas do Modo Ensino.
- **Etapa 7, Modo Ensino e erros (09/12/2026):** páginas `Teaching/{Lesson,Exercise,FinalWaiting,Mistakes}` com props dos presenters `App\Http\Presenters\Teaching\{LessonPresenter,ExercisePresenter,MistakeSummaryPresenter}`.
  - **Aula:** trilha das etapas (resumo → explicação → exercícios → PR final), resumo do erro em quatro blocos coloridos (o que errei em vermelho), explicação como chat. O `preparing` (resumo, explicação ou exercícios) é calculado em PHP e a página recarrega sozinha enquanto ele existe (hook `usePollWhile`, usado também na Leitura e no review).
  - **Chat:** os blocos de código em markdown que o modelo escreve viram blocos de código com cores (`teaching/ChatMessage`); o resto continua texto puro, sem HTML do modelo.
  - **Exercício:** editor de código simples com Tab de quatro espaços (`code/CodeEditor`; o Monaco é da etapa 12). Os testes ocultos nunca vão para a página; a solução só entra nas props quando o exercício acaba. O código enviado para "Rodar checagem" volta no editor (`old('answer')`).
  - **Meus erros:** filtros recarregam ao mudar, sem botão "Filtrar".
  - Saíram as views `lessons/*`, `exercises/*`, `mistakes/*` e o `components/code-block`. O teste do layout Blade passou a usar a tela das provas de nível.
  - Botões das ações principais com `variant="primary"` (o padrão do `Button` é secundário).
- **Etapa 8, provas de nível (09/12/2026):** páginas `Levels/{Exams,Exam}` com props do `App\Http\Presenters\Levels\LevelExamPresenter` (estado da próxima prova calculado em PHP, tentativas, progresso ou nota, evolução do núcleo, tópicos que reprovaram, botão de subir no modo manual). `ExamPart::label()` ("Núcleo", "Adaptativa"). Saíram as views `level-exams/*`; o teste do layout Blade passou a usar o perfil.
- **Etapa 9, perfil (09/12/2026):** páginas `Profile/{Show,Edit}`. O perfil usa o `App\Http\Presenters\Profile\ProfilePagePresenter` (radar do Recharts com camada de comparação, destaques, áreas em abas com tópicos e erros, contadores). Nome, título, XP e a animação de novo título vêm do `player` compartilhado; os testes passaram a conferir `player.title` e `player.justMovedUp`. A edição envia o avatar como multipart (`_method=put`). Saíram as views `profile/*`; o teste do layout Blade passou a usar as auditorias.
- **Etapa 10, nivelamento (09/12/2026):** páginas `Placement/{Index,Show}` com props do `App\Http\Presenters\Placement\PlacementPresenter`. O gabarito das perguntas só entra nas props depois do nivelamento concluído (o teste confere as props e o HTML inteiro). A lista técnica ficou em duas colunas, com botão para mais linhas; a página espera a extração, as perguntas e a avaliação recarregando as props a cada 5 s. Níveis aparecem pelo rótulo ("Dev 3") em vez do valor interno. Saíram as views `placement/*`.
- **Etapa 11, relatórios e auditorias (09/12/2026):** páginas `Reports/{Index,Show}` e `Audits/Index`, com props do `ReportPresenter` (estado do texto: pronto, sendo escrito ou falhou; a página recarrega enquanto o texto é escrito) e do `AuditPagePresenter` (concordância em %, por nível e por domínio; divergências com rótulos). O relatório continua renderizado em PHP a partir do Markdown, com o HTML vindo do LLM escapado, e entra na página como HTML pronto. Com isso saíram o layout Blade antigo (`layouts/app.blade.php`), o view composer do `AppServiceProvider` e o `BladeLayoutTest`: só ficaram em Blade o `app.blade.php` do Inertia e o modelo do PDF.
- **Telas Blade com o tema (09/12/2026, pedido: "outras estão brancas e secas"):** até a conversão das etapas 6 a 11, o `layouts/app.blade.php` usa o mesmo CSS (tokens, fontes, tema neutro ou RPG) e o mesmo cabeçalho das telas React. Um view composer entrega `player` e a navegação (`App\Http\Presenters\NavigationPresenter`, agora usado também pelo `HandleInertiaRequests`). As cores fixas das telas Blade viraram variáveis do tema.
  - **Desvio:** o perfil seguia o tema escuro do sistema operacional (só ele). Agora segue o tema do app: claro no neutro, escuro no RPG. Continua funcionando em tema claro e escuro (spec 4.5).
- **"O que aconteceu depois" com cor (09/12/2026, pedido):** a consequência fica verde quando a ação foi certa e vermelha quando foi errada (ex.: aprovou um PR com N+1 e o sistema caiu em produção). Quem decide é o `VerdictJudge`, em PHP (`review.consequenceTone` no `ReviewPagePresenter`); o componente é o `reviews/ConsequenceCard`. No RPG o título vira "Golpe certeiro" ou "Você sofreu dano".
- **Correção do nivelamento (09/12/2026):** as 5 linhas vazias do formulário da lista técnica contavam no limite de 30 tecnologias; com 26 ou mais extraídas do currículo, não dava para confirmar. Agora só as linhas preenchidas contam.
- **Etapa 13, front da trilha Dev IA (10/12/2026):** feita antes da 12, a pedido ("faça a 9 completa e depois a 12").
  - **"Próximo"** (`POST /training/next`, `App\Http\Controllers\Challenges\TrainingController`): aula pendente primeiro; depois o `RequestNextTrainingItem` sorteia o formato. PR pronto ou desafio pronto abre direto; PR em geração usa a espera de PR que já existia; desafio em geração vai para `Challenges/Waiting`, que guarda o formato sorteado na sessão e desiste depois de `review.on_demand_wait_minutes`.
  - **Desafio** (`ConceptChallengeController`, presenter `App\Http\Presenters\Challenges\ConceptChallengePresenter`, página `Challenges/Show`): enunciado → resposta → pergunta de porquê → avaliação (a página recarrega sozinha) → resultado com nota, pontos-chave cobertos e faltando, afirmações erradas, explicação, porquê esperado, XP e modelos. Falha na avaliação mostra "Avaliar de novo" (`EvaluateConceptAnswerAgain`). Só desafio `ready` abre (os outros dão 404).
  - **Troca de trilha:** cartões "Trilha" nas configurações (o formulário de treino recomeça com os níveis e domínios da nova trilha) e, no dashboard, um aviso com "Treinar na trilha X" quando o filtro mostra a trilha que não é a ativa. O botão do topo do dashboard vira "Próximo" na trilha IA ("Novo PR" na principal); o início ganha o cartão "Próximo desafio" na trilha IA.
  - `player.track` compartilhado; `settings.track` passou a ser o valor (`main`/`ai`), com os rótulos em `options.tracks`.
- **Decisões da 13 (e por quê):**
  - **A espera do desafio só procura, não gera** (`FindConceptChallengeForTraining`): chamar o `RequestConceptChallenge` a cada 5 s pediria outra geração no intervalo entre uma tentativa rejeitada e a próxima.
  - **A pergunta de porquê aparece depois da resposta** (faz parte do gabarito, mas é feita para ser mostrada); pontos-chave, explicação e porquê esperado só entram no resultado.
  - **A lista "Review" continua só de PRs**; não há lista de desafios respondidos (não está na spec).
- **Testado no navegador (Chrome headless, tema RPG):** desafio antes da resposta e com resultado, início na trilha IA, configurações e dashboard com o aviso de trilha. Dados temporários apagados depois.
- **Etapa 12, Monaco (10/12/2026):** o `code/CodeEditor` do exercício do Modo Ensino virou o Monaco (`@monaco-editor/react` + `monaco-editor` 0.58), com PHP, Tab de quatro espaços, JetBrains Mono sem ligaduras e tema claro ou escuro conforme o tema do app. O Recharts já tinha entrado na etapa 4.
  - **Monaco do npm, não da CDN** (`code/monaco.ts`: `loader.config({ monaco })`), como as fontes. Só o worker base do editor: PHP não tem worker de linguagem. No 0.58 o caminho do worker é `monaco-editor/editor/editor.worker?worker` (o do README do `@monaco-editor/react` é de versões antigas).
  - **Peso:** o Monaco (~4 MB) fica só no pacote da página do exercício, carregado quando ela abre. O build também gera os workers de TS/JSON/CSS/HTML (o Monaco completo os referencia), mas eles nunca são baixados. Montar o Monaco só com as partes usadas foi descartado: frágil a cada versão.
- **Etapa 14, fechamento (10/12/2026):** critérios de aceite da 9a e da 9 conferidos (ver a resposta da sessão); 1599 testes, Pint limpo, typecheck e build passando. Testado no navegador: desafio, início, configurações, dashboard e o exercício com o Monaco (gramática do PHP carregada).
- **Revisão de experiência do usuário (10/12/2026, pedido: "ver se não tem coisa errada, confusa ou ruim"):** passei por todas as telas no navegador e corrigi:
  - **"Próximo PR" do resultado do review** ia sempre para um PR, também na trilha IA; agora usa o "Próximo" da trilha (`training.next`) e aparece também logo abaixo da nota, não só no fim da página.
  - **Aula pendente avisada** no início, na lista de PRs e no dashboard (`pendingLesson` compartilhado, `PendingLessonPresenter`, só leitura): antes, "Novo PR" abria a aula sem explicar por quê.
  - **Troca manual de nível entra no histórico** (`LevelChangeReason::Manual`, "escolha manual"): o histórico do dashboard mostrava "Dev 1 → Dev 3 (nivelamento)" com o nível atual em Dev 1. Desvio pequeno da spec 8.4, que só fala de promoção, rebaixamento e nivelamento.
  - **Fim do nivelamento** tem o botão "Começar a treinar" (era beco sem saída).
  - Números no padrão brasileiro: "Nota 2,0" na lista de PRs, "0,09" e "0,00" nas métricas; "PR sem problemas" no lugar de "0 de 0 problemas encontrados".
  - Textos: "Prova de nível da Leitura" (era "do reading"), critérios da Leitura mais claros ("0% de acerto · 1 de 30 exercícios feitos · mínimo 85%"), "até 5 MB" no currículo, "Nenhuma auditoria ainda" no lugar de um traço solto.
  - A comparação do radar do perfil se aplica ao mudar, como os outros filtros (saiu o botão "Mostrar").
  - A lista de PRs mostra só os prontos (os rejeitados pelo validador apareciam como "Aguardando review"), e a página de um PR não pronto dá 404.
  - Estoque: os 3 PRs prontos em inglês (42, 43, 45) foram descartados (marcados como rejeitados, não apagados). O estoque ficou vazio: o próximo "Novo PR" gera um em português.
- **Pendências para a próxima sessão:**
  - ~~Decidir se os PRs prontos em inglês (gerados antes da mudança de idioma) devem ser descartados do estoque.~~ Descartados em 10/12/2026.
- **Como testar manualmente:** `docker compose run --rm --no-deps node npm run build` (ou `docker compose up -d node` para o Vite com recarga), abrir http://localhost:8080/pull-requests, pedir um PR, comentar pelo "+" ao lado do número da linha, alternar unified/split, enviar e conferir o resultado com as linhas do gabarito em amarelo.

### Feature 10 — Projeto de treino e bugs reais (concluída em 10/12/2026)
- **Decisões tomadas com você (10/12/2026):**
  - Domínio do projeto de treino: **plataforma de pedidos** ("Orderly"), com os módulos `Users`, `Inventory`, `Orders`, `Payments` e `Notifications`.
  - Lista de bugs reais: **arquivo com um link por linha** (commit, issue ou aviso de segurança, com projeto e licença) **e uma pasta para colar** a correção em `.md` quando não houver internet.
- **Etapa 1 — Projeto de treino:**
  - `training-codebase/`: aplicação Laravel fictícia e original, com 83 arquivos (módulos, migrations, testes, `README.md` e `ARCHITECTURE.md`). É só conteúdo: o trainer nunca instala nem roda.
  - De propósito, ela tem pontos que os PRs de contexto podem violar: `Money`/`Clock` compartilhados (duplicação), contratos entre módulos (quebra de outro módulo, ex.: `OrderLookup`, `StockReserver`), eventos depois do commit, jobs idempotentes e lock no estoque.
  - Cópia de trabalho em `storage/app/training-codebase` (fora do Git), criada no primeiro uso a partir do original (`App\Infrastructure\TrainingCodebase\TrainingCodebaseFiles::ensureWorkingCopy`). Caminhos em `config/training_codebase.php`.
  - O Pint também formata o `training-codebase/`, o que mantém o estilo dele igual ao do trainer.
- **Etapa 2 — Campos novos no `PullRequest`:** `scope` (`PullRequestScope`: `isolated`/`training_codebase`), `modules` (jsonb), `origin` (`PullRequestOrigin`: `generated`/`real_bug`) e `real_bug_source_id`. Os PRs que já existiam ficam `isolated`/`generated` pelo padrão da coluna. A chave estrangeira de `real_bug_source_id` só vem na etapa 6, com a tabela `real_bug_sources`.
- **Etapa 3 — Geração com contexto:**
  - `PullRequestScopeDraw` (PHP) sorteia se o PR é do projeto, pela fração do nível (`training_codebase.share_by_level`: 25% no `dev_1`, 60% no `dev_2` e no `dev_3`; zero na trilha IA e na leitura) e pelos módulos do domínio (`modules_by_domain`; `infra_docker` e `ci_cd` ficam sempre isolados).
  - `CodebaseContextBuilder` monta o contexto: `ARCHITECTURE.md` sempre, depois os arquivos dos módulos, em ordem, até `context_max_characters` (16.000 por padrão). Os arquivos que não cabem só aparecem pelo nome.
  - O prompt de geração ganhou `{{codebase_instruction}}` (`training_codebase_pull_request_rules.md`). No `dev_1`, um problema de contexto é permitido; do `dev_2` em diante, pelo menos um é obrigatório.
  - O "antes" dos arquivos vem da cópia de trabalho, não do LLM (`TrainingCodebaseFileAnchor`). Isso economiza tokens e garante o diff certo. Arquivo "modificado" que não existe, arquivo "novo" que já existe e caminho que sai do projeto são recusados.
  - O validador independente recebe o mesmo contexto, e o prompt dele passou a citar os problemas de contexto.
  - **Limite de tokens:** o Groq gratuito (`gpt-oss-120b`) aceita cerca de 8 mil tokens por minuto. Por isso o contexto ficou em 16.000 caracteres (cerca de 4 mil tokens). Para mais contexto, aumente `TRAINING_CODEBASE_CONTEXT_MAX_CHARACTERS` junto com um plano maior do validador.
  - Nos testes, `phpunit.xml` zera as frações: os PRs ficam isolados, a não ser que o teste sorteie o projeto de propósito.
- **Etapa 4 — O projeto cresce:**
  - O listener `ApplyApprovedPullRequestToTrainingCodebase` (do `ReviewEvaluated`) chama `ApplyPullRequestToTrainingCodebase`. Um PR do projeto, sem problemas, que eu aprovei ("Approve and merge") tem os arquivos escritos ou apagados na cópia de trabalho e fica registrado em `CodebaseChange` (`pull_request_id` único, então nunca se aplica duas vezes).
  - PR com problemas nunca é aplicado, nem quando aprovado. PR isolado não toca o projeto.
  - **Decisão:** se outro PR mudou os mesmos arquivos depois que este foi escrito (o "antes" não bate mais), ele não é aplicado e fica só um aviso no log. Aplicar desfaria a mudança anterior. Isso só acontece com PRs do estoque gerados antes de outro ser aplicado.
  - `php artisan training-codebase:reset` volta a cópia de trabalho ao original e apaga os registros de `CodebaseChange`, que descrevem mudanças que não existem mais.
- **Etapa 5 — Navegador de arquivos:** na tela de review de um PR do projeto, a aba "Projeto" (`CodebaseBrowser`) mostra a árvore de arquivos (os módulos do PR já abertos) e abre qualquer arquivo, começando pelo `ARCHITECTURE.md`. O conteúdo vem sob demanda de `GET /training-codebase/file?path=` (`TrainingCodebaseFileController`). Um caminho fora do projeto responde 404, igual a um arquivo que não existe. O que aparece é o projeto antes do PR.
- **Etapa 6 — Bugs reais:**
  - `RealBugSource` (link, projeto, licença, conteúdo da correção, resumo do padrão, domínio, tópico, vezes usado). A chave estrangeira de `pull_requests.real_bug_source_id` entrou junto.
  - `php artisan real-bugs:import {arquivo}`. Cada linha da lista é `link | projeto | licença [| arquivo colado]`, e `#` começa um comentário. O arquivo colado fica relativo à pasta da lista e dispensa a internet. Sem ele, o `GitHubFixReader` lê pela API REST do GitHub, conferida na documentação oficial: avisos de segurança (`GET /advisories/{ghsa_id}`), issues e PRs (`GET /repos/{owner}/{repo}/issues/{n}`, com o patch do PR pelo `patch_url`). Commit avulso e outros links precisam do conteúdo colado, porque a documentação não confirmou um caminho para eles. Sem token: 60 requisições por hora.
  - Um link com problema não para os outros; o comando termina com falha se algum foi pulado. Link já importado é pulado sem chamar o LLM.
  - Nova tarefa `LlmTask::SummarizeRealBug` (Gemini, `summarize_real_bug.md`): resume o padrão (em inglês, sem copiar código) e escolhe domínio e tópico **da lista de `config/domains.php`**. O PHP recusa um tópico fora do domínio. A correção é cortada em `real_bugs.max_source_characters` (12.000).
  - **Decisão:** o bug real só entra quando é do mesmo domínio e tópico do PR pedido. Assim aula, prova e "treinar este tópico" mantêm o tópico deles. A fração (`real_bugs.share`, 20%) vale quando existe um bug real do tópico; escolhe-se o menos usado. O PR de bug real sempre tem o problema e vai para o projeto de treino (módulos do domínio, sem sorteio).
  - Resultado do review: "Este bug aconteceu de verdade", com projeto, licença e link. Aparece só depois do review, porque o link entrega o bug.
- **Etapa 7 — Bugs reais na auditoria:** a auditoria de gabarito (`AuditAnswerKey`, OpenRouter) recebe a correção original como verdade conhecida e responde `matches_original_bug`. Se não bate, a divergência é `original_bug_mismatch` ("Gabarito diferente do bug real original") e a auditoria não concorda. A tela de auditoria ganhou o quadro "Gabaritos de bugs reais", com a concordância só desses PRs.
- **Etapa 8 — Contador no perfil:** a coluna "Bugs reais encontrados" no "O que já fiz", por trilha e nível. Conta os reviews avaliados de PRs de bug real em que algum comentário bateu com um problema do gabarito.
- **Pendências:**
  - Nenhum bug real foi importado ainda. Monte a lista (`storage/app/private/real-bugs.txt`, por exemplo) e rode o `real-bugs:import`.
  - As chamadas reais ao GitHub e aos LLMs desta feature não foram testadas: nos testes, tudo é fake.
  - Um PR do estoque escrito antes de outro ser aplicado não é aplicado quando aprovado (fica só no log).
- **Como testar manualmente:**
  1. `docker compose exec app php artisan pull-requests:generate --level=dev_2 --domain=database --count=3`. Com 60% de chance, cada PR é do projeto: confira com `pull-requests:show {id}` se os caminhos são de `app/Modules/...`.
  2. Abra um PR do projeto e use a aba "Projeto" para navegar por outro módulo e pelo `ARCHITECTURE.md`.
  3. Aprove ("Approve and merge") um PR do projeto sem problemas e veja a mudança em `storage/app/training-codebase`. Depois, `training-codebase:reset` desfaz tudo.
  4. Crie uma lista com um aviso de segurança do GitHub (ou uma correção colada em `.md`), rode `real-bugs:import`, gere PRs do mesmo tópico até sair um de bug real e confira o link no resultado.

### Feature 11 — Modo Git (em andamento)
- **Decisões tomadas com você (10/12/2026):** o plano de 7 etapas foi aprovado. O provedor do seu teste manual é o **GitHub**: o GitLab também é implementado, mas o GitHub é conferido com mais cuidado.
- **Etapa 1 — Contrato:** `App\Contracts\GitHostingClient` (`publishPullRequest`, `fetchReview`, `prepareExerciseBranch`, `findAuthorPullRequest`), os DTOs (`GitPullRequestPublication`, `PublishedGitPullRequest`, `FetchedGitReview`, `FetchedGitReviewComment`, `AuthorGitPullRequest`, `AuthorGitCommit`), a `GitHostingException` e o `tests/Fakes/FakeGitHostingClient`, que guarda tudo o que foi enviado para os testes conferirem que o gabarito não sai da máquina.

- **Etapa 2 — Implementações:** `App\Infrastructure\Git\GitHubClient` e `GitLabClient`, ambos com o cliente HTTP do Laravel e só com endpoints conferidos na documentação oficial. O provedor é escolhido em `config/git.php` (`GIT_PROVIDER`, `GIT_REPOSITORY`, `GIT_TOKEN`). Sem `GIT_REPOSITORY`, o erro explica o que falta.
  - **GitHub:** escreve o código pela API Git database (trees, commits e refs) e lê o review pelas rotas pulls/reviews e pulls/comments. Só entram reviews enviados (`APPROVED`, `CHANGES_REQUESTED`, `COMMENTED`); um review `PENDING` é ignorado. Também só entram comentários do lado `RIGHT`, que são linhas do arquivo depois da mudança.
  - **GitLab:** grava um commit com várias ações em `repository/commits`; para criar um arquivo ou atualizar um que já existe, confere antes com `HEAD repository/files`. A ação do review sai assim: o status `requested_changes` vira pedido de mudança, uma aprovação vira Approve, e notas sozinhas viram Comment. Notas de sistema são ignoradas. A documentação descreve a resposta da lista de commits do MR de dois jeitos diferentes, e o cliente aceita os dois.
  - **Decisão: o token é de uma segunda conta** (o "colega" que abre os PRs). O GitHub não deixa ninguém aprovar nem pedir mudanças no próprio PR, então, se o token fosse seu, você só conseguiria comentar.
  - **Decisão: o repositório de treino precisa ter pelo menos um commit.** A documentação diz que o GitHub não cria referências num repositório vazio.

- **Etapa 3 — Banco e configurações:** a migration `000031` adiciona `git_enabled`, `git_provider` e `git_repository` ao `TrainingSettings`, e `git_provider`, `git_number`, `git_url` e `git_published_at` ao `PullRequest`. Nas Configurações há uma caixa "Modo Git" (`PUT /settings/git`) com o liga/desliga, o provedor e o repositório (`dono/repositório`, sem URL).
  - Sem `GIT_TOKEN` no `.env`, o modo não liga e a tela explica o motivo.
  - O provedor e o repositório salvos têm prioridade; vazios, valem os do `.env`. O token fica só no `.env`.

- **Etapa 4 — Publicar o PR:** o use case `PublishPullRequestToGit` faz um commit com o estado "antes" na branch principal e outro com o estado "depois" numa branch `review/<id>-<título>`, e então abre o PR. Um arquivo `added` não existe no "antes" e um `deleted` não existe no "depois". Ele guarda o provedor, o número, a URL e `git_published_at`. Publicar de novo não abre um segundo PR. O teste confere que nada do gabarito (problemas, explicações, pergunta de conceito, consequências) vai para o provedor.
  - **Decisão: o PR é aberto quando você clica em "Abrir no GitHub"** (`POST /pull-requests/{id}/git`), na página do PR, e não na geração. Cada publicação grava o "antes" na branch principal; se todo o estoque fosse aberto de uma vez, o repositório ficaria cheio de PRs que talvez você nunca revise. Com o modo desligado, a caixa não aparece e a rota responde 404. Um erro do provedor aparece na página.

### Feature 12 — Exercícios com andaime (concluída, falta a revisão)
- **Plano:** os formatos (blocos, lacunas, esqueleto e livre) valem para os exercícios de código (`fix_code`, `complete_code`, `write_test`). O andaime (blocos, blocos falsos, linhas das lacunas, esqueleto e dica) é gerado junto com o exercício e salvo no banco. O formato é decidido ao abrir o exercício, em PHP (`ExerciseFormatPlanner`), a partir do histórico. Os blocos falsos são validados no `code-runner`: no lugar do bloco verdadeiro, os testes ocultos precisam falhar. Etapas: 1) dados, geração e validação dos blocos; 2) formato blocos; 3) lacunas; 4) esqueleto; 5) progressão, prova de domínio e gráfico. Tudo na branch `feature/scaffolded-exercises`, com uma parada depois de cada formato.
- **Decisões tomadas com você (10/12/2026):**
  - **Leitura e trilha de IA:** "Leitura → blocos" faz dos blocos o degrau mais fácil, e nada muda no modo leitura. Trilha de IA: Fundamentos → lacunas, Aplicada → esqueleto, Arquitetura → livre.
  - **Degrau "blocos" da ajuda:** tira os blocos falsos e trava o primeiro bloco verdadeiro no lugar.
  - **Tentativas:** nos blocos não há limite; o exercício termina com o acerto ou com o gabarito, que conta como erro. Os outros formatos continuam com 3 tentativas. Para subir de formato, o acerto precisa vir em até 2 tentativas e sem ajuda.
  - **XP:** o exercício resolvido é multiplicado pelo formato (blocos 0,5, lacunas 0,75, esqueleto 1,0, livre 1,25). A ajuda custa 2, 5 e 10.

- **Etapa 1 — Dados, geração e validação dos blocos:**
  - A migration `000032` adiciona ao `exercises`: `parsons_blocks`, `parsons_distractors`, `hint`, `format`, `format_reason`, `help_step` e `help_xp_spent`.
  - Nos exercícios de código, o gerador agora também escreve os blocos (4 a 12, sem o `<?php`), 1 ou 2 blocos falsos (`{code, replaces}`) e uma dica.
  - `App\Services\Teaching\ParsonsBlocks` (PHP puro) confere três coisas: os blocos refazem a solução, cada bloco falso aponta para um bloco que existe e é diferente dele. Também conta quantos blocos estão fora do lugar, comparando pelo texto (dois `}` iguais podem trocar de lugar).
  - O `ExerciseCodeChecker` roda cada bloco falso no `code-runner`, no lugar do bloco verdadeiro. Num exercício normal, os testes ocultos precisam falhar. No "escrever teste", o teste falso não pode pegar o bug e passar com o código corrigido. Se o bloco falso não estiver errado de verdade, o exercício é descartado e gerado de novo.

- **Etapa 2 — Formato blocos:**
  - O enum `ExerciseFormat` guarda a ordem dos formatos e o padrão de cada nível. O `ExerciseFormatPlanner` (PHP puro) escolhe o formato quando o exercício abre: o padrão do nível ou, se o exercício não tiver o andaime dele, o mais próximo, primeiro os mais fáceis. O `ChooseExerciseFormat` grava esse formato na primeira vez que o exercício abre.
  - O `AnswerBlocksExercise` recebe a ordem das peças, confere em PHP e responde quantos blocos estão fora do lugar, nunca quais. As peças vêm embaralhadas pelo id do exercício (`Random\Randomizer` com semente), sem guardar a ordem. A ordem certa nunca vai para a página.
  - O `OpenExerciseHelp` libera um degrau da ajuda a cada 2 envios errados (`teaching.help_every_wrong_answers`), e ela nunca abre sozinha. Os degraus são: dica; tirar os blocos falsos e fixar o primeiro; gabarito, que encerra o exercício como erro.
  - O XP do exercício resolvido é multiplicado pelo formato (`xp.exercise_format_multipliers`). A ajuda usada (`xp.exercise_help_costs`) é descontada.
  - Na tela, o `ParsonsBoard` (`@dnd-kit`) funciona com arrasto, toque e teclado, além dos botões ↑, ↓, ✕ e ←. O `HelpLadder` mostra a ajuda. A página mostra o selo do formato com a instrução de uma frase e, quando houver, o motivo da mudança.
  - **Decisão: a ajuda é descontada quando o exercício termina, não na hora.** O XP é um lançamento por exercício (`xp_transactions` é único por origem). Por isso o valor final é o XP do formato menos a ajuda usada, e pode ficar negativo; a tela avisa o custo antes de abrir.
  - **Decisão:** ao abrir o degrau "blocos", o quadro recomeça, porque as peças mudam (os falsos saem).
  - **Ainda não aparece no app:** o padrão do Dev 1 (lacunas) e o do Dev 2 (esqueleto) ainda não existem, então até as etapas 3 e 4 esses níveis caem nos blocos. O Dev 3 continua no editor livre. Exercícios antigos, sem blocos, também continuam no editor livre.

### Feature 13 — Técnicas de aprendizado com comprovação (concluída em 10/12/2026, falta a sua revisão)
- **Plano:** a escolha do próximo PR passa para um serviço só, em PHP puro (`NextPullRequestPlanner`), com a ordem: revisão vencida → intercalação (no máximo 2 seguidos do mesmo domínio) → peso do radar.
  - **Repetição espaçada:** novas colunas `review_step`/`due_at` em `topic_progress`, mais o histórico `topic_review_events`.
  - **Assunto escondido:** o domínio e o assunto só aparecem na página do PR depois do review.
  - **Autoexplicação:** `reviews.self_explanation`, avaliada numa nota separada que entra no domínio.
  - **Rastrear código:** toda rodada de aula começa com um exercício de rastrear.
  - **Confiança:** `reviews.confidence` e o gráfico de calibração no perfil.
  - **Checklist:** um checklist ao lado do PR, que vai sumindo.
  - Uma técnica por vez, numa branch nova, parando depois de cada uma.
- **Decisões tomadas com você (10/12/2026):**
  - **Ordem:** começa depois de terminar a feature 12. A 11 continua pausada.
  - **Intervalos:** uma escada só, 1, 3, 7, 14 e 30 dias, que começa no erro. Acertou, sobe um degrau; errou, volta ao 1. Substitui os intervalos de hoje, que só começam depois de dominar o assunto.
  - **Pergunta de conceito:** fica. A autoexplicação vem antes do veredito, e a pergunta de conceito continua depois do review.
  - **Checklist:** depende do nível (Dev 1 com os itens explicados, Dev 2 só os nomes, Dev 3 sem checklist) e do desempenho. Um item some depois de 3 reviews seguidos sem errar naquela área e volta se eu errar.

- **Etapa 3 — Lacunas:**
  - A migration `000033` adiciona `exercises.gap_lines`.
  - O gerador marca de 1 a 3 linhas-chave da solução. `App\Services\Teaching\GapLines` (PHP puro) confere que elas existem e não são linha em branco nem o `<?php`. O `ExerciseCodeChecker` roda a solução sem essas linhas, que precisa falhar: a lacuna tem que importar.
  - Na tela, o `GapEditor` mostra o código com as linhas em branco (a indentação aparece). As linhas escondidas nunca vão para a página.
  - O controller junta as minhas linhas à solução (`GapLines::fill`, que põe a indentação da lacuna se eu não escrever) e manda o programa para a checagem que já existe ("Rodar checagem" e "Enviar"), com 3 tentativas e correção pelo LLM, como sempre. As linhas escritas continuam na tela depois de uma tentativa errada.
  - Nos formatos com andaime, o código de partida aparece ao lado, só para consulta.

- **Etapa 4 — Esqueleto:**
  - A migration `000034` adiciona `exercises.skeleton_code`.
  - O gerador escreve o arquivo da solução só com as assinaturas e a estrutura, com os corpos trocados por `// Your code here.`.
  - O `ExerciseCodeChecker` confere no `code-runner` que o esqueleto é PHP válido (`lint`) e que ainda não resolve o exercício.
  - O editor abre com o esqueleto, também no "escrever teste", e a checagem e a correção são as de sempre.
  - Agora todos os níveis abrem no próprio formato padrão, quando o exercício tem o andaime dele.

- **Etapa 5 — Progressão, prova de domínio e gráfico:**
  - O `ExerciseFormatPlanner::decide` (PHP puro) recebe o histórico (`ExerciseFormatHistory`, com `ExerciseOutcome` de cada exercício terminado) e devolve formato, motivo e oferta (`ExerciseFormatDecision`). As regras:
    - continua no formato do último exercício do nível;
    - 3 acertos seguidos no mesmo formato (em até 2 tentativas e sem ajuda) sobem um formato, com o motivo "Desafio aumentou: você acertou 3 seguidas.";
    - 2 erros seguidos oferecem um formato mais fácil, sem impor;
    - se o último exercício do mesmo conceito (domínio e assunto) usou blocos ou ajuda, o próximo vem um formato acima, com o motivo dito na tela;
    - se o exercício não tiver o andaime do formato pedido, a tela diz em qual formato ele veio;
    - toda mudança de formato tem motivo, nunca é silenciosa (inclusive "Formato do seu nível: ..." ao trocar de nível).
  - O `ChooseExerciseFormat` monta o histórico no `ExerciseRepository::finishedWithFormat` (só exercícios terminados; um exercício ainda em andamento não conta).
  - A migration `000035` adiciona `exercises.easier_format_offered`. A tela mostra "Quer tentar com blocos primeiro?" com um botão (`POST /exercises/{id}/easier-format`, `TakeEasierExerciseFormat`), que só vale antes da primeira tentativa e só se a oferta existir.
  - **Prova de domínio:** o `MasteryEvaluator::countsAsRight` agora exige, nos exercícios de código, nenhuma ajuda e o formato padrão do nível ou um mais difícil. O `ExerciseResult` passou a levar o formato, o degrau de ajuda e o formato do nível.
  - **Gráfico:** o painel de evolução ganhou o quadro "Andaime dos exercícios" (`ScaffoldingCard`): o formato dos últimos 30 exercícios ao longo do tempo (quanto mais alto, menos ajuda; ponto verde acertou sem ajuda) e a taxa de acerto sem ajuda por formato (`ExerciseFormatStatisticsCalculator`). Respeita os filtros de trilha, nível, domínio e período.
  - **Decisão:** o formato é decidido na primeira vez que o exercício abre. Se eu abrir o exercício 2 antes de terminar o 1, o histórico ainda não tem o 1.
- **Critérios de aceite:** formato padrão por nível (etapas 2 a 4); ajuste automático e motivo sempre na tela (etapa 5); blocos por arrasto, teclado e celular (etapa 2); nenhum retorno enquanto move, só quantos blocos estão fora do lugar (etapa 2); ajuda a cada 2 erros e nunca sozinha, com XP crescente (etapa 2); escrever dá mais XP que blocos (multiplicadores); prova de domínio sem ajuda e no formato do nível (etapa 5); o erro explica o porquê pelo fluxo que já existe (gabarito e exercícios parecidos); blocos validados pela ordem dos verdadeiros e blocos falsos salvos no banco (etapa 1).
- **Como testar manualmente:** gere uma aula de um PR errado no Dev 1 e abra um exercício de código (lacunas). Erre dois seguidos (3 tentativas cada) e abra o próximo: aparece a oferta dos blocos. Acerte 3 seguidos e o próximo vem em esqueleto, com o motivo. O painel mostra o quadro "Andaime dos exercícios".
- **Não verificado no navegador:** o Chrome não estava conectado nesta sessão; a tela foi conferida só pelo typecheck, pelo build e pelos testes.

- **Técnica 1 — Repetição espaçada (10/12/2026):**
  - O `SpacedRepetitionScheduler` agora usa uma escada só, `1,3,7,14,30` dias (`PROGRESS_REVIEW_INTERVALS_DAYS`), que começa no erro: errou, o assunto volta depois de 1 dia (degrau 0) e perde o domínio; acertou um review vencido, sobe um degrau; acertou antes de vencer, nada muda; depois do último degrau, repete 30 dias.
  - Dominar a aula só marca o assunto como dominado e mantém a agenda que o erro começou (antes, a agenda só começava aí).
  - A prioridade na fila já existia: o `FindPreferredTopics` põe os assuntos vencidos na frente, sempre, e o `PullRequestPicker` só pega PR que eu ainda não revisei (um PR novo).
  - Histórico: a migration `000036` cria `topic_review_events` (um registro por review avaliado: `passed`, `was_due`, degrau e próxima revisão depois dele), gravado pelo `TopicProgressRepository::saveAfterReview`.
  - **Desvio do plano:** o plano falava em colunas novas `review_step`/`due_at`; elas já existiam como `review_step`/`next_review_at` e foram reaproveitadas.
  - **Fora desta técnica:** a confiança ("tenho certeza" entra mais cedo na repetição) fica para a técnica 5, e o `NextPullRequestPlanner`, para a técnica 2, quando a intercalação entra na fila.
  - **Como testar:** reprove um PR e confira, no `topic_progress`, a próxima revisão para amanhã e uma linha nova em `topic_review_events`.
- **Incidente durante a técnica 1:** o PR final da aula 10 não chegava porque o `queue-worker` rodava havia 20 horas com o código antigo (sem o binding do `PullRequestScopeDraw`, da feature 10), e o `GeneratePullRequestJob` falhava na hora. Reiniciar o `queue-worker` e o `scheduler` resolveu, e o PR #56 foi pedido de novo para a aula. Lição: depois de trocar de branch ou fazer merge, rodar `docker compose restart queue-worker scheduler`.
- **Textos em inglês no PR #50:** esse PR foi gerado antes da regra de português no prompt (09/12, 11:42). Não sobrou nenhum PR antigo sem review no banco, então os próximos já vêm em português.
- **Técnica 2 — Intercalação e assunto escondido (10/12/2026):**
  - O `DomainInterleaver` (PHP puro) decide os domínios permitidos para o próximo PR: se os 2 últimos reviews foram do mesmo domínio (`review.max_same_domain_in_a_row`), esse domínio sai da lista. O `FindPullRequestForTraining::criteria` põe essa lista nos `domains` do critério, então vale para o PR pronto e para o gerado. Se não houver PR pronto de outro domínio, um novo é gerado, em vez de repetir.
  - Ficam de fora: o "Treinar este tópico" (você escolheu o assunto) e um foco com um domínio só (não há com o que misturar). Aula e prova de nível não passam por essa fila.
  - Revisão vencida de um domínio bloqueado espera o próximo PR: a intercalação vale mais que a prioridade, porque a regra é "nunca mais de 2 seguidos".
  - PRs sem erro: já são 25% do que é gerado (`review.clean_pull_request_ratio`, feature 2). Não mudou.
  - Assunto escondido: a página do PR não manda mais `domain` e `topic` (nem nas props); a página do review mostra "Assunto do PR" logo depois do envio.
  - **Desvio do plano:** o plano falava num `NextPullRequestPlanner` único; bastou o `DomainInterleaver` dentro do critério que já existia. O peso do radar (técnica 6) entra no mesmo lugar.
  - **Em aberto:** a página da prova de nível mostra o domínio de cada PR antes do review (a prova é montada por domínio). Não mudei; esperando a sua decisão.
  - **Como testar:** revise 2 PRs do mesmo domínio e peça o próximo: ele vem de outro domínio. A página do PR não mostra o assunto; a do review mostra.
  - **Decisão (10/12/2026):** a página da prova de nível continua mostrando o domínio de cada PR.
- **Técnica 3 — Autoexplicação (10/12/2026):**
  - O painel "Finalizar review" pede, antes do veredito, "O que esse código faz e por que você aprova ou reprova?" (obrigatório, até 500 caracteres; o botão só libera com o texto). A migration `000037` adiciona `reviews.self_explanation`, `self_explanation_correct` e `self_explanation_feedback`.
  - O validador julga a explicação na mesma chamada que já existia (`evaluate_review.md`, item `self_explanation`), separada do veredito. Testado de verdade no Groq (`gpt-oss-120b`) com o PR #56: explicação errada deu `false`, certa deu `true`, com feedback em português.
  - **Domínio:** veredito certo com explicação errada não passa (`passed` = nota de aprovação **e** explicação certa). A nota continua a mesma; o que muda é que o review não conta como acerto do assunto, entra na repetição espaçada como erro e abre a aula. Reviews antigos, sem explicação, não mudam (o validador recebe a instrução de dar `true`).
  - No resultado, o quadro "Sua explicação × gabarito" põe o meu texto (com "Explicação certa/errada" e o porquê) ao lado do que o gabarito esperava (a ação certa, pelo `VerdictJudge::correctActions`, e os problemas). Se o veredito estava certo e o motivo não, um aviso diz que não conta como domínio.
  - **Como testar:** abra um PR, escreva uma explicação com o motivo errado e escolha a ação certa. O resultado mostra "Explicação errada", o aviso e a aula.
- **Técnica 4 — Rastrear código (10/12/2026):**
  - Toda rodada da aula começa com um exercício de rastrear: `teaching.round_types` virou `reading, complete_code, fix_code, write_test, fix_code`. **Decisão sua:** o rastrear entra no lugar do exercício de conceito; a rodada continua com 5 e o domínio continua pedindo 4 acertos.
  - **Decisão sua:** o código é sobre o assunto da aula. O `ReadingExerciseSpecification` ganhou `topic` (domínio / assunto), e o prompt `generate_reading_exercise.md` recebe "Topic: ..." só quando ele existe (o modo Leitura não muda). A resposta certa continua vindo de rodar o código no `code-runner`, nunca do LLM.
  - Rodadas ímpares perguntam "o que esta chamada retorna?" (`predict_output`); as pares, "qual o valor desta variável depois da linha X?" (`trace_variable`). O tamanho e as construções seguem o meu estágio da Leitura.
  - Sai a regra antiga "só quando li o código errado": o `LessonRoundPlanner::plan` não recebe mais o `misread_code` (o campo continua salvo no resumo do erro, para os relatórios). Saiu também o reaproveitamento de exercícios prontos da Leitura (`findReadyUnansweredForLesson`), porque eles não são do assunto. Um exercício reprovado nas checagens é gerado de novo, como os outros da aula.
  - Testado de verdade (gerador + `code-runner`, numa transação desfeita): com o assunto `security / sql_injection`, saíram dois exercícios prontos que montam SQL com `addslashes` e `str_replace`.
  - **Como testar:** reprove um PR e abra a aula. O primeiro exercício pede a saída (ou o valor de uma variável, a partir da 2ª rodada) de um código sobre o assunto do erro.
- **Técnica 5 — Confiança declarada (10/12/2026, na `feature/visual-identity`):**
  - O enum `Confidence` tem três valores: "Tenho certeza" (`sure`), "Acho" (`think`) e "Chutei" (`guessed`). A migration `000038` cria `reviews.confidence`; os reviews antigos ficam sem valor.
  - O painel "Finalizar review" pergunta "Quanta certeza você tem?" logo depois da ação, com três botões (`SegmentedControl`, que agora aceita "nada escolhido"). É obrigatório: o botão "Enviar review" só libera com a confiança, e o `SubmitReviewRequest` exige um dos três valores.
  - **Decisão sua:** um erro com "tenho certeza" fica vencido na hora (`SpacedRepetitionScheduler::afterReview`, degrau 0, próxima revisão = agora), ou seja, volta já no próximo PR. A intercalação continua valendo. Os outros erros seguem voltando depois de 1 dia.
  - No resultado, um erro com "tenho certeza" mostra, logo abaixo da nota, o aviso "Você tinha certeza e errou", que aponta para o feedback (o porquê) e diz que o assunto volta no próximo PR.
  - **Calibração no perfil:** o `CalibrationCalculator` (PHP puro) recebe os reviews avaliados com confiança (`ActivityRepository::confidenceOutcomes`) e devolve, para cada nível de confiança, quantos reviews houve e a taxa de acerto (vazia sem reviews). "Acertar" é o mesmo critério do domínio: o review passou (veredito e explicação certos). O quadro "Calibração" mostra isso num gráfico de barras; sem nenhum review com confiança, mostra uma frase explicando.
  - **Não verificado no navegador:** o painel aberto com os botões e o gráfico com dados (as capturas headless não abrem o painel, e o banco ainda não tem review com confiança). O estado vazio do quadro foi conferido por captura.
  - **Como testar:** abra um PR, escolha "Tenho certeza" e erre o veredito. O resultado mostra o aviso, e o `topic_progress` do assunto fica com a próxima revisão para agora. Depois de alguns reviews, o perfil mostra o gráfico de calibração.
- **Técnica 6 — Prática deliberada (10/12/2026, na `feature/visual-identity`):**
  - O `WeakAreaDraw` (PHP puro) sorteia uma área do radar entre as que ainda têm domínio permitido (depois da intercalação e do modo foco). **Decisões suas:** o peso é 100 − nota, e uma área sem nota conta como 50 (`progress.radar_unknown_area_score`). A área sorteada devolve só os seus domínios permitidos. Sem peso nenhum (todas com 100), nada muda.
  - Ordem na fila: revisão vencida → intercalação → peso do radar. Com uma revisão vencida (`FindPreferredTopics::hasDueReview`), não há sorteio. "Treinar este tópico" também fica de fora. Na trilha IA, o radar tem uma área só, então o sorteio não muda nada.
  - **Desvio do plano:** o plano restringia a busca à área sorteada. Isso faria gerar um PR novo (com espera e custo de LLM) sempre que a área não tivesse PR pronto, mesmo com outros PRs no estoque. Virou uma preferência: o `PullRequestPicker` dá a vez aos PRs prontos da área depois dos assuntos preferidos (revisão vencida e assuntos fracos). Sem PR pronto da área, usa outro PR pronto. Só quando não há nenhum, gera, e aí gera na área sorteada. O `RequestPullRequestForTraining` usa um sorteio só para a busca e para a geração.
  - **Fora desta técnica:** o motivo da escolha do PR não é guardado. A regra "guardar tudo" lista intervalos, confiança, explicação e resultado, e o motivo é um sorteio que não se reconstrói depois. Fica para quando um relatório precisar dele.
  - **Como testar:** com notas diferentes no radar, peça vários PRs seguidos: a área mais fraca aparece mais vezes, e nenhuma área passa de 2 seguidas.
- **Técnica 7 — Checklist que vai sumindo (10/12/2026, na `feature/visual-identity`):**
  - O `ReviewChecklist` (PHP puro) segue as suas decisões de 10/12: Dev 1 vê cada item com a explicação, Dev 2 só os nomes, Dev 3 nada. Um item some quando os 3 últimos reviews avaliados da sua área passaram (`review.checklist_streak_to_hide`) e volta com o próximo erro ali.
  - Itens em `config/review.php` (`review.checklist`), cada um ligado aos domínios da sua área. **Decisão minha, para você revisar:** Segurança → `security`; Tratamento de erro → `fundamentals`; Nomes → `design`; Testes → `testing` e `ci_cd`; Performance → `performance` e `database` (N+1, índices e queries lentas são do domínio de banco).
  - O `BuildReviewChecklist` lê o histórico (`ReviewRepository::domainOutcomes`) e entrega o checklist à página do PR. **Decisões minhas, pelo caminho mais seguro:** só a trilha principal tem checklist (os itens são dela), e um PR de prova de nível não mostra checklist (a prova mede o que você faz sem ajuda).
  - Na tela, o quadro "Checklist do review" fica logo abaixo do título do PR, em colunas, com caixas de marcar que só valem na página (um lembrete, não parte do review).
  - **Como testar:** abra um PR do Dev 1: o checklist aparece com as explicações. Acerte 3 reviews seguidos de segurança: o item "Segurança" some e volta depois de um erro nessa área.
- **Critérios da feature 13, um por um:**
  1. Repetição espaçada (1, 3, 7, 14, 30 dias; acertou sobe, errou volta; vencidas com prioridade): técnica 1.
  2. Intercalação (no máximo 2 seguidos do mesmo assunto; ~25% de PRs sem erro; assunto escondido até o review): técnica 2.
  3. Autoexplicação obrigatória antes do veredito, avaliada separada; veredito certo com explicação errada não conta como domínio; explicação ao lado do gabarito: técnica 3.
  4. Rastrear código ("qual a saída?" e "qual o valor na linha X?") antes de escrever: técnica 4.
  5. Confiança declarada; erro com "tenho certeza" em destaque e mais cedo na repetição; gráfico de calibração no perfil: técnica 5.
  6. O radar decide a fila sem deixar de intercalar: técnica 6.
  7. Checklist ao lado do PR que some com o nível e com o desempenho: técnica 7.
  - Regras: todo erro explica o porquê (feedback e aula que já existiam); intervalos, confiança, explicação e resultado ficam guardados (`topic_review_events` e colunas de `reviews`); a lógica de agendamento e de fila está em serviços PHP puros, separada das telas.

### Visual com identidade própria (pedido em 10/12/2026, branch `feature/visual-identity`)
- **Mockup aprovado:** `docs/mockup-visual.html` (tela do review nos dois temas). Só apresentação; nenhuma regra de negócio muda.
- **Tokens num lugar só (`resources/css/app.css`):** o tema padrão virou escuro quente (#1a1815) com um destaque só (âmbar #f0a63a); o RPG virou 16-bit (8 cores, cantos retos, caixas com borda dupla de 4px via `.box-frame`, sombra "pressionada" nos botões). Fontes: IBM Plex Sans na interface, JetBrains Mono no código, Press Start 2P só nos títulos e botões do RPG (com `font-size-adjust`, para não estourar nas telas que ainda não foram refeitas). Raios por token (`rounded-box`, `rounded-control`, zero no RPG). Saíram Inter, Space Grotesk, Cinzel, o `Logo` e o brilho roxo do fundo. Transições desligadas com `prefers-reduced-motion`.
- **Peças comuns** (`Button`, `Tabs`, `TextArea`, `Box`, `Alert`, `Tag`, `SegmentedControl`, a barra do topo): sem sombra de cartão, só tokens. Como são compartilhadas, as outras telas já pegam a paleta e esses componentes; a estrutura delas fica para quando cada uma for refeita.
- **Tela 1 — Review do PR:** cabeçalho com o título como elemento principal (dificuldade numa linha discreta acima, status com ponto), cronômetro em monoespaçada sem ícone, lista de arquivos plana, diff com fundo limpo e `+` no número da linha, rascunho de comentário com uma barra de destaque à esquerda (sem cartão), painel "Finalizar review" com rótulos, a dica da autoexplicação, a ação escolhida destacada, "Enviando o review…" e, no celular, preso no rodapé.
- **Não verificado no navegador:** o Chrome não estava conectado; conferido só pelo typecheck e pelo build.
- **Três temas e seletor (10/12/2026, a seu pedido, mockup refeito e aprovado):**
  - **Padrão** (valor `neutral` no banco, rótulo "Padrão"): claro e limpo, como papel em revisão. Tinta #1d1d1b, papel branco, botão principal preto e um destaque só, o marca-texto amarelo (`--color-mark`), na aba ativa, no link do topo, no rascunho de comentário e na linha selecionada. O código fica em fundo branco (`--color-code`). O editor Monaco usa o tema claro (`vs`) aqui e o escuro no RPG e no Matrix.
  - **RPG:** igual ao aprovado antes.
  - **Matrix** (`Theme::Matrix`, novo): preto, verde fósforo, tudo em JetBrains Mono, cantos retos, brilho leve nos títulos e cursor piscando no carregamento. Títulos aprovados: Sinal, Operador, Decodificador, Intruso, Root e Kernel; a trilha IA usa os nomes do Padrão, como o RPG.
  - **Seletor "Tema"** na barra do topo (`ThemePicker`), com os temas e a URL vindos do `PlayerPresenter` (`player.themes`, `player.themeUrl`). Saíram o botão "Modo RPG" do perfil e o quadro de tema das configurações (e as `urls.theme` deles). A mensagem virou "Tema X ligado.".
  - **Peças novas, todas com o estilo no `app.css`:** `.page-title` (um título por tela, com versão para cada tema), `.loading-mark` (no lugar dos 12 spinners: linha que corre, barra em degraus no RPG, cursor no Matrix; para com `prefers-reduced-motion`), `buttonClasses()` (os links com cara de botão usam o mesmo estilo do `Button`) e a variante `matrix:`.
  - **Telas:** o início perdeu o banner e os cartões iguais: uma ação principal grande, o outro caminho discreto embaixo e o progresso numa coluna lateral. Métricas viraram uma linha de números em monoespaçada, sem cartão. Notas grandes em monoespaçada. No RPG e no Matrix, tudo que era redondo fica quadrado.
  - **Fica para a sua revisão geral:** ver as telas no navegador nos três temas (não consegui abrir o Chrome nesta sessão).
- **Revisão com as 20 leis de UX (`~/.claude/ux.md`, 10/12/2026):** telas vistas por screenshot do Chrome headless nos três temas, no desktop e com 390px de largura. No celular, tudo cabe.
  - **Corrigido:** com aula pendente, o início mostrava "Novo exercício de leitura" como ação principal e a aula só num link do aviso, mas o PR fica bloqueado até a aula (Hick, Von Restorff, Pareto, Tesler). Agora a ação principal é "Termine a aula sobre X", e a leitura fica como caminho secundário. Na trilha IA, nada mudou.
  - **Bug corrigido (relatado por você):** às vezes o tema voltava para o anterior ao trocar de aba ou ao usar o botão "Voltar". Causa: o navegador e o Inertia mostram uma cópia guardada da página, com o tema da época. Agora o `AppLayout` pede de novo o `player` ao servidor (recarregamento parcial) ao voltar no histórico, ao restaurar a página do cache do navegador e quando a aba volta a ficar visível.
  - **Os outros quatro pontos, corrigidos a seu pedido:**
    - **Dashboard:** com aula pendente (trilha principal), o botão principal vira "Continuar a aula" no lugar de "Novo PR".
    - **Exercício:** o "Continuar a aula" fica logo abaixo do resultado, antes da solução de referência.
    - **Nomes:** `config/domain_labels.php` dá o nome em português de cada domínio das duas trilhas. Ele vai para todas as páginas como `domainLabels` (`HandleInertiaRequests`), e o `useDomainLabel` troca a chave pelo nome nas 12 telas que mostram domínio. Na Leitura do dashboard, o tipo usa o `ReadingExerciseType::label()` e a construção usa o novo `reading.construct_labels`. O `ScreenNamesTest` falha se um domínio ou uma construção nova ficar sem nome. **Os assuntos (`locks`, `N+1 queries`) continuam em inglês:** são o texto dos prompts e termos técnicos de uso comum.
    - **Métricas:** o `MetricTiles` esconde a métrica ainda não medida (sem valor), em vez de mostrar "—".

<!--
Modelo para preencher ao terminar cada feature:

### Feature N — Nome
- **Data:**
- **O que foi feito:**
- **Arquivos principais:**
- **Decisões (e por quê):**
- **Desvios da especificação:**
- **Pendências / dívidas técnicas:**
- **Como testar manualmente:**
-->
