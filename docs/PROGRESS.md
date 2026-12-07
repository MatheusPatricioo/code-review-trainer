# Progresso do projeto

> Este arquivo é a memória do projeto entre uma sessão e outra. Leia no início de cada sessão e atualize ao fim de cada etapa e de cada feature.

## Status das features

| # | Feature | Status |
|---|---|---|
| 0 | MVP: Leitura e Review mínimos | 🟨 em andamento |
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

Feature 0 (MVP), etapa 2 (contrato do LLM e carregador de prompts) concluída. Próximo: etapa 3, JSON validado.

Etapas da feature 0: 1. Preparação ✅ · 2. Contrato do LLM ✅ · 3. JSON validado · 4. Prism e cliente remoto · 5. Code runner · 6. Leitura · 7. Geração do PR · 8. Review · 9. Fechamento.

Feature 1 pausada: passo 1 ✅; passo 2 (Inertia + React + TypeScript) pronto e testado, guardado na branch `feature/1-inertia-frontend` (não está na `main`).

## Decisões gerais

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
