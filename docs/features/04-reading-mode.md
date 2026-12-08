# Feature 4 — Modo Leitura

## Objetivo

O **primeiro degrau** antes do code review: aprender a **ler e rastrear código**, ou seja, dizer exatamente o que uma função faz, linha por linha, sem depender do nome dela. Não dá para achar um bug num código que eu não consigo explicar.

Os exercícios pedem coisas como "o que esta função retorna para esta entrada?" e "qual o valor desta variável na linha 12?". A resposta certa é obtida **rodando o código de verdade**, não pela IA. Nesta feature também nasce o `code-runner`, que o Modo Ensino vai reaproveitar.

## Antes de começar

- Pré-requisito: features 1 a 3 concluídas.
- Leia em `docs/spec.md`: seção **4.0** (Modo Leitura) inteira, em **2** os itens de editor e de execução de código, em **9.1** as linhas do Modo Leitura e, em **9.2**, as entidades `ReadingExercise` e `ReadingAttempt`, e em **10** a tela 2.

## Etapas

1. **Execução de código isolada** (`code-runner`)
   - Serviço `code-runner` no `docker-compose`: rede interna, **sem acesso à internet**, limites de CPU e memória, usuário sem root e pasta temporária nova por execução, apagada depois.
   - Recebe código por HTTP e, com tempo máximo, pode: rodar um script PHP e devolver a saída e o retorno; rodar com **rastreamento** (valores de variáveis escolhidas em linhas escolhidas e contagem de execuções de uma linha); rodar `php -l`; rodar PHPUnit com testes enviados.
   - Interface `app/Contracts/CodeRunner`, implementação `app/Infrastructure/CodeRunner/HttpCodeRunner` e `tests/Fakes/FakeCodeRunner`.
   - O rastreamento pode ser feito injetando instruções de captura no código antes de rodar. **Pergunte** se surgir uma forma mais simples, como usar Xdebug.
2. **Nível de leitura**
   - Novo nível `reading` no enum `Level`, **antes** do `dev_1` na trilha principal.
   - `config/reading.php` com os tipos de exercício, as construções (seção 4.0) e a progressão de tamanho.
3. **Geração dos exercícios**
   - LLM (tarefa de gerar exercício de leitura, API) gera a função, a entrada e a pergunta, conforme o tipo, a construção e o tamanho. Validar o JSON.
   - Nos exercícios de explicar e de nome enganoso, a função vem com nome neutro (ex.: `functionA`) ou com nome que não bate com o corpo, para eu ler o corpo de verdade.
4. **Resposta certa pela execução** (quem escreve não revisa)
   - Para os tipos `predict_output`, `trace_variable`, `count_iterations` e `which_branch`, a resposta certa vem **do `code-runner`**, nunca do LLM.
   - Se o código não rodar, demorar demais ou der resultado ambíguo, o exercício é descartado e gerado de novo.
   - Para `explain_function` e `name_mismatch`, a descrição de referência do comportamento é conferida pelo **validador independente**, com a saída real de algumas entradas.
5. **Tela do exercício**
   - Código em modo leitura (Monaco, somente leitura, com números de linha) e a pergunta.
   - Resposta curta (valor, número, qual `if`) ou texto (explicação).
   - Cronômetro (mesma regra da seção 6.1).
   - Depois de responder: a resposta certa e, se eu errei, o **passo a passo da execução**, mostrando o valor das variáveis linha por linha (vindo do rastreamento do `code-runner`). Isso é o que mais ensina.
6. **Correção**
   - Respostas curtas: comparação em PHP, com normalização simples (espaços, aspas, tipos).
   - Explicações: o LLM (tarefa de corrigir, local) compara a minha explicação com o comportamento real, não com o nome da função.
7. **Progressão e promoção para o `dev_1`**
   - Tamanho e construções sobem aos poucos (seção 4.0), com a mesma dificuldade adaptativa da trilha.
   - Critérios de passagem para o `dev_1` em `config/reading.php` (seção 4.0), com os resultados guardados para a feature 7 usar.
   - Por enquanto, a passagem é um botão "Ir para o Dev 1" que só libera quando os critérios forem cumpridos. A prova e a automação vêm na feature 7.
8. **Modo aquecimento**
   - Mesmo depois de sair do nível `reading`, posso fazer exercícios de leitura a qualquer momento ("Aquecer: 5 exercícios de leitura").

## Fora do escopo

- Prova de nível, promoção automática e rebaixamento (feature 7).
- Gráficos de leitura no dashboard (feature 6).
- XP e títulos (feature 8).

## Critérios de aceite

- [x] O `code-runner` não tem acesso à internet, respeita o tempo máximo e apaga a pasta temporária (testado).
- [x] A resposta certa dos tipos de execução vem do `CodeRunner`, nunca do LLM (testado com fakes).
- [x] Exercício que não roda ou demora demais é descartado (testado).
- [x] Exercícios de explicar usam nome neutro ou enganoso (testado).
- [x] Ao errar, aparece o passo a passo com os valores das variáveis (testado).
- [x] A correção das respostas curtas é feita em PHP, com normalização (testes unitários).
- [x] O botão "Ir para o Dev 1" só libera com os critérios cumpridos (testado).
- [x] Nenhum teste chama o LLM ou o `code-runner` de verdade.

## Como testar manualmente

1. Abrir o Modo Leitura e fazer um exercício de cada tipo.
2. Errar de propósito um `predict_output` e acompanhar o passo a passo.
3. Responder um `explain_function` descrevendo só o que o nome sugeriria e ver a correção apontar a diferença.
