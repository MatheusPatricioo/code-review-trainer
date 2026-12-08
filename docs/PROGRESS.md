# Progresso do projeto

> Este arquivo é a memória do projeto entre uma sessão e outra. Leia no início de cada sessão e atualize ao fim de cada etapa e de cada feature.

## Status das features

| # | Feature | Status |
|---|---|---|
| 0 | MVP: Leitura e Review mínimos | ✅ concluída |
| 1 | Fundação: projeto, Docker e camada de LLM | ⏸️ pausada no passo 2 |
| 2 | Geração e validação de PRs | ⬜ não iniciada |
| 3 | Review e avaliação | ⬜ não iniciada |
| 4 | Modo Leitura | ⬜ não iniciada |
| 5 | Modo Ensino | ⬜ não iniciada |
| 6 | Métricas, dashboard e relatórios | ⬜ não iniciada |
| 7 | Níveis, prova de nível e Dev 3 | ⬜ não iniciada |
| 8 | Nivelamento, perfil e tema | ⬜ não iniciada |
| 9 | Trilha Dev IA | ⬜ não iniciada |
| 10 | Projeto de treino e bugs reais | ⬜ não iniciada |
| 11 | Modo Git | ⬜ não iniciada |

Legenda: ⬜ não iniciada · 🟨 em andamento · ✅ concluída

## Etapa atual

Feature 1 retomada só pelo back-end (08/12/2026). Plano: 1) banco de testes separado; 2) contrato completo (todas as tarefas, `usedFallback`, config por provedor); 3) `OllamaLlmClient` e remoto por provedor; 4) `LlmRouter` com fallback; 5) limites dos planos gratuitos; 6) `llm:ping`; 7) fechamento. Etapa atual: **7 — fechamento da feature 1** (etapa 6 ✅ `php artisan llm:ping {provider}` testado com Gemini, Groq e Ollama reais; etapa 5 ✅ limites por minuto e por dia no Redis via `ProviderRateLimiter`, `LlmRateLimitedException`, middleware `RetryWhenLlmRateLimited` devolve o job à fila, fora de fila o limite cai no local; etapa 4 ✅ `LlmRouter` é o `LlmClient` da aplicação: provedor por tarefa, fallback para o local com `usedFallback`, validação e auditoria sem fallback, currículo sempre local, e `generated_by` grava o modelo que respondeu de fato; etapa 3 ✅ `OllamaLlmClient`, remoto falha sem chave antes de chamar, falhas de conexão viram `LlmRequestFailedException`, testes bloqueiam HTTP real; etapa 1 ✅ testes no PostgreSQL `code_review_trainer_testing`; etapa 2 ✅ `LlmTask` com as 16 tarefas da 9.1, `usedFallback`, config por provedor e por tarefa).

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
  - Banco de testes separado (PostgreSQL) fica para o passo 3 da feature 1. Hoje os testes de unidade não usam banco.
  - Os use cases e o `DockerCodeRunner` não têm testes automatizados (o escopo do MVP pediu testes só na lógica). Foram verificados à mão, com o fake e o container de verdade.
  - Passo 2 da feature 1 (Inertia) está na branch `feature/1-inertia-frontend`. Ela vai precisar de rebase, porque a `main` mudou `routes/web.php`, `compose.yaml` e `bootstrap/app.php`.
- **Como testar manualmente:**
  1. Pôr `GEMINI_API_KEY` e `GROQ_API_KEY` no `.env` (gratuitas em aistudio.google.com e console.groq.com).
  2. `docker compose up -d --build`, `docker compose restart web` e `docker compose exec app php artisan migrate`.
  3. Abrir http://localhost:8080, ir em **Leitura**, gerar um exercício, responder e ver a saída real.
  4. Ir em **Review** e gerar um PR. Leva de 30 s a alguns minutos, porque pode descartar e gerar de novo. Comentar linhas clicando no número, escolher Aprovar ou Pedir mudanças e ver a nota e o gabarito.
  5. Se a geração falhar, a mensagem na tela diz o motivo; os PRs descartados ficam em `storage/logs/laravel.log`.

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
