# Feature 0 — MVP

## Objetivo

Ter, em 1 a 2 dias, uma versão mínima para começar a treinar: **Leitura** (prever a saída de uma função) e **Review** (revisar um PR pequeno). A especificação completa (`docs/spec.md`) continua sendo o plano de longo prazo; as features 1 a 11 seguem depois.

## Antes de começar

- Pré-requisito: passo 1 da feature 1 (Laravel + Docker).
- Leia em `docs/spec.md`: seções **4.0** (Modo Leitura), **5.3** e **5.4** (qualidade e validação do gabarito) e **6** (avaliação).

## Etapas

1. **Preparação:** o front-end com Inertia/React (passo 2 da feature 1) fica guardado na branch `feature/1-inertia-frontend`. O MVP usa Blade simples.
2. **Contrato do LLM:** `LlmClient`, DTOs `LlmRequest`/`LlmResponse` e `tests/Fakes/FakeLlmClient`.
3. **JSON validado:** serviço que pede JSON, valida com regras do Laravel, tenta de novo uma vez e lança `InvalidLlmResponseException` na segunda falha.
4. **Prism e `RemoteLlmClient`:** um cliente genérico configurado por provedor. Gemini gera e Groq valida. Gerador e validador com o mesmo provedor e modelo é erro de configuração.
5. **Code runner:** `CodeRunner` + `DockerCodeRunner`: `php:8.3-cli` descartável, sem rede, com tempo e memória limitados.
6. **Leitura:** a IA gera uma função PHP curta (5 a 15 linhas) e uma entrada; a resposta certa vem de rodar o código. Eu digito a resposta e vejo se acertei, com a saída real.
7. **Geração do PR:** o PHP sorteia se o PR tem erro (~25% sem erro). O Gemini gera 1 arquivo + gabarito. O Groq revisa sem ver o gabarito; o PHP compara as duas revisões e, se não baterem, descarta e gera de novo (até 2 vezes).
8. **Review:** código com números de linha, comentários (linha + texto), Aprovar ou Pedir mudanças. Casamento de linhas e nota em PHP; o Groq só julga se cada explicação está certa. No fim, nota e gabarito.

## Regras do MVP (decididas em 07/12/2026)

- **Casamento de linha:** um comentário casa com um problema se a linha estiver no trecho do gabarito, com tolerância de ±1 linha.
- **Nota (0 a 10), pesos em `config/scoring.php`:** achado = linha certa **e** explicação aprovada. Nota = 7 × (achados / problemas reais) + 3 se o veredito estiver certo − 1,5 por falso positivo, mínimo 0. PR sem erro: 7 se não houver falso positivo + 3 pelo veredito.
- **Geração síncrona:** a página espera a resposta da IA; sem fila.
- **Docker socket no container `app`:** necessário para o PHP criar o container descartável. Só em dev; dívida técnica até existir o serviço `code-runner` isolado.

## Fora do escopo

Métricas, níveis, XP, Modo Ensino, nivelamento, modo Git, Ollama/roteador/fallback/limites dos planos e qualquer interface além do básico.

## Critérios de aceite

- [ ] Leitura: gerar um exercício, responder e ver se acertei, com a saída real do código.
- [ ] A resposta certa da Leitura vem do container, nunca da IA.
- [ ] Review: gerar um PR validado pelo Groq, comentar linhas, dar o veredito e ver a nota e o gabarito.
- [ ] O gabarito não aparece na tela antes de enviar o review.
- [ ] Casamento de linhas, nota e validação do JSON têm testes, sempre com o `FakeLlmClient`.
- [ ] Testes e Pint passam.
