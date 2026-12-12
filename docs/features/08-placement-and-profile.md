# Feature 8 — Nivelamento, perfil e tema

## Objetivo

Três coisas ligadas à minha identidade no sistema: o **nivelamento pelo currículo** (respeitando a LGPD), a página de **perfil de habilidades** com o gráfico de radar em octógono e os **títulos** com o tema neutro e o **Modo RPG**.

## Antes de começar

- Pré-requisito: features 1 a 7 concluídas.
- Leia em `docs/spec.md`: seções **4.4**, **8.3** (liberação da prova), **8.6**, **8.7** e **8.8**, em **9.1** as linhas do currículo e do nivelamento, em **9.2** as entidades `UserProfile`, `PlacementTest`, `PlacementQuestion` e `SkillProfileSnapshot`, e em **10** as telas 9 e 10. Leia também a seção **4.0** (o nivelamento pode terminar no `reading`).

## Etapas

1. **Perfil**
   - Model `UserProfile`: nome de exibição, avatar (upload de imagem), tema (`neutral`/`rpg`).
2. **Cálculo do perfil de habilidades** (PHP, `app/Services/Profile`)
   - Valor de 0 a 100 para cada uma das 8 áreas da seção 8.6, com mais peso para resultados recentes e provas de nível.
   - Model `SkillProfileSnapshot`, salvo depois de review avaliado, prova de nível e nivelamento.
3. **Página de perfil**
   - Nome, avatar e título no topo; radar em octógono (`RadarChart` do Recharts); destaques de área mais forte, mais fraca e que mais melhorou.
   - Camadas sobrepostas: nivelamento, um mês atrás ou uma data escolhida.
   - Clicar numa ponta mostra os tópicos da área, os erros comuns e um botão para treinar a área no modo foco.
   - **Contadores** abaixo do radar, por trilha e por nível: reviews feitos e aprovados com a taxa de aprovação, provas de nível feitas e aprovadas, exercícios resolvidos e tópicos dominados. Os contadores de bugs reais (feature 10) e de PRs como autor (feature 11) entram nas features deles. Cálculo em `app/Services/Profile`, com testes.
   - Funciona no celular e em tema claro e escuro. Link no dashboard.
4. **Títulos e tema**
   - `config/themes.php` com os temas `neutral` e `rpg` (títulos e cores).
   - `TitleResolver` (PHP): nível + dificuldade → título, conforme a tabela da seção 8.7, incluindo o título do nível `reading`.
   - Botão "Modo RPG" nas configurações e no perfil: títulos do tema, cores, ícone e animação ao subir de título.
   - Só nomes e artes próprios.
5. **Barra de experiência** (seção 8.8)
   - `config/xp.php` com as faixas de nota (ganha, neutro, perde), os valores, os ajustes por dificuldade e os bônus.
   - `XpCalculator` (PHP, `app/Services/Profile`) e model `XpTransaction`. Listeners de `ReviewEvaluated`, de exercício respondido, de aula dominada e de prova concluída.
   - XP por trilha e nível, mínimo zero, recomeça ao subir de nível. Perder XP nunca rebaixa.
   - Barra cheia libera a prova de nível (mais uma condição na regra da feature 7).
   - Aparência: barra discreta no tema neutro; barra completa com números no Modo RPG; "+XP", "−XP" ou "0 XP (neutro)" com animação na tela de resultado; gráfico de XP no dashboard.
6. **Nivelamento: currículo**
   - Upload de PDF ou DOCX. Extração do texto em PHP (leia os pacotes escolhidos antes de usar).
   - LLM **local** (tarefa de extrair tecnologias) devolve só: tecnologias com tempo de experiência, nível declarado e tipo de atuação. A validação do JSON **rejeita qualquer outro campo**.
   - O arquivo é **apagado logo depois da extração**, com sucesso ou com erro.
   - Tela para eu conferir e editar a lista. Alternativas: informar a lista na mão ou pular.
7. **Nivelamento: perguntas**
   - Models `PlacementTest` e `PlacementQuestion`.
   - LLM (tarefa de nivelamento, API) recebe **só a lista técnica** e gera 5 perguntas no nível indicado, misturando tecnologias declaradas e fundamentos fixos.
   - Regras de ajuste da seção 4.4 em PHP; errou a maioria → mais 1 ou 2 perguntas do nível abaixo, até achar o nível. Se errar também as de `dev_1`, vêm perguntas de leitura de código e, no limite, começo no `reading` (seção 4.0).
   - Resultado: nível e dificuldade de partida, pontos fortes, pontos fracos e motivo. Grava um `LevelChange` com motivo `placement` e um snapshot de origem `placement`.

## Fora do escopo

- Personagem customizável e itens desbloqueáveis (ideia futura na seção 15 da spec).
- Nivelamento da trilha Dev IA (feature 9).

## Critérios de aceite

- [ ] Cada área do radar é calculada a partir dos domínios certos, com peso maior para o recente (testado).
- [ ] Snapshots são salvos nos três momentos (testado).
- [ ] Os contadores separam por trilha e por nível e calculam a taxa de aprovação, inclusive sem nenhum review (testado).
- [ ] O título muda conforme nível e dificuldade, nos dois temas (um teste por posição).
- [ ] XP: ganha ao acertar, fica neutro no meio do caminho e perde ao errar, com os ajustes por dificuldade e os bônus (um teste por faixa e por ajuste).
- [ ] O XP nunca fica negativo, recomeça ao subir de nível e nunca rebaixa sozinho (testado).
- [ ] Barra cheia libera a prova de nível (testado).
- [ ] Erro em exercício e reprovação na prova não tiram XP (testado).
- [ ] O currículo só passa pelo LLM local, mesmo com a API configurada (testado).
- [ ] A lista extraída não aceita campos além dos técnicos (testado).
- [ ] O arquivo do currículo não existe mais depois da extração, inclusive quando dá erro (testado).
- [ ] A API recebe só a lista técnica (testado conferindo a requisição no fake).
- [ ] As regras de ajuste do ponto de partida funcionam (um teste por caso).

## Como testar manualmente

1. Fazer o nivelamento com um currículo de teste e conferir a lista extraída.
2. Conferir que o arquivo sumiu do storage.
3. Abrir o perfil, testar as camadas sobrepostas e clicar numa ponta.
4. Ligar e desligar o Modo RPG.
5. Fazer um review bom, um mediano e um ruim e conferir "+XP", "0 XP (neutro)" e "−XP" na barra.
