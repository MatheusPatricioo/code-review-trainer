# Feature 9a — Front em React

## Objetivo

Trocar as telas em Blade por **Inertia + React + TypeScript**, como a spec previa, e fazer o front da feature 9 já em React. O Blade fica só onde faz sentido (o modelo do PDF do relatório e o `app.blade.php` que monta o Inertia).

## Antes de começar

- Pré-requisito: back-end da feature 9 concluído.
- A base do Inertia está no commit `8913a87` da branch `feature/1-inertia-frontend`.
- Não suponha a API do Inertia, do React ou de qualquer pacote: confira em `vendor/` e `node_modules/`.

## Regras da migração

- **Um contexto por etapa**, com commit próprio. O comportamento fica igual ao de hoje (portar primeiro, melhorar depois).
- Controllers continuam finos: trocam `view()` por `Inertia::render()` e passam props já prontas (arrays simples, sem model inteiro).
- Testes de HTML (`assertSee`) viram `assertInertia` (componente e props). **O gabarito nunca aparece nas props** antes do review: um teste por tela que poderia vazá-lo.
- TypeScript estrito, sem `any`. Tipos das props em `resources/js/types`.
- Componentes pequenos em `resources/js/Components`; páginas em `resources/js/Pages/<Contexto>`. Nada de regra de negócio no front.
- Formulários com o `useForm` do Inertia. Páginas de espera com polling pelo Inertia, no lugar do `meta refresh`.
- Ao fim de cada etapa: testes, Pint, `npm run typecheck` e `npm run build`; apagar as views Blade substituídas.

## Etapas

### Fase A — base
1. **Inertia + React + TS na `main`:** trazer o commit da branch, resolver os conflitos, serviço `node` (Vite) no `compose.yaml`. Build e typecheck passando.
2. **Layout e componentes compartilhados:** layout com navegação, bloco de código, barra de XP, timer ativo, mensagens flash; props compartilhadas no `HandleInertiaRequests`.

### Fase B — telas existentes
3. **PRs no estilo GitHub** (lista, espera, review) e resultado do review: diff com `react-diff-view` (unified/split, cores, destaque de sintaxe com `refractor` 3), comentário na linha pelo "+" e Shift + clique para estender o trecho. Trazida para a frente a pedido (a tela antiga era um bloco branco sem graça).
3a. **Identidade visual e Modo RPG** (pedida em 09/12/2026: "funcional, mas grosseiro"). Segue o protótipo aprovado (https://claude.ai/artifact/R2CVdkjGHM6Pb4yam1aLD6): logo próprio, Space Grotesk nos títulos, Inter no texto, JetBrains Mono no código (por npm, sem CDN); tema neutro com cabeçalho escuro e verde-água; Modo RPG escuro com dourado e roxo, Cinzel no título. O RPG fica dentro da spec 8.7 e 8.8 (títulos, cores, bordas, emblema, barra de XP, animação de subida, ganho de XP), sem mecânica nova. Sub-etapas:
   1. Dados do jogador compartilhados (`player`: nome, avatar, tema, título, próximo título, subida, XP, cores) e navegação em grupos.
   2. Base visual (variáveis por tema, fontes, componentes `ui/`) e layout (navegação com página ativa, chip do jogador, aviso de novo título).
   3. Tela do PR (cabeçalho, abas, lista de arquivos, nome do arquivo fixo, comentário com etiquetas de gravidade, painel "Finalizar review").
   4. Tela do resultado (nota, XP animado) e fechamento.
4. Início e dashboard (Chart.js continua por enquanto)
5. Configurações e mudança de nível
6. Modo Leitura (lista, exercício, prova, espera)
7. Modo Ensino (aula, exercício, espera do PR final) e erros
8. Provas de nível
9. Perfil, edição do perfil e tema
10. Nivelamento
11. Relatórios (tela) e auditorias
12. **Bibliotecas da spec:** Recharts no lugar do Chart.js e Monaco no lugar da textarea (o `react-diff-view` já entrou na etapa 3).

### Fase C — front da feature 9
13. Troca de trilha (configurações e dashboard), botão "Próximo" com `RequestNextTrainingItem` e telas do desafio (responder, "por quê", espera, resultado).
14. Fechamento da 9a e da 9.

## Fora do escopo

- Funcionalidade nova além do front da feature 9.
- Aula para desafio reprovado e desafios nas métricas (pendências da feature 9).
- O modelo do PDF do relatório (continua em Blade).

## Critérios de aceite

- [x] Nenhuma tela usa Blade, exceto o PDF do relatório e o `app.blade.php` (testado com `assertInertia`).
- [x] O gabarito não aparece nas props antes do review, em nenhuma tela (testado).
- [x] `npm run typecheck` e `npm run build` passam; todos os testes PHP passam.
- [x] As telas da trilha IA funcionam: trocar de trilha, "Próximo", responder conceito e cenário, ver o resultado.

## Como testar manualmente

1. `docker compose up -d --build` e `docker compose restart web`; abrir http://localhost:8080.
2. Passar por cada tela migrada e conferir que funciona como antes.
3. Trocar para a trilha Dev IA, responder um conceito, um cenário e revisar um PR de IA; voltar para a principal.
