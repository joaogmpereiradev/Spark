# Guia de Organização do SPARK

> **Documento central de organização.** Atualize este arquivo ao final de cada sessão,
> marcando o que foi feito e o que ficou pendente. As outras pessoas (ou outra sessão de IA)
> devem começar por aqui.
>
> **Última atualização:** 2026-12-21
> **Estado:** Fase 17 concluída - seed público limpo (sem contas/eventos de demonstração), fixture sintética em `tests/fixtures/seed-testes.sql`, CI importando seed + fixture, publicação pública opcional sem VPS e repositório remoto configurado; suíte funcional com 220/220 verificações. Itens externos/manuais pendentes: publicar/impulsionar o repositório (commit/push/tag `v1.0.0`), demo pública opcional sem VPS, chave do Maps restrita no Google Cloud, validação real do Docker/deploy SSH, gravação de vídeo/GIF, post no LinkedIn e fixação do repositório.
> **Versão original inventariada:** 193 arquivos / 29,57 MB
> **Estado atual:** 172 arquivos ativos / ~12,29 MB (excluindo `_arquivo/`, `.git` e `config.local.php`) + 93 arquivos arquivados / ~17,76 MB em `_arquivo/`

---

## 1. Regras desta organização

1. **Nada é apagado sem registro.** Arquivos removidos da área ativa vão para `_arquivo/`, mantendo o caminho original.
2. **Uma fonte de verdade por recurso.** Banco oficial em `database/banco-oficial.sql`; conexão oficial em `includes/conexao.php`; configuração/constantes em `includes/config.php`; estilo global e tokens em `assets/css/style.css` e `assets/css/tokens.css`; logs/erros em `includes/http.php`.
3. **A pasta `_arquivo/` não faz parte da aplicação.** Ela está bloqueada por `.htaccess` e não deve ser referenciada por nenhum código.
4. **Links internos usam `BASE_URL`.** A constante é definida em `includes/config.php` por detecção automática; não use caminhos fixos como `/Spark-main/`.
5. **Antes de renomear ou mover algo, procure referências** com os comandos da seção 9.
6. **Git inicializado em 2026-12-10** com o baseline da organização. `_arquivo/` fica fora do versionamento (`.gitignore`).
7. **Portfólio sempre atualizado:** qualquer melhoria no projeto deve ser refletida em [`MELHORIAS-PARA-CURRICULO.md`](MELHORIAS-PARA-CURRICULO.md) (status, evidência e changelog) e este arquivo deve registrar a sessão.

---

## 2. Estrutura atual (área ativa)

```text
Spark-main/
├── index.php                    # roteador: sessão -> tela principal ou login
├── csrf-token.php               # entrega o token CSRF para o JavaScript
├── config.local.example.php     # modelo de config.local.php (não versionado)
├── 404.html                     # página de erro canônica
├── .htaccess                    # cabeçalhos de segurança (Apache)
├── .env.example                 # modelo de variáveis do Docker Compose e e-mail
├── Dockerfile                   # imagem PHP 8.4 + Apache com mysqli e mod_headers
├── docker/apache.conf           # VirtualHost/AllowOverride para o Apache do container
├── docker-compose.yml           # PHP+Apache, MariaDB 11.4, seed e volumes
├── .dockerignore                # evita enviar .git, _arquivo, uploads etc. ao build
├── LICENSE                      # licença MIT
├── README.md
├── CHANGELOG.md                 # histórico resumido de mudanças (Keep a Changelog)
├── package.json                 # scripts check, check:a11y, test, test:unit, test:perf + licença MIT
├── includes/                    # bibliotecas PHP compartilhadas (bloqueadas na web)
│   ├── .htaccess                # nega acesso web direto
│   ├── config.php               # constantes globais (BASE_URL; chave do Maps via ambiente/config.local.php)
│   ├── conexao.php              # conexão oficial com o banco Spark (SPARK_DB_HOST/PORT/USER/PASS/NAME)
│   ├── csrf.php                 # funções de proteção CSRF
│   ├── upload.php               # validação compartilhada de uploads
│   ├── email.php                # envio de e-mail (transportes file, mail ou smtp)
│   └── http.php                 # request ID, logs JSON Lines, erro 500 genérico
├── scripts/
│   ├── check.mjs                # lint PHP, sintaxe JS, links Markdown e guarda de chaves
│   └── check-a11y.mjs           # auditoria estática de acessibilidade
├── docs/                        # documentação técnica e de portfólio
│   ├── README.md                # índice
│   ├── ARQUITETURA.md           # componentes, ciclo de requisição, segurança e ER (Mermaid)
│   ├── DEPLOY.md                # execução local, deploy público, CI/CD e release
│   ├── MELHORIAS-PARA-CURRICULO.md # backlog vivo de portfólio/evolução
│   ├── ORGANIZACAO.md           # este guia
│   ├── APRESENTACAO.md          # roteiro de 2 min + Q&A
│   ├── DESAFIOS-TECNICOS.md     # problemas reais e trade-offs
│   ├── ROTEIRO-VIDEO-GIF.md     # roteiro de gravação
│   ├── POST-LINKEDIN.md         # rascunho de post
│   └── adr/                     # 6 ADRs (decisões de arquitetura)
├── .github/workflows/
│   ├── ci.yml                   # checks, a11y, unitários, performance e suíte funcional em MariaDB
│   └── deploy.yml               # GHCR em tags/manual + deploy SSH opcional guardado por secrets
│
├── assets/
│   ├── css/style.css            # estilo global compartilhado
│   ├── css/tokens.css           # design tokens, foco visível e reduced motion
│   ├── js/csrf.js               # injeta o token CSRF nos formulários POST
│   └── js/denuncias.js          # modal acessível de denúncia (evento e parque)
│
├── storage/                     # e-mails e logs locais de desenvolvimento (bloqueado na web)
│   ├── .htaccess                # bloqueia acesso web aos .eml/.log
│   ├── mail/                    # arquivos .eml gravados pelo transporte file (.gitkeep versionado)
│   └── logs/                    # logs JSON Lines diários app-AAAA-MM-DD.log (.gitkeep versionado)
│
├── auth/
│   ├── verificacao.php          # guard de sessão (require nas telas privadas)
│   ├── login/                   # login.php, processa_login.php, logout.php, style.css
│   ├── cadastro-usuario/        # cadastro-usuario.html, cadastro.php, verificar_*.php, src/
│   ├── cadastro-instituicao/    # cadastro-instituicao.html/.php, src/ (JS + verificação CNPJ)
│   └── recuperar-senha/         # esqueciSenha.html, confirmaEmail.php (token/e-mail), redefinir-senha.php, javascript/, styles/
│
├── telas/
│   ├── principal/               # telaprincipal.php/css + carregar_eventos.php + busca_rapida.php
│   ├── atividades/              # atividades.php/css + avaliacoes.css + excluir-evento.php
│   ├── evento/                  # tela-evento.php/css/js + ações de presença/avaliação
│   ├── perfil/                  # perfil.php + src/perfil.css/js + endpoints de amizade
│   ├── usuario/                 # área do usuário, perfil público, edição, senha, contato
│   ├── favoritos/               # index.php + api.php (JSON/CSRF) + favoritos.js + style.css
│   ├── mapa/                    # index.php + src/{javascript,styles,assets} + deep link ?place_id=
│   ├── denuncias/               # api.php (JSON/CSRF) para registrar denúncias de avaliações
│   ├── admin/                   # denuncias.php/css (moderação restrita a tipo = 'admin')
│   └── criar-evento/            # criar_evento.html + cadastro_evento.php + style.css
│
├── tests/
│   ├── run-tests.mjs            # suíte funcional HTTP (Node.js, 220 verificações)
│   ├── perf-smoke.mjs           # fumaça de performance (latência/throughput/erros)
│   ├── unit/                    # runner PHP standalone + testes (17 verificações)
│   ├── fixtures/seed-testes.sql # fixture sintética para testes/CI (nunca em produção)
│   └── README.md                # pré-requisitos, variáveis e como rodar
│
├── database/
│   ├── banco-oficial.sql        # schema + dados públicos (fonte oficial, sem contas/eventos demo)
│   └── README.md
│
├── uploads/                     # imagens de runtime (caminhos relativos à raiz do projeto)
│   ├── .htaccess                # bloqueia execução de scripts enviados
│   ├── avatars/                 # default_avatar.jpg (único avatar padrão), carla.jpg + uploads
│   ├── categorias/              # ícones de categorias de evento
│   ├── eventos/                 # default_event.jpg + imagens de eventos
│   └── avaliacoes/              # criada no primeiro upload de avaliação
│
└── _arquivo/                    # material fora da área ativa (ver _arquivo/LEIA-ME.md)
```

---

## 3. Mapa das telas ativas

| Tela | Entrada | Arquivos de apoio |
|---|---|---|
| Login | `auth/login/login.php` | `processa_login.php`, `logout.php`, `style.css` |
| Cadastro de usuário | `auth/cadastro-usuario/cadastro-usuario.html` | `cadastro.php`, `verificar_cpf/email/username.php`, `src/javascript/script.js`, `src/styles/styles.css` |
| Cadastro de instituição | `auth/cadastro-instituicao/cadastro-instituicao.html` | `cadastro-instituicao.php`, `src/verificar_cnpj.php`, `src/javascript/script-instituicao.js`, CSS de `../cadastro-usuario/src/styles/styles.css` |
| Recuperar senha | `auth/recuperar-senha/esqueciSenha.html` | `confirmaEmail.php` (gera token, grava hash SHA-256 e envia e-mail), `redefinir-senha.php` (valida token de uso único), `javascript/script.js` |
| Principal | `telas/principal/telaprincipal.php` | `telaprincipal.css`, `carregar_eventos.php`, `busca_rapida.php` |
| Atividades | `telas/atividades/atividades.php` | `atividades.css`, `excluir-evento.php`, `avaliacoes.css` (usado por `minhas_avaliacoes.php`) |
| Evento | `telas/evento/tela-evento.php` | `tela-evento.css/js`, `confirmar_presenca.php`, `avaliar_evento.php`, `excluir_avaliacao.php`, `iniciar_evento.php` |
| Perfil / amigos | `telas/perfil/perfil.php` | `src/perfil.css`, `src/perfil.js`, `buscar_usuarios.php`, `adicionar_amigo.php`, `seguir.php`, `enviar/responder_solicitacao.php` |
| Minha conta | `telas/usuario/teladeusuario.php` | `teladeusuario.css`, `editar_perfil.php/css`, `alterar_senha.php/css`, `contato.php/css`, `minhas_avaliacoes.php`, `avaliacoes.css` |
| Perfil público | `telas/usuario/usuario.php` | `usuario.css` |
| Favoritos | `telas/favoritos/index.php` | `api.php` (JSON + CSRF), `favoritos.js` (busca/remoção), `style.css`; botão de favoritar no painel de `telas/mapa/index.php` |
| Denúncias / moderação | `telas/admin/denuncias.php` | `denuncias.css`, `telas/denuncias/api.php` (JSON + CSRF), `assets/js/denuncias.js` (modal); link no menu apenas para `tipo = 'admin'` |
| Mapas | `telas/mapa/index.php` | `src/javascript/script.js`, `park_amenities.php`, `park_reviews.php`, `salvar_evento_mapa.php`, `src/styles/style.css`; aceita `?place_id=` |
| Criar evento | `telas/criar-evento/criar_evento.html` | `cadastro_evento.php`, `style.css` |
| Erro | `404.html` | inline CSS |
| Testes | `tests/run-tests.mjs`, `tests/perf-smoke.mjs`, `tests/unit/` | suíte funcional HTTP (220 verificações), fumaça de performance e testes unitários PHP (17 verificações); ver `tests/README.md` |

---

## 4. O que já foi feito

### Fase 0 — diagnóstico (2026-12-10)

- [x] Inventário completo de arquivos e tamanhos.
- [x] Comparação por hash MD5 para localizar duplicatas exatas.
- [x] Mapeamento de `include`/`require`, links absolutos e referências de CSS/JS.
- [x] Identificação das telas ativas, protótipos estáticos e cópias antigas.

### Fase 1 — deduplicação e primeiros consertos (2026-12-10)

**Duplicatas exatas**

- [x] Removidas da área ativa todas as duplicatas exatas (verificação por hash no fim da sessão).
- [x] Arquivadas cópias aninhadas: `teladeusuario/teladeusuario/`, `esqueciSenha/esqueciSenha/`, `formulario-cadastro-login/formulario-cadastro-usuario/`.
- [x] Arquivadas telas repetidas: `tela-carregamento/`, `tela-de-erro/`, `telas` estáticas de perfil e avaliações, `login.html`, `dashboard.html`, `cadastroEventoInst/`.
- [x] Arquivadas cópias antigas de CSS (`atividades.css`, `tela-evento.css`) e SQL (`Banco_Oficial(2)`, `Banco-Spark.sql`).
- [x] Arquivadas imagens sem referência e versões `.jpg` de categorias que o banco não usa.
- [x] Removidos arquivos vazios: `splash/teladeconectaramigos.css`, `splash/teladeconectaramigos.html`, `tela-atividades/atividades.js`.

**Banco de dados**

- [x] Criada a pasta `database/`.
- [x] Banco oficial movido para `database/banco-oficial.sql`.
- [x] Seeds movidos para `database/seeds/eventos-teste.sql` e `database/seeds/dados-teste.sql`.
- [x] `database/.htaccess` bloqueia acesso web aos SQL.

**Conexão e autenticação**

- [x] `conexao.php` da raiz confirmado como conexão oficial.
- [x] Removida a conexão duplicada `formulario-cadastro-login/conexao.php`.
- [x] `processa_login.php` passou a usar `__DIR__ . '/../../conexao.php'`.
- [x] `cadastro-instituicao.php` e `src/verificar_cnpj.php` passaram a usar a conexão da raiz.
- [x] `esqueciSenha/confirmaEmail.php` passou a usar `__DIR__ . '/../conexao.php'`.
- [x] Corrigido o redirecionamento de sessão expirada em `verificacao.php`, `perfil.php`, `usuario.php` e `cadastro_evento.php`: `/Spark-main/formulario-login/...` → `/Spark-main/formulario-cadastro-login/formulario-login/...`.

**Links e caminhos**

- [x] Pasta `formulario cadastro eventos/` renomeada para `cadastro-evento/` (sem espaços).
- [x] Link do botão “+” em `atividades.php` atualizado para `cadastro-evento/criar_evento.html`.
- [x] Link “Cadastrar-se” do login atualizado para a cópia canônica `formulario-cadastro-usuario/`.
- [x] Links do cadastro de instituição para o cadastro de usuário, CSS e endpoints JS corrigidos.
- [x] Link “Instituição” no cadastro de usuário corrigido.
- [x] Links para `TelaPerfils/perfil.html` trocados por `TelaPerfils/perfil.php` em `tela-evento.php` e `telaFavoritos/index.html`.
- [x] Fallback `uploads/avatars/default_avatar.png` corrigido para `.jpg`.
- [x] Fallback de categoria inexistente (`uploads/categorias/default.png`) trocado por `outros.png` em `telaprincipal.php`.
- [x] Removido o `include('../header.php')` de `alterar_senha.php` (o header antigo duplicava `<html>`, `<head>` e `<body>`).
- [x] Botão de voltar da tela de recuperação de senha aponta para o login real.

**Documentação e segurança**

- [x] Criado este guia central.
- [x] Criado `_arquivo/LEIA-ME.md` com o manifesto do que foi arquivado.
- [x] Criado `_arquivo/.htaccess` para bloquear acesso web ao material arquivado.
- [x] Logo da raiz movido para `assets/images/logo-spark.png`.
- [x] `README.md` atualizado: link para este guia, PHP/MySQL na tabela de tecnologias e instrução de importação do banco.

> **Verificação da sessão:** a busca por hashes iguais na área ativa retornou **zero duplicatas exatas**. Os links corrigidos foram checados com `Test-Path` e o JS editado passou em `node --check`. O lint de PHP continua pendente porque o ambiente não tem PHP instalado.

### Fase 2 — conexão única com o banco (2026-12-10)

- [x] `conexao.php` agora expõe `$conn` e o alias `$conexao`, e aplica `utf8mb4` uma única vez.
- [x] Removidos os blocos locais de conexão dos 24 arquivos ativos que ainda criavam `new mysqli(...)`.
- [x] Todos os pontos passaram a usar `require_once __DIR__ . '/../conexao.php'` (ou `../../../` nos endpoints de `telas-mapas`).
- [x] Removidos `set_charset` locais; a configuração existe apenas em `conexao.php`.
- [x] Verificação: busca por `new mysqli` retorna somente `conexao.php`; busca por `set_charset` também.
- [x] Corrigidos redirecionamentos restantes em `formulario-cadastro-usuario/cadastro.php` e `teladeusuario/minhas_avaliacoes.php`.
- [x] Backups dos 24 arquivos alterados salvos fora do projeto, em `%TEMP%\opencode\spark-backup-conexao`, antes da substituição.
- [x] Checagem automática dos `require_once` com `__DIR__`: 33 caminhos resolvidos, 0 quebrados.

### Fase 3 — `BASE_URL` única e caminhos portáveis (2026-12-10)

- [x] Criado `config.php` na raiz com detecção automática de `BASE_URL` (funciona em subpasta ou na raiz do domínio).
- [x] `conexao.php` carrega `config.php`, então toda página que abre o banco já tem `BASE_URL`.
- [x] Os 14 arquivos que definiam `$url_base = '/Spark-main/'` agora usam `$url_base = BASE_URL`.
- [x] As 43 referências fixas a `/Spark-main/` em 20 arquivos PHP foram trocadas por `BASE_URL`/`$url_base`.
- [x] `TelaPerfils/src/perfil.js` e `telas-mapas/src/javascript/script.js` calculam a base pela URL da página.
- [x] `telaFavoritos/index.html` passou a usar links relativos (`../tela-...`).
- [x] Todos os `require_once('..')` restantes foram convertidos para `require_once __DIR__ . '/...'` (12 ocorrências).
- [x] Verificação: nenhuma referência a `Spark-main` na área ativa; 65 requires `__DIR__` resolvidos, 0 quebrados; 42 arquivos PHP sem erro no `php-parser`.
- [x] `node --check` aprovado em `perfil.js` e `script.js`.
- [x] Git inicializado antes das mudanças; baseline no commit `2c81c0e`.

### Fase 4 — credenciais e chave do Maps centralizadas (2026-12-10)

- [x] `conexao.php` lê `SPARK_DB_HOST`, `SPARK_DB_USER`, `SPARK_DB_PASS` e `SPARK_DB_NAME` do ambiente, com fallback para o padrão local do XAMPP.
- [x] Chave do Google Maps movida para `config.php` como `GOOGLE_MAPS_API_KEY`, com override por `SPARK_GOOGLE_MAPS_KEY` ou `config.local.php`.
- [x] `telas-mapas/index.html` renomeado para `telas-mapas/index.php` (agora carrega `config.php` e injeta a chave).
- [x] As 6 referências a `telas-mapas/index.html` foram atualizadas para `index.php`.
- [x] `config.local.php` adicionado ao `.gitignore` para overrides locais.
- [x] Verificação: 43 arquivos PHP sem erro no `php-parser`; `node --check` aprovado.
- [ ] **Ação manual:** restringir a chave no console do Google (domínios/referrers permitidos) e, se necessário, definir a chave de produção via `SPARK_GOOGLE_MAPS_KEY`.

### Fase 5 — recuperação de senha (2026-12-10)

- [x] `confirmaEmail.php` corrigido: consulta `Usuario.idUsuario` (antes usava a tabela inexistente `usuarios`).
- [x] Validação de e-mail no servidor e confirmação de e-mail no POST.
- [x] Sessão de recuperação guarda `idUsuario` e e-mail; sem sessão, `redefinir-senha.php` volta ao formulário.
- [x] Criado `esqueciSenha/redefinir-senha.php` com nova senha + confirmação, mínimo de 6 caracteres e `password_hash`.
- [x] Login ganhou o link “Esqueci minha senha” e mensagem de sucesso `?senha=alterada`.
- [x] Formulário de recuperação exibe erro quando o e-mail não está cadastrado (`?erro=email`).
- [x] Verificação: 44 arquivos PHP sem erro no `php-parser`; JS do formulário aprovado no `node --check`.

> **Limitação conhecida:** o fluxo confirma apenas a existência do e-mail, sem enviar token por e-mail. Para produção, o ideal é gerar um token com validade e enviar o link por e-mail.

### Fase 6 — validação de uploads e redirecionamentos (2026-12-10)

- [x] Criado `upload.php` com `spark_validar_upload_imagem()`: extensão permitida (JPG, PNG, GIF, WEBP), limite de 5 MB e verificação real com `getimagesize`.
- [x] Validação aplicada em `processar_edicao_perfil.php`, `avaliar_evento.php` e `cadastro_evento.php`.
- [x] Corrigido redirecionamento quebrado de `processar_edicao_perfil.php` (`../formulario-login/formulario-login.php` não existia).
- [x] Corrigido redirecionamento quebrado de `processar_alteracao_senha.php` (faltava a pasta `formulario-login`).
- [x] Verificação: 45 arquivos PHP sem erro no `php-parser`; nenhum redirecionamento aponta para caminho inexistente.

### Fase 7 — consultas preparadas (2026-12-10)

- [x] Removido `real_escape_string` dos cadastros e do login: os valores já passam por prepared statements e o escape duplo corrompia nomes com apóstrofo/barra.
- [x] `busca_rapida.php` convertido para consulta preparada com `LIKE`.
- [x] `carregar_eventos.php` convertido para prepared statement dinâmico (categorias, busca, limite e offset).
- [x] As duas consultas de busca de `telaprincipal.php` também usam prepared statements.
- [x] Verificação: nenhuma ocorrência de `real_escape_string` na área ativa; 45 arquivos PHP sem erro no `php-parser`.
- [x] `pagina-erro.html` renomeado para `404.html`; configure `ErrorDocument 404 /404.html` (ou ajuste para a pasta do projeto) no Apache.

### Fase 8 — proteção CSRF (2026-12-10)

- [x] Criado `csrf.php` com `spark_csrf_token()`, `spark_csrf_field()`, `spark_csrf_validar()` e `spark_csrf_exigir()` (versões HTML e JSON).
- [x] Criado `csrf-token.php` para o JavaScript obter o token da sessão sem cache.
- [x] Criado `assets/js/csrf.js`: injeta o campo `csrf_token` em todo formulário POST e expõe `window.sparkCsrfToken()` para AJAX.
- [x] Tokens adicionados aos formulários de login, cadastro de usuário, cadastro de instituição, criar evento, recuperação/redefinição de senha, alterar senha, editar perfil, confirmar presença e avaliar evento.
- [x] Proteção aplicada nos endpoints de escrita: cadastros, login, edição de perfil/senha, eventos, presença, avaliações, seguir/deixar de seguir, amizades e ações do mapa.
- [x] Todas as chamadas `fetch` de escrita enviam o cabeçalho `X-CSRF-Token`.
- [x] `excluir-evento.php` deixou de excluir por GET: agora exige POST + CSRF (antes bastava abrir um link para apagar um evento).
- [x] `excluir_avaliacao.php` passou a ser chamado por POST (antes o JS usava GET, mas o PHP esperava `$_POST`, então a exclusão não funcionava).
- [x] Login renova o ID da sessão e o token CSRF após autenticar (`session_regenerate_id`).
- [x] Senhas dos usuários de exemplo em `database/banco-oficial.sql` passaram a ser hash bcrypt; credenciais documentadas em `database/README.md`. A linha antiga de `Instituicao.senha` também foi corrigida.
- [x] Verificação: 47 arquivos PHP sem erro no `php-parser`; `node --check` aprovado em `csrf.js`, `tela-evento.js`, `perfil.js` e `script.js` do mapa.

### Fase 9 — endurecimento de uploads e cabeçalhos (2026-12-10)

- [x] `uploads/.htaccess` e `assets/uploads/.htaccess` bloqueiam execução de PHP/PHTML/PHAR e outros scripts em arquivos enviados por usuários.
- [x] `.htaccess` raiz adiciona `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` e `Permissions-Policy` quando `mod_headers` está disponível.
- [x] Exemplo de `ErrorDocument 404` deixado comentado no `.htaccess` (o caminho depende da pasta de publicação).
- [x] Observação: as diretivas `.htaccess` só valem em Apache com `AllowOverride` habilitado; em Nginx ou PHP embutido, replique no servidor.

### Fase 10 — validação funcional em runtime (2026-12-19)

- [x] Runtime portátil instalado fora do projeto (`%TEMP%\opencode\spark-runtime`): PHP 8.5.13 + MariaDB 11.4.14; banco `Spark` importado de `database/banco-oficial.sql`.
- [x] Servidor PHP embutido (`127.0.0.1:8000`) e MariaDB (`127.0.0.1:3306`) usados em testes HTTP reais com cookies, CSRF e uploads.
- [x] Suíte funcional automatizada executada com **127 verificações, 127 aprovadas**: login/CSRF/sessão, páginas autenticadas, endpoints JSON, cadastro de usuário/instituição, recuperação/redefinição de senha, edição de perfil/avatar, alteração de senha, criação/exclusão de evento, presença, avaliação, uploads válidos/inválidos, seguir/amizades, endpoints do mapa e logout.
- [x] Bug corrigido: `database/banco-oficial.sql` agora cria a tabela `Amizades` usada por `enviar_solicitacao.php` e `responder_solicitacao.php` (antes os endpoints davam erro fatal).
- [x] Bug corrigido: adicionada a coluna `Parque.place_id` (com índice único) exigida por `salvar_evento_mapa.php`.
- [x] Bug corrigido: CNPJ de instituição é normalizado para apenas dígitos no cadastro; `verificar_cnpj.php` compara CNPJs normalizados.
- [x] Bug corrigido: `Instituicao.cnpj` passou a aceitar NULL (campo opcional no formulário); cadastro sem CNPJ validado.
- [x] Endpoints de amizade endurecidos: validação de entrada, `ON DUPLICATE KEY UPDATE` para reabrir solicitação e `try/catch` retornando JSON de erro em vez de erro fatal.
- [x] `processar_edicao_perfil.php`: remoção do avatar antigo só ocorre com caminho não vazio e arquivo regular; redirecionamento de erro com fallback quando não há `HTTP_REFERER`.
- [x] `database/README.md` atualizado com notas de esquema (reimportação/colunas novas e CNPJ).
- [x] Verificação final: lint PHP em todos os arquivos ativos (0 erros); banco restaurado ao seed oficial e uploads de teste removidos.
- [ ] **Validação manual pendente:** restringir a chave do Google Maps no console; opcionalmente repetir a suíte sob Apache/XAMPP (o `.htaccess` só é exercitado no Apache).

### Fase 11 — limpeza de arquivos órfãos (2026-12-19)

- [x] Auditoria de referências em todo o código ativo (PHP, HTML, JS, CSS, SQL, `.htaccess`) e documentação.
- [x] Arquivados 9 arquivos sem uso (0,71 MB), preservando o caminho original em `_arquivo/`:
  - `assets/images/logo-spark.png` e `assets/images/map.svg` — nenhuma referência no código.
  - `assets/uploads/avatars/avatar_68da9888cad5c.png` — avatar solto, sem registro no código/banco.
  - `teladeusuario/imagem-perfil-matheus.jpg` — sem referência (cópia já estava em `_arquivo/assets-nao-usados/`).
  - `tela-principal/telaprincipal.js` — nunca carregado; a tela usa script inline.
  - `splash/` (`tela-de-carregamento.html`, `style.css`, `sparklogo.svg`) — tela sem link de entrada e JS quebrado (`conteudo` inexistente).
  - `CNAME` — continha `spark.github` (domínio inválido), sem uso.
- [x] Removidas pastas vazias `splash/` e `assets/uploads/avatars/`; o upload de avatar recria a pasta (`processar_edicao_perfil.php` já faz `mkdir`).
- [x] Mantidos `database/seeds/` e os uploads referenciados por eles (`carla.jpg`, `evento_fotografia.jpg`), o `404.html` (ligado ao `ErrorDocument` comentado no `.htaccess`) e os `.htaccess` de segurança.
- [x] Verificação: **120 ativos / 11,91 MB**, **88 arquivados / 17,72 MB**, 0 duplicatas exatas na área ativa, PHP lint 47/47 e sintaxe JS validada.
- [x] `_arquivo/LEIA-ME.md` e `README.md` atualizados (splash removida da lista de funcionalidades).

### Fase 12 — reorganização de pastas (2026-12-19)

- [x] Estrutura aprovada aplicada com `git mv` (histórico preservado):
  - `style.css` → `assets/css/style.css`.
  - Autenticação em `auth/`: `verificacao.php`, `login/`, `cadastro-usuario/`, `cadastro-instituicao/` e `recuperar-senha/`.
  - Telas em `telas/`: `principal/`, `atividades/`, `evento/`, `perfil/`, `usuario/`, `favoritos/`, `mapa/` e `criar-evento/`.
- [x] `assets/uploads/` eliminado; uploads unificados em `uploads/` (avatares em `uploads/avatars/`, coerente com os caminhos `uploads/...` já gravados no banco). `assets/uploads/.htaccess` arquivado em `_arquivo/assets/uploads/.htaccess`; o bloqueio ativo é `uploads/.htaccess`.
- [x] Referências atualizadas em 53 arquivos (200 substituições) e ajustes finais nos endpoints do mapa: requires via `__DIR__` (`../../` em `auth/` e `telas/`; `../../../../` em `telas/mapa/src/javascript/`), links, redirecionamentos, formulários, endpoints JS, CSS e uploads (`processar_edicao_perfil.php` grava `uploads/avatars/`).
- [x] JS ajustado: `perfil.js` e `telas/mapa/src/javascript/script.js` reconhecem as novas pastas na base URL; `park_reviews.php` deixou de prefixar o antigo `formulario-cadastro-login/` em `user_photo`.
- [x] Documentação atualizada: `ORGANIZACAO.md` (estrutura, mapa de telas, convenções), `_arquivo/LEIA-ME.md` (nota da Fase 12 e `.htaccess` arquivado), `database/banco-oficial.sql` (comentário de `TelaPerfils`) e `config.php` (exemplos de links).
- [x] Verificação: **119 ativos / 11,92 MB + 89 arquivados / 17,72 MB**, PHP lint 47/47, sintaxe JS 7/7, 0 referências às pastas antigas no código ativo, requires relativos resolvidos e suíte funcional em runtime reexecutada com **127/127 verificações aprovadas**; banco restaurado ao seed e uploads de teste removidos.

### Fase 13 — curadoria de portfólio e limpeza (2026-12-19)

- [x] **README.md reescrito** como vitrine: badges, screenshots, funcionalidades, stack, diagrama de arquitetura, estrutura de pastas, segurança, execução local, contas demo, testes, decisões técnicas e documentação.
- [x] Criado **`MELHORIAS-PARA-CURRICULO.md`** (backlog vivo P0–P4 com impacto/esforço/status e changelog). Regra adicionada à seção 1: atualizar sempre que houver melhoria.
- [x] **Chave do Google Maps removida do versionamento:** `config.php` lê `SPARK_GOOGLE_MAPS_KEY` ou `config.local.php`; criado `config.local.example.php`; `telas/mapa/index.php` exibe aviso amigável quando a chave não está configurada. No ambiente local, a chave fica em `config.local.php` (ignorado pelo Git). `conexao.php` também passou a ler `SPARK_DB_PORT`.
- [x] **Suíte funcional versionada** em `tests/run-tests.mjs` (caminhos relativos ao repositório, binário do banco, URL e `SPARK_DB_*` incluindo porta configuráveis por ambiente; fallback para clientes MySQL sem `--skip-ssl`) + `tests/README.md`; executada com **127/127 PASS**.
- [x] **Avatar padrão único** em `uploads/avatars/default_avatar.jpg` em telas PHP, JS e mapa. Arquivados em `_arquivo/`: `assets/images/avatar_padrao.png` e `telas/mapa/src/assets/avatar.png`.
- [x] **Link morto corrigido:** `minhas_avaliacoes.php` agora consulta `Parque.place_id` e `Avaliacao_parque.created_at`, exibe data real e envia o usuário ao mapa com `?place_id=...` (ou para o mapa sem query quando o parque não tem `place_id`); `script.js` abre o painel do parque via deep link e `park_reviews.php` passou a gravar/atualizar `Parque.place_id` ao criar ou reutilizar parques.
- [x] **Limpeza de código:** removido bloco morto `simulatedParticipants` com `avatar1.png`/`avatar2.png` no mapa; corrigida a função de denúncia (`denunciarAvaliacao`) e removida `editarAvaliacao` sem uso em `tela-evento.js`; adicionado tratamento de erro no `fetch` de exclusão e `event` explícito no menu de avaliação.
- [x] **CSS não carregado arquivado:** `auth/cadastro-instituicao/src/styles/styles.css` → `_arquivo/auth/cadastro-instituicao/src/styles/styles.css` (a página usa o CSS de `auth/cadastro-usuario`).
- [x] `database/README.md` esclarecido: a instituição de exemplo do seed está em `Instituicao` vinculada ao usuário 1 e não tem login próprio (login consulta `Usuario`).
- [x] Verificação: PHP lint 48/48, JS 8/8, 0 referências antigas, teste do aviso do mapa com/sem chave, endpoint “Minhas Avaliações” com deep link, suíte funcional 127/127 (incluindo `Parque.place_id`); banco restaurado ao seed e uploads de teste removidos.

### Fase 14 — favoritos, qualidade e CI (2026-12-19)

- [x] **Favoritos full-stack:** tabela `Favoritos` adicionada a `database/banco-oficial.sql` (`idFavorito`, `idUsuario`, `place_id`, `nome`, `endereco`, `created_at`, chave única por usuário/parque e FK em cascata); API JSON em `telas/favoritos/api.php` com ações GET `status`/`list` e POST `toggle`/`add`/`remove`, validação de entrada, prepared statements, CSRF e isolamento por `idUsuario`.
- [x] **Tela “Meus Favoritos”** autenticada em `telas/favoritos/index.php`, com contagem, busca client-side e remoção via API/CSRF em `favoritos.js`, estado vazio, fallback sem resultados e deep link `telas/mapa/index.php?place_id=...`; `style.css` evoluído (cards, estado vazio, status e acessibilidade).
- [x] **Mapa:** `showDetailsPane` consulta o status do favorito e renderiza botão de favoritar/remover no painel; POST via `sparkCsrfHeaders`; usuário anônimo é orientado a entrar. Estilos adicionados em `telas/mapa/src/styles/style.css`.
- [x] **Navegação e protótipo:** links de `telas/usuario/editar_perfil.php` e `telas/usuario/teladeusuario.php` atualizados para `telas/favoritos/index.php`; protótipo estático `telas/favoritos/index.html` arquivado em `_arquivo/telas/favoritos/index.html` e registrado em `_arquivo/LEIA-ME.md`.
- [x] **Qualidade local e CI:** criados `package.json` (`npm run check` / `npm test`), `scripts/check.mjs` (lint PHP, sintaxe JS/MJS, links relativos de Markdown e guarda contra chave `AIza...` versionada), `.github/workflows/ci.yml` (PHP 8.4, Node 20, MariaDB, importação do seed, check e suíte) e `CHANGELOG.md`.
- [x] **Testes:** `tests/run-tests.mjs` ampliado de 127 para **139 verificações** (status anônimo/logado, POST anônimo bloqueado, CSRF 403, ciclo toggle/add/remove, duplicidade, isolamento entre usuários, listagem, renderização da tela com deep link e redirecionamento de página protegida).
- [x] **Validação:** `npm run check` com PHP lint 50/50, sintaxe JS 10/10, links de Markdown 6/6 e guarda de chaves OK; suíte **139/139 PASS** em runtime real (PHP 8.5.13 + MariaDB 11.4.14); banco restaurado ao seed oficial (13 tabelas, 0 favoritos), uploads de teste removidos e servidores locais encerrados.
- [x] **Documentação:** `README.md`, `tests/README.md`, `database/README.md`, `MELHORIAS-PARA-CURRICULO.md`, `CHANGELOG.md`, `_arquivo/LEIA-ME.md` e este guia atualizados.

### Fase 15 — Docker/licença, denúncias/moderação e token por e-mail (2026-12-21)

- [x] **Docker Compose e Dockerfile:** `Dockerfile` (PHP 8.4 + Apache, `mysqli`, `mod_headers`/`mod_rewrite`), `docker/apache.conf` (VirtualHost com `AllowOverride All` para respeitar `.htaccess`), `docker-compose.yml` (app + MariaDB 11.4 com healthcheck, importação automática de `database/banco-oficial.sql`, volumes nomeados para banco/uploads/e-mails) e `.dockerignore`.
- [x] **Configuração de ambiente:** `.env.example` documenta porta, URL pública, senha root, chave do Maps, transporte de e-mail e SMTP; `config.local.example.php` e `README.md` atualizados. Docker não foi executado nesta máquina (CLI indisponível); arquivos revisados estaticamente e execução real permanece como validação manual.
- [x] **Licença e metadados:** `LICENSE` (MIT), `package.json` com `"license": "MIT"`, descrição e `"version": "1.0.0"`; seção de licença no `README.md`.
- [x] **Recuperação de senha com token por e-mail:** tabela `Recuperacao_senha` no seed oficial (`idRecuperacao`, `idUsuario`, `token_hash`, `expira_em`, `usado_em`, `ip_solicitante`, `created_at`); `confirmaEmail.php` gera token aleatório de 64 hex, grava apenas SHA-256 com validade de 30 minutos, invalida tokens anteriores, limita a 3 solicitações por 15 minutos e responde de forma genérica; `redefinir-senha.php` valida token/CSRF e grava a nova senha com `password_hash` em transação de uso único; `email.php` abstrai os transportes `file` (`.eml` em `storage/mail/`), `mail` e `smtp` (TLS/SSL + AUTH LOGIN); `storage/.htaccess` bloqueia acesso web.
- [x] **Denúncias e moderação:** tabela `Denuncias` no seed oficial; `telas/denuncias/api.php` aceita POST JSON com CSRF, exige login, valida motivo/tamanho, bloqueia auto-denúncia, avaliação inexistente e duplicidade; modal acessível em `assets/js/denuncias.js` integrado às avaliações de evento (`tela-evento.php/js`) e de parque (`telas/mapa/index.php` + `script.js`); `telas/admin/denuncias.php` + `denuncias.css` restritos no servidor a `Usuario.tipo = 'admin'` (403 para demais), com resumo por status, alteração de status (`pendente`, `em_analise`, `aceita`, `rejeitada`), rejeição/aceite e remoção da avaliação (incluindo imagem do evento); link condicional no menu de `teladeusuario.php`.
- [x] **Seed administrativo:** conta administradora de exemplo com `tipo = 'admin'` e hash bcrypt documentada em `database/README.md` e `README.md` na Fase 15 (credenciais e dados de exemplo removidos do seed público na Fase 17); `database/banco-oficial.sql` usa `CREATE DATABASE IF NOT EXISTS Spark`.
- [x] **Testes:** `tests/run-tests.mjs` ampliado de 139 para **182 verificações** (seção 4 de token por e-mail/expiração/uso único/rate limit e seção 10 de denúncias/moderação/403); `tests/README.md` atualizado.
- [x] **Validação:** `npm run check` com PHP lint 53/53, sintaxe JS 11/11, links Markdown 6/6, guarda de chaves OK (71 itens); suíte **182/182 PASS** em runtime real (PHP + MariaDB); banco restaurado ao seed oficial (15 tabelas, 3 usuários), uploads de teste e `.eml` removidos.
- [x] **Documentação:** `README.md`, `CHANGELOG.md`, `MELHORIAS-PARA-CURRICULO.md`, `database/README.md`, `tests/README.md`, `config.local.example.php` e este guia atualizados.

### Fase 16 - fechamento de portfólio, qualidade e reorganização (2026-12-21)

- [x] **Design tokens e acessibilidade:** `assets/css/tokens.css` (paleta, foco visível, `prefers-reduced-motion`) carregado nas telas ativas; CSS de telas principais (`style.css`, `admin/denuncias.css`, `usuario/alterar_senha.css`, `usuario/contato.css`, `mapa/src/styles/style.css`) refatorado para aliases dos tokens; `scripts/check-a11y.mjs` + `npm run check:a11y`; correções de `lang`, labels/`aria-*`, `alt`, botões de ícone e foco.
- [x] **Testes unitários PHP:** runner standalone em `tests/unit/` (`bootstrap.php`, `run.php`, `csrf.test.php`, `upload.test.php`, `email.test.php`, `http.test.php`, `run-unit.mjs`) sem Composer/PHPUnit; `npm run test:unit` com 17/17 PASS; `email.php` com sanitização de cabeçalhos e handler CLI do `http.php` retornando código 1 em exceção não tratada.
- [x] **Suíte funcional ampliada:** de 182 para 220 verificações (login da instituição de exemplo, `X-Request-Id`/logs JSON, moderação bloqueada para comum mesmo com token, exclusão de evento com ID inválido/anônimo, exclusão de avaliação inválida, iniciar/confirmar presença inválidos, auto-seguir/solicitação/resposta de amizade por terceiro, favoritos com ação/método inválidos e isolamento, denúncias inválidas, alteração de senha divergente/GET/anônimo e perfil inexistente).
- [x] **Performance smoke:** `tests/perf-smoke.mjs` + `npm run test:perf` (login da conta da fixture via CSRF e medições em login, `csrf-token`, principal, `carregar_eventos`, `busca_rapida`, `park_amenities` e `park_reviews`), com limites de latência/throughput/erros configuráveis.
- [x] **Logs e erros:** `includes/http.php` com `X-Request-Id`, logs JSON Lines diários em `storage/logs/`, redação de segredos, resposta 500 genérica em HTML/JSON e instrumentação de endpoints/eventos de negócio.
- [x] **Deploy e CI:** `.github/workflows/ci.yml` executa check, a11y, unitários, performance e funcionais em MariaDB; `.github/workflows/deploy.yml` publica imagem no GHCR (tags `v*`/manual) e deploy SSH condicionado a secrets `DEPLOY_*`; `docker-compose.yml` aceita `SPARK_IMAGE`. Docker/deploy SSH não executados localmente (CLI Docker ausente/sem servidor de destino).
- [x] **Documentação:** `docs/` criado com `README.md`, `ARQUITETURA.md` (Mermaid + ER), `DEPLOY.md`, `APRESENTACAO.md`, `DESAFIOS-TECNICOS.md`, `ROTEIRO-VIDEO-GIF.md`, `POST-LINKEDIN.md` e 6 ADRs em `docs/adr/`; `MELHORIAS-PARA-CURRICULO.md` e `ORGANIZACAO.md` movidos para `docs/` com links relativos corrigidos; `README.md`, `CHANGELOG.md`, `tests/README.md` e `database/README.md` atualizados.
- [x] **Reorganização final:** bibliotecas PHP compartilhadas movidas da raiz para `includes/` (`config.php`, `conexao.php`, `csrf.php`, `upload.php`, `email.php`, `http.php`); raiz com entrypoints `index.php`/`csrf-token.php`, exemplo de config, Docker, licença, README e changelog; requires, Docker, CI e documentação ajustados.
- [x] **Validação final:** `npm run check`, `npm run check:a11y`, `npm run test:unit` (17/17), `npm test` (220/220), `npm run test:perf`, banco restaurado ao seed oficial, uploads/e-mails/logs de teste removidos e servidores locais encerrados.

### Fase 17 — seed público limpo, fixture sintética e entrega no GitHub (2026-12-21)

- [x] **Seed público limpo:** `database/banco-oficial.sql` mantém schema (15 tabelas) + parques de referência, categorias e amenidades; contas, eventos, avaliações, seguidores e instituição de demonstração foram removidos.
- [x] **Fixture sintética:** `tests/fixtures/seed-testes.sql` com contas `@example.com`, CPF/CNPJ de teste, eventos e avaliações fictícias, importada depois do seed oficial apenas em banco descartável de testes/CI.
- [x] **Testes migrados:** `tests/run-tests.mjs` e `tests/perf-smoke.mjs` usam as contas da fixture; asserções de instituição/logs ajustadas; suíte funcional **220/220 PASS**, unitários **17/17 PASS** e performance smoke OK.
- [x] **CI:** `.github/workflows/ci.yml` importa seed oficial + fixture antes dos testes; `database/seeds/dados-teste.sql` e `eventos-teste.sql` removidos.
- [x] **Documentação:** README, `database/README.md`, `tests/README.md`, `CHANGELOG.md`, `docs/DEPLOY.md`, `docs/APRESENTACAO.md`, `docs/POST-LINKEDIN.md`, `docs/ROTEIRO-VIDEO-GIF.md`, `docs/DESAFIOS-TECNICOS.md`, este guia e o roadmap atualizados; sem credenciais de demonstração, com cadastro local documentado e publicação pública opcional sem VPS.
- [x] **Git/GitHub:** `origin` configurado para `https://github.com/joaogmpereiradev/Spark.git`; README ajustado para projeto em grupo.
- [x] **Validação final:** `npm run check` (95 itens), `npm run check:a11y` OK, `npm run test:unit` 17/17, `npm test` 220/220, `npm run test:perf` OK; banco restaurado ao seed oficial limpo e artefatos de teste removidos.

---

## 5. O que foi arquivado

O manifesto completo está em [`_arquivo/LEIA-ME.md`](../_arquivo/LEIA-ME.md).

Resumo:

| Grupo | Itens principais |
|---|---|
| Cópias aninhadas | `teladeusuario/teladeusuario/`, `esqueciSenha/esqueciSenha/`, `formulario-cadastro-login/formulario-cadastro-usuario/` |
| Telas antigas | `tela-carregamento/`, `tela-de-erro/`, `perfil.html`, `telaPerfils.html`, `login.html`, `dashboard.html`, `cadastroEventoInst/` |
| CSS/SQL antigos | `atividades.css` da raiz, `tela-evento.css` da raiz, `Banco_Oficial(2)`, `Banco-Spark.sql` |
| Imagens sem uso | `gabiru.jpg`, `capoeira.jpg`, `show-ibirapuera.png`, `images.jpg`, categorias `.jpg`, `avatar-default.jpg` |
| Órfãos (Fase 11) | `logo-spark.png`, `map.svg`, avatar solto em `assets/uploads`, `imagem-perfil-matheus.jpg`, `telaprincipal.js`, `splash/`, `CNAME` |
| Curadoria (Fase 13) | `assets/images/avatar_padrao.png`, `telas/mapa/src/assets/avatar.png`, `auth/cadastro-instituicao/src/styles/styles.css` |
| Favoritos (Fase 14) | `telas/favoritos/index.html` (protótipo estático substituído por `index.php`) |

---

## 6. Pendências priorizadas

### P0 — validar antes de qualquer nova mudança

- [x] **Abrir o projeto em um servidor com PHP/MySQL** — validado em runtime portátil PHP 8.5.13 + MariaDB 11.4.14 em 2026-12-19 (Fase 10).
- [x] Testar o fluxo completo: `index.php` → login → principal → atividades → evento → perfil → minha conta (suíte 127/127).
- [x] Testar cadastro de usuário e de instituição (incluindo as verificações AJAX de CPF/e-mail/username/CNPJ) e uploads de avatar/evento/avaliação.
- [x] Revalidar a suíte funcional após a reorganização de pastas (Fase 12) e a curadoria de portfólio (Fase 13): **127/127 aprovadas**; após a Fase 14 (favoritos, qualidade e CI): **139/139 aprovadas**; após a Fase 15 (denúncias/moderação e token por e-mail): **182/182 aprovadas**.
- [ ] Opcional: repetir a suíte funcional sob Apache/XAMPP para validar `.htaccess` e `ErrorDocument 404`.
- [x] **Git inicializado** e baseline commitado (`2c81c0e`, ver seção 7).

### P1 — configuração única e portabilidade

- [x] Trocar os `require` de `verificacao.php` e os demais includes relativos por `__DIR__` (12 requires convertidos).
- [x] Substituir os caminhos fixos `/Spark-main/` por `BASE_URL` em `config.php` (43 referências em 20 arquivos PHP; JS/HTML ajustados).
- [x] Chave do Google Maps centralizada em `config.php` e fora do versionamento (`SPARK_GOOGLE_MAPS_KEY` ou `config.local.php`); falta apenas restringir a chave no console do Google.
- [x] Credenciais do banco lidas de variáveis de ambiente (`SPARK_DB_*`, incluindo `SPARK_DB_PORT`), com fallback local; `config.local.php` ignorado pelo git.
- [x] Suíte funcional portável versionada em `tests/run-tests.mjs` + `tests/README.md` (URL, cliente do banco e credenciais configuráveis por ambiente).
- [x] **Docker Compose** (`Dockerfile`, `docker-compose.yml`, `docker/apache.conf`, `.dockerignore`, `.env.example`) e **licença MIT** (`LICENSE`/`package.json`) — Fase 15; falta validar a subida em ambiente com Docker e publicar release/tag `v1.0.0`.

### P2 — consolidação de estrutura

- [x] Reorganizar as telas em `telas/` com nomes padronizados: `principal/`, `atividades/`, `evento/`, `perfil/`, `usuario/`, `favoritos/`, `mapa/` e `criar-evento/` (Fase 12).
- [x] Agrupar autenticação em `auth/`: `login/`, `cadastro-usuario/`, `cadastro-instituicao/`, `recuperar-senha/` e `verificacao.php` (Fase 12).
- [ ] Avaliar unificação de `telas/usuario/` + `telas/perfil/` — mantidas separadas na Fase 12 (área do usuário e perfil social).
- [x] Padronizar um único avatar padrão em `uploads/avatars/default_avatar.jpg` (Fase 13); duplicatas arquivadas em `_arquivo/`.
- [x] Revisar `auth/cadastro-instituicao/src/styles/styles.css` (a página carrega `../cadastro-usuario/src/styles/styles.css`); CSS não utilizado arquivado na Fase 13.
- [x] Mover CSS/JS compartilhados para `assets/css/` e `assets/js/` (`assets/css/style.css`, `assets/css/tokens.css` e `assets/js/csrf.js`).
- [x] Mover bibliotecas PHP compartilhadas para `includes/` e documentação técnica/portfólio para `docs/` (Fase 16), mantendo a raiz enxuta.

### P3 — funcionalidades e segurança

- [x] **Recuperação de senha corrigida:** consulta `Usuario.idUsuario`, valida e-mail/confirmação no servidor, cria sessão de recuperação, atualiza a senha com `password_hash` e está linkada no login. **Evolução concluída na Fase 15:** token aleatório por e-mail com hash SHA-256, validade de 30 minutos, uso único e rate limit.
- [x] **Canal de denúncias e moderação administrativa:** tabela `Denuncias`, API JSON com CSRF, modal no evento e no mapa, tela restrita a `tipo = 'admin'` e remoção de avaliação (Fase 15).
- [x] Validar uploads (extensão, tamanho e imagem real) em `processar_edicao_perfil.php`, `avaliar_evento.php` e `cadastro_evento.php` via `upload.php`.
- [x] Revisar consultas: `real_escape_string` eliminado; buscas e listagens usam prepared statements.
- [x] **Proteção CSRF** aplicada em formulários e endpoints de escrita; `excluir-evento.php` não aceita mais GET.
- [x] Seed público sem contas/eventos de demonstração; fixture de testes com hashes bcrypt próprios e cadastro local documentado (`database/README.md`, Fase 17).
- [x] Favoritos de parques full-stack: tabela `Favoritos`, API JSON com CSRF e isolamento por usuário, tela autenticada com busca/deep link e botão no painel do mapa (Fase 14).
- [x] `404.html` criado (renomeado de `pagina-erro.html`); exemplo de `ErrorDocument 404` comentado no `.htaccess` - descomente e ajuste o caminho conforme a publicação.
- [x] Tokens de design/acessibilidade, testes unitários PHP, suíte com 220 verificações, logs JSON/erros, performance smoke, ADRs, diagramas e deploy preparado (Fase 16).

---

## 7. Como continuar em outra sessão

1. Leia este arquivo até o fim.
2. Confira a seção 6 e escolha **um** bloco de pendências (recomendado: P0 antes de P1).
3. O git já está inicializado (baseline no commit `2c81c0e`). Antes de mexer em código, garanta um estado limpo:

```powershell
git status
git add -A
git commit -m "estado antes da proxima mudanca"
```

4. Faça uma mudança pequena, procure referências antes de mover arquivos e rode as verificações da seção 9.
5. Atualize a seção 4 com o que foi feito, a seção 6 com o que sobrou e a data no topo.
6. Registre qualquer arquivamento novo em `_arquivo/LEIA-ME.md`.

**Próxima tarefa sugerida:** revisar o diff, fazer commit/push para o repositório existente (`joaogmpereiradev/Spark`) e publicar a release/tag `v1.0.0`; restringir a chave do Maps no console do Google; opcionalmente publicar uma demo pública sem VPS (PaaS gratuito/container), validar `docker compose up --build` em máquina com Docker, repetir a suíte sob Apache/XAMPP, gravar vídeo/GIF, publicar o post do LinkedIn e fixar o repositório no perfil. O backlog P3 restante opcional é migrar para Composer/PSR-4 e camadas de repositório/serviço.

---

## 8. Convenções propostas

- **Pastas de tela:** `telas/<nome>` em minúsculas e kebab-case (ex.: `telas/principal/`, `telas/criar-evento/`).
- **Autenticação:** `auth/<fluxo>/` (`login/`, `cadastro-usuario/`, `cadastro-instituicao/`, `recuperar-senha/`) e guard de sessão em `auth/verificacao.php`.
- **Arquivos de tela:** `<nome>.php`, `<nome>.css`, `<nome>.js` dentro da própria pasta.
- **Endpoints/actions:** verbos claros (`confirmar_presenca.php`, `excluir-evento.php`).
- **Configuração e bibliotecas:** `includes/config.php` (constantes como `BASE_URL` e chave do Maps via ambiente/`config.local.php`), `includes/conexao.php` (banco via `SPARK_DB_*`), `includes/csrf.php`, `includes/upload.php`, `includes/email.php` e `includes/http.php`; as telas não devem duplicar credenciais nem lógica compartilhada.
- **Documentação:** guias técnicos e de portfólio em `docs/` (`ARQUITETURA.md`, `DEPLOY.md`, `APRESENTACAO.md`, `DESAFIOS-TECNICOS.md`, `ROTEIRO-VIDEO-GIF.md`, `POST-LINKEDIN.md`, `adr/`); README e CHANGELOG na raiz.
- **Banco:** `database/` para schema e seeds; nunca duplicar SQL dentro de pastas de formulário.
- **Assets:** CSS global/tokens em `assets/css/`, JS compartilhado em `assets/js/`; imagens próprias de cada tela junto à tela; uploads de runtime em `uploads/{avatars,categorias,eventos,avaliacoes}/`, com avatar padrão em `uploads/avatars/default_avatar.jpg` e caminhos gravados no banco relativos à raiz (`uploads/...`).
- **Descarte:** sempre `_arquivo/` com o caminho original preservado e registro em `_arquivo/LEIA-ME.md`.
- **Includes:** preferir `require_once __DIR__ . '/...'` a caminhos relativos ao diretório de trabalho, ajustando a profundidade conforme a pasta (ex.: `../../includes/...` em `auth/*` e `telas/*`, `../../../../includes/...` em `telas/mapa/src/javascript/*`).

---

## 9. Comandos úteis (PowerShell)

**Contar arquivos ativos e arquivados**

```powershell
(Get-ChildItem -Recurse -File -Force |
  Where-Object { $_.FullName -notmatch '\\_arquivo\\|\\\.git\\' -and $_.Name -ne 'config.local.php' }).Count
(Get-ChildItem '_arquivo' -Recurse -File).Count
```

**Procurar duplicatas exatas na área ativa**

```powershell
Get-ChildItem -Recurse -File -Force |
  Where-Object { $_.FullName -notmatch '\\_arquivo\\|\\\.git\\' -and $_.Name -ne 'config.local.php' } |
  Get-FileHash -Algorithm MD5 |
  Group-Object Hash |
  Where-Object Count -gt 1
```

**Procurar referências a um caminho/nome antes de mover**

```powershell
$busca = 'nome-ou-caminho'
Get-ChildItem -Recurse -Include *.php,*.html,*.js,*.css -File |
  Where-Object { $_.FullName -notmatch '\\_arquivo\\' } |
  Select-String -Pattern $busca
```

**Listar todas as conexões duplicadas**

```powershell
Get-ChildItem -Recurse -Filter *.php -File |
  Where-Object { $_.FullName -notmatch '\\_arquivo\\' } |
  Select-String -Pattern 'new mysqli|mysqli_connect'
```

**Listar caminhos absolutos `/Spark-main/`**

```powershell
Get-ChildItem -Recurse -Include *.php,*.html,*.js -File |
  Where-Object { $_.FullName -notmatch '\\_arquivo\\' } |
  Select-String -Pattern '/Spark-main/'
```

**Validar sintaxe PHP (quando o PHP estiver instalado)**

```powershell
Get-ChildItem -Recurse -Filter *.php -File |
  Where-Object { $_.FullName -notmatch '\\_arquivo\\|\\\.git\\' -and $_.Name -ne 'config.local.php' } |
  ForEach-Object { php -l $_.FullName }
```

**Validar sintaxe JavaScript e rodar a suíte funcional** (com PHP + banco ativos)

```powershell
node --check tests/run-tests.mjs
node tests/run-tests.mjs
```

**Verificações estáticas locais** (PHP lint, sintaxe JS/MJS, links Markdown e guarda de chaves)

```powershell
npm run check
```

---

## 10. Histórico de sessões

| Data | Sessão | Resultado |
|---|---|---|
| 2026-12-10 | Organização inicial | Inventário, 77 arquivos arquivados, banco movido para `database/`, duplicatas exatas zeradas, links principais corrigidos, guia criado. |
| 2026-12-10 | Conexão única | 24 arquivos migrados para `conexao.php`; `new mysqli` e `set_charset` agora existem apenas na configuração central. |
| 2026-12-10 | `BASE_URL` única | `config.php` com detecção automática; 43 caminhos fixos removidos, 12 requires convertidos para `__DIR__`, JS/HTML ajustados e git inicializado. |
| 2026-12-10 | Configuração sensível | Credenciais do banco via ambiente; chave do Maps em `config.php`; mapa convertido para `index.php`. |
| 2026-12-10 | Recuperação de senha | Fluxo consertado e `redefinir-senha.php` criado; login com link e mensagem de sucesso. |
| 2026-12-10 | Uploads | `upload.php` criado e aplicado nos 3 pontos de upload; redirecionamentos quebrados corrigidos. |
| 2026-12-10 | Consultas preparadas | `real_escape_string` removido; buscas e listagens migradas para prepared statements. |
| 2026-12-10 | CSRF | `csrf.php`, `csrf-token.php` e `assets/js/csrf.js`; formulários e endpoints de escrita protegidos; exclusão de evento e avaliação migradas para POST. |
| 2026-12-10 | Seeds | Senhas de exemplo passaram a usar hash bcrypt (dados de demonstração removidos do seed na Fase 17). |
| 2026-12-10 | Endurecimento | `.htaccess` bloqueia scripts nos uploads e adiciona cabeçalhos de segurança. |
| 2026-12-19 | Validação em runtime | PHP 8.5.13 + MariaDB 11.4.14; suíte funcional 127/127; corrigidos tabela `Amizades`, `Parque.place_id`, CNPJ (normalização/opcional) e robustez de amizades/avatar; banco restaurado ao seed. |
| 2026-12-19 | Limpeza de órfãos | 9 arquivos sem referência arquivados (0,71 MB) preservando caminhos: logo PNG, map.svg, avatar solto, foto `matheus`, `telaprincipal.js`, pasta `splash/` e `CNAME`; ativos: 120 / 11,91 MB. |
| 2026-12-19 | Reorganização de pastas | Estrutura em `auth/` + `telas/*` + `assets/css/`; `assets/uploads/` unificado em `uploads/avatars/`; requires/links/JS/uploads/docs atualizados; lint 47/47, JS 7/7, runtime 127/127; ativos: 119 / 11,92 MB. |
| 2026-12-19 | Curadoria de portfólio (Fase 13) | README de portfólio e `MELHORIAS-PARA-CURRICULO.md`; chave do Maps fora do Git via `config.local.php`/ambiente e aviso no mapa; suíte portável em `tests/` (127/127); avatar padrão unificado; deep link de parque por `place_id` persistido em `park_reviews`; código morto removido; CSS órfão e imagens arquivados; ativos: 120 / 11,95 MB. |
| 2026-12-19 | Favoritos, qualidade e CI (Fase 14) | Tabela `Favoritos` e API JSON com CSRF; tela “Meus Favoritos” com busca, remoção e deep link; botão de favoritar no painel do mapa; protótipo `index.html` arquivado em `_arquivo/`; `npm run check` (50/50 PHP, 10/10 JS, 6/6 docs), CI, `CHANGELOG.md` e suíte 139/139; ativos: 126 / 11,99 MB + 93 arquivados / 17,76 MB. |
| 2026-12-21 | Docker, licença, denúncias/moderação e token por e-mail (Fase 15) | `Dockerfile`, `docker-compose.yml`, `docker/apache.conf`, `.dockerignore`, `.env.example`, `LICENSE` MIT e metadados; tabelas `Denuncias` e `Recuperacao_senha`; `email.php` (file/mail/smtp), reset com token hasheado/expiração/uso único/rate limit; API de denúncias com CSRF, modal acessível e tela admin restrita a `tipo = 'admin'`; conta administradora de exemplo no seed (removida na Fase 17); `npm run check` 71 itens (53/53 PHP, 11/11 JS, 6/6 docs) e suíte 182/182; ativos: 139 / ~12,07 MB + 93 arquivados / 17,76 MB. |
| 2026-12-21 | Fechamento de portfólio e reorganização (Fase 16) | `includes/` para bibliotecas PHP compartilhadas, `docs/` para roadmap/organização/ADRs/guias e raiz enxuta; tokens CSS e auditoria de acessibilidade; testes unitários PHP (17/17) em runner standalone; suíte funcional 220/220 com autorização/bordas e seed institucional; logs JSON Lines/`X-Request-Id`/erro 500 genérico; `tests/perf-smoke.mjs`; deploy GHCR + SSH opcional; `docs/ARQUITETURA.md` com diagramas Mermaid/ER; README/CHANGELOG/tests README/database README atualizados; `npm run check` e `check:a11y` OK; banco restaurado ao seed e artefatos limpos. |
| 2026-12-21 | Seed público limpo e fixture sintética (Fase 17) | `database/banco-oficial.sql` sem contas/eventos/avaliações de demonstração; `tests/fixtures/seed-testes.sql` sintética para testes/CI; `tests/run-tests.mjs` e `tests/perf-smoke.mjs` migrados (220/220 PASS); `database/seeds/*` removidos; CI importa seed + fixture; README/docs sem credenciais demo e com publicação pública opcional sem VPS; `origin` configurado para `joaogmpereiradev/Spark`; validação completa (check 95, a11y OK, unit 17/17, funcional 220/220, perf OK); banco restaurado ao seed oficial limpo e artefatos removidos. |
