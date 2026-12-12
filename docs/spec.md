# Code Review Trainer — Especificação do Projeto

## 1. Visão geral

Ferramenta para treinar **code review de verdade**, pensada para o cenário atual: a IA já escreve boa parte do código, então o desenvolvedor precisa saber **ler, entender e questionar** código com problemas reais.

A IA gera **pull requests simulados** (em PHP/Laravel), às vezes com erro e às vezes sem. Eu reviso como faria numa empresa: comento linhas, marco a gravidade, explico o porquê e dou um veredito. A IA compara minha revisão com um **gabarito oculto e validado**, me dá uma nota e, quando eu erro, **me ensina o conceito e me passa exercícios** até eu dominar o assunto.

**O objetivo não é passar o tempo, é subir de nível de verdade.** Quem começa como Dev 1 e treina com consistência deve sair pronto para atuar como Dev 2, e quem está no Dev 2 deve chegar ao Dev 3. Por isso:
- os problemas são **sérios e realistas**, nunca bobinhos ou óbvios (seção 5);
- a avaliação é **rigorosa** e não aceita acerto por sorte ou chute (seção 6);
- a evolução é **medida e exibida** com dados, gráficos e relatórios (seção 8).

Objetivos pessoais:
- Subir meu nível de leitura e análise de código.
- Me preparar para times onde agentes programam e humanos revisam.
- Aprender na prática IA aplicada dentro de uma arquitetura de software.
- Ter um projeto forte de portfólio.

---

## 2. Stack

- **Back-end:** PHP 8.3+ com Laravel (versão estável mais recente)
- **Front-end:** React via **Inertia.js** (sem API separada; rotas e controllers continuam no Laravel)
- **Integração com LLM:** biblioteca **Prism** (`prism-php/prism`), com **orçamento zero**: nenhuma tarefa depende de API paga (seção 9.1):
  - **Local:** **Ollama** na minha máquina (RTX 4060, 8 GB de VRAM), com um modelo de ~7B, como o Qwen 2.5 Coder 7B
  - **Remoto principal (Gemini, plano gratuito):** usado onde a qualidade faz diferença
  - **Validador independente:** um modelo gratuito de **outro provedor**, o **Groq** (com o OpenRouter, modelos `:free`, como segunda opção trocável pelo `.env`), usado para validar o que o gerador criou e para auditar a avaliação
  - **API do Claude:** opcional e desligada por padrão
  - Os provedores remotos usam um **cliente remoto genérico** (`RemoteLlmClient`), configurado por provedor, para trocar de provedor só pelo `.env` e pelo `config/llm.php`
- **Banco:** MySQL ou PostgreSQL
- **Ambiente:** Docker (Laravel Sail ou docker-compose próprio)
- **Testes:** PHPUnit
- **Front:** um componente React de diff (ex.: `react-diff-view`), um **editor de código** para os exercícios (ex.: **Monaco Editor**, o mesmo do VS Code) e uma biblioteca de gráficos (ex.: **Recharts**)
- **Integração opcional com GitHub ou GitLab:** API REST de cada um, para abrir PRs num repositório de treino (seção 3.2)
- **Execução de código dos exercícios:** um container Docker isolado (sem rede, com limite de tempo e memória) que roda `php -l` e os testes ocultos sobre a minha solução

---

## 3. Fluxo principal

1. **Gerar PR** — o sistema pede ao LLM um pull request simulado: título, descrição, diff, contexto do projeto e um **gabarito**. O gabarito passa por uma **validação** (seção 5.4), fica salvo no banco e **nunca é enviado ao front** antes da revisão ser submetida.
2. **Revisar** — eu vejo o PR numa tela parecida com a do GitHub e:
   - deixo comentários em linhas específicas, explicando **o problema e o porquê**;
   - marco a gravidade de cada comentário (`blocker`, `major`, `minor`, `nit`);
   - sugiro a correção;
   - escrevo um **comentário geral do review**, como no GitHub, resumindo o que é mais importante corrigir;
   - finalizo com os **botões de ação, como no GitHub** (seção 3.1).
3. **Pergunta de porquê** — depois de submeter, a IA faz **uma pergunta conceitual** sobre o PR (ex.: "por que essa informação deveria ser uma tabela separada e não uma coluna?"). Isso vale para todos os níveis e serve para separar quem entendeu de quem chutou.
4. **Avaliar** — o LLM compara minha revisão com o gabarito (critérios na seção 6) e me dá nota e feedback.
5. **Se eu acertei** → próximo PR.
6. **Se eu errei** → entra o **Modo Ensino** (seção 7), com exercícios de conceito **e de código**.

### 3.1 Simulação das ações do GitHub

A revisão termina como num PR de verdade, com estes botões:
- **Approve and merge** — aprovo e o PR é "mergeado" na branch principal simulada.
- **Request changes** — bloqueio o merge e peço correções ao autor.
- **Comment** — deixo comentários sem aprovar nem bloquear.

Depois da ação, o sistema mostra uma **consequência simulada**, para o treino ter peso de mundo real:
- **Mergeei um PR com problema** → aparece um **incidente simulado** de produção, como se fosse um alerta ou um chamado (ex.: "usuários vendo pedidos de outros usuários", "fila travada com 12 mil jobs", "deploy falhou porque o container não sobe"), com o impacto e a ligação com o erro que deixei passar.
- **Bloqueei um PR correto** → aparece o custo disso (ex.: entrega atrasada, autor tendo que justificar o que já estava certo).
- **Pedi mudança no PR com problema** → o "autor" responde no PR, como num review real, e o sistema mostra se a correção que eu pedi resolveria de fato.
- **Aprovei um PR correto** → merge com sucesso, pipeline verde.

As consequências fazem parte do gabarito gerado com o PR, então não gastam uma chamada extra ao LLM.

### 3.2 Integração com GitHub ou GitLab (opcional)

No dia a dia, o review acontece no GitHub ou no GitLab. Para treinar o fluxo real, existe um **modo Git**, que pode ser ligado nas configurações:

- O sistema usa um **repositório de treino** (privado) no GitHub ou no GitLab, configurado com um token no `.env`.
- Cada PR gerado é **aberto de verdade** nesse repositório: o sistema cria a branch, faz o commit do código e abre o pull request (ou merge request) com a descrição.
- Eu faço o review **na interface real** do GitHub/GitLab: comentários por linha e Approve, Request changes ou Comment.
- O sistema lê o meu review pela API (comentários, linhas e ação) e segue o fluxo normal: consequência simulada, pergunta de porquê, avaliação e Modo Ensino.
- O código do repositório de treino é só exercício, então não há problema em subir. O gabarito **nunca** vai para o repositório.

#### 3.2.1 Lado do autor: eu faço o fluxo Git na correção

No review, o PR chega pronto, como se fosse de um colega, porque é ele que eu reviso. Mas quando eu erro e vou para os exercícios de código do Modo Ensino, com o modo Git ligado, **eu viro o autor** e faço o fluxo completo, como no trabalho:

1. O sistema prepara o exercício no repositório de treino (uma branch base com o código do exercício) e me mostra as instruções: o que corrigir e qual é a branch base.
2. **Eu** faço, no meu terminal: `git pull`/`git clone`, crio a minha branch, escrevo a correção, `git add`, `git commit` e `git push`.
3. **Eu** abro o PR no GitHub/GitLab, com título e descrição.
4. No app, clico em "Enviar solução". O sistema busca o PR pela API, roda os testes ocultos no `code-runner` com o código da minha branch e avalia:
   - **Código:** a mesma correção do Modo Ensino (testes ocultos + avaliação da IA).
   - **Nome da branch:** segue o padrão `<tipo>/<descricao-curta>` (ex.: `fix/validate-order-id`), com os tipos permitidos em `config/git.php`.
   - **Commits:** cada mensagem segue o **Conventional Commits** (`tipo(escopo opcional): descrição`, ex.: `fix(orders): validate id type before charging`), em inglês, no imperativo, com tamanho razoável. O formato é checado **em PHP** (regex); o LLM só julga se a mensagem descreve bem a mudança.
   - **Tamanho dos commits:** nem um commit gigante com tudo misturado, nem dezenas de commits sem sentido.
   - **PR:** título claro e descrição com o que mudou, por quê e como testar.
5. O sistema mostra o feedback do lado do autor. Se algo estiver errado (ex.: mensagem fora do padrão), eu corrijo com um novo commit ou ajusto o PR e envio de novo, como faria no trabalho.

Sem o modo Git, os exercícios continuam no editor do app (seção 7).

As notas do lado do autor (branch, commits e PR) aparecem no resultado do exercício e no dashboard, separadas das notas de review.

A tela interna de review continua existindo e é o padrão. O modo Git é uma opção a mais, para treinar com as ferramentas reais.

Implementação: uma interface `GitHostingClient` com `GitHubClient` e `GitLabClient`, seguindo o mesmo padrão do `LlmClient` (fake nos testes).

---

## 4. Níveis: Leitura, Dev 1, Dev 2 e Dev 3

| Nível | Equivale a | O que se espera |
|---|---|---|
| `reading` | Primeiro degrau | Conseguir **ler e rastrear código**: dizer exatamente o que uma função faz, linha por linha, sem depender do nome dela. Sem isso, não dá para achar bug (seção 4.0) |
| `dev_1` | Estagiário e júnior | Saber ler código real e pegar os erros que um júnior **precisa** pegar para virar pleno. Diff de 1 a 2 arquivos, um problema principal por PR. Não é nível "fácil": é a base sólida |
| `dev_2` | Pleno e sênior | Diff com vários arquivos, pode ter mais de um problema, bugs sutis que só aparecem entendendo o fluxo inteiro, segurança, performance, modelagem, concorrência e arquitetura |
| `dev_3` | Especialista | PRs do nível do `dev_2`, com foco em temas que exigem conhecimento profundo. Além de achar o problema e propor a solução, **é preciso aprofundar o contexto** (seção 4.1) |

O nível vale para **tudo**: geração de PRs, rigor da avaliação, profundidade das explicações e exercícios do Modo Ensino.

### 4.0 Modo Leitura (nível `reading`)

Antes de revisar, é preciso conseguir **contar o que o código faz**. Muita gente sabe o que uma função faz só pelo nome dela, mas trava para explicar o que o corpo realmente faz. E o nome é justamente o que engana no review: muito bug é a função que diz fazer uma coisa e faz outra.

O Modo Leitura treina isso com exercícios curtos, **um de cada vez**:

| Tipo | Pergunta | De onde vem a resposta certa |
|---|---|---|
| `predict_output` | "Para esta entrada, o que a função retorna (ou imprime)?" | executando o código no `code-runner` |
| `trace_variable` | "Qual o valor de `$total` na linha 12, na terceira volta do loop?" | execução com rastreamento no `code-runner` |
| `count_iterations` | "Quantas vezes este loop roda? Quantas vezes a função se chama?" | execução com rastreamento no `code-runner` |
| `which_branch` | "Para esta entrada, qual `if` é executado?" | execução com rastreamento no `code-runner` |
| `explain_function` | "Explique com suas palavras o que esta função faz." A função vem com **nome neutro** (ex.: `functionA`) | descrição conferida pelo validador independente com saídas reais; minha explicação é comparada com o comportamento, não com o nome |
| `name_mismatch` | "O nome desta função descreve o que ela faz? Se não, o que ela faz de verdade?" | idem |

**Regra:** nos tipos de execução, a resposta certa **sempre** vem de rodar o código, nunca da IA. Se eu errar, aparece o **passo a passo da execução**, com o valor das variáveis linha por linha. É assim que se aprende a rastrear.

**Progressão** (com a mesma dificuldade adaptativa da seção 4.3):
- **Tamanho:** funções de ~5 linhas → ~15 → ~30 → classes pequenas com mais de um método.
- **Construções:** condicionais e operadores (incluindo `??`, `?:`, `match`, comparação estrita e frouxa) → loops e arrays → funções de array (`array_map`, `array_filter`, `array_reduce`) e Collections do Laravel → recursão → closures e escopo → exceções e `finally` → referências e mutabilidade (`&`, objetos passados por referência) → código assíncrono simples (o que um job faz quando roda de novo).
- Começa em PHP puro e vai chegando no estilo de código Laravel.

**Passagem para o `dev_1`** (valores em `config/reading.php`):
- acerto ≥ 85% nos últimos 30 exercícios;
- nenhuma construção abaixo de 70%;
- passar nas explicações (`explain_function`) com nota ≥ 7;
- prova de nível do `reading` (seção 8.3), com as mesmas regras de liberação e de atalho.

**Quem começa aqui:** quem pular o nivelamento sem escolher nível, ou quem o nivelamento indicar (seção 4.4). Ninguém é obrigado a passar por aqui: um pleno ou sênior começa no nível dele (regra da seção 4.3).

**Modo aquecimento:** mesmo em níveis acima, dá para fazer 5 exercícios de leitura a qualquer momento. E, no Modo Ensino, quando o erro de um review vem de não ter entendido o que o código faz, alguns exercícios podem ser de leitura.

### 4.1 Dev 3: aprofundamento de contexto

No `dev_3`, encontrar o erro e propor a correção **não basta**. A revisão tem uma etapa extra, o **aprofundamento**, em que eu mostro que entendo o assunto por trás do problema. Exemplo: num PR com problema de fila, além de apontar o erro, eu explico idempotência, retries, dead letter queue, ordem das mensagens, trade-offs das soluções e o que poderia dar errado em produção.

Fluxo do `dev_3`:
1. Faço a revisão normal (comentários, gravidade, veredito).
2. Escrevo o **aprofundamento**: conceitos relacionados, trade-offs e riscos.
3. A IA faz **perguntas de follow-up**, uma de cada vez, como numa entrevista técnica com especialista (ex.: "e se o worker cair no meio do processamento?"). Por padrão, até 3 perguntas.
4. A avaliação considera também a **profundidade**: precisão técnica, cobertura dos conceitos, trade-offs e respostas ao follow-up.

O gabarito do `dev_3` inclui a lista de **conceitos esperados no aprofundamento**.

### 4.2 Trilha Dev IA

Além da trilha principal (Dev 1, Dev 2 e Dev 3), existe uma **trilha separada, a Dev IA**, com tudo focado em **IA aplicada ao desenvolvimento de software**: os conceitos que o mercado cobra hoje e o código que integra IA em sistemas.

Eu escolho a trilha nas configurações ou no dashboard: **Principal** ou **Dev IA**. Cada trilha tem seu próprio histórico, métricas e progresso.

**Etapas da trilha Dev IA** (com a mesma lógica de progressão e prova de nível da trilha principal):

| Etapa | Foco |
|---|---|
| `ai_fundamentals` | Entender os conceitos e saber quando usar cada um |
| `ai_applied` | Ler e revisar código que integra IA num sistema de verdade |
| `ai_architecture` | Decisões de arquitetura, produção, custo e segurança, com aprofundamento e follow-up como no Dev 3 |

**Tópicos** (lista inicial, não é fechada):

| Domínio | Tópicos |
|---|---|
| `llm_basics` | o que é um LLM, tokens, janela de contexto, temperatura, alucinação, modelo local vs API, modelos abertos vs fechados |
| `prompting` | prompt de sistema, few-shot, saída estruturada (JSON), instruções claras, versionamento de prompts |
| `tool_calling` | o que é tool calling (function calling), como o LLM escolhe a ferramenta, o loop de execução, validação dos argumentos, ferramentas que chamam o próprio sistema (repositories) |
| `agents` | o que é um agente, loop do agente, limite de iterações, agente vs fluxo fixo, multiagentes, quem decide (LLM) vs quem executa (código) |
| `rag` | o que é RAG, embeddings, chunking, banco vetorial, busca e reranking, quando usar RAG vs prompt longo vs fine-tuning, filtro de permissão nos documentos |
| `instruction_files` | arquivos MD de instrução para agentes de código (como `CLAUDE.md` e `AGENTS.md`): para que servem, o que colocar, quando usar e diferença entre isso e o prompt de sistema de um produto |
| `coding_agents` | agentes de código (como Claude Code), fluxo agente escreve → agente revisa → humano aprova, como escrever boas tarefas, papel dos testes como rede de segurança |
| `mcp` | o que é MCP, servidores e ferramentas, quando faz sentido usar |
| `evals` | como medir a qualidade de um sistema com IA, casos de teste, avaliação automática, regressão de prompts |
| `cost_performance` | custo por token, latência, cache de prompt, processamento em lote, roteamento entre modelos (local vs API) |
| `ai_security` | prompt injection (inclusive vinda de documentos do RAG), vazamento de dados no prompt, permissões das ferramentas, segredos, saída do LLM tratada como dado não confiável |
| `ai_architecture` | onde a IA entra na arquitetura (controller → use case → interface `LlmClient`), isolar o provedor, fallback, testar com fake, observabilidade de chamadas ao LLM |

**Formatos de pergunta na trilha Dev IA:**
- **Perguntas conceituais** (ex.: "o que é tool calling?", "quando usar RAG?", "para que serve um arquivo MD de instrução?").
- **Cenários** (ex.: "o usuário quer perguntar sobre os próprios gastos: tool calling ou RAG? Por quê?").
- **PRs com código de integração de IA** em Laravel/Prism, com problemas reais: ferramenta sem validação de argumentos, loop de agente sem limite, documento do RAG sem filtro de permissão, JSON do LLM usado sem validação, prompt injection, segredo dentro do prompt, chamada ao LLM sem timeout ou fallback.

As mesmas regras de rigor valem aqui: nada de pergunta boba, acerto só com explicação correta, pergunta de porquê depois de cada item.

> Como os conceitos de IA mudam rápido, a lista de tópicos fica num arquivo de configuração (ex.: `config/tracks/ai.php`), para eu poder atualizar sem mexer no código.

### 4.3 Modos de uso

- **Manual** — eu escolho o nível e ele fica fixo até eu trocar.
- **Recomendado (adaptativo)** — o sistema ajusta o nível sozinho, nos dois sentidos:
  - começo no primeiro nível da trilha, com os exercícios mais leves dele;
  - **dentro do nível**, a dificuldade sobe aos poucos quando eu acerto e diminui quando eu erro seguido;
  - **subo de nível** (`dev_1` → `dev_2` → `dev_3`, ou `ai_fundamentals` → `ai_applied` → `ai_architecture`) quando cumprir **todos** os critérios de promoção (seção 8.4);
  - **desço de nível** quando eu ficar muito tempo travado (seção 8.4), para reforçar a base antes de tentar de novo.
  
  O modo recomendado é o padrão para quem está começando.

**Regra: ninguém precisa passar pelos níveis abaixo do seu.** Um sênior não pode ser obrigado a fazer dezenas de PRs de júnior para chegar ao nível dele. Por isso:
- O **nivelamento** (seção 4.4) começa **no nível que o currículo indica**, não no `dev_1`. Só desce se a pessoa errar.
- Quem pular o nivelamento pode **escolher o nível inicial** e começar direto nele, no modo recomendado também.
- **Prova antecipada:** a qualquer momento, posso fazer a **prova de nível** (seção 8.3). Se passar, subo na hora, sem precisar cumprir a quantidade de reviews do nível atual. Se reprovar, faço o reforço antes de tentar de novo.
- **Subida rápida automática:** se eu tirar nota alta logo nos primeiros reviews de um nível (ex.: ≥ 9 nos 5 primeiros), o mínimo de reviews cai e o sistema me oferece a prova.
- Os **contadores** do perfil (seção 8.6) são só estatística. Nenhum contador de nível abaixo é pré-requisito para nada.
- Os critérios de promoção (seção 8.4) só olham o **nível atual**: o que eu fiz em níveis abaixo não conta nem atrapalha.

### 4.4 Nivelamento inicial pelo currículo

No modo recomendado, começar sempre do nível mais baixo faz um sênior perder tempo com exercício básico. Por isso, ao iniciar, existe a opção de fazer um **nivelamento**, como num curso de idioma.

**1. Envio do currículo (opcional)** — eu envio meu currículo (PDF ou DOCX, formato ATS). Quem não quiser enviar pode pular e informar as tecnologias e o nível manualmente, ou começar direto do `dev_1`.

**2. Extração com proteção de dados (LGPD)**
- O texto do currículo é extraído **localmente** (parser de PDF/DOCX + modelo local no Ollama). O currículo **nunca é enviado à API**.
- Dele saem **só os dados técnicos**: tecnologias, tempo de experiência com cada uma, nível declarado (júnior, pleno, sênior) e tipo de atuação (back-end, infra, IA...).
- Nome, e-mail, telefone, endereço, links pessoais, empresas, datas e qualquer outro dado pessoal são **descartados** nessa etapa.
- Antes de seguir, o sistema mostra a lista extraída para eu conferir e editar. Só essa lista vai para a API.
- O arquivo do currículo é **apagado** logo depois da extração. Só a lista técnica fica salva, e eu posso apagá-la nas configurações.

**3. Perguntas de nivelamento**
- A IA gera **5 perguntas** no nível que o currículo indica (ex.: currículo de sênior → perguntas de `dev_2`/`dev_3`).
- As perguntas misturam: perguntas sobre as **tecnologias que eu declarei** e perguntas **fixas de fundamentos**, que todo mundo responde. Isso evita que um currículo inflado, ou modesto demais, distorça o resultado.
- Formatos: trecho de código para revisar, pergunta de porquê e cenário curto.
- Valem as mesmas regras de rigor da seção 6.

**4. Ajuste do ponto de partida**
- Acertei a maioria (ex.: 4 ou 5 de 5) → começo a trilha **no nível do currículo**.
- Acertei parte (ex.: 3 de 5) → começo no nível do currículo, mas no início dele, com dificuldade mais leve.
- Errei a maioria → a IA faz **mais 1 ou 2 perguntas do nível abaixo**, para descobrir onde estou de verdade, e repete até achar o nível certo. Se eu errar também as de `dev_1`, vêm perguntas de leitura de código, e no limite eu começo no `reading` (seção 4.0).
- No fim, o sistema mostra o resultado: nível e ponto de partida definidos, pontos fortes, pontos fracos e o motivo da decisão.

**5. Linha de base para as métricas** — o resultado do nivelamento vira a **linha de base** da minha evolução: ele aparece no perfil de habilidades (seção 8.6) e nos relatórios, para eu comparar onde comecei com onde estou.

A trilha Dev IA tem o seu próprio nivelamento, com a mesma lógica, usando as experiências com IA que aparecem no currículo.

---

## 5. Conteúdo dos PRs: problemas de verdade

### 5.1 Princípio

Hoje a IA programa o que um júnior programaria. Então o valor do desenvolvedor está em **ler e julgar** código. Os PRs precisam treinar isso com **problemas reais de programador**, não com erros bobos que qualquer um vê de longe.

### 5.2 Domínios e tópicos

Cada PR pertence a um **domínio** e a um **tópico**. Essa classificação alimenta as métricas (seção 8).

| Domínio | Tópicos (exemplos, não é lista fechada) |
|---|---|
| `fundamentals` | recursão (caso base, profundidade, recursão vs iteração), complexidade de algoritmos, estruturas de dados, tipos e tipagem estrita, imutabilidade, tratamento de erros e exceções, casos de borda, off-by-one |
| `design` | responsabilidades misturadas, acoplamento, SOLID, abstrações erradas, nomes enganosos, duplicação, violação da arquitetura em camadas |
| `architecture` | **design patterns** (Strategy, Factory, Repository, Adapter, Decorator, Observer, Command, Pipeline, Service Layer) e quando **não** usar cada um, Clean Architecture, DDD (entidades, value objects, agregados), monolito modular vs microsserviços, arquitetura orientada a eventos, CQRS, comunicação entre serviços |
| `database` | **modelagem** (por que criar uma tabela e não só uma coluna, e vice-versa), normalização e desnormalização, relacionamentos (1:1, 1:N, N:N, tabela pivô), chaves estrangeiras e `on delete`, índices, tipos de coluna, transações, locks, migrations seguras, N+1, consultas lentas |
| `security` | autenticação (sessão, tokens, **JWT**: assinatura, expiração, refresh, onde guardar), autorização (policies, IDOR), hash de senha, SQL injection, XSS, CSRF, mass assignment, segredos no código, validação de entrada, exposição de dados sensíveis |
| `api_http` | status codes, verbos HTTP, idempotência, paginação, versionamento, validação de request, contratos de resposta, rate limit, timeouts e retries em chamadas externas |
| `async_concurrency` | filas e jobs (dispatch, workers, `tries`, `backoff`, `timeout`), idempotência de jobs, retries, dead letter, jobs em lote (batches) e encadeados (chains), eventos e listeners, consistência eventual, **programação paralela e concorrente** (processos vs threads, concorrência vs paralelismo, workers em paralelo, corrotinas no Hyperf/Swoole, Laravel Octane e estado compartilhado entre requisições), race conditions, locks (atômicos, distribuídos com Redis, `lockForUpdate`), deadlocks, operações atômicas, agendamento (scheduler) |
| `infra_docker` | Dockerfile (camadas, cache de build, multi-stage, imagem base), volumes, variáveis de ambiente e segredos, docker-compose, healthcheck, rede entre containers, rodar como root |
| `ci_cd` | **pipelines** (GitHub Actions, GitLab CI): etapas de build, testes, lint e análise estática, cache de dependências, segredos no pipeline, deploy, rollback, migrations no deploy, ambientes (staging e produção), deploy sem downtime |
| `performance` | cache (invalidação, stampede), carregamento desnecessário, memória, consultas em loop, complexidade escondida |
| `testing` | teste que não testa nada, assert fraco, mocks em excesso, teste frágil, caso importante não coberto, teste que depende de ordem |
| `observability` | erros engolidos, logs inúteis ou com dados sensíveis, falta de contexto no log, falhas silenciosas |

Cada nível cobre **todos os domínios**, com profundidade diferente. Exemplo em `database`:
- `dev_1`: relacionamento modelado errado, falta de chave estrangeira, N+1 claro, falta de transação em operação dupla.
- `dev_2`: índice errado para a consulta, migration que trava tabela grande, desnormalização mal justificada, lock gerando deadlock.
- `dev_3`: o mesmo nível do `dev_2`, mais o aprofundamento (isolamento de transações, plano de execução, trade-offs de modelagem).

**Regra: todos os domínios aparecem desde o `dev_1`.** Fila, job, programação paralela, arquitetura, Docker e pipeline são coisas que se usa todo dia, então **não ficam reservadas para níveis altos**. No `dev_1` elas aparecem de forma mais leve, mas aparecem. Exemplos:

| Domínio | `dev_1` | `dev_2` | `dev_3` (com aprofundamento) |
|---|---|---|---|
| `async_concurrency` | job sem `tries`/`timeout`, job que não é idempotente e duplica cobrança no retry, tarefa pesada feita na requisição em vez de ir para a fila, dois workers processando o mesmo registro | race condition entre workers, lock mal aplicado, batch que não trata falha parcial, estado compartilhado vazando entre requisições no Octane/Hyperf | garantias de entrega (at-least-once, exactly-once), ordenação de mensagens, outbox pattern, trade-offs entre paralelismo e consistência |
| `architecture` | regra de negócio no controller, padrão usado sem necessidade, Repository que vaza Eloquent | padrão errado para o problema (ex.: herança onde caberia Strategy), dependência apontando para o lado errado da arquitetura, evento acoplando módulos | escolher entre monolito modular e microsserviços, CQRS, consistência entre serviços, custo de cada abstração |
| `infra_docker` | segredo no Dockerfile, imagem sem cache de dependências, container rodando como root | build multi-stage mal feito, healthcheck que não verifica nada, volume que perde dados | imagem mínima e segura, orquestração, limites de recurso |
| `ci_cd` | pipeline que não roda os testes, segredo exposto no log | migration rodando no lugar errado do deploy, cache de pipeline errado, falta de rollback | deploy sem downtime, estratégias de release (blue-green, canary), migrations compatíveis com duas versões do código |

**Modo foco (filtro por domínio):** além do treino geral, posso escolher um ou mais domínios para focar (ex.: só `architecture` e `ci_cd`, ou só `async_concurrency`). Os PRs continuam no meu nível, mas só desses domínios. As métricas do modo foco entram no histórico normal.

### 5.3 Regras de qualidade dos PRs

- **Código realista**, como num projeto Laravel de verdade, com contexto suficiente (models, migrations, controllers, jobs, Dockerfile, testes, conforme o tema).
- **Nada de erro gritante e isolado.** O problema precisa exigir que eu leia e entenda o fluxo para achar.
- **Distratores:** partes do código que parecem suspeitas mas estão corretas, para eu aprender a não apontar problema onde não há.
- **PRs sem erro:** cerca de 25% a 30% dos PRs estão corretos. Aprovar um PR bom também é habilidade.
- **Variedade:** o gerador evita repetir o mesmo tópico em sequência e prioriza meus pontos fracos (seção 8).

### 5.4 Validação do gabarito

Um gabarito errado estraga o treino. Então, depois de gerar um PR:

> **Regra: quem escreve não revisa.** O modelo que gera o PR e o gabarito **nunca** é o mesmo que valida. A validação usa o **validador independente** (seção 2), de outro provedor. Se o gerador e o validador estiverem configurados com o mesmo provedor e modelo, o sistema se recusa a validar e mostra um erro de configuração.

1. Uma **segunda chamada**, feita pelo **validador independente**, revisa o PR sem ver o gabarito.
2. O sistema compara essa revisão com o gabarito. O PR só é aceito se:
   - o problema do gabarito existe de verdade e é encontrável;
   - não há outro problema relevante que o gabarito esqueceu (se houver, o gabarito é corrigido ou o PR é descartado);
   - o PR "sem erro" realmente não tem erro.
3. O gabarito também lista **achados alternativos aceitáveis**, para eu não perder ponto por apontar algo correto que não era o foco.

### 5.5 Projeto de treino persistente (contexto)

No trabalho, o reviewer conhece o sistema. Um review de sênior pega coisas que um PR isolado não mostra: "isso quebra o módulo de pagamentos", "isso foge da nossa arquitetura", "já existe um helper para isso". Para treinar isso:

- Existe um **projeto de treino fixo**: uma aplicação Laravel fictícia e original (ex.: uma plataforma de pedidos com os módulos `Orders`, `Payments`, `Inventory`, `Notifications` e `Users`), com código de verdade, testes e um `ARCHITECTURE.md` com as convenções do projeto.
- Os PRs são **mudanças nesse projeto**, não trechos soltos. O gerador recebe como contexto o `ARCHITECTURE.md` e os arquivos dos módulos envolvidos (só os relevantes, para economizar tokens).
- O projeto **cresce**: PRs corretos que eu aprovo são aplicados ao projeto e passam a fazer parte do contexto dos próximos PRs.
- Na tela de review, um **navegador de arquivos** permite abrir qualquer arquivo do projeto e o `ARCHITECTURE.md`, como eu faria no repositório.
- Novo tipo de problema, que só existe com contexto: **violação de convenção do projeto**, **quebra de outro módulo** (ex.: muda o retorno de um método usado em outro lugar), **duplicação de algo que já existe**, **inconsistência com o resto do sistema**. Esses problemas aparecem um pouco no `dev_1` e são frequentes no `dev_2` e no `dev_3`.
- PRs isolados continuam existindo para tópicos que não cabem no projeto (ex.: recursão pura, Dockerfile de outro serviço).
- No modo Git, o repositório de treino **é** esse projeto.

### 5.6 Bugs reais adaptados

Bug criado por IA às vezes tem "cara de plantado". Para o treino ficar mais próximo da realidade, parte dos PRs vem de **bugs que aconteceram de verdade**:

- Uma lista curada de **correções públicas** em projetos open source (commits de correção, issues e avisos de segurança publicados, por exemplo no GitHub Security Advisories), guardada com link, projeto e licença.
- A IA lê a correção e **adapta o padrão do bug** para o projeto de treino (seção 5.5). Não copia o código original: recria o mesmo tipo de erro no contexto do projeto.
- O PR guarda a **origem** (`generated` ou `real_bug`) e o link da fonte. Depois do review, a tela de resultado mostra "este bug aconteceu de verdade em tal projeto", com o link.
- Proporção configurável (ex.: 20% dos PRs). Os PRs de bug real também passam pela validação de gabarito (seção 5.4).
- Um comando importa novas fontes a partir de uma lista de links que eu mesmo escolho.

---

## 6. Avaliação rigorosa (sem falso positivo)

O sistema **não pode** me dar acerto por chute ou por pegar algo óbvio. Regras:

- Um problema só conta como encontrado se eu apontar **a linha (ou trecho) certa** e explicar **corretamente o porquê**. Comentário vago ("isso parece errado") não conta.
- Apontar problema que não existe gera **falso positivo** e reduz a nota.
- Gravidade e veredito errados também reduzem a nota (ex.: aprovar PR com falha de segurança é erro grave).
- A **pergunta de porquê** (seção 3) entra na nota.
- No `dev_3`, a profundidade e o follow-up entram na nota.
- **Julgamento** também entra na nota, porque achar o bug não basta. Um bom reviewer:
  - **prioriza:** o comentário geral destaca o problema mais grave, e os problemas graves estão marcados como graves;
  - **não faz barulho:** não enche o PR de detalhes de estilo quando existe um problema sério, nem pede mudança por gosto pessoal;
  - **é acionável:** os comentários dizem o que fazer, não só que algo está errado;
  - **sabe aprovar:** aprova um PR bom sem inventar bloqueio.

Métricas calculadas em cada review:

| Métrica | O que mede |
|---|---|
| `detection_rate` | dos problemas reais, quantos eu encontrei |
| `false_positive_count` | quantos problemas inexistentes eu apontei |
| `explanation_score` | se expliquei corretamente o porquê |
| `severity_accuracy` | se classifiquei bem a gravidade |
| `verdict_correct` | se o veredito final estava certo |
| `comment_quality` | clareza, sugestão de correção e tom do comentário |
| `prioritization_score` | se o comentário geral destaca o problema mais grave e se a gravidade dos comentários segue a importância real |
| `noise_ratio` | proporção de comentários `nit`/estilo em relação aos relevantes; pesa mais quando há um problema `blocker` ou `major` (calculado em PHP) |
| `actionability_score` | quantos comentários relevantes trazem uma sugestão de correção (calculado em PHP) |
| `concept_answer_score` | nota da pergunta de porquê |
| `depth_score` | profundidade do aprofundamento e follow-up (só `dev_3`) |
| `time_spent_seconds` | quanto tempo levei na revisão |
| `reference_time_seconds` | tempo de referência para aquele PR, calculado em PHP pelo tamanho do diff (linhas e arquivos), pelo nível e pela dificuldade (fórmula em `config/scoring.php`) |
| `speed_ratio` | meu tempo dividido pelo tempo de referência (abaixo de 1 = mais rápido que a referência) |
| `final_score` | nota final de 0 a 10, combinando as anteriores com pesos configuráveis |

A IA devolve as métricas em **JSON estruturado**; as contas de agregação são feitas no código PHP, não pelo LLM.

### 6.1 Tempo de review

No trabalho ninguém tem uma hora para cada PR. Por isso o sistema mede também **a velocidade da leitura**, além da precisão:
- O cronômetro começa quando o PR abre e para quando eu clico na ação final. Se eu sair da aba por muito tempo (ex.: mais de 5 minutos sem interação), o tempo parado não conta.
- Cada PR tem um **tempo de referência**, calculado em PHP (tamanho do diff, nível e dificuldade).
- **No começo, o tempo não entra na nota** (peso zero), para não incentivar review apressado. Ele só aparece como informação e no gráfico de evolução.
- Depois de um número de reviews no nível (configurável, ex.: 30), o tempo pode passar a ter um **peso pequeno** na nota, mas **só conta a favor em reviews aprovados**. Review rápido e errado nunca ganha ponto por ser rápido.
- Na tela de resultado: "Você levou 12 min; a referência é 15 min".
- No dashboard: gráfico do `speed_ratio` ao longo do tempo, junto com a nota, para ver se estou ficando **mais rápido sem perder precisão**.
- Na prova de nível, existe um **tempo total generoso** (ex.: 1,5× a soma das referências), para simular a pressão do dia a dia sem virar corrida.

---

## 7. Modo Ensino (aprendizado por domínio)

Quando eu erro:

1. A IA mostra o gabarito: onde estava o erro e por que é um erro.
2. **Resumo do erro** — antes de qualquer exercício, a IA mostra um resumo curto e direto do que eu errei, para eu entender o erro e não só ver a resposta certa. Formato:
   - **O que você errou:** lista objetiva (ex.: "você não viu que o job não é idempotente", "você aprovou um PR com SQL injection", "você apontou um N+1 que não existia").
   - **Por que isso importa:** o impacto no mundo real (ligado à consequência simulada da seção 3.1).
   - **O que você precisa saber:** os conceitos-chave em frases curtas (ex.: "um job pode rodar mais de uma vez; por isso ele precisa produzir o mesmo resultado se for repetido").
   - **Como reconhecer da próxima vez:** os sinais no código que deveriam ter chamado minha atenção.
   
   O resumo fica salvo e pode ser revisto depois, numa lista **"Meus erros"** (seção 8.1).
3. A IA explica o conceito por trás, em formato de conversa, na profundidade do meu nível (ex.: em JWT, o que é a assinatura, por que não guardar dado sensível no payload, como funcionam expiração e refresh).
4. A IA passa **exercícios do mesmo tópico, um de cada vez** (por padrão, 5). No review eu só leio e explico, mas aqui **eu preciso escrever código**, para provar que aprendi de verdade. Os exercícios misturam:
   - **Corrigir o código** — o trecho com o erro abre num **editor de código** e eu escrevo a correção.
   - **Completar o código** — falta uma parte (ex.: a validação, a transação, o caso base da recursão) e eu escrevo.
   - **Escrever um teste** — escrevo um teste que falharia com o bug e passaria com a correção.
   - **Pergunta de conceito** — resposta em texto, explicando o porquê.
   
   Pelo menos **3 dos 5 exercícios são de código**.
5. A IA corrige cada resposta e explica antes de mandar o próximo. Nos exercícios de código:
   - primeiro o sistema roda uma checagem automática: **sintaxe** (`php -l`) e, quando o exercício tiver, **testes ocultos** que rodam a minha solução;
   - depois a IA avalia a solução: se resolve o problema, se não cria outro problema e se está limpa;
   - se eu errar, ela mostra o que faltou e eu posso tentar de novo.
6. **Rampa de volta ao nível:** os exercícios começam **mais leves** que o PR em que eu errei e ficam mais difíceis a cada acerto, até chegar na dificuldade original. O último passo é um **PR novo do mesmo tópico e da mesma dificuldade** daquele em que eu errei. Só passando nele eu volto ao fluxo normal.
7. Quando eu **dominar o tópico** (ex.: 4 de 5, com os últimos acertos seguidos, e o PR final aprovado), volto para os PRs.
8. Se não dominar, a IA mostra um novo resumo do que ainda estou errando, reforça a explicação e passa mais exercícios.

Quando eu errar vários PRs seguidos ou descer de nível (seção 8.4), a IA gera um **resumo consolidado**: os padrões de erro que se repetem entre os PRs (ex.: "você costuma não olhar o que acontece quando a operação é repetida"), os conceitos que preciso reforçar e o plano de exercícios para voltar ao nível.

---

## 8. Medição da evolução

Eu preciso **ver** se estou evoluindo, com dados, não com sensação.

### 8.1 Dashboard de evolução

Tela com:
- **Nota ao longo do tempo** (gráfico de linha, com média móvel).
- **Desempenho por domínio** (gráfico de radar ou barras): onde estou forte e onde estou fraco.
- **Taxa de detecção vs falsos positivos** ao longo do tempo.
- **Acerto de veredito e gravidade**.
- **Progresso para o próximo nível**: cada critério de promoção com uma barra mostrando quanto falta.
- **Top 5 tópicos mais fracos**, com botão para treinar só aquele tópico.
- **Perfil de habilidades** em radar, com link para a página completa (seção 8.6).
- **Meus erros**: lista dos resumos de erro (seção 7), filtrável por domínio e tópico, mostrando quais já foram superados e quais ainda se repetem.
- **Histórico de mudanças de nível** (promoções e rebaixamentos, com o motivo).
- Total de PRs revisados, sequência de dias treinando e tempo médio por review.
- **Velocidade vs precisão**: `speed_ratio` e nota no mesmo gráfico (seção 6.1).
- **Confiabilidade da avaliação**: a taxa de concordância da auditoria (seção 8.9).

Filtros por trilha, nível, domínio e período.

### 8.2 Relatório periódico

- **Relatório semanal e mensal**, gerado automaticamente: o que melhorou, o que piorou, tópicos dominados, tópicos que precisam de atenção e recomendação do que treinar a seguir.
- A parte numérica é calculada no código; a IA só escreve o texto de análise com base nesses números.
- O relatório pode ser exportado (PDF ou Markdown), por exemplo para mostrar em entrevista.

### 8.3 Prova de nível (calibração)

Média de nota sozinha pode enganar, porque a dificuldade dos PRs varia. Para medir evolução de forma justa:
- Existe uma **prova de nível**: um conjunto fixo de PRs já validados (ex.: 10 PRs, cobrindo todos os domínios do nível).
- Faço a prova no início (linha de base) e depois periodicamente (ex.: a cada 30 PRs ou uma vez por mês).
- Como a prova tem dificuldade fixa, a comparação entre tentativas mostra a **evolução real**.
- As provas usam PRs diferentes a cada tentativa, mas da mesma dificuldade, para eu não decorar.

**Quando a prova libera:**
- **Normal:** depois de um número mínimo de reviews no nível atual (ex.: 20, configurável). O botão "Fazer a prova" aparece no dashboard.
- **Mais cedo:** se eu estiver indo muito bem (ex.: média ≥ 9 nos primeiros 5 reviews do nível), o mínimo cai e a prova libera antes.
- **Prova antecipada:** posso pedir a prova a qualquer momento, mesmo sem o mínimo. Se reprovar, ela trava até eu fazer o reforço (abaixo).

**Prova adaptativa (sem ficar mais longa):** a prova tem **sempre o mesmo tamanho**, porque prova longa cansa e vira punição. O que muda é o conteúdo:
- **Núcleo fixo** (ex.: 6 dos 10 PRs): cobre todos os domínios do nível, com dificuldade fixa. É a nota do núcleo que entra na comparação de evolução entre tentativas.
- **Parte adaptativa** (ex.: 4 dos 10 PRs): concentrada nos **tópicos em que eu mais erro** (dados de `TopicProgress` e "Meus erros"). Assim a prova confirma se eu superei meus pontos fracos de verdade.
- Para passar, preciso de nota mínima no total **e** na parte adaptativa (valores configuráveis).

**Se eu reprovar:**
- O resultado mostra os tópicos que me reprovaram, com o resumo do erro (seção 7).
- Antes de tentar de novo, faço um **reforço obrigatório**: o Modo Ensino desses tópicos, até dominar cada um.
- Depois do reforço, a prova libera de novo, com PRs diferentes.

### 8.4 Critérios de promoção e rebaixamento (modo recomendado)

Para subir de nível, eu preciso cumprir **todos** (valores configuráveis):
- média ≥ 8 nos últimos 20 PRs do nível atual;
- **nenhum domínio** abaixo de 7;
- taxa de falsos positivos baixa (ex.: ≤ 10% dos comentários);
- **aprovação na prova de nível** com nota ≥ 8.

Quando eu for promovido, o sistema mostra um resumo do que eu dominei no nível anterior.

Esses critérios são o caminho normal. A **prova antecipada** e a **subida rápida** (seções 4.3 e 8.3) permitem subir só com a aprovação na prova de nível.

Para **descer de nível**, basta um destes (valores configuráveis):
- média < 5 nos últimos 10 PRs;
- reprovação no Modo Ensino do mesmo tópico 3 vezes seguidas;
- muitos PRs no nível sem nenhuma evolução na média (ex.: 40 PRs sem melhora).

Antes de rebaixar, o sistema primeiro **reduz a dificuldade dentro do nível**. Só rebaixa se isso não resolver. Quando descer, o sistema explica o motivo, mostra quais tópicos precisam de reforço e o que falta para voltar. Rebaixar não apaga o histórico. Para evitar sobe e desce constante, depois de uma mudança de nível existe um período mínimo (ex.: 15 PRs) antes da próxima mudança.

### 8.5 Repetição espaçada

- Tópicos dominados voltam de tempos em tempos para conferir se eu não esqueci.
- Se eu errar um tópico que já estava dominado, ele volta a ser prioridade.

### 8.6 Perfil de habilidades (gráfico de radar)

Uma página de perfil, bonita e fácil de ler, para eu ver de relance onde sou forte e onde sou fraco. A inspiração é o gráfico de mapas do CS2 na partida competitiva, só que com habilidades.

Layout:
- No topo, **meu nome e meu avatar** (configurados no perfil), com o meu **título** ao lado (seção 8.7).
- Embaixo, um **gráfico de radar em octógono**: cada uma das 8 pontas é uma área de habilidade. A **área colorida** dentro dele cresce em direção a cada ponta conforme eu evoluo naquela área.
- Ao lado ou abaixo, os destaques: área mais forte, área mais fraca e o que mais melhorou no período.

As 8 áreas (cada uma agrupa domínios da seção 5.2):

| Área | Domínios |
|---|---|
| Fundamentos | `fundamentals` e os resultados do Modo Leitura |
| Design de código | `design`, `testing` |
| Arquitetura | `architecture` |
| Banco de dados | `database` |
| Segurança | `security` |
| Concorrência e filas | `async_concurrency`, `performance` |
| Infra e CI/CD | `infra_docker`, `ci_cd`, `observability` |
| IA | domínios da trilha Dev IA |

> APIs e HTTP (`api_http`) entram na média de Design de código. Front-end não entra agora porque não há domínios de front; se um dia houver (ver seção 15.4), vira uma área nova.

Regras:
- O valor de cada ponta vai de 0 a 100 e é calculado no código a partir das métricas da seção 6, dando **mais peso aos resultados recentes** e às provas de nível.
- Posso **sobrepor** outras camadas no mesmo gráfico: o resultado do **nivelamento** (seção 4.4), o de **um mês atrás** ou de uma data que eu escolher. Assim vejo o quanto a área colorida cresceu.
- Clicar numa ponta mostra os tópicos daquela área, os erros mais comuns ("Meus erros") e um botão para treinar só ela no modo foco.
- **Contadores do que eu já fiz**, logo abaixo do radar, separados por trilha e por nível:
  - code reviews feitos e aprovados em cada nível, com a taxa de aprovação (ex.: "Dev 2: 10 reviews, 8 aprovados (80%)");
  - provas de nível feitas e aprovadas;
  - exercícios do Modo Ensino resolvidos e tópicos dominados;
  - bugs reais encontrados (seção 5.6);
  - no modo Git, PRs que eu abri como autor.
- Cada mudança relevante salva um **retrato do perfil** (snapshot), para montar o histórico.
- No front, usar o `RadarChart` do Recharts. A página precisa funcionar bem no celular e em tema claro e escuro.

### 8.7 Títulos e tema visual

Ao lado do nome aparece um **título** que acompanha a minha evolução. Os níveis são quatro, mas os títulos são seis, porque a dificuldade dentro do nível também conta:

| Posição na trilha | Título neutro (padrão) | Tema RPG (opcional) |
|---|---|---|
| `reading` | Iniciante | Novato |
| `dev_1`, início | Estagiário | Aprendiz |
| `dev_1`, fim | Júnior | Escudeiro |
| `dev_2`, início | Pleno | Guerreiro |
| `dev_2`, fim | Sênior | Mestre |
| `dev_3` | Especialista | Lendário |

Na trilha Dev IA, os títulos seguem as três etapas (ex.: neutro: Dev IA Iniciante, Dev IA Aplicado, Arquiteto de IA).

**Tema visual:**
- O padrão é **neutro e profissional**, bom para mostrar em portfólio e LinkedIn.
- Um botão **"Modo RPG"** nas configurações (e no perfil) ativa toda a estética do tema: os títulos acima, cores e bordas próprias, ícone do título ao lado do nome, barra de experiência até o próximo título e uma animação simples quando eu subir de título.
- O tema escolhido fica salvo no meu perfil.
- Os temas ficam num arquivo de configuração (ex.: `config/themes.php`), com títulos e cores, para eu criar novos temas depois sem mexer no código.
- Usar **só nomes e artes próprias** nos temas. Nada de nomes, personagens ou artes de anime, jogo ou outra obra de terceiros, porque o projeto vai ser público.

### 8.8 Barra de experiência (XP)

Uma barra que mostra, de relance, se eu estou evoluindo ou não no nível atual.

**Como ganho e perco XP** (a cada review avaliado, por faixa da `final_score`; valores em `config/xp.php`):

| Resultado | XP |
|---|---|
| Acertei (ex.: nota ≥ 7) | **ganha** XP; quanto maior a nota, mais XP |
| Meio do caminho (ex.: nota de 5 a 6,9) | **neutro**, não ganha nem perde |
| Errei (ex.: nota < 5) | **perde** XP |

Ajustes:
- Dificuldade maior dá mais XP ao acertar e tira menos ao errar.
- Aprovar um PR bom sem inventar problema e encontrar um bug real (seção 5.6) dão um bônus pequeno.
- Exercícios do Modo Ensino dão pouco XP, e dominar um tópico dá um bônus. Errar exercício não tira XP, para não desanimar quem está aprendendo.
- Prova de nível: aprovação dá um bônus grande; reprovação não tira XP (o reforço obrigatório já é a consequência).

**Regras:**
- O XP é **por trilha e por nível**. Ao subir de nível, a barra recomeça do zero no nível novo.
- A barra não fica negativa: o mínimo é zero no nível atual. Perder XP nunca rebaixa de nível sozinho; rebaixamento segue a seção 8.4.
- **Barra cheia** é mais uma forma de liberar a prova de nível (seção 8.3), além do mínimo de reviews.
- Todo ganho e perda fica registrado, com o motivo, e alimenta um gráfico de XP ao longo do tempo no dashboard.
- O cálculo é feito em PHP.

**Como aparece:**
- **Tema neutro:** uma barra discreta "Progresso no nível", com a porcentagem.
- **Modo RPG:** a barra de experiência completa, com os números (ex.: 320/500 XP), a cor do tema e o título seguinte ao lado.
- Na tela de resultado de cada review: **"+40 XP"**, **"−20 XP"** ou **"0 XP (neutro)"**, com uma animação curta e o motivo.

### 8.9 Auditoria da própria ferramenta

Antes de confiar nas notas, preciso saber se a ferramenta avalia certo. O ideal seria um dev sênior conferir uma amostra. Sem alguém disponível, a auditoria é automática, seguindo a mesma regra: **quem escreve não revisa**.

**Auditoria por modelo independente:**
- Um comando (`php artisan audit:evaluations --sample=20`) e uma rotina periódica pegam uma amostra de reviews já avaliados.
- Para cada um, o **validador independente** (outro provedor) recebe o PR, o gabarito e o meu review, e avalia **sem ver a nota original**: problemas encontrados, falsos positivos, veredito e uma nota.
- O sistema compara em PHP a avaliação original com a da auditoria e calcula a **taxa de concordância** (ex.: mesma decisão de aprovado/reprovado e diferença de nota de até 1 ponto).
- Também audita uma amostra de **gabaritos**: o validador confere se o problema existe e se a explicação está certa.
- Resultado numa tela de auditoria: concordância geral, por nível e por domínio, e a lista de divergências para eu ler.
- Se a concordância ficar abaixo de um limite (ex.: 85%), o dashboard mostra um aviso de que os prompts de avaliação precisam de ajuste.

**Bugs reais como verdade conhecida:**
- Os PRs de bug real (seção 5.6) têm uma resposta certa que não veio de IA: a correção que aconteceu de verdade. Por isso, eles são o melhor conjunto de teste. A auditoria confere se o gabarito desses PRs bate com a correção original.

**Ferramentas externas (opcional, no modo Git):**
- Ferramentas de review automático de PR (ex.: o PR-Agent, que é open source e roda com chave própria) podem revisar os PRs do repositório de treino como uma **segunda opinião**. O sistema compara o que elas apontaram com o gabarito. Antes de integrar, conferir licença, custo e se funcionam com repositório privado.

**Calibração humana (quando houver alguém):** a tela de auditoria permite exportar uma amostra em Markdown para um dev sênior revisar e importar as notas dele, entrando na mesma taxa de concordância.

---

## 9. Arquitetura

A IA entra como **uma dependência externa**, igual a um gateway de pagamento: isolada atrás de uma interface.

```
Controller (Inertia)
   └─> Use Case (ex.: GeneratePullRequest, ValidateAnswerKey, SubmitReview, EvaluateReview,
                 StartLesson, AnswerExercise, TakeLevelExam, BuildProgressReport)
          ├─> LlmClient (interface)  ──> OllamaLlmClient / RemoteLlmClient (Prism)
          ├─> Services de métricas (cálculo em PHP puro, sem LLM)
          └─> Repositories (Eloquent)
```

Regras:
- **Controllers** só recebem a requisição, chamam o use case e retornam a página/resposta.
- **Use cases** orquestram: montam o pedido ao LLM, validam a resposta e persistem via repositories.
- **`LlmClient`** é uma interface no domínio; as implementações ficam na infraestrutura. Nos testes, uso um **fake**.
- **Cálculo de métricas** fica em classes próprias, testadas com testes unitários, sem depender do LLM.
- **Prompts de sistema** ficam em arquivos próprios (ex.: `resources/prompts/*.md`), com nível, domínio, tópico e linguagem como variáveis.
- **Respostas do LLM em JSON estruturado**, validadas antes de usar. JSON inválido: tentar de novo uma vez e depois falhar com erro claro.
- Geração, validação de gabarito e relatórios rodam em **filas (jobs)**.

### 9.1 Modo híbrido: local + API (gasto mínimo de tokens)

O sistema precisa **continuar funcionando quando eu estiver sem tokens**, e gastar o mínimo possível.

- Duas implementações de `LlmClient`: `OllamaLlmClient` (local, custo zero) e `RemoteLlmClient` (genérico, configurado por provedor: Gemini e Groq nos planos gratuitos, OpenRouter como segunda opção do validador e Claude opcional, desligado por padrão).
- **Limites dos planos gratuitos:** os limites por minuto e por dia de cada provedor ficam em `config/llm.php`. Num erro de limite (HTTP 429), o job espera e tenta de novo mais tarde, sem cair no local.
- Um **`LlmRouter`** decide o provedor por tarefa:

| Tarefa | Provedor padrão | Motivo |
|---|---|---|
| Gerar PR ou pergunta (todos os níveis e trilhas) + gabarito | Remoto principal (Gemini, plano gratuito) | problemas sérios e realistas exigem modelo forte |
| Validar gabarito | **Validador independente** (outro provedor) | quem escreve não revisa |
| Auditar avaliações e gabaritos (seção 8.9) | **Validador independente** (outro provedor) | quem escreve não revisa |
| Avaliar review | Local, com opção de usar a API | equilíbrio entre custo e qualidade |
| Avaliar aprofundamento e follow-up (`dev_3`) | Remoto principal (Gemini, plano gratuito) | exige conhecimento profundo |
| Gerar exercícios do Modo Ensino (com testes ocultos) | Remoto principal (Gemini, plano gratuito) | exercício e teste errados estragam o aprendizado |
| Resumo do erro, explicar conceito e corrigir exercícios | Local | uso frequente, menor risco |
| Gerar exercícios do Modo Leitura | Remoto principal (Gemini, plano gratuito) | código variado e correto; a resposta certa vem da execução |
| Conferir a descrição de referência do `explain_function` | **Validador independente** | quem escreve não revisa |
| Corrigir explicações do Modo Leitura | Local | compara com o comportamento real já conhecido |
| Texto dos relatórios | Local | só interpreta números já calculados |
| Extrair tecnologias do currículo | **Sempre local** | o currículo tem dados pessoais e nunca sai da máquina (LGPD) |
| Gerar e avaliar perguntas de nivelamento | Remoto principal (Gemini, plano gratuito) | recebe só a lista técnica, sem dados pessoais |

- Provedor de cada tarefa configurável no `.env` / `config/llm.php`.
- O roteador **bloqueia** configurações em que a tarefa de validar ou auditar usa o mesmo provedor e modelo da tarefa que gerou o conteúdo.
- Sem o validador independente disponível, PRs novos ficam em `validating` até ele voltar. O treino continua com os PRs já validados do banco.
- **Fallback:** se o remoto falhar (sem chave, timeout ou erro do servidor), usar o local e avisar na tela que a qualidade pode ser menor. Erro de limite (429) dentro de um job não cai no local: o job espera e tenta de novo mais tarde. Numa chamada fora de fila, o 429 também cai no local. A validação e a auditoria **nunca** caem para o gerador, em nenhum caso. Sem o remoto principal disponível, o sistema usa os PRs já validados do banco em vez de gerar novos.
- **Banco de PRs reaproveitáveis:** todo PR validado fica salvo. Antes de gerar, o sistema tenta reutilizar um PR que eu ainda não revisei com o nível, domínio e tópico desejados.
- **Geração em lote** via comando Artisan (ex.: `php artisan pull-requests:generate --level=dev_2 --domain=database --count=10`) para encher o banco quando eu tiver tokens sobrando.
- Ollama roda no `docker-compose` (com GPU) ou direto na máquina; URL no `.env`.

### 9.2 Entidades sugeridas

- `PullRequest` — título, descrição, diff, linguagem (padrão `php`), trilha (`main`/`ai`), nível, domínio, tópico, `has_issues`, `answer_key` (JSON oculto: problemas, linhas, porquê, gravidade, achados alternativos aceitáveis e, no `dev_3`, conceitos esperados), `validated_at`, status
- `Review` — pull_request_id, veredito, comentário geral, tempo gasto, métricas da seção 6, `final_score`, feedback
- `ReviewComment` — review_id, arquivo, linha, gravidade, texto, `matched_issue` (qual problema do gabarito ele acertou, se algum)
- `ConceptQuestion` — review_id, pergunta, minha resposta, nota
- `DeepDive` — review_id, texto do aprofundamento, nota de profundidade, feedback (só `dev_3`)
- `FollowUpQuestion` — deep_dive_id, pergunta, minha resposta, avaliação (só `dev_3`)
- `Lesson` — nível, domínio, tópico, explicação, status (`in_progress`, `mastered`)
- `MistakeSummary` — review_id (ou vários, no resumo consolidado), domínio, tópico, o que errei, por que importa, o que preciso saber, como reconhecer, superado? (sim/não)
- `Exercise` — lesson_id, tipo (`fix_code`, `complete_code`, `write_test`, `concept`), enunciado, código inicial, testes ocultos, gabarito oculto, minha resposta (texto ou código), resultado da checagem automática, correto?, número de tentativas, feedback
- `Review` também guarda a **ação** (`approve_and_merge`, `request_changes`, `comment`) e a consequência simulada exibida
- `ReadingExercise` — tipo (seção 4.0), construção, tamanho, dificuldade, código, entrada, pergunta, resposta certa (vinda da execução ou da descrição validada), rastreamento da execução (JSON, para o passo a passo), status
- `ReadingAttempt` — reading_exercise_id, minha resposta, correto, nota (nas explicações), feedback, tempo gasto, se foi aquecimento
- `ConceptChallenge` — trilha, nível, domínio, tópico, tipo (`concept` ou `scenario`), enunciado, gabarito oculto (para as perguntas da trilha Dev IA que não são PR)
- `TopicProgress` — trilha, nível, domínio, tópico, acertos, erros, nota média, última revisão, próxima revisão
- `LevelExam` / `LevelExamAttempt` — prova de nível, PRs usados, nota, data
- `ProgressReport` — período, números calculados (JSON), texto de análise
- `TrainingSettings` — trilha ativa, modo (`manual`/`recommended`), nível atual em cada trilha, dificuldade atual dentro do nível, domínios do modo foco, critérios de promoção e rebaixamento, pesos da nota, modo Git (ligado/desligado, provedor, repositório)
- `LevelChange` — trilha, nível anterior, nível novo, motivo (`promotion`/`demotion`/`placement`), data
- `UserProfile` — nome de exibição, avatar, tema visual (`neutral` ou `rpg`); o título é calculado a partir da posição na trilha
- `PlacementTest` — trilha, lista técnica extraída do currículo (JSON, sem dados pessoais), nível declarado, nível e ponto de partida definidos, motivo, data
- `PlacementQuestion` — placement_test_id, nível, domínio, origem (`resume` ou `fundamentals`), enunciado, gabarito oculto, minha resposta, correto?
- `SkillProfileSnapshot` — data, valor de cada uma das 8 áreas, origem (`placement`, `regular`, `level_exam`)
- `EvaluationAudit` — review_id (ou pull_request_id, na auditoria de gabarito), auditor (provedor e modelo, ou `human`), nota da auditoria, decisão, divergências (JSON), concordou (sim/não), data
- `XpTransaction` — trilha, nível, origem (review, exercício, aula dominada, prova), id da origem, quantidade (positiva, zero ou negativa), motivo, saldo depois (seção 8.8)
- `PullRequest` também guarda, no modo Git, o provedor e o número/URL do PR aberto no repositório de treino
- `PullRequest` também guarda o **escopo** (`isolated` ou `training_codebase`), os módulos do projeto envolvidos, a **origem** (`generated` ou `real_bug`) e o `real_bug_source_id` (seções 5.5 e 5.6)
- `CodebaseChange` — pull_request_id, arquivos alterados, aplicado em (registro de cada PR aprovado que foi aplicado ao projeto de treino)
- `RealBugSource` — link, projeto, licença, resumo do padrão do bug, domínio, tópico, vezes usado
- `AuthorSubmission` — exercise_id, branch, commits (JSON com mensagem e arquivos), URL do PR, título e descrição do PR, nota da branch, nota dos commits, nota do PR, feedback, tentativas (só no modo Git, seção 3.2.1)

---

## 10. Telas

1. **Dashboard de evolução** — gráficos e progresso para o próximo nível (seção 8.1), botão "Novo PR" (ou "Novo exercício de leitura", no nível `reading`) e botão "Aquecer".
2. **Modo Leitura** — código somente leitura com números de linha, a pergunta, a resposta e, se eu errar, o passo a passo da execução com os valores das variáveis.
3. **Review de PR** — descrição, diff com comentários por linha, gravidade, sugestão de correção e botões **Approve and merge**, **Request changes** e **Comment**, seguidos da consequência simulada.
4. **Pergunta de porquê** e, no `dev_3`, **aprofundamento + follow-up**.
5. **Resultado** — nota, métricas, gabarito, feedback em cada comentário.
6. **Modo Ensino** — tela estilo chat com explicação e exercícios, um por vez; nos exercícios de código, abre o **editor** com o código inicial, botão para rodar a checagem e enviar.
7. **Prova de nível** — PRs da prova e resultado comparado com tentativas anteriores.
8. **Relatórios** — lista de relatórios semanais e mensais, com exportação.
9. **Nivelamento** — envio do currículo (ou entrada manual), conferência da lista técnica extraída, 5 perguntas e resultado com o ponto de partida.
10. **Perfil de habilidades** — nome, avatar e gráfico de radar em octógono com camadas sobrepostas (seção 8.6).
11. **Configurações** — trilha (Principal ou Dev IA), modo (manual ou recomendado), nível, domínios do modo foco, modo Git, provedores de LLM, pesos da nota e critérios de promoção.

---

## 11. Plano de implementação

O projeto é construído em **11 features**, uma por vez. Cada feature tem um arquivo próprio em `docs/features/`, com objetivo, seções desta especificação que precisam ser lidas, etapas, o que **não** fazer, critérios de aceite e como testar manualmente. O estado atual fica em `docs/PROGRESS.md`, e a arquitetura e os padrões de código, no `CLAUDE.md`.

| # | Feature | Arquivo |
|---|---|---|
| 1 | Fundação: projeto, Docker e camada de LLM | `docs/features/01-foundation.md` |
| 2 | Geração e validação de PRs | `docs/features/02-pull-request-generation.md` |
| 3 | Review e avaliação | `docs/features/03-review-and-evaluation.md` |
| 4 | Modo Leitura | `docs/features/04-reading-mode.md` |
| 5 | Modo Ensino | `docs/features/05-teaching-mode.md` |
| 6 | Métricas, dashboard e relatórios | `docs/features/06-metrics-and-reports.md` |
| 7 | Níveis, prova de nível e Dev 3 | `docs/features/07-levels-and-dev3.md` |
| 8 | Nivelamento, perfil e tema | `docs/features/08-placement-and-profile.md` |
| 9 | Trilha Dev IA | `docs/features/09-ai-track.md` |
| 10 | Projeto de treino e bugs reais | `docs/features/10-training-codebase-and-real-bugs.md` |
| 11 | Modo Git | `docs/features/11-git-mode.md` |

Esta especificação é a **referência**: as features apontam para as seções daqui e não repetem tudo.

---

## 12. Padrões de código

- Código, nomes, comentários e commits **em inglês**.
- Nomes descritivos, como um humano escreveria. Nada de `$c`, `$x`, `$tmp`, `$data2`.
- Código limpo, **sem misturar responsabilidades**.
- `declare(strict_types=1);` em todos os arquivos PHP, com tipos de parâmetros e retorno sempre declarados.
- Commits pequenos e com mensagem clara.

## 13. Padrões de testes

- Aplicar **TDD**: teste primeiro, implementação depois.
- Testes limpos, simples e fáceis de explicar — sem "cara de IA", nem burros nem complexos demais.
- **Nenhum `if` dentro de teste**: um teste por condição.
- Usar `setUp` para preparar o cenário comum.
- **Feature tests** validam o fluxo completo (requisição → resposta → banco).
- **Unit tests** cobrem caminho feliz e caminho triste. O cálculo de métricas e os critérios de promoção precisam de cobertura completa.
- O nome do teste deve deixar claro o que ele verifica.
- Nunca chamar o LLM de verdade nos testes: usar o fake de `LlmClient`.

---

## 14. Fora do escopo (por enquanto)

- Login com múltiplos usuários (começa como uso pessoal, um usuário só).
- Outras linguagens além de PHP nos PRs gerados (feature futura, descrita na seção 15). Mesmo assim, **não deixar "PHP" fixo no código**: a linguagem é um campo do `PullRequest` (padrão `php`) e entra como variável nos prompts.
- Deploy em produção.
- Modo live code, para resolver problemas escrevendo código do zero (sugestão futura, descrita na seção 15).
- Personagem customizável com itens desbloqueáveis por título (sugestão futura, descrita na seção 15). O Modo RPG da seção 8.7 só tem títulos, cores, ícone, barra de experiência e animação.

---

## 15. Ideias futuras

Nada desta seção existe hoje. São registros para depois do núcleo do treino.

### 15.1 Troca de linguagem

Escolher a linguagem de estudo (ex.: C) e receber PRs, gabaritos, explicações e exercícios nela.

- A linguagem ativa fica nas configurações, e o histórico de progresso é separado por linguagem.
- Domínios e tópicos se adaptam (em C entram gerenciamento de memória, ponteiros e buffer overflow).
- O diff e o editor usam o realce de sintaxe da linguagem, e o `code-runner` ganha o compilador ou interpretador dela.
- A base já existe: a linguagem é um campo do `PullRequest` e entra como variável nos prompts.

### 15.2 Personagem e itens desbloqueáveis (Modo RPG)

Um personagem customizável que ganha itens conforme o título sobe.

- Os atributos são as 8 áreas do radar, e os itens são liberados por título ou por conquista em uma área.
- Descer de título não remove itens já liberados.
- Itens e regras de liberação ficam num arquivo de configuração.
- Fontes de arte possíveis: Liberated Pixel Cup (exige crédito aos autores), Kenney (CC0) e OpenGameArt (licença por arte). Conferir a licença de cada item e manter um `CREDITS.md`. Nada de personagens ou artes de obras de terceiros.

### 15.3 Live code

Resolver um problema do zero, com tempo, como num teste técnico.

- Enunciado com exemplos de entrada e saída, testes visíveis e ocultos, no mesmo editor do Modo Ensino.
- Além dos testes, a IA avalia legibilidade, complexidade e casos de borda.
- Dois tipos de problema: algoritmos e tarefas do dia a dia (um endpoint, um job, uma consulta).
- Os problemas podem ser gerados pela IA, com a validação que já existe para os exercícios. Plataformas externas dependem de API pública e dos termos de uso.
- Para outras linguagens, estender o `code-runner` ou usar o Judge0.

### 15.4 Front-end

Domínios de front-end (React, estado, acessibilidade, performance no navegador), com uma área nova no radar.
