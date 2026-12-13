# Estado atual

Resumo do que está pronto, do que falta e das decisões que se afastam da [especificação](spec.md) ou a completam.

## Features

| # | Feature | Situação |
|---|---|---|
| 1 | Fundação: projeto, Docker e camada de LLM | concluída |
| 2 | Geração e validação de PRs | concluída |
| 3 | Review e avaliação | concluída |
| 4 | Modo Leitura | concluída |
| 5 | Modo Ensino | concluída |
| 6 | Métricas, dashboard e relatórios | concluída |
| 7 | Níveis, prova de nível e Dev 3 | concluída |
| 8 | Nivelamento, perfil e tema | concluída |
| 9 | Trilha Dev IA | concluída |
| 10 | Projeto de treino e bugs reais | concluída |
| 11 | Modo Git | concluída, falta o teste com um repositório real |
| 12 | Exercícios com andaime (blocos, lacunas, esqueleto e editor livre) | concluída |
| 13 | Técnicas de aprendizado com comprovação | concluída |

**Fora do Modo Git, por enquanto:** a segunda opinião de uma ferramenta externa (seção 8.9 da especificação). É opcional e depende de escolher a ferramenta e o custo.

## Decisões

### IA

- **Orçamento zero.** Nenhuma tarefa depende de API paga: Gemini gera, Groq valida (os dois em planos gratuitos) e Ollama cuida das tarefas locais. A API do Claude é opcional.
- **O Groq julga o review, explica conceitos e corrige exercícios,** no lugar do modelo local previsto na seção 9.1. Nos testes com provedores reais, o `qwen2.5:7b` ensinou um conceito errado, e o Groq julgou melhor as explicações.
- **O validador avalia as respostas do nivelamento.** O Gemini chegou a escrever um gabarito errado, e o mesmo modelo corrigiria as respostas com base nele.
- **A auditoria usa um terceiro provedor (OpenRouter),** porque confere avaliações feitas pelo Groq.
- **O gerador cita o trecho de código e o PHP acha as linhas.** LLMs erram a contagem de linhas.
- **Fallback só para falhas conhecidas do provedor.** Erros de configuração aparecem. Na fila, o limite de uso faz o job esperar em vez de cair para o modelo local.

### Review (feature 3)

- Um problema só conta como encontrado com a linha certa **e** a explicação certa. Há uma pequena tolerância de linhas.
- Ao casar um comentário, o trecho exato vence a tolerância. Sem isso, um comentário errado ao lado de um problema não descontava nada.
- O tempo é medido, mas não pesa na nota por padrão.
- Pesos e nota mínima ficam em `config/scoring.php`.

### Níveis (feature 7)

- A prova tem um núcleo em 6 domínios diferentes e uma parte adaptativa nos tópicos mais fracos. Os 12 domínios se completam ao longo das tentativas.
- Os reviews da prova não mexem na dificuldade nem no rebaixamento.
- Reprovar cria aulas de reforço, e a prova só volta a abrir depois delas.
- Antes de rebaixar, a dificuldade cai para 1. O nível só desce se o desempenho continuar baixo.

### Perfil, XP e nivelamento (feature 8)

- O radar dá mais peso aos resultados recentes e às provas de nível. Área sem resultado fica vazia.
- O XP vale para o nível atual e recomeça a cada troca de nível. Reviews de prova não dão nem tiram XP.
- As regras de nivelamento são calculadas em PHP: acertar a maioria define o nível; errar abre uma rodada do nível abaixo.
- A extração do currículo recusa campos além de tecnologia e tempo de experiência, e uma resposta inválida nunca vai para o log.

### Trilha Dev IA (feature 9)

- Nível, dificuldade, XP e provas são separados por trilha.
- O LLM diz quais pontos do gabarito a resposta cobriu; a nota é calculada em PHP. Uma afirmação errada limita a nota da resposta.
- A prova de nível da trilha usa só PRs, sem perguntas conceituais.

### Exercícios com andaime (feature 12)

- O formato do exercício depende do nível e dos últimos resultados. Três acertos seguidos e sem ajuda sobem um formato; dois erros seguidos oferecem um mais fácil, sem impor.
- Cada bloco falso é executado no `code-runner` antes de entrar no exercício: ele precisa mesmo quebrar a solução.
- Para dominar o tópico, o exercício de código conta só se for resolvido sem ajuda e no formato do nível ou em um mais difícil.

### Técnicas de aprendizado (feature 13)

- A repetição espaçada começa no erro, com intervalos de 1, 3, 7, 14 e 30 dias. Um erro com "tenho certeza" volta já no próximo PR.
- O próximo PR segue esta ordem: revisão vencida, no máximo dois seguidos do mesmo domínio e, por fim, preferência pela área mais fraca do radar.
- O domínio e o tópico do PR ficam escondidos até o envio do review. A prova de nível é a exceção.
- Veredito certo com explicação errada não aprova o review.
- O checklist do review some conforme o nível e os acertos.

### Projeto de treino e Git (features 10 e 11)

- Um PR aprovado só é aplicado ao projeto de treino se os arquivos ainda estiverem como eram quando ele foi escrito.
- Um bug real só entra quando é do tópico pedido, e o link da fonte aparece só depois do review.
- O token do Modo Git pertence a uma segunda conta, porque o GitHub não deixa ninguém aprovar o próprio PR.
- O PR só é aberto no provedor quando o usuário pede, para não encher o repositório de treino.
- O GitHub e o GitLab não têm campo de gravidade: ela vem de um prefixo no comentário e, sem ele, vale `major`. A explicação e a confiança são pedidas no app; pelo comando `git:fetch-reviews`, ficam vazias.
- No modo Git, o exercício vai sempre no editor livre. Blocos, lacunas e esqueleto saem da solução, e a solução nunca vai para o repositório.
- Um exercício já começado no editor termina no editor.
- Reenviar o PR com o mesmo código não gasta tentativa: só reavalia a branch, os commits e a descrição.
- As notas de autor não entram na nota do review nem no domínio do tópico.

### Ambiente

- `vendor/` e `node_modules/` ficam em volumes do Docker: lidos da pasta do Windows, cada requisição levava de 2 a 5 segundos.
- O banco é PostgreSQL, pelo suporte a `jsonb` para gabaritos e métricas.

## Limitações conhecidas

- O Modo Ensino foi testado com provedores reais peça por peça, mas não de ponta a ponta.
- Os prompts de aprofundamento do Dev 3 e os da auditoria só rodaram com fakes.
- O Modo Git só foi testado com fakes e com respostas de exemplo da documentação do GitHub e do GitLab.
- No Modo Git, o tempo do review conta desde a abertura do PR, até um dia, e não só o tempo ativo.
- A importação de bugs reais só foi testada com fakes, e o projeto não traz nenhum bug importado.
- Parte dos PRs gerados é rejeitada pelo validador, e o sistema gera outro, até o limite de tentativas.
