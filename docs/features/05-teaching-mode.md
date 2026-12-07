# Feature 5 — Modo Ensino

## Objetivo

Quando eu reprovo num review, o sistema me mostra um **resumo do erro**, explica o conceito e me passa **exercícios, um de cada vez**, a maioria **escrevendo código** num editor. A dificuldade sobe até a original, e no fim vem um PR novo do mesmo tópico. Só depois de dominar o tópico eu volto ao fluxo normal.

## Antes de começar

- Pré-requisito: features 3 e 4 concluídas (existe `Review` com `passed`, o evento `ReviewEvaluated`, o `code-runner` e o editor Monaco).
- Quando o erro do review vier de **não ter entendido o que o código faz** (e não de não conhecer o conceito), alguns exercícios podem ser de leitura, reaproveitando os tipos do Modo Leitura (feature 4).
- Leia em `docs/spec.md`: seção **7** inteira, em **2** os itens de editor e de execução de código, em **9.1** as linhas de exercícios, em **9.2** as entidades `Lesson`, `MistakeSummary` e `Exercise`, e em **10** a tela 6.

## Etapas

1. **Models**
   - `Lesson`: trilha, nível, domínio, tópico, review de origem, explicação, status (`in_progress`, `mastered`), PR final.
   - `MistakeSummary`: review(s) de origem, domínio, tópico, o que errei, por que importa, o que preciso saber, como reconhecer, superado (sim/não), consolidado (sim/não).
   - `Exercise`: lesson_id, ordem, tipo (`fix_code`, `complete_code`, `write_test`, `concept`), dificuldade, enunciado, código inicial, testes ocultos, gabarito, resposta, resultado da checagem, correto, tentativas, feedback.
2. **Início da aula**
   - Um listener de `ReviewEvaluated` marca o review reprovado como pendente de aula. A tela de resultado ganha o botão "Ir para o Modo Ensino".
   - `StartLesson` cria a `Lesson`.
3. **Resumo do erro**
   - LLM (tarefa de resumo, local) recebe o PR, o gabarito e o meu review, e devolve o resumo no formato da seção 7, item 2. Salvar em `MistakeSummary` e mostrar antes de tudo.
4. **Explicação do conceito**
   - Tela estilo chat com a explicação na profundidade do meu nível.
5. **Geração dos exercícios** (tarefa de gerar exercícios, API)
   - 5 exercícios do mesmo tópico, **pelo menos 3 de código**, em **dificuldade crescente**, começando abaixo da dificuldade do PR em que eu errei e terminando nela.
   - Exercícios de código vêm com **testes ocultos** (PHPUnit) e gabarito. Validar o JSON.
   - **Quem escreve não revisa:** antes de mostrar um exercício de código, conferir no `code-runner` que os testes ocultos **falham** com o código inicial e **passam** com a solução do gabarito. O enunciado e o gabarito também passam pelo validador independente. Exercício que não passa nas duas checagens é descartado e gerado de novo.
6. **Execução de código**
   - Reaproveitar o `code-runner` e o `CodeRunner` criados na feature 4. Se faltar algo (ex.: rodar PHPUnit com testes ocultos), estender o que existe em vez de criar outro.
7. **Tela do exercício**
   - Editor **Monaco** (leia o pacote React escolhido antes de usar) com o código inicial; botões "Rodar checagem" e "Enviar".
   - Exercício de conceito usa caixa de texto.
8. **Correção** (`AnswerExercise`)
   - Código: primeiro a checagem automática (sintaxe e testes ocultos); depois o LLM (tarefa de corrigir, local) avalia se resolve, se não cria outro problema e se está limpo.
   - Errou: mostra o que faltou e permite tentar de novo.
9. **Domínio do tópico e PR final**
   - Regra em PHP (`MasteryEvaluator`): domina se acertar 4 de 5, com os últimos acertos seguidos (configurável).
   - Dominou os exercícios → o picker entrega um **PR novo do mesmo tópico e da mesma dificuldade** daquele em que errei. Passou → `mastered`, e os resumos daquele tópico ficam como superados.
   - Não dominou ou reprovou no PR final → novo resumo do que ainda estou errando, explicação de reforço e mais exercícios.
10. **Resumo consolidado**
    - Quando eu reprovar **3 reviews seguidos** (configurável), gerar um `MistakeSummary` consolidado com os padrões que se repetem. Deixe um método público para a feature 7 também usar no rebaixamento.
11. **Página "Meus erros"**
    - Lista dos resumos, com filtros por domínio e tópico e indicação de superado ou não.

## Fora do escopo

- Gráficos e métricas por tópico (feature 6).
- Rebaixamento de nível (feature 7).
- Enviar a solução como PR no GitHub/GitLab (feature 11).

## Critérios de aceite

- [ ] Review reprovado leva à aula; aprovado, não (testado).
- [ ] O resumo do erro aparece antes dos exercícios e fica salvo (testado).
- [ ] São 5 exercícios, pelo menos 3 de código, com dificuldade crescente (testado com fake).
- [ ] Exercício cujos testes ocultos não falham com o código inicial ou não passam com a solução é descartado (testado).
- [ ] Código do exercício só roda pelo `CodeRunner` (testado com fake); o `code-runner` não tem acesso à internet.
- [ ] Regra de domínio e PR final funcionam, incluindo o caminho de reprovar de novo (um teste por caso).
- [ ] O resumo consolidado é gerado após 3 reprovações seguidas (testado).
- [ ] "Meus erros" filtra e mostra o que já foi superado (testado).

## Como testar manualmente

1. Reprovar de propósito num review.
2. Ler o resumo do erro e a explicação.
3. Fazer os exercícios: errar um de código para ver a checagem falhar, depois acertar.
4. Passar no PR final e conferir se o resumo ficou como superado em "Meus erros".
