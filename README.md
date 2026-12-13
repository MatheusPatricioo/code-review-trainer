# Code Review Trainer

[![CI](https://github.com/MatheusPatricioo/code-review-trainer/actions/workflows/ci.yml/badge.svg)](https://github.com/MatheusPatricioo/code-review-trainer/actions/workflows/ci.yml)

Ferramenta para treinar **code review de verdade**. Com a IA escrevendo boa parte do código, o trabalho do desenvolvedor passa cada vez mais por ler, entender e questionar o que outros escreveram. Aqui, a IA gera pull requests realistas, com e sem problemas, e avalia com rigor o review de quem está treinando.

![Como funciona](docs/media/code-review-trainer.gif)

*A IA escreve o PR, você revisa e aponta o bug, e sua revisão é validada.*

## Telas

**Review:** comentário na linha, com gravidade e correção sugerida.

![Tela de review com um comentário em rascunho numa linha do diff](docs/media/review.png)

**Resultado:** a consequência de aprovar um PR com problema, a nota e as métricas.

![Resultado de um review reprovado, com o incidente simulado, a nota e as métricas](docs/media/result.png)

## Como funciona

1. **Geração:** um modelo escreve o PR (descrição e diff) com um gabarito oculto. Um segundo modelo, de outro provedor, revisa o PR sem ver o gabarito, e só o que passa nessa validação vai para o treino.
2. **Review:** você comenta as linhas, marca a gravidade e finaliza com Approve and merge, Request changes ou Comment, numa tela parecida com a do GitHub. Antes do veredito, explica o que o código faz e diz quanta certeza tem.
3. **Consequência:** aprovar um PR com bug gera um incidente simulado; bloquear um PR correto também tem custo.
4. **Avaliação:** só conta o acerto com a linha certa e a explicação certa. Apontar problema que não existe tira ponto.
5. **Modo Ensino:** quem erra recebe um resumo do erro, a explicação do conceito e exercícios de código, conferidos com testes ocultos num container isolado. Conforme o nível, o exercício vem em blocos, lacunas ou esqueleto, e o apoio diminui com os acertos.

Em volta desse ciclo:

- **Níveis:** Leitura, Dev 1, Dev 2 e Dev 3, com prova de nível e nivelamento opcional pelo currículo.
- **Modo Leitura:** exercícios de rastrear código, em que a resposta certa vem da execução real.
- **Trilha Dev IA:** perguntas, cenários e PRs sobre LLMs, agentes, RAG, MCP e evals.
- **Evolução:** dashboard, radar de habilidades, relatórios semanais e mensais.
- **Escolha do próximo PR:** o que você errou volta em intervalos crescentes, os domínios se alternam e a área mais fraca tem preferência.
- **Projeto de treino e bugs reais:** PRs sobre uma aplicação fictícia que evolui a cada aprovação, e PRs que recriam padrões de bugs de projetos open source.

### Modo Git (opcional)

Com o modo Git ligado nas configurações, o treino acontece no GitHub ou no GitLab, num repositório privado de treino:

- **Review:** o sistema abre o PR, você revisa na interface do provedor e clica em "Já revisei, buscar review". Os comentários e a ação seguem o fluxo normal, com nota e ensino. A gravidade vem no começo do comentário (`blocker:`, `major:`, `minor:` ou `nit:`).
- **Exercícios:** você vira o autor. O sistema cria a branch base; a branch, os commits e o PR são seus. O código passa pelos testes ocultos, e o nome da branch, as mensagens de commit (Conventional Commits) e a descrição do PR recebem notas à parte.

Para ligar, crie o repositório com pelo menos um commit e preencha `GIT_TOKEN` e `GIT_REPOSITORY` no `.env`. O token precisa ser de uma segunda conta, porque o GitHub não deixa ninguém aprovar o próprio PR.

O ciclo está coberto por testes com fakes, mas **ainda não rodou contra um repositório real**.

## Como rodar

Você precisa de Docker e de chaves gratuitas do [Gemini](https://aistudio.google.com) e do [Groq](https://console.groq.com). Para as tarefas locais, também do [Ollama](https://ollama.com).

**1. Crie o `.env`**

```bash
cp .env.example .env
```

Preencha o mínimo:

| Variável | Para que serve |
|---|---|
| `DB_PASSWORD` | senha do PostgreSQL local, criada na primeira subida |
| `GEMINI_API_KEY` | gera os PRs e os exercícios |
| `GROQ_API_KEY` | valida o que foi gerado e avalia as respostas |

**2. Suba o ambiente e prepare o banco**

```bash
docker compose up -d --build
docker compose exec -u root -e COMPOSER_ALLOW_SUPERUSER=1 app composer install
docker compose exec -u root app php artisan key:generate
docker compose exec app php artisan migrate
```

A interface fica em **http://localhost:8080**. Na primeira vez, o serviço `node` ainda instala as dependências do front, e a tela pode demorar um pouco para carregar.

**3. Baixe o modelo local**

```bash
ollama pull qwen2.5-coder:7b
```

O `.env.example` já aponta para o Ollama instalado na máquina. Para usá-lo no Docker (exige GPU NVIDIA), suba com `docker compose --profile ollama up -d`, troque `OLLAMA_URL` para `http://ollama:11434` e baixe o modelo com `docker compose exec ollama ollama pull qwen2.5-coder:7b`.

**Serviços**

| Serviço | Função |
|---|---|
| `web` e `app` | Nginx e PHP-FPM com a aplicação Laravel |
| `queue-worker` | geração, validação e relatórios em segundo plano |
| `scheduler` | relatórios e auditorias agendados |
| `code-runner` | executa o código dos exercícios, sem acesso à internet |
| `node` | Vite, que serve o front em desenvolvimento |
| `database` e `redis` | PostgreSQL, e Redis para fila e cache |

**Testes**

```bash
docker compose exec app php artisan test              # aplicação
docker compose exec code-runner vendor/bin/phpunit    # isolamento do code-runner
docker compose exec app vendor/bin/pint --test        # estilo
docker compose exec app vendor/bin/phpstan analyse --level=6 --memory-limit=-1   # tipos (Larastan)
docker compose exec app php -d memory_limit=-1 vendor/bin/psalm --taint-analysis --no-cache   # segurança
```

Nenhum teste chama um LLM, o GitHub ou o GitLab de verdade: todos usam fakes.

## Stack

- **Back-end:** PHP 8.3+, Laravel 13, PostgreSQL e Redis
- **Front-end:** React 19 e TypeScript com Inertia.js, Tailwind CSS, Monaco Editor, `react-diff-view` e Recharts
- **Testes e ambiente:** PHPUnit, Pint, Larastan, Psalm e Docker Compose, com a esteira de CI do [`ci-templates`](https://github.com/MatheusPatricioo/ci-templates)
- **IA, via [Prism](https://prismphp.com):**

| Papel | Provedor e modelo padrão |
|---|---|
| Gerador | Gemini, `gemini-3.5-flash-lite` |
| Validador e avaliador | Groq, `openai/gpt-oss-120b` |
| Local | Ollama, `qwen2.5-coder:7b` |

O provedor de cada tarefa pode ser trocado pelo `.env` (ver [`config/llm.php`](config/llm.php)). O projeto também aceita OpenRouter, usado na auditoria das avaliações, e a API do Claude, desligada por padrão. Os dois precisam de configuração própria.

## Decisões

- **Quem escreve não revisa.** O sistema se recusa a validar um conteúdo com o mesmo modelo que o gerou. Se o validador estiver fora do ar, o PR espera: a validação nunca cai para outro modelo.
- **A IA é uma dependência externa.** Ela fica atrás da interface `LlmClient`, como um gateway de pagamento. Trocar de provedor não mexe nos casos de uso, e os testes usam um fake.
- **O LLM só julga linguagem.** Notas, métricas, níveis e comparação de linhas são calculados em PHP e cobertos por testes unitários.
- **Código de exercício roda isolado.** O `code-runner` não tem internet, usa sistema de arquivos somente leitura e tem limite de tempo, memória e processos.
- **O currículo não sai da máquina.** Só o modelo local lê o arquivo, que é apagado depois da extração das tecnologias.
- **O gabarito fica no servidor.** Ele só chega ao front depois do review enviado e nunca vai para o repositório de treino.

A especificação completa, com as regras de avaliação, os níveis e as ideias futuras, está em [`docs/spec.md`](docs/spec.md).
