# Changelog

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/).
O roadmap detalhado de evolução fica em [`docs/MELHORIAS-PARA-CURRICULO.md`](docs/MELHORIAS-PARA-CURRICULO.md).

## [Não lançado]

### Fase 17 — seed público limpo, fixture sintética e entrega no GitHub (2026-12-21)

#### Adicionado
- **Fixture sintética de testes:** `tests/fixtures/seed-testes.sql` com contas, eventos, participações, avaliações e seguidores fictícios (e-mails `@example.com`, CPF/CNPJ de teste e hashes bcrypt próprios), importada somente em bancos descartáveis de teste/CI.
- **Fluxo local sem dados de demonstração:** o README, `database/README.md` e `docs/DEPLOY.md` explicam o cadastro da primeira conta pelo formulário e como promover uma conta a administradora para testar a moderação.

#### Alterado
- **`database/banco-oficial.sql`:** mantém o schema completo (15 tabelas) e os dados públicos (2 parques, 8 categorias e 12 amenidades), sem usuários, eventos, avaliações, seguidores ou instituição de demonstração.
- **Testes automatizados:** `tests/run-tests.mjs` e `tests/perf-smoke.mjs` passam a usar as contas sintéticas da fixture; a suíte mantém **220/220 PASS**, os 17 testes unitários e o smoke de performance.
- **CI (`.github/workflows/ci.yml`):** importa `database/banco-oficial.sql` + `tests/fixtures/seed-testes.sql` antes de subir o servidor e rodar os testes.
- **Documentação:** README, `tests/README.md`, `database/README.md`, `CHANGELOG.md` e documentos em `docs/` atualizados para o seed limpo; a demo pública passou a ser opcional (sem exigir VPS), com foco em execução local.
- **Repositório:** `origin` configurado para `https://github.com/joaogmpereiradev/Spark.git`; autoria do README ajustada para projeto em grupo.

#### Removido
- Contas, credenciais, eventos, avaliações, seguidores e instituição de demonstração do seed público e das referências na documentação.
- Antigos `database/seeds/dados-teste.sql` e `database/seeds/eventos-teste.sql` (dados de exemplo e hashes inválidos), substituídos pela fixture em `tests/fixtures/seed-testes.sql`.

#### Notas
- Seed oficial + fixture sintética foram reimportados e toda a suíte foi revalidada; ao final o banco local foi restaurado para o seed oficial limpo e os artefatos de teste foram removidos.
- Itens manuais opcionais seguem no roadmap: publicar a demo pública (sem obrigatoriedade de VPS), restringir a chave do Maps no Google Cloud, configurar release/tag `v1.0.0`, gravar vídeo/GIF, publicar no LinkedIn e fixar o repositório. Docker Compose e deploy SSH seguem preparados e não executados localmente.

### Fase 16 — fechamento de portfólio, qualidade e reorganização (2026-12-21)

#### Adicionado
- **Design tokens e acessibilidade:** `assets/css/tokens.css` com paleta, foco visível (`:focus-visible`), suporte a `prefers-reduced-motion` e carregamento nas telas ativas; refatoração de CSS de telas principais para usar os tokens.
- **Auditoria de acessibilidade estática:** `scripts/check-a11y.mjs` e `npm run check:a11y`; correções de `lang="pt-BR"`, labels/`aria-label`, `alt`, `aria-current`, botões de ícone com nome acessível e foco visível.
- **Testes unitários PHP:** runner standalone em `tests/unit/` (`bootstrap.php`, `run.php`, casos para CSRF, upload, e-mail e HTTP/logs) e `npm run test:unit` (17/17 PASS), executado no CI.
- **Teste de fumaça de performance:** `tests/perf-smoke.mjs` e `npm run test:perf`, medindo latência (média/p50/p95/máx), throughput e erros em login, CSRF, tela principal, eventos, busca rápida e endpoints de parque, com limites configuráveis por ambiente.
- **Logs estruturados e tratamento central de erros:** `includes/http.php` com `X-Request-Id`, logs JSON Lines diários em `storage/logs/` e redação de segredos, handler de exceções com resposta 500 genérica (HTML/JSON), além de instrumentação de endpoints e eventos de negócio.
- **Documentação reorganizada em `docs/`:** `ARQUITETURA.md` (componentes, ciclo de requisição, segurança e diagrama ER Mermaid), `DEPLOY.md`, `APRESENTACAO.md`, `DESAFIOS-TECNICOS.md`, `ROTEIRO-VIDEO-GIF.md`, `POST-LINKEDIN.md`, índice `docs/README.md` e ADRs em `docs/adr/` (6 decisões registradas).
- **Deploy contínuo preparado:** `.github/workflows/deploy.yml` publica a imagem no GHCR em tags `v*`/manual e faz deploy SSH somente se os secrets `DEPLOY_*` existirem; `docker-compose.yml` aceita `SPARK_IMAGE`.
- **CI ampliado:** `.github/workflows/ci.yml` agora executa `npm run check`, `check:a11y`, `test:unit`, `test:perf` e `npm test` em MariaDB, publicando o log do servidor em falhas.
- **Scripts npm:** `check`, `check:a11y`, `test`, `test:unit` e `test:perf` em `package.json`.

#### Alterado
- **Reorganização de pastas:** bibliotecas PHP compartilhadas movidas da raiz para `includes/` (`config.php`, `conexao.php`, `csrf.php`, `upload.php`, `email.php`, `http.php`), mantendo na raiz apenas entrypoints (`index.php`, `csrf-token.php`), exemplo de configuração, licença, README e changelog; requires, Docker, CI e documentação atualizados.
- **Documentação de portfólio movida para `docs/`:** `MELHORIAS-PARA-CURRICULO.md` e `ORGANIZACAO.md` com links relativos corrigidos.
- **Suíte funcional ampliada de 182 para 220 verificações:** login da instituição de exemplo (fixture sintética), logs JSON + `X-Request-Id`, moderação com token válido ainda bloqueada para usuário comum, exclusão de evento com ID inválido/anônimo, exclusão de avaliação inválida, iniciar/confirmar presença com entradas inválidas, auto-seguir/solicitação inválida/resposta por terceiro, favoritos (ação inválida, método inválido, isolamento), denúncias inválidas, alteração de senha (divergência/GET/anônimo) e perfil inexistente.
- **README, `tests/README.md`, `database/README.md`, `docs/ORGANIZACAO.md` e `docs/MELHORIAS-PARA-CURRICULO.md`** atualizados com nova estrutura, contagens, limitações e evidências da Fase 16.

#### Corrigido
- `includes/email.php`: sanitização de cabeçalhos (`From`/destinatário) divide no primeiro CR/LF e remove caracteres de controle, bloqueando injeção de cabeçalhos.
- `includes/http.php`: em CLI, exceção não tratada grava `[spark] Erro não tratado` no STDERR e encerra com código 1 (antes saía com 0 silenciosamente).
- `telas/evento/confirmar_presenca.php`: valida ID inteiro positivo e existência do evento antes de inscrever participante.
- `scripts/check-a11y.mjs`: removido BOM UTF-8 que quebrava `node --check`.

#### Notas
- Itens externos/manuais seguem pendentes no roadmap: demo pública (opcional, sem exigir VPS), restrição da chave do Maps no Google Cloud, configuração do repositório/release/tag `v1.0.0` no GitHub, gravação de vídeo/GIF, publicação no LinkedIn e fixação do repositório no perfil.
- Docker Compose e deploy SSH foram revisados estaticamente e não executados localmente (Docker CLI ausente / sem servidor de destino). Testes unitários usam runner PHP standalone em vez de PHPUnit/Composer.

### Fases 14–15 — favoritos, Docker/licença, denúncias e recuperação por token (2026-12-21)

#### Adicionado
- Favoritos de parques: tabela `Favoritos` no seed, API JSON (`telas/favoritos/api.php`) com CSRF, ações `list`/`status`/`toggle`/`add`/`remove`, isolamento por usuário, botão no painel do mapa e tela autenticada “Meus Favoritos” com busca e deep link para o parque.
- Script `npm run check` (`scripts/check.mjs`) para lint PHP, sintaxe JS, links da documentação e guarda de chaves.
- Workflow de CI no GitHub Actions (`.github/workflows/ci.yml`) com verificações estáticas e suíte funcional em MariaDB.
- `CHANGELOG.md`, `package.json` e documentação de qualidade/CI.
- **Docker Compose e Dockerfile** (`docker-compose.yml`, `Dockerfile`, `docker/apache.conf`, `.dockerignore`, `.env.example`): PHP 8.4 + Apache, MariaDB 11.4, importação automática de `database/banco-oficial.sql`, volumes para uploads/e-mails e `.htaccess` habilitado.
- **Licença MIT** (`LICENSE`) e metadados de licença/versão em `package.json`.
- **Canal de denúncias e moderação:** tabela `Denuncias`, API JSON `telas/denuncias/api.php` (CSRF, validação de motivo/tamanho, bloqueio de auto-denúncia e duplicidade), modal acessível `assets/js/denuncias.js` usado nas avaliações de evento e de parque, tela administrativa `telas/admin/denuncias.php` + `denuncias.css` (resumo por status, marcar em análise, aceitar, rejeitar e remover avaliação com imagem) e link condicional no menu de `teladeusuario.php` para `tipo = 'admin'`.
- **Recuperação de senha com token por e-mail:** tabela `Recuperacao_senha`, `email.php` com transportes `file`/`mail`/`smtp`, token aleatório de 64 hex gravado só como SHA-256, expiração de 30 minutos, uso único, invalidação de tokens anteriores, limite de 3 solicitações por 15 minutos e resposta genérica sem enumeração; `storage/.htaccess` bloqueia acesso web aos e-mails locais.
- Suíte funcional ampliada para **182 verificações** (favoritos, recuperação por token, denúncias, moderação e controle de acesso).

#### Corrigido
- Deep link de avaliações de parque: `park_reviews.php` agora grava/atualiza `Parque.place_id`.
- Ação de denúncia de avaliação na tela de evento agora abre o modal real de denúncia em vez de exibir um alerta.
- Recuperação de senha deixou de redefinir a senha por estado global de sessão sem token; o fluxo agora usa link de uso único enviado por e-mail.

#### Segurança
- Chave do Google Maps removida do versionamento (`SPARK_GOOGLE_MAPS_KEY` ou `config.local.php`).
- Suporte a `SPARK_DB_PORT` e conexão configurável por ambiente.
- Moderação administrativa restrita a `Usuario.tipo = 'admin'` no servidor (403 para demais usuários); denúncias exigem login, CSRF e não podem ser feitas pelo próprio autor.
- E-mails de desenvolvimento gravados fora da área pública lógica (`storage/mail/`, bloqueado por `.htaccess`) e token de redefinição armazenado apenas como hash SHA-256.

#### Alterado
- `database/banco-oficial.sql`: `CREATE DATABASE IF NOT EXISTS Spark`, tabelas `Denuncias` e `Recuperacao_senha` e conta administradora de exemplo (esta removida do seed público na Fase 17).
- `package.json` com licença MIT e descrição do projeto; `config.local.example.php`, `README.md`, `tests/README.md`, `database/README.md`, `ORGANIZACAO.md` e `MELHORIAS-PARA-CURRICULO.md` atualizados para a Fase 15.

#### Removido
- Protótipo estático `telas/favoritos/index.html` arquivado em `_arquivo/telas/favoritos/` e substituído por `telas/favoritos/index.php`.

## [0.13.0] - 2026-12-19

### Adicionado
- README de portfólio, backlog vivo `MELHORIAS-PARA-CURRICULO.md` e suíte funcional versionada em `tests/`.

### Alterado
- Avatar padrão unificado em `uploads/avatars/default_avatar.jpg`.
- Documentação de banco, organização e arquivo morto alinhada à curadoria.

### Removido
- Código morto no mapa/evento, CSS não utilizado e imagens duplicadas (arquivados em `_arquivo/`).
