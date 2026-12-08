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
| 6 | Métricas, dashboard e relatórios | 🟨 em andamento |
| 7 | Níveis, prova de nível e Dev 3 | ⬜ não iniciada |
| 8 | Nivelamento, perfil e tema | ⬜ não iniciada |
| 9 | Trilha Dev IA | ⬜ não iniciada |
| 10 | Projeto de treino e bugs reais | ⬜ não iniciada |
| 11 | Modo Git | ⬜ não iniciada |

Legenda: ⬜ não iniciada · 🟨 em andamento · ✅ concluída

## Etapa atual

Feature 6 em andamento. Etapas 1 a 6 concluídas (progresso por tópico, cálculos, repetição espaçada, seletor com prioridade, dashboard em `/dashboard`, relatórios em `/reports` com scheduler); próxima: etapa 7 (auditoria da avaliação).

## Próximos passos (passagem de bastão, 08/12/2026)

> O chat das features 4 e 5 foi encerrado. Esta seção resume o que a próxima sessão precisa saber antes da feature 6.

### Estado atual
- Features 0 a 5 concluídas, tudo commitado e enviado (`main` = `origin/main`).
- Testes: 799 na aplicação e 28 no `code-runner`. Pint limpo.
- Nada pela metade: a próxima sessão começa do zero na feature 6.

### Como começar a próxima sessão
1. Abrir o Docker Desktop (no Windows ele não sobe sozinho) e rodar `docker compose up -d`. Se o container `app` foi recriado, rodar `docker compose restart web`.
2. Ler este arquivo, depois `docs/features/06-metrics-and-reports.md`, e só as seções da spec que ela manda (6.1, 8.1, 8.2, 8.5, 8.9, as entidades de 9.2 e as telas 1 e 8 da seção 10).
3. Apresentar o plano e esperar a confirmação, como manda o `CLAUDE.md`.

### Perguntas para fazer antes da feature 6 (decisões do usuário)
- **Dashboard:** a feature pede React + Recharts, mas a decisão de 07/12/2026 é focar no back-end e usar Blade. Opções: Blade com gráfico simples (ex.: Chart.js por CDN ou SVG gerado em PHP), ou trazer de volta o front da branch `feature/1-inertia-frontend`.
- **PDF dos relatórios:** não há biblioteca de PDF no `composer.json`. Escolher uma (ex.: `barryvdh/laravel-dompdf`) e ler o código no `vendor/` antes de usar.
- **Scheduler:** os relatórios e a auditoria periódica precisam do `schedule:run`, e hoje nenhum container roda o scheduler. Decidir se entra um serviço `scheduler` no `compose.yaml`.
- **Provedor do texto do relatório:** a spec manda `write_report_text` para o modelo local. Como o `qwen2.5:7b` errou conteúdo nas features 4 e 5, vale testar de verdade antes e, se escrever mal, perguntar se troca para o Groq (como já foi feito com `explain_concept` e `correct_exercise`).

### O que já existe e a feature 6 deve reaproveitar
- **Evento:** `ReviewEvaluated` (`app/Events`), com três listeners da feature 5 (`MarkFailedReviewForLesson`, `ConcludeLessonFinalReview`, `ConsolidateRepeatedFailures`). O progresso por tópico pode ser só mais um listener.
- **Aula dominada:** acontece em `LessonRepository::markMastered`, chamado pelo `ConcludeLessonFinalReview`. É o ponto para atualizar o `TopicProgress` (etapa 1 da feature 6). Pode valer criar um evento `LessonMastered`.
- **`TopicSelector`:** a implementação atual é `app/Services/PullRequests/RandomTopicSelector.php`, ligada no `AppServiceProvider`. A etapa 4 troca essa ligação.
- **Dados de review:** `Review` já guarda as métricas (`detection_rate`, `false_positive_count`, `severity_accuracy`, `verdict_correct`, `speed_ratio`, `final_score`, `passed`, `evaluated_at`).
- **Dados de Leitura:** os de tipo e construção estão em `reading_exercises` + `reading_attempts`. O tempo está em `duration_seconds`; aquecimentos (`is_warm_up`) não contam.
- **Auditoria:** a tarefa `LlmTask::AuditEvaluation` já existe (OpenRouter, com `checkedTasks` = gerador de PR e juiz de explicações, sem fallback). Para chamar o validador, seguir o padrão de `CheckTeachingExercise` / `CheckReadingExerciseDescription`: resolver o modelo antes com `LlmModelResolver::resolve`, que recusa se for o mesmo que gerou.
- **Resumos de erro:** `mistake_summaries` (com `overcome`) e a página "Meus erros" (`/mistakes`), para o link do dashboard.

### Lições das features 4 e 5 (para não repetir)
- **Escapes no Python:** editar PHP com regex ou barra invertida dentro de heredoc de Python estragou arquivos (`\b` virou backspace, `\x00` virou byte nulo; aconteceu até neste arquivo). Para essas edições, usar a ferramenta Edit, ou Python com string crua (`r'...'`). No fim de cada etapa, procurar caracteres de controle: `grep -rlP '[\x00-\x08\x0B\x0C\x0E-\x1F]' app tests config resources routes database docs`.
- **Constantes de teste com `$`:** usar nowdoc (`<<<'PHP'`), nunca string com aspas duplas.
- **TrimStrings:** o Laravel tira os espaços das pontas dos campos enviados. Testes de código postado devem esperar o texto sem a quebra de linha final.
- **jsonb do PostgreSQL:** reordena as chaves. Em testes de JSON salvo, usar `assertEquals`, não `assertSame`.
- **`qwen2.5:7b`:** cai em chinês com a chave `what_to_know`, copia exemplos do prompt e erra conteúdo técnico. Sempre testar um prompt novo de verdade (tinker com `DB::beginTransaction()` e `rollBack()`) antes de fechar a etapa.
- **Depois de mudar código de job:** `docker compose restart queue-worker`.
- **No banco de dev** há só um review avaliado (id 1, aprovado), útil para testar prompts. Não deixar aula nem review reprovado criado por teste manual, senão a aula obrigatória trava o "Próximo PR".

### Dívidas técnicas abertas (detalhes nas seções das features 4 e 5)
- Não há tela nem limpeza para PRs, exercícios de leitura e exercícios de aula `rejected`.
- O consolidado que falha só vai para o log.
- O fluxo completo do Modo Ensino com provedores reais (reprovar → aula → PR final) ainda não foi feito de ponta a ponta. Vale fazer no teste manual.
- O `.env` local ainda tem `CODE_RUNNER_IMAGE` e `CODE_RUNNER_MEMORY_LIMIT`, que não são mais usados.

## Decisões gerais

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
