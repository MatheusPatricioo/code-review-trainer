# Feature 9 — Trilha Dev IA

## Objetivo

Adicionar a **trilha Dev IA**, separada da principal, com perguntas conceituais, cenários e PRs com código que integra IA, reaproveitando todo o fluxo que já existe.

## Antes de começar

- Pré-requisito: features 1 a 8 concluídas.
- Leia em `docs/spec.md`: seção **4.2** inteira e, em **9.2**, a entidade `ConceptChallenge`. Releia o `docs/PROGRESS.md` com atenção: esta feature reaproveita quase tudo.

## Etapas

1. **Configuração da trilha**
   - Níveis da trilha IA no enum `Level`: `ai_fundamentals`, `ai_applied`, `ai_architecture`.
   - `config/tracks/ai.php` com os domínios e tópicos da seção 4.2.
2. **Desafios conceituais**
   - Model `ConceptChallenge`: trilha, nível, domínio, tópico, tipo (`concept`/`scenario`), enunciado e gabarito oculto.
   - Prompt e use case de geração, com a mesma validação de gabarito da feature 2.
   - Tela de resposta em texto, pergunta de porquê e avaliação com as mesmas regras de rigor.
3. **PRs de integração de IA**
   - Variação do prompt de geração de PR para a trilha IA (código Laravel/Prism com os problemas da seção 4.2).
4. **Mistura de formatos**
   - O picker da trilha IA alterna entre conceito, cenário e PR, conforme a etapa (mais conceito em `ai_fundamentals`, mais PR em `ai_applied` e `ai_architecture`; proporções configuráveis).
   - `ai_architecture` usa aprofundamento e follow-up, como o Dev 3.
5. **Integração com o resto**
   - Escolha de trilha nas configurações e no dashboard.
   - Progresso, métricas, níveis, prova de nível, Modo Ensino e nivelamento funcionando separados por trilha.
   - A área "IA" do radar passa a ser alimentada.
   - Títulos da trilha IA (seção 8.7).

## Fora do escopo

- Novos domínios da trilha principal.
- Modo Git (feature 11).

## Critérios de aceite

- [ ] Trocar de trilha muda os PRs, os desafios, o progresso e o nível exibidos (testado).
- [ ] Desafios conceituais têm gabarito oculto e validado (testado).
- [ ] As proporções de formato por etapa são respeitadas (testado).
- [ ] A trilha IA tem prova de nível, Modo Ensino e nivelamento próprios (feature tests).
- [ ] O progresso de uma trilha não afeta a outra (testado).
- [ ] Os tópicos vêm de `config/tracks/ai.php`; mudar o arquivo muda os tópicos sem mexer no código.

## Como testar manualmente

1. Trocar para a trilha Dev IA.
2. Responder um conceito, um cenário e revisar um PR de integração de IA.
3. Voltar para a trilha principal e conferir que o progresso continua separado.
