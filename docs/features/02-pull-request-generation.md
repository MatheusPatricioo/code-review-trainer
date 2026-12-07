# Feature 2 — Geração e validação de PRs

## Objetivo

Gerar **pull requests simulados realistas**, com um **gabarito oculto** que é **validado** por uma segunda revisão da IA, salvar no banco e reaproveitar. Esta feature é a base de conteúdo do treino.

## Antes de começar

- Pré-requisito: feature 1 concluída (camada de LLM pronta).
- Leia em `docs/spec.md`: seções **3** (item 1), **3.1** (consequências), **4** (só a tabela de níveis), **5** inteira, **9.1** e, em **9.2**, a entidade `PullRequest`.

## Etapas

1. **Enums e configuração**
   - Enums: `Track` (`main`, `ai`), `Level` (`dev_1`, `dev_2`, `dev_3`; os níveis da trilha IA entram só na feature 9), `Severity` (`blocker`, `major`, `minor`, `nit`), `PullRequestStatus` (`validating`, `ready`, `rejected`).
   - `config/domains.php` com os domínios e tópicos da seção 5.2 (trilha principal).
2. **Model `PullRequest`**
   - Campos: título, descrição, arquivos (JSON), diff, linguagem (padrão `php`), trilha (padrão `main`), nível, domínio, tópico, `difficulty` (1 a 5, dificuldade dentro do nível), `has_issues`, `answer_key` (JSON), status, motivo de rejeição, `validated_at`.
   - `answer_key` em `$hidden`: **nunca** aparece em `toArray()`/`toJson()`. Teste isso.
3. **Formato da resposta do gerador** (o LLM devolve este JSON; validar com regras do Laravel):
   ```json
   {
     "title": "Add retry to order charging job",
     "description": "…",
     "files": [
       { "path": "app/Jobs/ChargeOrder.php", "status": "modified", "before": "…", "after": "…" }
     ],
     "answer_key": {
       "issues": [
         { "id": "issue-1", "file": "app/Jobs/ChargeOrder.php", "line_start": 24, "line_end": 31,
           "title": "…", "explanation": "…", "severity": "blocker", "fix": "…" }
       ],
       "acceptable_alternative_findings": [
         { "file": "…", "line_start": 10, "line_end": 12, "explanation": "…" }
       ],
       "distractors": [
         { "file": "…", "line_start": 40, "line_end": 44, "why_it_is_correct": "…" }
       ],
       "concept_question": { "question": "…", "expected_answer": "…" },
       "consequences": { "approve_and_merge": "…", "request_changes": "…", "comment": "…" },
       "expected_deep_dive_concepts": []
     }
   }
   ```
   - As linhas do gabarito se referem às linhas do arquivo **depois** da mudança (`after`).
   - O **diff é gerado em PHP** a partir de `before` e `after` (ex.: `sebastian/diff`), não pelo LLM.
   - `expected_deep_dive_concepts` só é preenchido em PRs `dev_3`.
4. **Prompt de geração** (`resources/prompts/generate_pull_request.md`)
   - Regras da seção 5.3, descrição do nível, domínio, tópico, dificuldade e linguagem como variáveis.
   - **Quem decide se o PR tem erro é o código**, não o LLM: sorteio com ~25–30% de PRs sem erro (configurável), passado ao prompt.
5. **Use case `GeneratePullRequest`**
   - Recebe trilha, nível, domínio, tópico e dificuldade; chama o LLM (tarefa de gerar PR); valida o JSON; salva com status `validating`; dispara o job de validação.
6. **Validação do gabarito** (`ValidateAnswerKey`, em job)
   - Segunda chamada, feita pelo **validador independente** (outro provedor; quem escreve não revisa — seção 5.4), que revisa o PR **sem ver o gabarito** e devolve os problemas que encontrou, com arquivo e linhas.
   - Guarde no PR qual provedor e modelo gerou e qual validou.
   - A **comparação é feita em PHP**, por arquivo e sobreposição de linhas:
     - PR com erro: cada problema do gabarito precisa ter sido encontrado pelo validador.
     - Problema relevante (`blocker` ou `major`) encontrado pelo validador que não está no gabarito nem nos achados alternativos → PR `rejected`, com o motivo.
     - PR sem erro: o validador não pode ter encontrado problema relevante.
   - Aprovado → `ready` e `validated_at` preenchido.
7. **Escolha e reaproveitamento** (`PullRequestPicker`)
   - Antes de gerar, procura um PR `ready` com os critérios pedidos que eu **ainda não revisei**. Como ainda não existem reviews, deixe isso numa interface simples que a feature 3 completa (ex.: um método que recebe os IDs já revisados).
   - Variedade: evita o mesmo tópico dos últimos 3 PRs.
   - A escolha de tópico fica numa interface `TopicSelector`, com uma implementação simples (aleatória com variedade). As features 6 e 7 trocam essa implementação.
8. **Comandos**
   - `php artisan pull-requests:generate --track= --level= --domain= --topic= --difficulty= --count=` (geração em lote).
   - `php artisan pull-requests:show {id} --with-answer-key` (para eu conferir um PR e o gabarito no terminal).

## Fora do escopo

- Tela de review, avaliação, métricas e níveis.
- Domínios e níveis da trilha Dev IA (feature 9).
- Projeto de treino persistente e bugs reais (feature 10).
- Campos do modo Git (feature 11).

## Critérios de aceite

- [ ] O PR é salvo com trilha, nível, domínio, tópico, dificuldade e linguagem (testado).
- [ ] `answer_key` não aparece na serialização do model (testado).
- [ ] O diff é gerado em PHP a partir de `before`/`after` (testado).
- [ ] O percentual de PRs sem erro é decidido pelo código e é configurável (testado).
- [ ] A validação usa um provedor e modelo diferentes do gerador (testado).
- [ ] A validação aprova, rejeita por problema não encontrado, rejeita por problema esquecido no gabarito e rejeita PR "sem erro" que tem erro (um teste para cada caso).
- [ ] O picker reaproveita um PR pronto e evita repetir tópico (testado).
- [ ] Os dois comandos funcionam.

## Como testar manualmente

1. `php artisan pull-requests:generate --level=dev_1 --domain=database --count=3`
2. Rodar o worker da fila e esperar a validação.
3. `php artisan pull-requests:show {id} --with-answer-key` e conferir se o PR é realista, se o erro não é óbvio e se o gabarito faz sentido.
