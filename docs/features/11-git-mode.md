# Feature 11 — Modo Git

## Objetivo

Permitir fazer o review **no GitHub ou no GitLab de verdade**: o sistema abre os PRs num repositório de treino, eu reviso na interface real e o sistema lê o meu review pela API e segue o fluxo normal.

## Antes de começar

- Pré-requisito: features 1 a 10 concluídas. O repositório de treino é o projeto de treino da feature 10 (seção 5.5 da especificação).
- Leia em `docs/spec.md`: seção **3.2** (incluindo **3.2.1**), a seção **7** (Modo Ensino) e, em **9.2**, os campos de Git do `PullRequest` e do `TrainingSettings` e a entidade `AuthorSubmission`.
- **Consulte a documentação oficial** das APIs REST do GitHub e do GitLab para cada endpoint. Não suponha URLs, campos ou formatos.

## Etapas

1. **Contrato**
   - Interface `app/Contracts/GitHostingClient`: preparar repositório, abrir PR, buscar review (comentários com arquivo e linha, e ação), abrir PR de solução.
   - `tests/Fakes/FakeGitHostingClient`.
2. **Implementações**
   - `app/Infrastructure/Git/GitHubClient` e `app/Infrastructure/Git/GitLabClient` com o cliente HTTP do Laravel.
   - Token, provedor e repositório no `.env` e em `config/git.php`.
3. **Banco e configurações**
   - Migration com os campos de Git no `PullRequest` (provedor, número e URL) e no `TrainingSettings` (ligado/desligado, provedor, repositório).
   - Opção na tela de configurações.
4. **Publicar o PR**
   - Na branch principal, commit com os arquivos no estado `before`; numa branch nova, commit com o estado `after`; abrir o PR (ou merge request) com título e descrição.
   - **O gabarito nunca vai para o repositório.** Teste conferindo tudo o que é enviado ao fake.
5. **Ler o review**
   - Botão "Já revisei, buscar review" e um comando `php artisan git:fetch-reviews`.
   - Converter comentários e ação do GitHub/GitLab em `Review` e `ReviewComment` e seguir o fluxo: consequência simulada, pergunta de porquê, avaliação e Modo Ensino.
6. **Lado do autor nos exercícios** (seção 3.2.1)
   - Com o modo Git ligado, os exercícios de código do Modo Ensino viram tarefas no repositório de treino: o sistema cria a branch base com o código do exercício e mostra as instruções.
   - **Eu** crio a branch, faço os commits, dou push e abro o PR. O sistema não faz nada disso por mim.
   - Botão "Enviar solução": busca o PR pela API, pega o código da minha branch e roda os testes ocultos no `code-runner`.
   - `AuthorWorkflowEvaluator` (PHP, `app/Services/Git`): nome da branch e formato Conventional Commits por regex, com os tipos permitidos em `config/git.php`; quantidade e tamanho dos commits.
   - LLM (tarefa de corrigir exercícios, local): se as mensagens descrevem bem a mudança e se o título e a descrição do PR estão claros.
   - Model `AuthorSubmission` com as notas e o feedback. Posso corrigir com um novo commit e enviar de novo.
   - Notas do lado do autor no resultado do exercício e numa seção própria do dashboard.
   - Contador de PRs abertos como autor no perfil (seção 8.6).

7. **Segunda opinião externa (opcional)** (seção 8.9)
   - Só depois de tudo acima funcionando, e só se eu confirmar: integrar uma ferramenta de review automático de PR (ex.: PR-Agent, open source, com chave própria) no repositório de treino.
   - O sistema lê o que ela apontou e compara com o gabarito, registrando como uma `EvaluationAudit` com o nome da ferramenta como auditor.
   - **Pergunte** antes: qual ferramenta, custo e se ela funciona com repositório privado.

## Fora do escopo

- Webhooks (a busca é manual ou por comando).
- Qualquer mudança no fluxo interno de review, que continua sendo o padrão.

## Critérios de aceite

- [ ] Com o modo Git desligado, nada muda no fluxo (testado).
- [ ] Publicar um PR cria as duas versões do código e abre o PR (testado com fake).
- [ ] Nada do gabarito é enviado ao provedor (testado).
- [ ] Comentários e ação do GitHub e do GitLab viram `Review` e `ReviewComment` corretos (um teste por provedor, com respostas de exemplo da documentação oficial).
- [ ] Com o modo Git ligado, o exercício de código cria a branch base e espera o meu PR; com ele desligado, continua no editor do app (testado).
- [ ] A validação de branch e de Conventional Commits é feita em PHP, com um teste para cada caso válido e inválido (tipo desconhecido, sem dois-pontos, escopo, descrição vazia, mensagem longa demais).
- [ ] O código da minha branch passa pelos testes ocultos no `code-runner` (testado com fakes).
- [ ] Reenviar depois de um novo commit gera uma nova avaliação (testado).

## Como testar manualmente

1. Criar um repositório privado de treino e um token com o mínimo de permissões necessárias.
2. Ligar o modo Git, gerar um PR e conferir que ele apareceu no GitHub/GitLab.
3. Revisar lá, clicar em "Já revisei, buscar review" e seguir o fluxo.
4. Reprovar de propósito, ir para um exercício de código e fazer o fluxo de autor no terminal: branch, commit com uma mensagem fora do padrão, push e PR.
5. Clicar em "Enviar solução", ver o feedback, corrigir com um novo commit no padrão e enviar de novo.
