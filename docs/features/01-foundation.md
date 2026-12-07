# Feature 1 — Fundação: projeto, Docker e camada de LLM

## Objetivo

Deixar o projeto rodando no Docker, com testes funcionando, e criar a **camada de LLM** que todas as outras features vão usar: a interface `LlmClient`, as implementações local (Ollama) e remota (um `RemoteLlmClient` genérico, configurado por provedor), o roteador por tarefa com fallback, o controle dos limites dos planos gratuitos, a validação de JSON e o carregador de prompts. Orçamento zero: nenhuma tarefa depende de API paga (ver "Decisões gerais" no `docs/PROGRESS.md`).

Ao fim desta feature ainda **não existe nenhuma regra de negócio** do treino.

## Antes de começar

- Pré-requisito: nenhum (é a primeira feature).
- Leia em `docs/spec.md`: seções **2** (Stack), **9** (Arquitetura), **9.1** (Modo híbrido), **12** e **13** (padrões).

## Etapas

1. **Projeto e Docker**
   - Laravel (versão estável mais recente) com PHP 8.3+.
   - `docker-compose` com: aplicação, banco PostgreSQL, Redis (para filas) e worker de fila.
   - Serviço do **Ollama** opcional no compose (com acesso à GPU), com a URL configurável no `.env`, porque ele também pode rodar direto na máquina.
2. **Front-end base**
   - Inertia + React + Vite.
   - Um layout base e uma página inicial `Dashboard` com um texto provisório.
3. **Testes e qualidade**
   - PHPUnit com banco de testes separado.
   - Laravel Pint.
   - Preencher a seção "Comandos" do `CLAUDE.md` (subir ambiente, rodar testes, rodar Pint).
4. **Contrato do LLM**
   - Enum `LlmTask` com as tarefas da tabela da seção 9.1 (gerar PR, validar gabarito, avaliar review, avaliar aprofundamento, gerar exercícios, resumo do erro/explicar/corrigir exercícios, texto dos relatórios, extrair tecnologias do currículo, perguntas de nivelamento).
   - DTOs em `app/Data`: `LlmRequest` (tarefa, prompt de sistema, prompt do usuário, se espera JSON) e `LlmResponse` (conteúdo, provedor usado, se houve fallback).
   - Interface `app/Contracts/LlmClient`.
   - `tests/Fakes/FakeLlmClient`: devolve respostas pré-programadas em ordem e guarda as requisições recebidas, para os testes conferirem.
5. **Implementações com Prism**
   - Instalar `prism-php/prism`. **Leia o código do pacote em `vendor/` antes de usar**; não suponha métodos.
   - `app/Infrastructure/Llm/OllamaLlmClient` (local).
   - `app/Infrastructure/Llm/RemoteLlmClient`: **um único cliente genérico**, que recebe o provedor por configuração. Provedores previstos: **Gemini** (remoto principal, plano gratuito), **Groq** (validador independente, plano gratuito), **OpenRouter** com modelos `:free` (segunda opção do validador) e **Claude** (opcional, desligado por padrão). Trocar de provedor é só mudar o `.env` e o `config/llm.php`.
   - Confirmar no `vendor/` que o Prism instalado suporta o Groq. Se não suportar, parar e avisar.
   - Modelos, URLs, chaves e timeouts no `.env` e em `config/llm.php`.
6. **Roteador e fallback**
   - `LlmRouter` (implementa `LlmClient`): escolhe o provedor pela tarefa, conforme `config/llm.php`.
   - Fallback: se o remoto falhar (erro do servidor, timeout ou sem chave), usa o local e marca `usedFallback = true` na resposta. Erro de limite (429) só cai no local em chamadas fora de fila (ver etapa 7).
   - Tarefas marcadas como **somente local** (extrair tecnologias do currículo) **nunca** vão para a API, nem por configuração errada. Teste isso.
   - **Quem escreve não revisa:** as tarefas de validar gabarito e de auditar são ligadas à tarefa que gerou o conteúdo. Se as duas estiverem configuradas com o mesmo provedor e modelo, o roteador lança `SameModelValidationException`. A validação e a auditoria **nunca** caem para o gerador, em nenhum caso.
7. **Limites dos planos gratuitos**
   - Limites por minuto e por dia de cada provedor em `config/llm.php`, contados no Redis.
   - Ao receber um erro de limite (HTTP 429), ou ao atingir o limite configurado, o cliente lança `LlmRateLimitedException`.
   - Dentro de um job, um middleware de job devolve o job à fila com espera e ele tenta de novo mais tarde, sem quebrar e **sem cair no local**.
   - Fora de fila, o 429 segue o fallback normal para o local.
8. **Respostas em JSON**
   - Um serviço que pede JSON, faz o parse, valida com regras de validação do Laravel e, se falhar, **tenta de novo uma vez**. Na segunda falha, lança `InvalidLlmResponseException` com uma mensagem clara.
9. **Prompts**
   - Carregador de prompts de `resources/prompts/{nome}.md`, trocando variáveis `{{nome}}`.
   - Variável faltando gera erro claro (não manda prompt incompleto).
10. **Comando de teste manual**
   - `php artisan llm:ping {provider}` que manda uma pergunta curta e mostra a resposta, o provedor e o tempo.

## Fora do escopo

- Qualquer entidade do treino (PR, review, nível etc.).
- Qualquer tela além do layout base e do `Dashboard` provisório.
- Prompts de verdade das features seguintes (só um prompt de exemplo para os testes).

## Critérios de aceite

- [ ] `docker compose up` sobe aplicação, banco, Redis e worker; a página inicial abre no navegador.
- [ ] Testes e Pint rodam com um comando cada, documentado no `CLAUDE.md`.
- [ ] O roteador manda cada tarefa para o provedor configurado (testado com fakes).
- [ ] Quando o remoto falha, o roteador usa o local e marca o fallback (testado).
- [ ] Um erro de limite (429) dentro de um job devolve o job à fila com espera, sem cair no local (testado).
- [ ] Os limites por minuto e por dia de cada provedor vêm do `config/llm.php` e são respeitados (testado).
- [ ] A tarefa de extrair tecnologias do currículo nunca vai para a API (testado).
- [ ] Validação e auditoria nunca usam o mesmo provedor e modelo do gerador, nem por fallback (testado).
- [ ] JSON inválido gera uma nova tentativa e, se falhar de novo, uma exceção clara (testado).
- [ ] O carregador de prompts troca variáveis e falha se faltar alguma (testado).
- [ ] Nenhum teste chama o LLM de verdade.

## Como testar manualmente

1. Subir o ambiente e abrir a página inicial.
2. `php artisan llm:ping ollama` (com o Ollama rodando e o modelo baixado).
3. `php artisan llm:ping gemini` e `php artisan llm:ping groq` (com as chaves gratuitas no `.env`).
4. Tirar a chave do Gemini do `.env` e rodar uma tarefa que vai para o remoto: deve cair no local e avisar o fallback.
