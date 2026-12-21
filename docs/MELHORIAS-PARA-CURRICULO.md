# Melhorias para Currículo — Spark

> **Documento vivo.** Toda vez que uma melhoria for concluída, uma ideia surgir ou uma prioridade mudar, atualize este arquivo (`status`, data, evidências e changelog). Ele é o backlog oficial de evolução do Spark como projeto de portfólio.

**Última atualização:** 2026-12-21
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

- Aplicação full-stack real: autenticação, sessões, recuperação de senha com token enviado por e-mail, CRUDs, uploads, amizades, eventos, avaliações, favoritos, denúncias/moderação administrativa e integração com Google Maps.
- Segurança aplicada de ponta a ponta: CSRF, prepared statements, `password_hash`, validação real de uploads, `.htaccess` bloqueando scripts em `uploads/`/acesso a `storage/` e autorização administrativa por `tipo = 'admin'`.
- Estrutura reorganizada em módulos (`auth/`, `telas/`, `includes/`, `assets/`, `database/`, `tests/`, `docs/`, `uploads/`), ambiente reproduzível com Docker Compose, logs JSON estruturados e documentação de arquitetura/ADRs.
- Suíte funcional automatizada com **220 verificações** em runtime real (PHP 8.5 + MariaDB 11.4), **17 testes unitários PHP**, auditoria de acessibilidade estática (`npm run check:a11y`) e teste de fumaça de performance (`npm run test:perf`), além de `npm run check` e CI em GitHub Actions.
- Front-end com tokens compartilhados (`assets/css/tokens.css`), foco visível, `prefers-reduced-motion` e correções de acessibilidade em telas ativas.
- Backend em PHP procedural sem framework: bom para demonstrar fundamentos, desde que explicado com maturidade em entrevista.

### O que ainda limita o currículo

- A publicação de **demo pública** é opcional (decisão: não contratar VPS; o fluxo principal é execução local); falta **tag/release publicada no GitHub** e screenshots/GIF atualizados - recrutador raramente roda o projeto localmente.
- A chave do Google Maps não está mais versionada, mas ainda precisa ser **restrita no Google Cloud**.
- O Docker Compose ainda não foi executado em um ambiente com Docker real, e o deploy SSH preparado não foi testado contra um servidor de destino.
- Testes unitários usam runner PHP standalone versionado em `tests/unit/` em vez de PHPUnit/Composer (migração opcional futura).
- Itens de marca pessoal (vídeo/GIF gravado, post publicado, repositório fixado no GitHub) dependem de ação manual.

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
| README de portfólio | ✅ Concluído | Badges, arquitetura, segurança, execução, cadastro local sem dados demo e testes |
| Seed público limpo + fixture de testes | ✅ Concluído | `database/banco-oficial.sql` só com schema/dados públicos; `tests/fixtures/seed-testes.sql` sintética para testes |
| Credenciais e configuração local | ✅ Concluído | `config.local.example.php`, env vars, chave do Maps fora do Git |
| Suíte funcional versionada | ✅ Concluído | `tests/run-tests.mjs` + `tests/README.md` (220/220 PASS) |
| Verificações estáticas e CI | ✅ Concluído | `scripts/check.mjs`, `scripts/check-a11y.mjs`, `package.json`, `.github/workflows/ci.yml` e `CHANGELOG.md` |
| Limpeza de código e assets | ✅ Concluído | Avatar único, link morto corrigido, código morto removido |
| Documentação viva | ✅ Concluído | `README.md`, `docs/` (`ARQUITETURA.md`, `ORGANIZACAO.md`, `MELHORIAS-PARA-CURRICULO.md`, ADRs, `DEPLOY.md`, `APRESENTACAO.md`, `CHANGELOG.md`) |
| Design tokens e acessibilidade | ✅ Concluído (P2) | `assets/css/tokens.css`, `scripts/check-a11y.mjs`, labels/`alt`/`aria-*` e foco visível |
| Testes unitários PHP | ✅ Concluído (P2) | Runner standalone em `tests/unit/` - 17/17 PASS (`npm run test:unit`) |
| Logs estruturados e erros | ✅ Concluído (P3) | `includes/http.php` (JSON Lines em `storage/logs/`, `X-Request-Id`, 500 genérico, redação) |
| Performance smoke | ✅ Concluído (P3) | `tests/perf-smoke.mjs` (`npm run test:perf`) |
| Deploy contínuo preparado | ✅ Concluído (P3, com ressalva) | `.github/workflows/deploy.yml` (GHCR + SSH guardado por secrets; não executado em servidor real) |
| Demo pública | ⏭️ Opcional (P0, manual) | Decisão: não contratar VPS; foco em execução local/repositório. Se publicar, usar hospedagem gratuita/PaaS e link no README |
| Chave do Maps restrita | ⏳ Pendente (P0, manual) | Restringir no Google Cloud |
| Docker Compose | ✅ Concluído (P1) | `Dockerfile`, `docker-compose.yml`, `docker/apache.conf`, `.dockerignore` e `.env.example`; execução local pendente de ambiente com Docker |
| Licença MIT e metadados | ✅ Concluído (P1) | `LICENSE`, `package.json` e seção de licença no README |
| Publicar release/tag `v1.0.0` | ⏳ Pendente (P1, manual) | Criar tag/release no GitHub após o commit/push |
| Favoritos funcional | ✅ Concluído | Tabela `Favoritos`, API com CSRF, tela autenticada com busca e botão no mapa |
| Recuperação de senha com token | ✅ Concluído (P2) | Tabela `Recuperacao_senha`, `includes/email.php`, token hasheado com expiração/uso único/rate limit e testes |
| Denúncias e moderação | ✅ Concluído (P2) | Tabela `Denuncias`, API com CSRF, modal no evento/mapa e tela admin restrita a `tipo = 'admin'` |

---

## 4. Backlog priorizado

### P0 — Vitrine mínima para enviar o currículo

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [x] | Reescrever o README como vitrine de portfólio | Mostra funcionalidades, arquitetura, segurança, stack e decisões técnicas em 1 minuto de leitura | Alto | Baixo |
| [x] | Documentar banco limpo, cadastro local e fixture de testes | Permite rodar e testar localmente sem depender de contas de demonstração | Alto | Baixo |
| [x] | Corrigir link morto de avaliações de parque | Elimina navegação quebrada percebida em revisão de código | Médio | Baixo |
| [ ] | Publicar **demo funcional** (opcional, sem exigir VPS: PaaS gratuito, container ou hospedagem existente) | Recrutador testa sem clonar; o projeto já roda localmente e a publicação pode ser feita depois | Alto (opcional) | Médio |
| [ ] | Restringir a chave do Google Maps no Google Cloud | Evita uso indevido e demonstra cuidado com segredos/configuração | Alto | Baixo (manual) |
| [ ] | Configurar o repositório no GitHub (descrição, tópicos, link da demo, social preview) | Aumenta descoberta e credibilidade do repositório | Médio | Baixo (manual) |
| [ ] | Adicionar screenshots/GIF atualizados das telas novas | Mostra UI e fluxo reais sem precisar abrir o app | Alto | Baixo (manual) |

**Publicação pública opcional (sem VPS):** o fluxo principal é rodar localmente com `php -S` ou Docker Compose. Se quiser publicar, use um PaaS gratuito, container ou hospedagem já disponível com PHP 8 + MySQL/MariaDB; importe `database/banco-oficial.sql` (limpo), configure `SPARK_DB_*`, `SPARK_GOOGLE_MAPS_KEY`, `SPARK_APP_URL` e SMTP, restrinja a chave do Maps ao domínio e cadastre a primeira conta pelo formulário. Nunca importe `tests/fixtures/seed-testes.sql` em produção.

### P1 — Confiança e qualidade de engenharia

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [x] | Versionar a suíte funcional (`tests/run-tests.mjs`) | Prova que os fluxos foram testados de verdade e permite regressão | Alto | Médio |
| [x] | Remover chave do Maps do código versionado e criar `config.local.example.php` | Boa prática de configuração/segredos e onboarding | Médio | Baixo |
| [x] | Explicar variáveis de ambiente e execução local no README | Reduz atrito para quem avaliar o projeto | Médio | Baixo |
| [x] | Criar workflow de **CI** no GitHub Actions | Demonstra automação: `php -l`, `node --check`, links e testes com MariaDB | Muito alto | Médio |
| [x] | Criar **Docker Compose** (PHP + Apache/servidor embutido + MariaDB + importação do seed) | Projeto sobe em um comando; elimina “na minha máquina não funciona” | Alto | Médio |
| [x] | Definir **licença** MIT e metadados de release no projeto | Deixa claro o uso permitido e mostra maturidade de entrega | Médio | Baixo |
| [ ] | Publicar **release/tag** `v1.0.0` no GitHub | Marco de entrega visível e histórico de versão | Médio | Baixo (manual) |
| [x] | Adicionar script de verificação local (`lint`/`check`) ou `package.json` com scripts | Facilita rodar qualidade sem lembrar comandos | Médio | Baixo |
| [x] | Criar `CHANGELOG.md` ou manter releases descritas no GitHub | Comunicação de evolução do projeto | Baixo | Baixo |

### P2 — Produto, segurança e completude funcional

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [x] | Unificar o avatar padrão em `uploads/avatars/default_avatar.jpg` | Remove duplicação visual e caminhos inconsistentes | Médio | Baixo |
| [x] | Deep link do mapa por `place_id` para avaliações de parque | Fecha o fluxo “minhas avaliações → parque” de ponta a ponta | Médio | Baixo |
| [x] | Exibir data real nas avaliações de parque | Corrige dados incompletos na tela “Minhas Avaliações” | Baixo | Baixo |
| [x] | Corrigir ação “Denunciar” e remover funções mortas na tela de evento | Evita erro de JS em produção e reduz código sem uso | Médio | Baixo |
| [x] | Implementar **Favoritos** de verdade (tabela, endpoints com CSRF, UI e testes) | Substitui protótipo estático por funcionalidade full-stack completa | Alto | Médio/Alto |
| [x] | Recuperação de senha com **token por e-mail** (expiração, uso único, rate limit) | Requisito real de segurança e integração de e-mail | Alto | Alto |
| [x] | Canal de **denúncias** de avaliações com registro no banco e visão de moderação/admin | Substitui alerta informativo por fluxo real de moderação | Médio | Médio |
| [x] | Consolidar CSS/tokens e reduzir duplicação entre telas | Demonstra organização de front-end e manutenção | Médio | Médio |
| [x] | Auditoria de **acessibilidade** (labels, foco visível, contraste, teclado, `aria-*`) | Mostra cuidado com UX e boas práticas web | Médio | Médio |
| [x] | Testes unitários para `csrf.php`, `upload.php`, `email.php` e `http.php` (runner PHP standalone, compatível com futura migração a PHPUnit) | Complementa a suíte HTTP com testes rápidos e isolados | Médio | Médio |
| [x] | Ampliar suíte para cobrir acesso negado entre usuários e casos de borda | Evita regressões de autorização (ex.: editar/excluir dados de terceiros) | Alto | Médio |
| [x] | Revisar modelo de instituição (cadastro + fixture de testes) e remover instituição de exemplo do seed público | Alinhar seed/documentação e fluxo institucional | Baixo | Baixo |

### P3 — Arquitetura e diferenciais técnicos (opcional, avaliar custo/benefício)

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [ ] | Adotar Composer/PSR-4 e separar camadas (repositórios/serviços) sem perder a simplicidade | Demonstra evolução arquitetural para vagas plenas | Alto (pleno) | Alto |
| [x] | Logs estruturados e tratamento central de erros/JSON | Projeto mais próximo de produção e fácil de depurar | Médio | Médio |
| [x] | Pipeline de deploy contínuo após CI verde (workflow preparado com GHCR + SSH opcional guardado por secrets; execução real em servidor pendente) | Diferencial de DevOps básico | Médio | Médio |
| [x] | ADRs curtos (decisões de arquitetura) e diagramas ER/arquitetura | Comunicação técnica e visão sistêmica | Médio | Baixo |
| [x] | Testes de performance/carga simples nos endpoints principais | Mostra preocupação com escalabilidade | Baixo/Médio | Médio |

### P4 — Marca pessoal e comunicação

| Status | Item | Por que melhora o currículo | Impacto | Esforço |
| --- | --- | --- | --- | --- |
| [ ] | Gravar GIF/vídeo curto (30-60s) mostrando mapa → evento → avaliação (roteiro pronto em `docs/ROTEIRO-VIDEO-GIF.md`) | Encanta recrutador e reduz dependência de deploy | Alto | Baixo |
| [ ] | Publicar post no LinkedIn contando o problema, decisões e aprendizados (rascunho em `docs/POST-LINKEDIN.md`) | Gera visibilidade e prova comunicação técnica | Alto | Baixo |
| [x] | Criar roteiro de apresentação do projeto para entrevistas (2 min) | Facilita defender escolhas e trade-offs | Alto | Baixo |
| [x] | Documentar 2-3 desafios técnicos reais (CSRF, upload, mapa) em texto curto | Demonstra profundidade e capacidade de explicar solução | Médio | Baixo |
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

### Sessão 2026-12-19 — Fase 14: favoritos, qualidade e CI

- [x] **Favoritos funcional (P2)**: tabela `Favoritos` no seed oficial; API JSON em `telas/favoritos/api.php` com CSRF, ações `list`/`status`/`toggle`/`add`/`remove` e isolamento por `idUsuario`; tela autenticada `telas/favoritos/index.php` com busca, estado vazio e deep link para o parque no mapa; botão de favoritar/remover no painel do mapa; link “Meus Parques Favoritos” na conta e no perfil; protótipo `index.html` arquivado em `_arquivo/telas/favoritos/`.
- [x] **Qualidade local**: `package.json` com `npm run check` e `npm test`; `scripts/check.mjs` valida lint PHP, sintaxe JS/MJS, links relativos da documentação e ausência de chave `AIza...` versionada.
- [x] **CI**: `.github/workflows/ci.yml` com PHP 8.4, Node 20, MariaDB, importação do seed, `npm run check` e suíte funcional em servidor PHP embutido.
- [x] **Changelog**: `CHANGELOG.md` criado (Keep a Changelog) com versão `0.13.0` (Fase 13) e seção `Não lançado` (Fase 14).
- [x] **Testes**: suíte ampliada de 127 para **139 verificações** (status anônimo/logado, CSRF 403, criar/listar/remover/toggle, isolamento entre usuários, renderização da tela com deep link e redirecionamento de página protegida) — **139/139 PASS** em runtime real (PHP 8.5.13 + MariaDB 11.4.14).
- [x] **Documentação e banco**: `README.md`, `tests/README.md`, `database/README.md`, `ORGANIZACAO.md`, `_arquivo/LEIA-ME.md`, este roadmap e `CHANGELOG.md` atualizados; banco restaurado ao seed oficial e uploads de teste removidos.
- [x] **Validação final**: `npm run check` com 50/50 PHP lint, 10/10 JS, 6/6 docs e guarda de chaves OK; suíte 139/139; banco com 13 tabelas (incluindo `Favoritos`) e 0 favoritos após reseed.

### Sessão 2026-12-21 — Fase 15: Docker/licença, denúncias/moderação e token por e-mail

- [x] **Docker e ambiente reproduzível**: `Dockerfile` (PHP 8.4 + Apache, `mysqli`, `mod_headers`/`mod_rewrite`), `docker/apache.conf` (`AllowOverride All`), `docker-compose.yml` (app + MariaDB 11.4 com healthcheck, importação do seed, volumes de banco/uploads/e-mails) e `.dockerignore`; `.env.example` e `README.md` documentam porta, URL pública, chave do Maps e transporte de e-mail. Docker não pôde ser executado localmente (CLI ausente); arquivos revisados estaticamente.
- [x] **Licença e metadados**: `LICENSE` MIT, `package.json` com licença/descrição/versão `1.0.0` e seção de licença no README.
- [x] **Recuperação de senha por token**: tabela `Recuperacao_senha`; token aleatório de 64 hex gravado apenas como SHA-256, validade de 30 minutos, uso único, invalidação de tokens anteriores e rate limit de 3 solicitações/15 min; resposta genérica sem enumeração; `redefinir-senha.php` com CSRF e transação; `email.php` com transportes `file` (`.eml` em `storage/mail/` bloqueado por `.htaccess`), `mail` e `smtp` (TLS/SSL + AUTH LOGIN).
- [x] **Denúncias e moderação**: tabela `Denuncias`; API `telas/denuncias/api.php` (POST JSON, CSRF, login, validação de motivo/tamanho, bloqueio de auto-denúncia e duplicidade); modal acessível `assets/js/denuncias.js` no evento e no mapa; tela `telas/admin/denuncias.php` restrita a `Usuario.tipo = 'admin'` (403 para demais) com resumo, mudança de status, rejeição/aceite e remoção de avaliação + imagem; link condicional no menu da conta; conta administradora de exemplo (removida do seed público na Fase 17).
- [x] **Testes**: suíte ampliada de 139 para **182 verificações** (recuperação por token com hash, expiração, uso único e rate limit; denúncias, duplicidade, auto-denúncia, moderação, 403 para usuário comum e remoção de avaliações/imagens) — **182/182 PASS** em runtime real.
- [x] **Validação final**: `npm run check` com 53/53 PHP lint, 11/11 JS, 6/6 docs e guarda de chaves OK (71 itens); suíte 182/182; banco restaurado ao seed oficial (15 tabelas, 3 usuários); uploads de teste e `.eml` removidos.
- [x] **Documentação**: `README.md`, `CHANGELOG.md`, `tests/README.md`, `database/README.md`, `ORGANIZACAO.md`, `config.local.example.php` e este roadmap atualizados.

### Sessão 2026-12-21 - Fase 16: fechamento de portfólio, qualidade e reorganização

Solicitação registrada: concluir todas as melhorias viáveis do backlog para currículo, testar tudo e, ao final, reorganizar arquivos/pastas para reduzir a poluição visual da raiz.

- [x] Consolidar CSS em tokens compartilhados (`assets/css/tokens.css`) e reduzir duplicação nas telas principais (`style.css`, `admin/denuncias.css`, `usuario/alterar_senha.css`, `usuario/contato.css`, `mapa/src/styles/style.css` usando aliases dos tokens).
- [x] Auditoria de acessibilidade com script próprio (`npm run check:a11y`) e correções de labels, `alt`, botões de ícone, `aria-label`/`aria-current`, foco visível e `lang="pt-BR"`.
- [x] Testes unitários em PHP para `csrf.php`, `upload.php`, `email.php` e `http.php` com runner standalone em `tests/unit/` (sem Composer/PHPUnit) e `npm run test:unit` - **17/17 PASS**.
- [x] Suíte funcional ampliada com casos de borda e autorização (seed institucional, logs/`X-Request-Id`, moderação com token válido ainda 403 para comum, exclusão de evento/avaliação inválida, presença inválida/evento inexistente, auto-seguir, solicitação/resposta de amizade por terceiro, favoritos e denúncias inválidas, alteração de senha divergente/GET/anônimo e perfil inexistente) - **220/220 PASS**.
- [x] Revisado o modelo de instituição (`Usuario.tipo = 'instituicao'` + linha em `Instituicao`, IDs verificados após reimportação) e documentado em `README.md`/`database/README.md`; as credenciais e os dados de exemplo foram removidos do seed público na Fase 17.
- [x] Logs estruturados em JSON Lines (`storage/logs/app-AAAA-MM-DD.log`), `X-Request-Id`, redação de segredos e tratamento central de erros/500 genérico em `includes/http.php`.
- [x] ADRs em `docs/adr/` (6 decisões), diagrama de arquitetura e ER em Mermaid em `docs/ARQUITETURA.md`.
- [x] Teste de fumaça de performance/carga leve (`tests/perf-smoke.mjs`, `npm run test:perf`) com limites de latência/throughput/erros e endpoints de login, CSRF, principal, eventos, busca e parque.
- [x] Workflow de deploy contínuo preparado (`.github/workflows/deploy.yml`: build/push GHCR em tags/manual + deploy SSH somente com secrets `DEPLOY_*` presentes) e `SPARK_IMAGE` no `docker-compose.yml`; checklist de publicação em `docs/DEPLOY.md`.
- [x] Roteiro de apresentação (2 min + Q&A), desafios técnicos, roteiro de vídeo/GIF e rascunho de post para LinkedIn em `docs/`.
- [x] Reorganização final: documentação em `docs/` (incluindo este roadmap e `ORGANIZACAO.md`, com links relativos corrigidos) e bibliotecas PHP compartilhadas em `includes/` (`config.php`, `conexao.php`, `csrf.php`, `upload.php`, `email.php`, `http.php`); raiz enxuta; requires, Docker, CI e documentação atualizados.
- [x] Validação final: `npm run check`, `npm run check:a11y`, `npm run test:unit`, suíte funcional completa, `npm run test:perf`, banco restaurado ao seed oficial, logs/e-mails/uploads de teste removidos.

### Sessão 2026-12-21 — Fase 17: seed público limpo, fixture sintética e entrega no GitHub

- [x] `database/banco-oficial.sql` reduzido a schema + dados públicos (15 tabelas, 2 parques, 8 categorias e 12 amenidades), sem contas, eventos, avaliações, seguidores ou instituição de demonstração.
- [x] Fixture sintética criada em `tests/fixtures/seed-testes.sql` (contas `@example.com`, CPF/CNPJ de teste e hashes bcrypt próprios) para preservar toda a cobertura dos testes sem dados pessoais no seed público.
- [x] `tests/run-tests.mjs` e `tests/perf-smoke.mjs` atualizados para as contas sintéticas da fixture; suíte funcional **220/220 PASS**, unitários **17/17 PASS** e performance smoke OK com seed oficial + fixture.
- [x] `.github/workflows/ci.yml` importa `database/banco-oficial.sql` + `tests/fixtures/seed-testes.sql`; `database/seeds/*` antigos removidos.
- [x] README, `database/README.md`, `tests/README.md`, `CHANGELOG.md` e `docs/*` atualizados: sem credenciais/dados demo, cadastro local documentado, publicação pública opcional sem VPS e links de documentação revisados.
- [x] `origin` configurado para `https://github.com/joaogmpereiradev/Spark.git` e README ajustado para projeto em grupo.
- [x] Validação final: `npm run check` (95 itens), `npm run check:a11y`, `npm run test:unit` (17/17), `npm test` (220/220), `npm run test:perf`, banco local restaurado ao seed oficial limpo e artefatos de teste removidos.

Itens externos/manuais seguem pendentes: demo pública opcional (sem obrigatoriedade de VPS), restrição da chave no Google Cloud, configuração do repositório/release/tag `v1.0.0` no GitHub, execução real do Docker Compose e do deploy SSH, gravação de vídeo/GIF, publicação no LinkedIn e fixação do repositório no perfil.

---

## 6. Métricas do projeto

Atualizar ao final de cada sessão relevante (valores aproximados após a Fase 16):

| Métrica | Valor |
| --- | --- |
| Arquivos ativos (área do projeto, exclui `_arquivo/`, `.git` e `config.local.php`) | 172 |
| Tamanho da área ativa | ~12,29 MB |
| Arquivos arquivados em `_arquivo/` | 93 (~17,76 MB) |
| Arquivos PHP | 60 |
| Arquivos JavaScript/MJS (inclui `tests/run-tests.mjs`, `tests/perf-smoke.mjs`, `scripts/check*.mjs`, `tests/unit/run-unit.mjs`, `favoritos.js` e `denuncias.js`) | 14 |
| Arquivos CSS | 20 (inclui `assets/css/tokens.css`) |
| Documentos Markdown | 20 (inclui `docs/`, ADRs e READMEs) |
| Verificações funcionais automatizadas | 220 (220/220 PASS) |
| Testes unitários PHP | 17 (17/17 PASS) |
| Verificações estáticas (`npm run check`) | 95 itens OK (60 PHP, 14 JS, 20 docs, 1 guarda de chaves) |
| Acessibilidade estática (`npm run check:a11y`) | OK — 22 arquivos de tela, 16 imagens, 56 controles, 71 botões |
| Performance smoke (`npm run test:perf`) | OK — 175 requisições, ~203 req/s, p95 < 30 ms em máquina local |
| Commits na branch principal | 15 na branch `master` (Fase 17 pronta para envio ao remoto) |

---

## 7. Changelog deste documento

| Data | Mudança |
| --- | --- |
| 2026-12-19 | Criação do arquivo; diagnóstico inicial; conclusão da Fase 13 (README, testes versionados, chave do Maps fora do Git, `park_reviews` persistindo `place_id`, limpeza de código/assets e docs); backlog priorizado P0–P4. |
| 2026-12-19 | Fase 14: Favoritos full-stack (tabela, API, tela e mapa) concluído; `npm run check`, CI, `CHANGELOG.md` e suíte com 139 verificações; métricas e evidências atualizadas. |
| 2026-12-21 | Fase 15: Docker Compose/Dockerfile e licença MIT; recuperação de senha com token por e-mail (SHA-256, expiração, uso único, rate limit); denúncias de avaliações com moderação administrativa (`tipo = 'admin'`); suíte 182/182, `npm run check` 71 itens e documentação alinhada. |
| 2026-12-21 | Fase 16: tokens CSS e acessibilidade estática (`check:a11y`), testes unitários PHP standalone (17/17), suíte funcional 220/220 (bordas/autorização/seed institucional/logs), logs JSON Lines + `X-Request-Id` + erro 500 genérico, performance smoke (`test:perf`), ADRs/arquitetura/deploy/apresentação/desafios/vídeo/LinkedIn em `docs/`, deploy GHCR + SSH opcional, reorganização (`includes/` + `docs/` + raiz enxuta) e validação final (check 95 itens, a11y OK, perf OK; 173 ativos / ~12,29 MB). |
| 2026-12-21 | Fase 17: seed público limpo (`database/banco-oficial.sql` sem contas/eventos/avaliações demo), fixture sintética `tests/fixtures/seed-testes.sql`, remoção de `database/seeds/*`, testes/CI/docs migrados para a fixture, publicação pública opcional sem VPS, `origin` configurado para `joaogmpereiradev/Spark` e validação completa (check 95 itens, a11y OK, unitários 17/17, funcionais 220/220, perf OK). |
