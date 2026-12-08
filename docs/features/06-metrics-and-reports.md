# Feature 6 — Métricas, dashboard e relatórios

## Objetivo

Medir a evolução com dados: progresso por tópico, **dashboard com gráficos**, **repetição espaçada**, **relatórios** semanais e mensais e a **auditoria** que confere se a própria ferramenta avalia certo.

## Antes de começar

- Pré-requisito: features 3 e 5 concluídas (existem reviews avaliados e resumos de erro).
- Leia em `docs/spec.md`: seções **6.1**, **8.1**, **8.2**, **8.5** e **8.9**, em **9.2** as entidades `TopicProgress`, `ProgressReport` e `EvaluationAudit`, e em **10** as telas 1 e 8.

## Etapas

1. **Progresso por tópico**
   - Model `TopicProgress`: trilha, nível, domínio, tópico, acertos, erros, nota média, último treino, próxima revisão, dominado.
   - Listener de `ReviewEvaluated` atualiza o progresso. A aula dominada (feature 5) também atualiza.
2. **Cálculos** (em `app/Services/Progress`, PHP puro, com testes unitários)
   - Modo Leitura: acerto por tipo de exercício e por construção, e tempo médio por exercício.
   - Nota ao longo do tempo com média móvel, desempenho por domínio, detecção vs falsos positivos, acerto de veredito e gravidade, top 5 tópicos mais fracos, total de PRs, sequência de dias e tempo médio.
   - Velocidade vs precisão: `speed_ratio` e nota ao longo do tempo (seção 6.1).
3. **Repetição espaçada**
   - Tópico dominado ganha uma próxima revisão em intervalos crescentes (ex.: 3, 7, 14 e 30 dias, configurável). Errar um tópico dominado tira o domínio e o torna prioridade.
4. **Novo `TopicSelector`**
   - Substitui a implementação simples da feature 2: prioriza tópicos com revisão vencida e tópicos fracos, sem perder a variedade.
5. **Dashboard** (React + Recharts — leia o pacote antes de usar)
   - Gráficos e números da etapa 2, botão "Treinar este tópico" nos tópicos fracos, link para "Meus erros" e o botão "Novo PR".
   - Filtros por trilha, nível, domínio e período.
6. **Relatórios**
   - Comando agendado (scheduler) que gera o relatório semanal e o mensal. Também dá para gerar na hora.
   - Os números são calculados em PHP; o LLM (tarefa de relatório, local) só escreve o texto de análise a partir desses números.
   - Página de relatórios com exportação em Markdown e PDF.
7. **Auditoria da avaliação** (seção 8.9)
   - Comando `php artisan audit:evaluations --sample=20` e rotina periódica.
   - O validador independente reavalia uma amostra de reviews **sem ver a nota original**, e também audita uma amostra de gabaritos.
   - Model `EvaluationAudit`. Comparação e taxa de concordância calculadas em PHP (`AuditAgreementCalculator`).
   - Tela de auditoria: concordância geral, por nível e por domínio, e lista de divergências. Aviso no dashboard se a concordância ficar abaixo do limite configurado.
   - Exportar uma amostra em Markdown para um humano revisar e importar as notas dele (auditor `human`).

## Fora do escopo

- Progresso para o próximo nível e histórico de mudanças de nível no dashboard (feature 7).
- Perfil de habilidades em radar (feature 8).
- Auditoria com bugs reais e com ferramentas externas de review (features 10 e 11).

## Critérios de aceite

- [x] O progresso por tópico é atualizado depois de cada review avaliado (testado).
- [x] Cada cálculo da etapa 2 tem testes unitários, incluindo cenário sem dados.
- [x] Os intervalos de revisão e a perda de domínio funcionam (testado).
- [x] O novo `TopicSelector` prioriza revisão vencida e tópicos fracos (testado).
- [x] Os filtros do dashboard mudam os dados (feature test).
- [x] O LLM recebe só números já calculados no relatório (testado com fake); exportação em Markdown e PDF funciona.
- [x] A auditoria usa o validador independente e não envia a nota original (testado conferindo a requisição no fake).
- [x] A taxa de concordância é calculada em PHP, geral, por nível e por domínio (testes unitários).
- [x] O aviso aparece quando a concordância fica abaixo do limite (testado).
- [x] Notas importadas de um humano entram na concordância (testado).

## Como testar manualmente

1. Fazer vários reviews, alguns bons e outros ruins, em domínios diferentes.
2. Abrir o dashboard, conferir os gráficos e testar os filtros.
3. Gerar um relatório na hora e exportar em PDF.
4. Rodar `php artisan audit:evaluations --sample=5` e ler as divergências na tela de auditoria.
