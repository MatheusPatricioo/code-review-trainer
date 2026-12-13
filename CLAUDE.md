# Code Review Trainer — guia do código

Arquitetura, regras e padrões para quem mexe neste projeto. O que o sistema faz está no [`README.md`](README.md), a especificação em [`docs/spec.md`](docs/spec.md) e o estado atual em [`docs/PROGRESS.md`](docs/PROGRESS.md).

## Arquitetura

A IA é uma dependência externa, isolada atrás de uma interface, como um gateway de pagamento.

```
Controller (Inertia)  →  Use Case  →  Contracts (LlmClient, CodeRunner, GitHostingClient)
                                   →  Services (cálculos em PHP puro)
                                   →  Repositories (Eloquent)
```

| Pasta | O que vai lá |
|---|---|
| `app/Http/Controllers/<Contexto>` | controllers finos: recebem a requisição, chamam o use case e devolvem a página |
| `app/Http/Presenters/<Contexto>` | montam as props das páginas, sem expor models |
| `app/UseCases/<Contexto>` | orquestração de cada caso de uso |
| `app/Services/<Contexto>` | regras e cálculos em PHP puro, sem LLM (métricas, notas, níveis) |
| `app/Contracts` | interfaces: `LlmClient`, `CodeRunner`, `GitHostingClient` |
| `app/Infrastructure/<Assunto>` | implementações concretas (Prism, Ollama, GitHub, GitLab, `code-runner`) |
| `app/Repositories` | acesso ao banco com Eloquent |
| `app/Data`, `app/Enums` | DTOs imutáveis (`readonly`) e enums |
| `resources/prompts/*.md` | prompts de sistema, com variáveis `{{nome}}` |
| `resources/js/Pages/<Contexto>`, `resources/js/Components` | front em React |
| `config/*.php` | parâmetros configuráveis (LLM, notas, níveis, temas, tópicos) |
| `tests/Unit`, `tests/Feature`, `tests/Fakes` | testes e fakes |

## Regras invioláveis

- O **gabarito** (`answer_key`) nunca vai para o front antes do envio do review e **nunca** vai para um repositório Git.
- **Quem escreve não revisa:** o modelo que gera um conteúdo nunca é o mesmo que o valida ou audita.
- Os testes **nunca chamam** um LLM, o `code-runner` ou um provedor Git de verdade: usam os fakes de `tests/Fakes`.
- Notas, métricas, critérios de nível e comparação de linhas são calculados **em PHP**. O LLM só julga o que exige linguagem.
- Toda resposta do LLM é pedida em **JSON** e validada. Se for inválida, há uma nova tentativa e depois um erro claro.
- O **currículo nunca vai para uma API**: só o modelo local o lê, e o arquivo é apagado depois da extração.
- Segredos só no `.env`, nunca no código, em logs ou em prompts.
- Código de exercício só roda no container isolado (`code-runner`).

## Padrões

- Código, nomes, comentários e commits em inglês; a documentação em `docs/`, em português.
- Nomes descritivos e classes com uma responsabilidade.
- `declare(strict_types=1);` em todo arquivo PHP, com tipos de parâmetros e de retorno.
- TDD: teste primeiro. Todo comportamento novo tem teste, com caminho feliz e caminho triste.
- Um teste por condição, sem `if` dentro do teste. `setUp` prepara o cenário comum.
- Feature tests cobrem o fluxo completo (requisição → resposta → banco); unit tests cobrem os cálculos.

## Comandos

A instalação e os testes estão no [`README.md`](README.md#como-rodar). Os comandos abaixo rodam com `docker compose exec app php artisan`:

| Comando | O que faz |
|---|---|
| `llm:ping <provedor>` | testa um provedor de LLM de verdade, sem roteamento nem fallback |
| `pull-requests:generate --level=dev_1 --domain=database --count=3` | gera PRs em lote; a validação roda na fila |
| `pull-requests:show {id} --with-answer-key` | mostra um PR e o gabarito |
| `real-bugs:import <arquivo>` | importa bugs reais, um por linha: `link \| projeto \| licença [\| arquivo colado]` |
| `training-codebase:reset` | desfaz os PRs aplicados ao projeto de treino |
| `reports:generate --period=weekly` | gera um relatório (`weekly` ou `monthly`) |
| `audit:evaluations --sample=20` | audita avaliações; precisa de `OPENROUTER_API_KEY` e `OPENROUTER_MODEL` |
| `git:fetch-reviews` | busca os reviews feitos no GitHub ou no GitLab (modo Git) |
| `content:prune-rejected` | apaga conteúdo rejeitado há mais de 30 dias |

- Depois de mudar o código de um job, reinicie a fila: `docker compose restart queue-worker`. Depois de mudar `routes/console.php`, reinicie o `scheduler`.
- Se o container `app` for recriado, reinicie o `web`: o Nginx guarda o IP antigo.
- No Windows, o Composer e a formatação com o Pint precisam de root para gravar nos arquivos montados: `docker compose exec -u root app vendor/bin/pint`.
