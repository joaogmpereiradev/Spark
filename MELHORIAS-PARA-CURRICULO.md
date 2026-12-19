# Melhorias para Currículo — Spark

> **Documento vivo.** Toda vez que uma melhoria for concluída, uma ideia surgir ou uma prioridade mudar, atualize este arquivo (`status`, data, evidências e changelog). Ele é o backlog oficial de evolução do Spark como projeto de portfólio.

**Última atualização:** 2026-12-19
**Objetivo:** transformar o Spark em um projeto de portfólio forte para vagas de estágio/júnior em desenvolvimento full-stack ou backend, sem inflar complexidade artificial.

---

## 1. Como usar este arquivo

- `[x]` = concluído e verificado; `[ ]` = pendente.
- Prioridades:
  - **P0** — vitrine mínima para enviar o currículo (impacto imediato).
  - **P1** — confiança, reprodutibilidade e qualidade de engenharia.
  - **P2** — produto, segurança e completude funcional.
  - **P3** — arquitetura e diferenciais técnicos.
  - **P4** — marca pessoal e comunicação.
- Sempre registre a mudança no **changelog** (seção 7) e atualize [`ORGANIZACAO.md`](ORGANIZACAO.md) quando a estrutura ou os arquivos mudarem.
- Evite itens que só aumentem volume de código sem demonstrar decisão técnica; prefira entregas verificáveis (demo, testes, deploy, documentação).

---

## 2. Diagnóstico rápido

### O que já é forte

- Aplicação full-stack real: autenticação, sessões, recuperação de senha, CRUDs, uploads, amizades, eventos, avaliações e integração com Google Maps.
- Segurança aplicada de ponta a ponta: CSRF, prepared statements, `password_hash`, validação real de uploads e `.htaccess` bloqueando scripts em `uploads/`.
- Estrutura reorganizada em módulos (`auth/`, `telas/`, `assets/`, `database/`, `tests/`, `uploads/`) e documentação de arquitetura.
- Suíte funcional automatizada com **127 verificações** em runtime real (PHP 8.5 + MariaDB 11.4), agora versionada no repositório.
- Backend em PHP procedural sem framework: bom para demonstrar fundamentos, desde que explicado com maturidade em entrevista.

### O que ainda limita o currículo

- Falta **demo pública** e screenshots/GIF atualizados — recrutador raramente roda o projeto localmente.
- Falta **CI** (lint + testes automáticos no GitHub Actions) e um **Docker Compose** para reprodução em um comando.
- A chave do Google Maps não está mais versionada, mas ainda precisa ser **restrita no Google Cloud**.
- A tela de favoritos é protótipo estático; recuperação de senha não envia token por e-mail real; denúncia de avaliação é apenas informativa.
- Há CSS duplicado entre telas e ausência de licença definida.

### Leitura para recrutadores

| Vaga | Avaliação atual | O que mais pesa |
| --- | --- | --- |
| Estágio / júnior full-stack | Boa | Deploy + README + testes versionados |
| Júnior backend | Boa | CI, Docker e explicar bem a arquitetura |
| Pleno / internacional | Ainda limitada | Testes unitários/CI, deploy estável, evolução de arquitetura e comunicação em inglês |

---

## 3. Painel de progresso

| Área | Situação | Evidência principal |
| --- | --- | --- |
| README de portfólio | ✅ Concluído | Badges, arquitetura, segurança, execução, contas demo e testes |
| Credenciais e configuração local | ✅ Concluído | `config.local.example.php`, env vars, chave do Maps fora do Git |
| Suíte funcional versionada | ✅ Concluído | `tests/run-tests.mjs` + `tests/README.md` (127/127) |
| Limpeza de código e assets | ✅ Concluído | Avatar único, link morto corrigido, código morto removido |
| Documentação viva | ✅ Concluído | `README.md`, `ORGANIZACAO.md`, `MELHORIAS-PARA-CURRICULO.md` |
| Demo pública | ⏳ Pendente (P0) | Falta deploy e link no README |
| Chave do Maps restrita | ⏳ Pendente (P0, manual) | Restringir no Google Cloud |
| CI (GitHub Actions) | ⏳ Pendente (P1) | Workflow com lint, `node --check` e suíte com MySQL |
| Docker Compose | ⏳ Pendente (P1) | Subir PHP + MariaDB + seed com um comando |
| Licença e release | ⏳ Pendente (P1) | Escolher licença e publicar tag `v1.0` |
| Favoritos funcional | ⏳ Pendente (P2) | Hoje é protótipo estático |
| Recuperação de senha com token | ⏳ Pendente (P2) | Fluxo atual confirma e-mail e redefine sem token |

---

## 4. Backlog priorizado

### P0 — Vitrine mínima para enviar o currículo

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [x] | Reescrever o README como vitrine de portfólio | Mostra funcionalidades, arquitetura, segurança, stack e decisões técnicas em 1 minuto de leitura | Alto | Baixo |
| [x] | Documentar contas de demonstração e como rodar | Permite avaliação rápida sem adivinhar seed ou credenciais | Alto | Baixo |
| [x] | Corrigir link morto de avaliações de parque | Elimina navegação quebrada percebida em revisão de código | Médio | Baixo |
| [ ] | Publicar **demo funcional** (hospedagem PHP + MySQL/MariaDB) | Recrutador testa sem clonar; é o item de maior impacto isolado | Muito alto | Médio |
| [ ] | Restringir a chave do Google Maps no Google Cloud | Evita uso indevido e demonstra cuidado com segredos/configuração | Alto | Baixo (manual) |
| [ ] | Configurar o repositório no GitHub (descrição, tópicos, link da demo, social preview) | Aumenta descoberta e credibilidade do repositório | Médio | Baixo (manual) |
| [ ] | Adicionar screenshots/GIF atualizados das telas novas | Mostra UI e fluxo reais sem precisar abrir o app | Alto | Baixo (manual) |

**Roteiro sugerido de deploy:** hospedagem com PHP 8 + MySQL/MariaDB (ex.: serviço de PaaS com banco gerenciado ou VPS pequena), importar `database/banco-oficial.sql`, configurar `SPARK_DB_*`, `SPARK_GOOGLE_MAPS_KEY` e `BASE_URL` detectado automaticamente, restringir a chave do Maps ao domínio da demo e colocar o link no topo do README.

### P1 — Confiança e qualidade de engenharia

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [x] | Versionar a suíte funcional (`tests/run-tests.mjs`) | Prova que os fluxos foram testados de verdade e permite regressão | Alto | Médio |
| [x] | Remover chave do Maps do código versionado e criar `config.local.example.php` | Boa prática de configuração/segredos e onboarding | Médio | Baixo |
| [x] | Explicar variáveis de ambiente e execução local no README | Reduz atrito para quem avaliar o projeto | Médio | Baixo |
| [ ] | Criar workflow de **CI** no GitHub Actions | Demonstra automação: `php -l`, `node --check`, testes com MySQL/MariaDB | Muito alto | Médio |
| [ ] | Criar **Docker Compose** (PHP + Apache/servidor embutido + MariaDB + importação do seed) | Projeto sobe em um comando; elimina “na minha máquina não funciona” | Alto | Médio |
| [ ] | Definir **licença** (ex.: MIT) e publicar **release/tag** `v1.0.0` | Deixa claro o uso permitido e mostra maturidade de entrega | Médio | Baixo |
| [ ] | Adicionar script de verificação local (`lint`/`check`) ou `package.json` com scripts | Facilita rodar qualidade sem lembrar comandos | Médio | Baixo |
| [ ] | Criar `CHANGELOG.md` ou manter releases descritas no GitHub | Comunicação de evolução do projeto | Baixo | Baixo |

### P2 — Produto, segurança e completude funcional

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [x] | Unificar o avatar padrão em `uploads/avatars/default_avatar.jpg` | Remove duplicação visual e caminhos inconsistentes | Médio | Baixo |
| [x] | Deep link do mapa por `place_id` para avaliações de parque | Fecha o fluxo “minhas avaliações → parque” de ponta a ponta | Médio | Baixo |
| [x] | Exibir data real nas avaliações de parque | Corrige dados incompletos na tela “Minhas Avaliações” | Baixo | Baixo |
| [x] | Corrigir ação “Denunciar” e remover funções mortas na tela de evento | Evita erro de JS em produção e reduz código sem uso | Médio | Baixo |
| [ ] | Implementar **Favoritos** de verdade (tabela, endpoints com CSRF, UI e testes) | Substitui protótipo estático por funcionalidade full-stack completa | Alto | Médio/Alto |
| [ ] | Recuperação de senha com **token por e-mail** (expiração, uso único, rate limit) | Requisito real de segurança e integração de e-mail | Alto | Alto |
| [ ] | Canal de **denúncias** de avaliações com registro no banco e visão de moderação/admin | Substitui alerta informativo por fluxo real de moderação | Médio | Médio |
| [ ] | Consolidar CSS/tokens e reduzir duplicação entre telas | Demonstra organização de front-end e manutenção | Médio | Médio |
| [ ] | Auditoria de **acessibilidade** (labels, foco visível, contraste, teclado, `aria-*`) | Mostra cuidado com UX e boas práticas web | Médio | Médio |
| [ ] | Testes unitários (PHPUnit) para `csrf.php`, `upload.php` e helpers | Complementa a suíte HTTP com testes rápidos e isolados | Médio | Médio |
| [ ] | Ampliar suíte para cobrir acesso negado entre usuários e casos de borda | Evita regressões de autorização (ex.: editar/excluir dados de terceiros) | Alto | Médio |
| [ ] | Revisar login/seed de instituição de exemplo | Alinhar seed/documentação e fluxo institucional | Baixo | Baixo |

### P3 — Arquitetura e diferenciais técnicos (opcional, avaliar custo/benefício)

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [ ] | Adotar Composer/PSR-4 e separar camadas (repositórios/serviços) sem perder a simplicidade | Demonstra evolução arquitetural para vagas plenas | Alto (pleno) | Alto |
| [ ] | Logs estruturados e tratamento central de erros/JSON | Projeto mais próximo de produção e fácil de depurar | Médio | Médio |
| [ ] | Pipeline de deploy contínuo após CI verde | Diferencial de DevOps básico | Médio | Médio |
| [ ] | ADRs curtos (decisões de arquitetura) e diagramas ER/arquitetura | Comunicação técnica e visão sistêmica | Médio | Baixo |
| [ ] | Testes de performance/carga simples nos endpoints principais | Mostra preocupação com escalabilidade | Baixo/Médio | Médio |

### P4 — Marca pessoal e comunicação

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [ ] | Gravar GIF/vídeo curto (30–60s) mostrando mapa → evento → avaliação | Encanta recrutador e reduz dependência de deploy | Alto | Baixo |
| [ ] | Publicar post no LinkedIn contando o problema, decisões e aprendizados | Gera visibilidade e prova comunicação técnica | Alto | Baixo |
| [ ] | Criar roteiro de apresentação do projeto para entrevistas (2 min) | Facilita defender escolhas e trade-offs | Alto | Baixo |
| [ ] | Documentar 2–3 desafios técnicos reais (CSRF, upload, mapa) em texto curto | Demonstra profundidade e capacidade de explicar solução | Médio | Baixo |
| [ ] | Manter o perfil GitHub com o repositório fixado e README com demo | Canal principal de avaliação | Médio | Baixo |

---

## 5. Itens concluídos (evidências)

### Sessão 2026-12-19 — Fase 13: curadoria de portfólio

- [x] **README reescrito** com badges, preview, funcionalidades, stack, diagrama Mermaid, estrutura, segurança, execução local, contas demo, testes, decisões técnicas e links para a documentação.
- [x] **Backlog vivo criado** (`MELHORIAS-PARA-CURRICULO.md`) com prioridades, impacto, esforço, status e regra de atualização contínua.
- [x] **Chave do Google Maps removida do versionamento**: `config.php` lê `SPARK_GOOGLE_MAPS_KEY` ou `config.local.php`; criado `config.local.example.php`; mapa exibe aviso amigável quando não configurado.
- [x] **Suíte funcional versionada** em `tests/run-tests.mjs` com caminhos portáveis, `SPARK_TEST_BASE_URL`, `SPARK_MARIADB`, `SPARK_DB_*` (incluindo `SPARK_DB_PORT`) e documentação em `tests/README.md`; cliente MySQL sem `--skip-ssl` tem fallback automático.
- [x] **Avatar padrão unificado** em `uploads/avatars/default_avatar.jpg` em todas as telas/JS; duplicatas arquivadas em `_arquivo/` (`assets/images/avatar_padrao.png` e `telas/mapa/src/assets/avatar.png`).
- [x] **Link morto de avaliações de parque corrigido**: tela “Minhas Avaliações” leva ao mapa com `?place_id=...`; `script.js` abre o painel do parque por deep link; `park_reviews.php` grava/atualiza `Parque.place_id`; data real das avaliações de parque exibida.
- [x] **Limpeza de código morto**: removido bloco `simulatedParticipants`/avatares inexistentes no mapa; corrigida função de denúncia (`denunciarAvaliacao`) e removidas funções não usadas na tela de evento; tratamento de erro no `fetch` de exclusão.
- [x] **CSS não utilizado arquivado**: `auth/cadastro-instituicao/src/styles/styles.css` (a página continua usando o CSS de `auth/cadastro-usuario/src/styles/styles.css`).
- [x] **Documentação alinhada**: `README.md`, `ORGANIZACAO.md`, `_arquivo/LEIA-ME.md` e `database/README.md` (esclarecimento sobre a instituição de exemplo no seed).
- [x] **Validação**: PHP lint 48/48, sintaxe JS 8/8, 0 referências antigas no código ativo, suíte funcional em runtime **127/127 PASS** (inclui `Parque.place_id` gravado em `park_reviews`), endpoint “Minhas Avaliações” validado com deep link, aviso do mapa testado com/sem chave; banco restaurado ao seed oficial e uploads de teste removidos.

---

## 6. Métricas do projeto

Atualizar ao final de cada sessão relevante (valores aproximados após a Fase 13):

| Métrica | Valor |
| --- | --- |
| Arquivos ativos (versionados) | 120 |
| Tamanho da área ativa | ~11,9 MB |
| Arquivos arquivados em `_arquivo/` | 92 (~17,8 MB) |
| Arquivos PHP | 48 |
| Arquivos JavaScript (inclui `tests/run-tests.mjs`) | 8 |
| Arquivos CSS | 18 |
| Verificações funcionais automatizadas | 127 (127/127 PASS) |
| Commits na branch principal | 13 (incluindo a Fase 13) |

---

## 7. Changelog deste documento

| Data | Mudança |
| --- | --- |
| 2026-12-19 | Criação do arquivo; diagnóstico inicial; conclusão da Fase 13 (README, testes versionados, chave do Maps fora do Git, `park_reviews` persistindo `place_id`, limpeza de código/assets e docs); backlog priorizado P0–P4. |
