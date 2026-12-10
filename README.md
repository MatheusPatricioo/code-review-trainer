# Code Review Trainer

Ferramenta para treinar **code review de verdade**. Hoje a IA já escreve boa parte do código, então o desenvolvedor precisa saber ler, entender e questionar código com problemas reais.

A ideia é que quem treina com consistência **suba de nível de verdade**: do Dev 1 para o Dev 2, e do Dev 2 para o Dev 3. Além disso, uma trilha separada, a **Dev IA**, treina os conceitos de IA que o mercado cobra hoje.

A especificação completa está em [`docs/spec.md`](docs/spec.md).

![Como funciona](docs/media/code-review-trainer.gif)

*A IA escreve o PR, você revisa e aponta o bug, e sua revisão é validada.*


## Stack

- **Back-end:** PHP 8.3+ com Laravel
- **Front-end:** React via Inertia.js
- **IA:** Prism, em modo híbrido: **Ollama** (modelo local na GPU, como o Qwen 2.5 Coder 7B) para o uso do dia a dia e **API do Claude** onde a qualidade faz diferença
- **Front:** visualizador de diff, **Monaco Editor** (o editor do VS Code) para os exercícios de código e **Recharts** para os gráficos de evolução
- **Execução dos exercícios:** container Docker isolado, sem rede e com limite de tempo e memória
- **Testes e ambiente:** PHPUnit e Docker

## Como funciona

1. A IA gera um PR realista (diff + descrição) com um gabarito oculto, que é **validado** por uma segunda revisão antes de ir para o treino.
2. Eu reviso: comento linhas explicando o porquê, marco a gravidade, sugiro a correção e finalizo como no GitHub, com **Approve and merge**, **Request changes** ou **Comment**.
3. O sistema mostra a **consequência simulada**: se eu mergear um PR com bug, aparece um incidente de produção; se eu bloquear um PR correto, aparece o custo disso; se eu pedir mudança, o autor responde no PR.
4. A IA faz uma **pergunta de porquê** para confirmar que eu entendi, e não chutei.
5. A IA avalia com rigor: só conta acerto com a linha certa e a explicação certa; apontar problema que não existe tira ponto.
6. Se eu errar, entra o **Modo Ensino**:
   - primeiro vem um **resumo do erro**: o que eu errei, por que isso importa, o que eu preciso saber e como reconhecer da próxima vez;
   - depois, a explicação do conceito e exercícios, um de cada vez. No review eu só leio e explico, mas aqui eu **escrevo código** num editor: corrijo o trecho, completo o que falta ou escrevo um teste. A solução é checada com sintaxe, testes ocultos e avaliação da IA;
   - os exercícios começam mais leves e sobem até a dificuldade original, e o último passo é um PR novo do mesmo tópico e nível daquele em que eu errei.

## Modo Git: os dois lados do PR

Opcionalmente, tudo pode acontecer **no GitHub ou no GitLab de verdade**, num repositório de treino:

- **Revisor:** o sistema abre o PR como se fosse de um colega. Eu reviso na interface real, com comentários por linha e Approve, Request changes ou Comment. Depois volto ao app, que lê meu review pela API e mostra a nota, a consequência simulada e o que eu deixei passar. O gabarito fica só no app.
- **Autor:** quando eu erro e vou para os exercícios de código, **eu mesmo** faço o fluxo: crio a branch, faço `git add` e `git commit` seguindo o **Conventional Commits** (ex.: `fix(orders): validate id type before charging`), dou push e abro o PR com título e descrição. O sistema roda os testes na minha branch e avalia também o nome da branch, as mensagens de commit e a descrição do PR.

Sem o modo Git, o mesmo fluxo roda dentro do app, numa tela parecida com a do GitHub e no editor de código.

## Conteúdo

Nada de erro bobo e óbvio. Os PRs cobrem problemas reais de programador, divididos em domínios:

- **Fundamentos:** recursão, complexidade, estruturas de dados, tipos, tratamento de erros, casos de borda
- **Design:** responsabilidades misturadas, acoplamento, SOLID, arquitetura em camadas
- **Banco de dados:** modelagem (por que tabela e não coluna), relacionamentos, chaves estrangeiras, índices, transações, locks, migrations, N+1
- **Segurança:** autenticação, JWT, autorização, SQL injection, XSS, CSRF, mass assignment, segredos
- **APIs e HTTP:** status codes, idempotência, paginação, validação, timeouts e retries
- **Arquitetura:** design patterns (e quando não usar), Clean Architecture, DDD, monolito modular vs microsserviços, eventos, CQRS
- **Filas, concorrência e programação paralela:** jobs, retries, idempotência, dead letter, batches, processos vs threads, corrotinas no Hyperf/Swoole, Octane, race conditions, locks, deadlocks
- **Docker:** Dockerfile, camadas, multi-stage, volumes, variáveis de ambiente, healthcheck
- **CI/CD:** pipelines no GitHub Actions e GitLab CI, testes no pipeline, segredos, deploy, rollback, migrations no deploy
- **Performance, testes e observabilidade**

**Todos os domínios aparecem desde o Dev 1**, de forma mais leve, porque fila, job, Docker e arquitetura são coisas do dia a dia. Nos níveis acima, eles ficam mais sutis e profundos.

Cerca de um quarto dos PRs não tem erro nenhum, e há trechos que parecem errados mas estão certos. Assim eu treino também a não apontar problema onde não existe.

## Realismo

- **Projeto de treino persistente:** os PRs são mudanças numa aplicação fictícia que cresce a cada PR correto aprovado, com um `ARCHITECTURE.md` de convenções. Assim aparecem os problemas que só um reviewer que conhece o sistema pega: quebrar outro módulo, fugir da arquitetura, duplicar algo que já existe. Durante o review, dá para abrir qualquer arquivo do projeto.
- **Bugs reais:** parte dos PRs recria padrões de bugs que aconteceram de verdade em projetos open source. No resultado, aparece o link da fonte.
- **Tempo:** o sistema mede quanto eu levo em cada review e compara com um tempo de referência calculado pelo tamanho do PR. No começo isso não entra na nota, para não incentivar pressa; depois pode ter um peso pequeno, mas só a favor e só em review aprovado. O dashboard mostra se eu estou ficando mais rápido sem perder precisão.
- **Julgamento:** a nota não mede só se eu achei o bug, mas também se eu priorizei o que importa, se não enchi o PR de detalhes de estilo, se meus comentários dizem o que fazer e se eu soube aprovar um PR bom.

Também existe o **modo foco**: escolho um ou mais domínios (ex.: só arquitetura e CI/CD) e treino só eles, no meu nível.

## Níveis

- **Leitura** (primeiro degrau): antes de revisar, aprender a **ler e rastrear código**, ou seja, dizer exatamente o que uma função faz, linha por linha, sem depender do nome dela. Exercícios como "o que esta função retorna para esta entrada?", "qual o valor desta variável na linha 12?" e "explique o que esta função faz" (com o nome escondido). A resposta certa vem de **rodar o código de verdade**, e, quando eu erro, aparece o passo a passo da execução com o valor das variáveis. As funções começam com 5 linhas e vão crescendo, passando por loops, funções de array, Collections, recursão, closures e exceções. Também dá para "aquecer" com 5 exercícios de leitura em qualquer nível.
- **Dev 1** (estagiário e júnior): a base sólida que um júnior precisa para virar pleno. Um problema principal por PR, mas nunca trivial.
- **Dev 2** (pleno e sênior): PRs maiores, bugs sutis, segurança, performance, modelagem e arquitetura.
- **Dev 3** (especialista): além de achar o problema e propor a solução, preciso **aprofundar o contexto**, explicando os conceitos por trás e respondendo até 3 perguntas de follow-up da IA, como numa entrevista técnica.

Dois modos:
- **Manual:** escolho o nível e ele fica fixo.
- **Recomendado (adaptativo):** começo no nível do nivelamento (ou no que eu escolher), com exercícios mais leves dele. A dificuldade sobe quando eu acerto e desce quando eu erro seguido. Subo de nível quando cumpro todos os critérios (média alta, nenhum domínio fraco, poucos falsos positivos e aprovação na prova de nível). Se eu ficar muito tempo travado, desço um nível para reforçar a base, com um resumo do que preciso melhorar para voltar.

**Ninguém precisa passar pelos níveis abaixo do seu.** Um sênior começa no nível dele pelo nivelamento ou escolhendo o nível. Os contadores do perfil são só estatística, nunca pré-requisito.

**Prova de nível:**
- Libera depois de um número mínimo de reviews no nível, ou antes, se eu estiver indo muito bem. Também posso pedir a prova antecipada a qualquer momento.
- Tem sempre o mesmo tamanho, para não virar punição. Uma parte fixa cobre todos os domínios e serve para comparar a evolução entre provas. A outra parte se adapta e cai nos tópicos em que eu mais erro.
- Passei → subo na hora. Reprovei → faço o reforço no Modo Ensino desses tópicos antes de tentar de novo.

## Nivelamento pelo currículo

Para um sênior não começar fazendo exercício básico, existe um **nivelamento** opcional no início:

1. Envio meu currículo (ATS). Ele é lido **localmente**, e só as **tecnologias e o tempo de experiência** são aproveitados. Nome, contato e outros dados pessoais são descartados, e o arquivo é apagado logo em seguida, respeitando a **LGPD**. Confiro a lista extraída antes de seguir, e só ela vai para a API.
2. A IA faz **5 perguntas** no nível que o currículo indica, misturando as tecnologias que declarei com fundamentos que todo mundo responde.
3. Se eu acertar a maioria, começo naquele nível. Se errar, ela faz mais 1 ou 2 perguntas do nível abaixo, até achar onde eu realmente estou.
4. O resultado vira a **linha de base** da minha evolução.

Quem preferir pode pular o nivelamento e escolher o nível na mão.

## Trilha Dev IA

Uma trilha separada, focada só em **IA aplicada ao desenvolvimento**, com perguntas conceituais, cenários (ex.: "aqui é tool calling ou RAG? Por quê?") e PRs com código que integra IA.

Cobre LLMs, prompts, tool calling, agentes, RAG, arquivos MD de instrução para agentes (como `CLAUDE.md`), agentes de código, MCP, evals, custo, segurança (como prompt injection) e onde a IA entra na arquitetura.

Ela tem três etapas: **fundamentos**, **aplicado** e **arquitetura**, com progresso e métricas próprios. A lista de tópicos fica num arquivo de configuração, para ser atualizada sem mexer no código.

## Medição da evolução

- **Perfil de habilidades:** uma página com meu nome, meu avatar e um **gráfico de radar em octógono**, inspirado no gráfico de mapas do CS2. Cada ponta é uma área (fundamentos, design de código, arquitetura, banco, segurança, concorrência e filas, infra e CI/CD, IA), e a área colorida cresce conforme eu evoluo. Dá para sobrepor o resultado do nivelamento ou de um mês atrás, para ver o quanto cresci. Abaixo do gráfico, **contadores** do que já fiz, por nível: reviews feitos e aprovados (ex.: "Dev 2: 10 reviews, 8 aprovados"), provas de nível, exercícios, tópicos dominados, bugs reais encontrados e PRs abertos como autor.
- **Título ao lado do nome**, que sobe com a minha evolução: Iniciante, Estagiário, Júnior, Pleno, Sênior e Especialista. O visual padrão é neutro e profissional, e um botão **"Modo RPG"** ativa uma estética de jogo, com títulos próprios (Novato, Aprendiz, Escudeiro, Guerreiro, Mestre e Lendário), cores e ícone.
- **Barra de experiência:** ganho XP quando acerto um review, fico neutro quando vou mais ou menos e perco XP quando erro. Dificuldade maior vale mais. Errar exercício no Modo Ensino não tira XP, para não desanimar. A barra é do nível atual, recomeça ao subir e, quando enche, libera a prova de nível. No tema neutro ela aparece como "Progresso no nível"; no Modo RPG, como barra de XP completa, e cada resultado mostra "+40 XP", "−20 XP" ou "0 XP".
- **Dashboard** com nota ao longo do tempo, desempenho por domínio, detecção vs falsos positivos, top 5 tópicos mais fracos e progresso para o próximo nível.
- **Prova de nível** periódica, com dificuldade fixa, para medir a evolução real.
- **Relatórios** semanais e mensais, exportáveis, com o que melhorou e o que treinar a seguir.
- **Meus erros:** todos os resumos de erro ficam salvos, mostrando o que já superei e o que ainda se repete.
- **Repetição espaçada:** tópicos já dominados voltam de tempos em tempos para eu não esquecer.

## Quem escreve não revisa

O modelo que gera um PR, um gabarito ou um exercício **nunca** é o mesmo que valida. A validação é feita por um **validador independente**, de outro provedor de IA, e o sistema se recusa a validar se os dois estiverem configurados iguais. Os exercícios de código também são conferidos rodando: os testes precisam falhar com o código errado e passar com a solução.

Para saber se a própria ferramenta avalia certo, existe uma **auditoria**: o validador independente reavalia uma amostra dos meus reviews sem ver a nota original, e o sistema mostra a taxa de concordância e as divergências. Os PRs de bug real servem de verdade conhecida, porque a correção deles aconteceu de verdade. Quando houver um dev sênior disponível, dá para exportar uma amostra para ele revisar e importar as notas dele.

## Funciona mesmo sem tokens

- O modelo local cuida das tarefas frequentes: explicar conceitos, corrigir exercícios e escrever o texto dos relatórios.
- A API do Claude fica para gerar PRs, validar gabaritos e avaliar o aprofundamento do Dev 3.
- Todo PR validado fica salvo e é reaproveitado. Dá para gerar vários em lote quando sobrar token.
- Sem API ou sem créditos, o sistema usa só o modelo local e os PRs já salvos no banco.

## Como construir

O projeto é construído em **11 features**, uma por vez, com TDD.

```
CLAUDE.md                  regras de trabalho, arquitetura e padrões (lido automaticamente)
docs/spec.md               especificação completa (referência)
docs/PROGRESS.md           memória do projeto: status, etapa atual e decisões
docs/features/
  01-foundation.md                 Fundação: projeto, Docker e camada de LLM
  02-pull-request-generation.md    Geração e validação de PRs
  03-review-and-evaluation.md      Review e avaliação
  04-reading-mode.md               Modo Leitura
  05-teaching-mode.md              Modo Ensino
  06-metrics-and-reports.md        Métricas, dashboard e relatórios
  07-levels-and-dev3.md            Níveis, prova de nível e Dev 3
  08-placement-and-profile.md      Nivelamento, perfil e tema
  09-ai-track.md                   Trilha Dev IA
  10-training-codebase-and-real-bugs.md   Projeto de treino e bugs reais
  11-git-mode.md                   Modo Git
```

Cada feature diz o que ler na especificação, as etapas, o que **não** fazer, os critérios de aceite e como testar manualmente. Ao terminar uma feature, o Claude Code registra tudo no `docs/PROGRESS.md` e para. Assim dá para limpar o terminal e começar a próxima sem perder contexto.

Para começar cada feature, depois de limpar o terminal:

```
Leia o CLAUDE.md e o docs/PROGRESS.md e implemente a feature 01 (docs/features/01-foundation.md).
Me mostre o plano antes de começar.
```

Trocando o número e o arquivo a cada feature.

## Ideias futuras

> Estas features **não fazem parte do escopo atual**. Ficam registradas aqui para serem implementadas depois.

### Troca de linguagem

Hoje os PRs são gerados em **PHP**. No futuro, quero poder escolher a linguagem que estou estudando, por exemplo **C**, e a partir daí o sistema passa a gerar PRs, gabaritos, explicações e exercícios nessa linguagem.

Ideia de como funcionaria:
- Uma opção nas configurações (ou no dashboard) para escolher a linguagem ativa.
- Cada `PullRequest` já guarda a linguagem em que foi gerado, então PRs de linguagens diferentes convivem no banco.
- Os domínios e tópicos se adaptam à linguagem (ex.: em C entram gerenciamento de memória, ponteiros, buffer overflow).
- O histórico de progresso fica separado por linguagem.
- O diff e o editor de código usam o realce de sintaxe da linguagem escolhida.
- O container que roda os exercícios passa a ter o compilador ou interpretador da linguagem.

Para facilitar essa feature, desde já a linguagem **não fica fixa no código**: ela é um campo do `PullRequest` (padrão `php`) e entra como variável nos prompts.

### Personagem e itens desbloqueáveis (Modo RPG)

Uma evolução do Modo RPG: além da foto do avatar, um **personagem customizável** que ganha itens conforme eu subo de título.

Ideia de como funcionaria:
- Uma aba **"Personagem"** no perfil, com o boneco e os **atributos**. Os atributos são as 8 áreas do gráfico de radar (fundamentos, arquitetura, banco, segurança etc.), então o personagem reflete o meu conhecimento de verdade.
- **Itens liberados por título**: armaduras, armas, capas e acessórios que só aparecem quando eu chego a um título (ex.: uma espada que só libera no Guerreiro, que equivale ao Pleno). Quem já está no Sênior tem muita coisa liberada.
- Alguns itens também podem ser liberados por conquista em uma área (ex.: um escudo ao dominar Segurança).
- Eu escolho quais itens equipar e monto o visual do meu personagem.
- Se eu descer de título, os itens que já liberei continuam comigo.
- Os itens e as regras de liberação ficam num arquivo de configuração, para eu adicionar novos sem mexer no código.

Fontes de arte livres que dá para usar:
- **Liberated Pixel Cup (LPC)**: sprites de personagem em camadas (corpo, roupa, armadura, armas), feitos justamente para montar um boneco e equipar itens. É livre, mas exige **dar crédito aos autores** (licenças como CC-BY-SA e GPL).
- **Kenney** (kenney.nl): pacotes em **domínio público (CC0)**, sem precisar de crédito.
- **OpenGameArt** (opengameart.org): muita coisa disponível, mas cada arte tem a sua licença.

Antes de usar qualquer arte, conferir a licença de cada item e manter um arquivo `CREDITS.md` com os autores. Nada de personagens ou artes de obras de terceiros (anime, jogos).

Como dá bastante trabalho de front e de arte, a sugestão é implementar isso **depois** que o núcleo do treino estiver funcionando.

### Live code

Um modo para **programar na hora**, além de revisar: clico em "Gerar", aparece um problema e eu escrevo a solução do zero, com tempo, como num teste técnico ou numa entrevista de live coding.

Ideia de como funcionaria:
- O problema aparece com enunciado, exemplos de entrada e saída e um tempo sugerido.
- Escrevo a solução no mesmo editor Monaco do Modo Ensino e rodo contra testes visíveis e ocultos.
- No fim, a IA avalia a solução além dos testes: legibilidade, complexidade, casos de borda e se a solução é limpa.
- Dois tipos de problema: **algoritmos** (estilo maratona de programação) e **problemas do dia a dia** (criar um endpoint, um job, uma consulta), no nível em que eu estou.
- O resultado entra nas métricas e no perfil de habilidades.

De onde podem vir os problemas:
- **Gerados pela própria IA**, com testes ocultos, reaproveitando a geração e validação que já existem para os exercícios. É o caminho com menos dependências.
- **Plataformas de problemas**, como o beecrowd (antigo URI Online Judge). Antes, conferir se a plataforma tem uma API pública e se os termos de uso permitem integrar. Até onde sei, várias plataformas desse tipo não oferecem API oficial.
- Para **executar o código** em várias linguagens, dá para usar o **Judge0**, uma API de execução de código que é open source e pode rodar no próprio Docker. Ou estender o `code-runner` que já existe.

Esta é uma melhoria para um futuro mais distante, sem previsão.

### Front-end

Hoje o treino é focado em back-end. No futuro, dá para criar domínios de front-end (React, estado, acessibilidade, performance no navegador). Quando isso existir, o front vira uma área nova no gráfico de radar do perfil.
