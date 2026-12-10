# Feature 10 — Projeto de treino e bugs reais

## Objetivo

Deixar o review mais próximo do trabalho de verdade, que é o que separa o review de pleno do review de sênior:
- um **projeto de treino persistente**, que cresce, para os PRs terem contexto e existirem problemas que só se veem conhecendo o sistema;
- **bugs reais adaptados** de correções públicas em projetos open source, para os erros não terem "cara de plantado".

## Antes de começar

- Pré-requisito: features 1 a 9 concluídas.
- Leia em `docs/spec.md`: seções **5.4**, **5.5** e **5.6**, a seção **8.6** (contadores) e, em **9.2**, os campos novos do `PullRequest` e as entidades `CodebaseChange` e `RealBugSource`.

## Etapas

1. **Projeto de treino**
   - Criar a aplicação fictícia e original da seção 5.5 numa pasta própria do repositório (ex.: `training-codebase/`), com os módulos, testes e um `ARCHITECTURE.md` com as convenções. Ela não é instalada nem executada pela aplicação principal; é só conteúdo.
   - **Pergunte** qual domínio de negócio eu prefiro antes de criar (a sugestão é uma plataforma de pedidos).
   - Uma cópia de trabalho em `storage/app/training-codebase`, que é o estado atual do projeto.
2. **Campos novos no `PullRequest`**
   - Escopo (`isolated`/`training_codebase`), módulos envolvidos, origem (`generated`/`real_bug`), `real_bug_source_id`.
3. **Geração com contexto**
   - `CodebaseContextBuilder` (PHP): monta o contexto com o `ARCHITECTURE.md` e só os arquivos dos módulos envolvidos, com um limite de tamanho configurável.
   - Variação do prompt de geração para PRs do projeto, incluindo os problemas de contexto da seção 5.5 (convenção violada, quebra de outro módulo, duplicação, inconsistência).
   - Proporção de PRs do projeto vs isolados por nível, configurável (ex.: mais do projeto no `dev_2` e no `dev_3`).
   - A validação de gabarito recebe o mesmo contexto.
4. **O projeto cresce**
   - PR correto aprovado no review → as mudanças são aplicadas à cópia de trabalho e registradas em `CodebaseChange`.
   - PRs com erro nunca são aplicados.
   - Comando para reiniciar o projeto ao estado original.
5. **Navegador de arquivos no review**
   - Na tela de review dos PRs do projeto: árvore de arquivos, visualização de qualquer arquivo e do `ARCHITECTURE.md`.
6. **Bugs reais**
   - Model `RealBugSource`.
   - Comando `php artisan real-bugs:import {arquivo}` que lê uma lista de links que eu escolho (commits de correção, issues ou avisos de segurança públicos). **Pergunte** como prefere montar essa lista antes de implementar a importação. Como a aplicação pode não ter acesso livre à internet, aceite também que eu cole o conteúdo da correção num arquivo local.
   - LLM resume o padrão do bug e classifica domínio e tópico.
   - Geração de PR com origem `real_bug`: a IA recria o **padrão** do bug no projeto de treino, sem copiar o código original.
   - Proporção configurável (ex.: 20%). Passa pela validação de gabarito normal.
   - Tela de resultado: "Este bug aconteceu de verdade", com o projeto e o link.
7. **Bugs reais na auditoria** (seção 8.9)
   - Os PRs de bug real entram na auditoria como verdade conhecida: o validador independente confere se o gabarito bate com a correção original da fonte.
   - Mostrar na tela de auditoria a concordância separada para PRs de bug real.
8. **Contador no perfil**
   - Contador de bugs reais encontrados no perfil (seção 8.6).

## Fora do escopo

- Modo Git (feature 11). Mas deixe o projeto de treino pronto para virar o repositório de treino.
- Executar o projeto de treino ou rodar os testes dele.

## Critérios de aceite

- [x] O contexto enviado ao LLM tem o `ARCHITECTURE.md` e só os arquivos dos módulos envolvidos, respeitando o limite (testado).
- [x] PR correto aprovado é aplicado ao projeto; PR com erro, não (testado).
- [x] O comando de reiniciar volta o projeto ao estado original (testado).
- [x] PRs isolados continuam funcionando como antes (testado).
- [x] A proporção de PRs do projeto e de bugs reais respeita a configuração (testado).
- [x] O resultado de um PR de bug real mostra a fonte (testado).
- [x] O contador de bugs reais encontrados aparece no perfil (testado).
- [x] A auditoria compara o gabarito dos PRs de bug real com a correção original (testado com fake).

## Como testar manualmente

1. Gerar PRs `dev_2` e conferir que eles mudam o projeto de treino e usam as convenções do `ARCHITECTURE.md`.
2. Abrir o navegador de arquivos durante o review e conferir outro módulo.
3. Aprovar um PR correto e ver a mudança aplicada no projeto.
4. Importar uma fonte de bug real, gerar um PR a partir dela e ver o link no resultado.
