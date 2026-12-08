# Feature 7 — Níveis, prova de nível e Dev 3

## Objetivo

Fazer os níveis funcionarem de verdade: **modo manual e recomendado**, dificuldade adaptativa dentro do nível, **promoção e rebaixamento**, **prova de nível**, **modo foco** por domínio e o **aprofundamento do Dev 3**.

## Antes de começar

- Pré-requisito: features 1 a 6 concluídas.
- Leia em `docs/spec.md`: seções **4**, **4.1**, **4.3**, o "Modo foco" no fim de **5.2**, **8.3** e **8.4**, em **9.2** as entidades `TrainingSettings`, `LevelChange`, `LevelExam`/`LevelExamAttempt`, `DeepDive` e `FollowUpQuestion`, e em **10** as telas 4, 7 e 11. Leia também a seção **4.0** (passagem do `reading` para o `dev_1`).

## Etapas

1. **Configurações de treino**
   - Model `TrainingSettings` (um registro só, uso pessoal): trilha ativa, modo (`manual`/`recommended`), nível atual por trilha, dificuldade atual (1 a 5), domínios do modo foco.
   - Critérios e limites em `config/training.php`.
   - Tela de configurações. Por enquanto só a trilha principal aparece; a escolha de trilha fica para a feature 9.
2. **Dificuldade adaptativa dentro do nível** (PHP, `app/Services/Levels`)
   - No modo recomendado: sobe depois de acertos seguidos e desce depois de erros seguidos (valores configuráveis). O picker passa a usar o nível e a dificuldade atuais.
3. **Promoção e rebaixamento**
   - Inclui a passagem do `reading` para o `dev_1`, com os critérios da seção 4.0 e a prova de nível do `reading`. Ela substitui o botão provisório "Ir para o Dev 1" da feature 4.
   - `LevelEvaluator` com os critérios da seção 8.4. Antes de rebaixar, primeiro reduz a dificuldade; período mínimo entre mudanças.
   - Model `LevelChange` com o motivo.
   - Promoção: tela com o resumo do que dominei. Rebaixamento: motivo, tópicos para reforçar e o resumo consolidado da feature 5.
   - No modo manual, nada muda sozinho.
4. **Prova de nível adaptativa** (seção 8.3)
   - `LevelExam` monta sempre o **mesmo número** de PRs `ready` (ex.: 10), **sem repetir PRs de provas anteriores**:
     - **núcleo fixo** (ex.: 6) cobrindo todos os domínios do nível, com dificuldade fixa;
     - **parte adaptativa** (ex.: 4) nos tópicos em que eu mais erro, a partir de `TopicProgress` e dos resumos de erro.
   - Usa o mesmo fluxo de review, marcado como prova. A comparação entre tentativas usa a nota do **núcleo**.
   - Aprovação: nota mínima no total **e** na parte adaptativa (`config/training.php`).
   - Também serve como linha de base no início e pode ser feita periodicamente.
5. **Liberação da prova e regra de não passar por níveis abaixo** (seções 4.3 e 8.3)
   - Escolher o nível inicial nas configurações, também no modo recomendado.
   - Liberação normal depois do mínimo de reviews no nível; liberação mais cedo com notas altas nos primeiros reviews (valores em `config/training.php`).
   - **Prova antecipada:** botão disponível a qualquer momento. Passou → sobe na hora, com `LevelChange` de motivo `promotion`.
   - **Reprovou** (antecipada ou normal) → a prova trava e o sistema cria o **reforço obrigatório**: uma aula do Modo Ensino (feature 5) para cada tópico que me reprovou. Quando todas forem dominadas, a prova libera de novo.
   - Os critérios de promoção só consideram o nível atual.
6. **Modo foco**
   - Escolher um ou mais domínios nas configurações; o picker só usa esses domínios, no nível atual.
7. **Dashboard**
   - Barras de progresso para cada critério de promoção e histórico de mudanças de nível.
8. **Dev 3: aprofundamento**
   - Depois da pergunta de porquê, PRs `dev_3` abrem a tela de **aprofundamento** (texto) e depois até **3 perguntas de follow-up**, uma de cada vez.
   - Models `DeepDive` e `FollowUpQuestion`.
   - LLM (tarefa de aprofundamento, API) compara com `expected_deep_dive_concepts` e avalia as respostas. O `depth_score` passa a entrar na nota final (peso em `config/scoring.php`).

## Fora do escopo

- Nivelamento pelo currículo, perfil e títulos (feature 8).
- Níveis da trilha Dev IA (feature 9).

## Critérios de aceite

- [x] A dificuldade sobe e desce dentro do nível no modo recomendado e não muda no manual (testado).
- [x] Cada critério de promoção e de rebaixamento tem teste, incluindo a redução de dificuldade antes do rebaixamento e o período mínimo.
- [x] A prova tem sempre o mesmo tamanho, não repete PRs de tentativas anteriores, o núcleo cobre os domínios do nível e a parte adaptativa usa os tópicos mais fracos (testado).
- [x] A evolução entre provas compara só a nota do núcleo (testado).
- [x] A prova libera pelo mínimo de reviews, libera mais cedo com notas altas e pode ser pedida antes (um teste por caso).
- [x] Reprovar trava a prova até as aulas de reforço serem dominadas (testado).
- [x] Dá para começar direto em qualquer nível, também no modo recomendado (testado).
- [x] Passar na prova antecipada sobe na hora, sem exigir a quantidade de reviews do nível atual (testado).
- [x] Os critérios de promoção ignoram os reviews de níveis abaixo (testado).
- [x] O modo foco restringe os domínios (testado).
- [x] PR `dev_3` passa pelo aprofundamento e pelo follow-up; PRs de outros níveis, não (testado).
- [x] O `depth_score` entra na nota só no `dev_3` (testado).

## Como testar manualmente

1. Ativar o modo recomendado e fazer reviews bons seguidos para ver a dificuldade subir.
2. Baixar os limites em `config/training.php` para forçar uma promoção e um rebaixamento.
3. Fazer uma prova de nível.
4. Começar no `dev_1`, pedir a prova antecipada logo de cara, reprovar de propósito e conferir que ela trava até o reforço.
5. Mudar para `dev_3` no modo manual e fazer um review com aprofundamento.
