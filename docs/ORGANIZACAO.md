# Organização do projeto

Este documento descreve a estrutura de pastas, o mapa das telas e as convenções de código do Spark. Para visão de componentes, fluxo de requisição e modelo de dados, consulte [ARQUITETURA.md](ARQUITETURA.md). Decisões isoladas estão nos [ADRs](adr/README.md).

## Estrutura

```text
Spark-main/
├── index.php                    # roteador: sessão -> tela principal ou login
├── csrf-token.php               # entrega o token CSRF da sessão (JSON)
├── config.local.example.php     # modelo de config.local.php (não versionado)
├── 404.html                     # página de erro
├── .htaccess                    # cabeçalhos de segurança e bloqueios (Apache)
├── .env.example                 # variáveis do Docker Compose e e-mail
├── Dockerfile                   # PHP 8.4 + Apache com mysqli e mod_headers
├── docker/apache.conf           # VirtualHost/AllowOverride do container
├── docker-compose.yml           # PHP+Apache, MariaDB 11.4 e importação do seed
├── package.json                 # scripts check, check:a11y, test, test:unit, test:perf
├── includes/                    # bibliotecas PHP compartilhadas (bloqueadas na web)
│   ├── config.php               # BASE_URL e chave do Google Maps
│   ├── conexao.php              # conexão única com o banco (SPARK_DB_*)
│   ├── csrf.php                 # geração, validação e exigência de token CSRF
│   ├── upload.php               # validação compartilhada de imagens
│   ├── email.php                # envio de e-mail (file, mail ou smtp)
│   └── http.php                 # request ID, logs JSON Lines e erro 500 genérico
├── auth/
│   ├── verificacao.php          # guard de sessão das telas privadas
│   ├── login/                   # login, processamento e logout
│   ├── cadastro-usuario/        # cadastro HTML/PHP, validações AJAX e script
│   ├── cadastro-instituicao/    # cadastro HTML/PHP e validação de CNPJ
│   └── recuperar-senha/         # solicitação de link, token e redefinição
├── telas/
│   ├── principal/               # feed, eventos e busca rápida
│   ├── atividades/              # eventos do usuário e exclusão
│   ├── evento/                  # detalhes, presença, avaliações e imagens
│   ├── perfil/                  # perfil social, seguidores e amizades
│   ├── usuario/                 # conta, perfil público, senha e contato
│   ├── favoritos/               # parques favoritos (página, API JSON e JS)
│   ├── mapa/                    # mapa, Places, avaliações e eventos no parque
│   ├── denuncias/               # API JSON para denúncias de avaliações
│   ├── admin/                   # moderação restrita a administradores
│   └── criar-evento/            # criação de eventos pelo formulário
├── assets/
│   ├── css/style.css            # folha de estilo única do projeto
│   └── js/                      # csrf.js, denuncias.js, confirmacoes.js e form-navegacao.js
├── database/
│   ├── banco-oficial.sql        # schema e dados públicos (parques, categorias, amenidades)
│   └── README.md
├── docs/                        # documentação técnica
├── tests/
│   ├── run-tests.mjs            # suíte funcional HTTP
│   ├── perf-smoke.mjs           # teste de fumaça de performance
│   ├── unit/                    # runner PHP standalone e testes unitários
│   ├── fixtures/seed-testes.sql # fixture sintética para testes e CI
│   └── README.md
├── scripts/
│   ├── check.mjs                # lint PHP, sintaxe JS, links Markdown e guarda de chaves
│   └── check-a11y.mjs           # auditoria estática de acessibilidade
├── storage/                     # e-mails (.eml) e logs locais (bloqueado na web)
├── uploads/                     # imagens de runtime (avatars, categorias, eventos, avaliações)
└── .github/workflows/           # ci.yml (verificações e testes) e deploy.yml (GHCR + SSH opcional)
```

## Mapa das telas ativas

| Tela | Entrada | Arquivos de apoio |
|---|---|---|
| Login | `auth/login/login.php` | `processa_login.php`, `logout.php` |
| Cadastro de usuário | `auth/cadastro-usuario/cadastro-usuario.html` | `cadastro.php`, `verificar_cpf/email/username.php`, `src/javascript/script.js`, `assets/js/form-navegacao.js` |
| Cadastro de instituição | `auth/cadastro-instituicao/cadastro-instituicao.html` | `cadastro-instituicao.php`, `src/verificar_cnpj.php`, `src/javascript/script-instituicao.js`, `assets/js/form-navegacao.js` |
| Recuperar senha | `auth/recuperar-senha/esqueciSenha.html` | `confirmaEmail.php` (gera token e envia e-mail), `redefinir-senha.php`, `javascript/script.js` |
| Principal | `telas/principal/telaprincipal.php` | `telaprincipal.js`, `carregar_eventos.php`, `busca_rapida.php` |
| Atividades | `telas/atividades/atividades.php` | `atividades.js`, `excluir-evento.php` |
| Evento | `telas/evento/tela-evento.php` | `tela-evento.js`, `confirmar_presenca.php`, `avaliar_evento.php`, `excluir_avaliacao.php`, `iniciar_evento.php` |
| Perfil / amigos | `telas/perfil/perfil.php` | `perfil.js`, `src/perfil.js`, `buscar_usuarios.php`, `adicionar_amigo.php`, `seguir.php`, `enviar_solicitacao.php`, `responder_solicitacao.php` |
| Minha conta | `telas/usuario/teladeusuario.php` | `editar_perfil.php`, `alterar_senha.php`, `contato.php`, `minhas_avaliacoes.php`, `editar_perfil.js` |
| Perfil público | `telas/usuario/usuario.php` | `usuario.js` |
| Favoritos | `telas/favoritos/index.php` | `api.php` (JSON + CSRF), `favoritos.js` |
| Denúncias / moderação | `telas/admin/denuncias.php` | `telas/denuncias/api.php`, `assets/js/denuncias.js`, `assets/js/confirmacoes.js` |
| Mapa | `telas/mapa/index.php` | `src/javascript/script.js`, `park_amenities.php`, `park_reviews.php`, `salvar_evento_mapa.php` |
| Criar evento | `telas/criar-evento/criar_evento.html` | `cadastro_evento.php` |
| Erro | `404.html` | `assets/css/style.css` |

Todas as telas carregam apenas a folha única `assets/css/style.css` (além de Font Awesome e Google Maps quando necessário). Os estilos específicos são escopados pela classe `page-*` aplicada no `<body>`.

## Convenções

- **Pastas de tela:** `telas/<nome>` em minúsculas e kebab-case (ex.: `telas/criar-evento/`).
- **Autenticação:** `auth/<fluxo>/` e guard de sessão em `auth/verificacao.php`.
- **Arquivos de tela:** `<nome>.php` e `<nome>.js` na própria pasta; estilos na folha única `assets/css/style.css`, escopados por `body.page-*`.
- **Endpoints:** nomes claros para a ação (`confirmar_presenca.php`, `excluir-evento.php`), sempre com validação de método, sessão e CSRF.
- **Includes:** `require_once __DIR__ . '/...'`, ajustando a profundidade conforme a pasta (`../../includes/` em `auth/*` e `telas/*`; `../../../../includes/` em `telas/mapa/src/javascript/`).
- **Configuração:** `includes/config.php` centraliza `BASE_URL` e a chave do Google Maps; credenciais do banco ficam em `includes/conexao.php`, lidas de variáveis `SPARK_DB_*` ou `config.local.php`.
- **Links internos:** usam `BASE_URL`, detectado automaticamente para raiz do domínio ou subpasta.
- **Banco:** schema e dados públicos somente em `database/banco-oficial.sql`; dados de teste ficam em `tests/fixtures/seed-testes.sql` e nunca devem ser importados em produção.
- **Assets:** CSS único em `assets/css/style.css`; JS compartilhado em `assets/js/`; imagens de runtime em `uploads/{avatars,categorias,eventos,avaliacoes}/`, com caminhos relativos à raiz do projeto.
- **Documentação:** guias técnicos em `docs/`, apresentação e instruções de uso no `README.md`, histórico de versões no `CHANGELOG.md`.

## Verificação

```bash
npm run check        # lint PHP, sintaxe JS, links Markdown e guarda de chaves
npm run check:a11y   # auditoria estática de acessibilidade
npm run test:unit    # testes unitários PHP
npm test             # suíte funcional HTTP (requer servidor e banco)
npm run test:perf    # teste de fumaça de performance (requer servidor e banco)
```

Detalhes de pré-requisitos e variáveis estão em [`tests/README.md`](../tests/README.md).
