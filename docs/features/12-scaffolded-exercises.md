# Feature 12 — Exercícios com andaime que vai sumindo

> Pedida em 10/12/2026, antes de terminar a feature 11 (que ficou pausada depois da etapa 4). Texto original do pedido abaixo; as decisões tomadas com você ficam no `docs/PROGRESS.md`.

## Objetivo

Hoje o exercício de código sempre abre o editor vazio. O formato passa a depender do nível e do desempenho.

## Formatos

1. **Blocos (Parsons):** a solução vem em blocos embaralhados, e eu arrasto para a ordem certa. Sempre com 1 ou 2 blocos falsos de distração (parecidos com os certos, mas errados).
2. **Lacunas:** o código vem quase pronto, com 1 a 3 linhas em branco para escrever.
3. **Esqueleto:** só a assinatura e a estrutura; eu escrevo o miolo.
4. **Editor livre:** como é hoje.

Formato padrão por nível: Leitura → blocos · Dev 1 → lacunas · Dev 2 → esqueleto · Dev 3 → editor livre.

## Ajuste automático

- 3 acertos seguidos num formato → o próximo sobe um formato.
- 2 erros seguidos → oferece descer um formato (opcional, um botão só).
- O formato e o resultado de cada exercício ficam guardados e entram nos gráficos de evolução.

## Experiência: claro, mas sem ficar fácil

- Cada exercício abre com UMA frase de instrução, específica do formato (ex.: "Coloque os blocos na ordem certa. 2 blocos não fazem parte da solução.").
- O formato atual sempre aparece. Quando muda, avisa e diz o motivo (ex.: "Desafio aumentou: você acertou 3 seguidas."). Nunca muda em silêncio.
- A oferta de descer não soa como derrota (ex.: "Quer tentar com blocos primeiro?").
- Os blocos funcionam com arrasto, com teclado (botões de subir e descer) e no celular.
- Nada de feedback a cada movimento: só ao enviar.
- Ao errar nos blocos, diz QUANTOS blocos estão fora do lugar, não QUAIS.
- Nos blocos, a cada 2 envios errados, a ajuda em degraus fica disponível. Ela nunca abre sozinha.
- A ajuda em degraus (dica → blocos → gabarito) custa XP, cada degrau mais que o anterior.
- Escrever vale mais XP que usar blocos.
- Prova de domínio: um conceito só conta como aprendido quando resolvido sem ajuda, no formato padrão do nível ou num mais difícil. Se usei blocos ou ajuda, o próximo exercício do mesmo conceito vem num formato mais difícil.
- Ao errar, o feedback explica o PORQUÊ (o conceito), seguindo o fluxo de gabarito e exercícios parecidos que já existe.

## Regras técnicas

- Os blocos são validados pela ordem certa dos blocos verdadeiros. As lacunas e o código escrito usam a validação que já existe.
- Quem gera os exercícios também gera os blocos e os blocos falsos, e tudo fica salvo no banco para reaproveitar.

## Como trabalhar

- Plano curto primeiro (modelo de dados, endpoints, componentes React, esboço de cada tela) e esperar a aprovação.
- Um formato por vez, começando pelos blocos, numa branch de feature. Parar depois de cada um.
- Testes unitários (caminho feliz e triste) e de feature. Um teste por condição, sem `if`, nomes claros.
- Regra de progressão separada do componente visual.
