# CLAUDE.md — Code Review Trainer

Ferramenta para treinar code review de verdade: a IA gera pull requests simulados (com e sem erro), eu reviso, a IA avalia com rigor e me ensina quando eu erro.

- Especificação completa (referência): `docs/spec.md`
- Features, uma por vez: `docs/features/`
- Andamento e decisões: `docs/PROGRESS.md`

---

## Como trabalhar (obrigatório)

O projeto é construído **uma feature por vez**. Entre uma feature e outra, o terminal é limpo, então **toda a memória do projeto está nos arquivos**, não na conversa.

### No início de cada sessão
1. Leia `docs/PROGRESS.md` para saber o que já existe, as decisões tomadas e onde parou.
2. Leia o arquivo da feature indicada (ou da próxima feature pendente) em `docs/features/`.
3. Leia **só** as seções de `docs/spec.md` que o arquivo da feature manda ler.
4. Olhe o código que já existe antes de criar algo novo. Reaproveite classes, enums e padrões que já estão no projeto.
5. Apresente um **plano curto**, com as etapas da feature, e **espere a minha confirmação** antes de começar.

### Durante a feature
- Implemente **uma etapa por vez**, com TDD: teste primeiro, implementação depois.
- Ao fim de cada etapa: rode os testes, faça um commit pequeno e atualize a linha "Etapa atual" no `docs/PROGRESS.md`. Assim, se a sessão cair no meio, dá para retomar.
- **Escopo:** faça só o que está na feature atual. Não crie tabelas, telas, classes ou configurações de features futuras, mesmo que pareça adiantar trabalho. Cada feature tem uma seção "Fora do escopo".
- **Não invente:**
  - Não suponha nomes de métodos ou classes de pacotes (Prism, Inertia, Recharts, Monaco, `react-diff-view`, APIs do GitHub/GitLab). Leia o código em `vendor/` ou `node_modules/`, ou a documentação oficial, antes de usar.
  - Não suponha a estrutura de algo que já existe no projeto. Abra o arquivo e confira.
  - Se a especificação estiver ambígua, contraditória ou incompleta, **pare e pergunte**. Não escolha sozinho algo que mude o comportamento do sistema.
- Se precisar se desviar da especificação, explique o motivo e registre no `docs/PROGRESS.md`.

### Ao terminar a feature
1. Rode **todos** os testes e o Pint.
2. Confira os critérios de aceite da feature, um por um, e diga como cada um foi atendido.
3. Preencha a seção da feature no `docs/PROGRESS.md` (o que foi feito, arquivos principais, decisões, desvios, pendências e como testar manualmente) e marque a feature como concluída.
4. **Pare e espere.** Não comece a próxima feature.

---

## Arquitetura

A IA é uma dependência externa, isolada atrás de uma interface, como um gateway de pagamento.

```
Controller (Inertia)  →  Use Case  →  Contracts (LlmClient, CodeRunner, GitHostingClient)
                                   →  Services (cálculos em PHP puro)
                                   →  Repositories (Eloquent)
```

Estrutura de pastas (seguir sempre):

| Pasta | O que vai lá |
|---|---|
| `app/Http/Controllers/<Contexto>` | controllers finos: recebem a requisição, chamam o use case e devolvem a página |
| `app/UseCases/<Contexto>` | orquestração de cada caso de uso (ex.: `UseCases/PullRequests/GeneratePullRequest.php`) |
| `app/Services/<Contexto>` | regras e cálculos em PHP puro, sem LLM (métricas, notas, níveis) |
| `app/Contracts` | interfaces: `LlmClient`, `CodeRunner`, `GitHostingClient` |
| `app/Infrastructure/<Assunto>` | implementações concretas (ex.: `Infrastructure/Llm/OllamaLlmClient.php`) |
| `app/Repositories` | acesso ao banco com Eloquent |
| `app/Models` | models Eloquent |
| `app/Enums` | enums (trilha, nível, domínio, gravidade, ação do review...) |
| `app/Data` | DTOs simples e imutáveis (`readonly`) |
| `app/Jobs`, `app/Console/Commands`, `app/Events`, `app/Listeners` | o padrão do Laravel |
| `resources/prompts/*.md` | prompts de sistema, com variáveis `{{nome}}` |
| `resources/js/Pages/<Contexto>`, `resources/js/Components` | front em React |
| `config/*.php` | parâmetros configuráveis (LLM, notas, níveis, temas, tópicos) |
| `tests/Unit`, `tests/Feature`, `tests/Fakes` | testes e fakes (`FakeLlmClient` etc.) |

Contextos: `PullRequests`, `Reviews`, `Teaching`, `Progress`, `Levels`, `Profile`, `Placement`, `Git`.

---

## Regras invioláveis

- O **gabarito** (`answer_key`) nunca vai para o front antes do review ser enviado e **nunca** vai para um repositório Git.
- **Quem escreve não revisa:** o modelo que gera um PR, um gabarito ou um exercício nunca é o mesmo que valida ou audita. A validação e a auditoria usam o validador independente, de outro provedor.
- O **LLM nunca é chamado de verdade nos testes**: use o `FakeLlmClient`. O mesmo vale para `CodeRunner` e `GitHostingClient`.
- Contas, notas, métricas, critérios de nível e comparação de linhas são feitos **em PHP**, nunca pelo LLM. O LLM só julga o que exige linguagem (ex.: se uma explicação está correta).
- Toda resposta do LLM é pedida em **JSON** e **validada** antes de usar. JSON inválido: tenta de novo uma vez e depois falha com erro claro.
- O **currículo nunca vai para a API**: só o modelo local lê o currículo, e o arquivo é apagado depois da extração.
- Segredos e tokens só no `.env`. Nunca no código, em logs ou em prompts.
- Código de exercício enviado por mim só roda no **container isolado** (`code-runner`), nunca na máquina ou no container da aplicação.

---

## Padrões de código

- Código, nomes, comentários e commits **em inglês**. A documentação em `docs/` fica em português.
- Nomes descritivos, como um humano escreveria. Nada de `$c`, `$x`, `$tmp`, `$data2`, inclusive em comandos de terminal.
- Código limpo, **sem misturar responsabilidades**.
- `declare(strict_types=1);` em todos os arquivos PHP, com tipos de parâmetros e retorno sempre declarados.
- Commits pequenos e com mensagem clara.

## Padrões de testes

- **TDD**: teste primeiro, implementação depois.
- Testes limpos, simples e fáceis de explicar — sem "cara de IA", nem burros nem complexos demais.
- **Nenhum `if` dentro de teste**: um teste por condição.
- Use `setUp` para preparar o cenário comum.
- **Feature tests** validam o fluxo completo (requisição → resposta → banco).
- **Unit tests** cobrem caminho feliz e caminho triste. Cálculos de métricas e critérios de nível precisam de cobertura completa.
- O nome do teste deixa claro o que ele verifica.
- Sem buracos: todo comportamento novo tem teste.

---

## Comandos

> Preenchidos na feature 0 (MVP). Atualize esta seção quando um comando mudar.

- Subir o ambiente: `docker compose up -d --build` (app em http://localhost:8080). Depois de recriar o container `app`, rode `docker compose restart web` (o Nginx guarda o IP antigo).
- Migrations: `docker compose exec app php artisan migrate`
- Rodar os testes: `docker compose exec app php artisan test`
- Testes do `code-runner` (rodam dentro do container dele, para testar o isolamento de verdade): `docker compose exec code-runner vendor/bin/phpunit`. Depois de mudar `docker/code-runner/`, rode `docker compose up -d --build code-runner`.
- Rodar o Pint: `docker compose exec -u root app vendor/bin/pint` (só conferir: `--test`)
- Testar um provedor de LLM de verdade: `docker compose exec app php artisan llm:ping <provider>` (gemini, groq, openrouter, anthropic ou ollama). Mostra a resposta, o modelo e o tempo, sem roteamento nem fallback.
- Gerar PRs em lote: `docker compose exec app php artisan pull-requests:generate --level=dev_1 --domain=database --count=3` (a validação roda no `queue-worker`; depois de mudar código de job, rode `docker compose restart queue-worker`).
- Conferir um PR e o gabarito: `docker compose exec app php artisan pull-requests:show {id} --with-answer-key`.
- Gerar um relatório na hora: `docker compose exec app php artisan reports:generate --period=weekly` (ou `monthly`); o texto é escrito no `queue-worker`.
- Reiniciar o projeto de treino (desfaz os PRs aplicados): `docker compose exec app php artisan training-codebase:reset`.
- Importar bugs reais: `docker compose exec app php artisan real-bugs:import storage/app/private/real-bugs.txt` (uma linha por bug: `link | projeto | licença [| arquivo colado]`).
- Limpar conteúdo rejeitado há mais de 30 dias (também roda toda semana): `docker compose exec app php artisan content:prune-rejected`.
- Auditar a avaliação: `docker compose exec app php artisan audit:evaluations --sample=20` (`--answer-keys=N` para os gabaritos; precisa de `OPENROUTER_API_KEY`).
- Agendamentos (relatórios e auditoria): o serviço `scheduler` roda `schedule:work`; conferir com `docker compose exec scheduler php artisan schedule:list`. Depois de mudar `routes/console.php`, rode `docker compose restart scheduler`.
- Composer: `docker compose exec -u root -e COMPOSER_ALLOW_SUPERUSER=1 app composer <comando>` e depois `docker compose exec -u root app chown -R www-data:www-data vendor`. Root porque os arquivos montados do Windows só aceitam escrita como root.
