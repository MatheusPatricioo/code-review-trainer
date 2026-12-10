# Feature 13 — Técnicas de aprendizado com comprovação científica

> Pedida em 10/12/2026, durante a feature 12. Texto original abaixo; o plano e as decisões ficam no `docs/PROGRESS.md`.

Implementar nesta ordem, uma por vez:

1. **Repetição espaçada:** quando erro um conceito, ele volta num PR novo depois de 1 dia, depois de 3 e depois de 7. Acertou → o próximo intervalo aumenta. Errou → volta para o começo. Os PRs de revisão pendentes têm prioridade na fila do dia.
2. **Intercalação:** nunca mais de 2 PRs seguidos do mesmo assunto. Misturar os assuntos e incluir PRs sem erro (uns 20 a 30%). Não vejo o assunto do PR antes de terminar o review.
3. **Autoexplicação:** antes do veredito, campo obrigatório "O que esse código faz e por que você aprova ou reprova?" (1 ou 2 frases). A IA avalia a explicação separada do veredito: veredito certo com explicação errada não conta como domínio. No feedback, a minha explicação ao lado do gabarito.
4. **Rastrear código (modo leitura):** exercícios de "qual é a saída?" e "qual o valor desta variável na linha X?", antes de pedir para escrever.
5. **Confiança declarada:** junto do veredito, "tenho certeza", "acho" ou "chutei". Erro com "tenho certeza" ganha destaque no feedback e entra mais cedo na repetição espaçada. Gráfico de calibração no perfil.
6. **Prática deliberada:** o radar decide a fila: a área mais fraca aparece mais, sem deixar de intercalar.
7. **Checklist que vai sumindo:** nos primeiros níveis, um checklist de review ao lado do PR (segurança, tratamento de erro, nomes, testes, performance), que some conforme o nível sobe, no mesmo esquema dos blocos.

Regras: nada de feedback seco (todo erro explica o porquê); guardar tudo (intervalos, confiança, explicação, resultado) para os relatórios; lógica de agendamento e de fila separada dos componentes visuais.

Como trabalhar: plano curto primeiro (modelo de dados, onde cada técnica entra no fluxo, impactos no que existe) e esperar a aprovação. Depois uma técnica por vez, numa branch de feature, parando depois de cada uma. Testes unitários e de feature, um por condição, sem `if`.
