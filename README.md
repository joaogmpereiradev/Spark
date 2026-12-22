# Spark

Aplicação web para descobrir parques, organizar eventos e conectar pessoas. O projeto usa PHP 8 com MySQL/MariaDB, JavaScript sem framework e Google Maps/Places para a navegação por parques.

## Funcionalidades

- **Contas e acesso:** cadastro de usuário e de instituição, login com sessão regenerada, logout, recuperação de senha por e-mail com token de uso único e perfis públicos com avatar.
- **Eventos:** feed com busca e filtros, criação pelo formulário ou pelo mapa, detalhes do evento, confirmação de presença, início/finalização, avaliações com foto e exclusão pelo organizador.
- **Mapa:** busca de parques via Google Places, horários, endereço, telefone, fotos, avaliações, votação de amenidades e criação de eventos vinculados a um parque.
- **Rede social:** seguir/seguidores, solicitações de amizade, favoritos e listagem de eventos de amigos.
- **Moderação:** denúncia de avaliações de eventos e parques e painel administrativo para analisar e remover conteúdo.
- **Segurança:** tokens CSRF em todas as escritas, prepared statements, hash bcrypt de senhas, validação de uploads, isolamento de dados por usuário e logs estruturados.

## Stack

| Camada | Tecnologia |
| --- | --- |
| Frontend | HTML5, CSS3 (folha única em `assets/css/style.css`), JavaScript ES6+ |
| Backend | PHP 8 procedural com bibliotecas compartilhadas em `includes/` |
| Banco | MySQL 8 ou MariaDB 10.4+ com `mysqli` e prepared statements |
| Mapas | Google Maps JavaScript API e Places |
| Infraestrutura | XAMPP/Laragon, servidor embutido do PHP ou Docker Compose |
| Qualidade | Node.js 18+, `php -l`, `node --check`, GitHub Actions |

## Estrutura

```text
Spark-main/
├── index.php                  # roteador: sessão -> tela principal ou login
├── csrf-token.php             # entrega o token CSRF da sessão (JSON)
├── includes/                  # config, conexão, CSRF, upload, e-mail e HTTP/logs
├── auth/                      # login, cadastros, recuperação de senha e guard de sessão
├── telas/                     # principal, atividades, evento, perfil, usuário, mapa, favoritos, admin
├── assets/
│   ├── css/style.css          # folha de estilo única e escopada por página
│   └── js/                    # csrf.js, denuncias.js, confirmacoes.js e form-navegacao.js
├── database/banco-oficial.sql # schema e dados públicos
├── docs/                      # arquitetura, organização, deploy, decisões e ADRs
├── tests/                     # suíte funcional HTTP, testes unitários e performance smoke
├── scripts/                   # verificações estáticas e auditoria de acessibilidade
├── storage/                   # e-mails locais e logs (bloqueados na web)
├── uploads/                   # imagens de runtime (avatars, categorias, eventos, avaliações)
└── Dockerfile, docker-compose.yml, .env.example
```

A estrutura detalhada e o mapa de telas estão em [`docs/ORGANIZACAO.md`](docs/ORGANIZACAO.md).

## Segurança

- Todas as operações de escrita exigem token CSRF (`includes/csrf.php`, `csrf-token.php` e `assets/js/csrf.js`).
- Telas privadas passam por `auth/verificacao.php`; endpoints JSON validam a sessão e o usuário autenticado.
- Consultas usam prepared statements com `bind_param`.
- Senhas usam `password_hash`/`password_verify`; a recuperação usa token aleatório armazenado apenas como SHA-256, com expiração, uso único e limite de solicitações.
- Uploads validam extensão, tamanho (5 MB) e imagem real com `getimagesize`.
- Credenciais e chaves ficam em variáveis de ambiente ou `config.local.php`, fora do versionamento.
- Erros inesperados são registrados em `storage/logs/app-AAAA-MM-DD.log` em JSON Lines, com redação de dados sensíveis e `X-Request-Id`.

## Como rodar

### Docker Compose

Requisitos: Docker e Docker Compose.

```bash
cp .env.example .env
docker compose up --build
```

Acesse `http://localhost:8080/` (ou a porta definida em `SPARK_PORT`). O ambiente sobe PHP 8.4 + Apache, MariaDB 11.4 e importa `database/banco-oficial.sql` automaticamente. Ajuste `SPARK_GOOGLE_MAPS_KEY` e as variáveis de e-mail no `.env` quando necessário.

### Local

Requisitos: PHP 8.x com `mysqli` e `fileinfo`, MySQL 8 ou MariaDB 10.4+, e Node.js 18+ para as verificações.

1. Importe o banco:

```bash
mysql -u root < database/banco-oficial.sql
```

2. Configure as credenciais do banco por variáveis de ambiente, se necessário:

| Variável | Padrão local |
| --- | --- |
| `SPARK_DB_HOST` | `localhost` |
| `SPARK_DB_PORT` | `3306` |
| `SPARK_DB_USER` | `root` |
| `SPARK_DB_PASS` | vazio |
| `SPARK_DB_NAME` | `Spark` |

3. Google Maps (opcional): copie `config.local.example.php` para `config.local.php` e informe a chave, ou defina `SPARK_GOOGLE_MAPS_KEY`. Sem chave, a tela do mapa exibe um aviso de configuração.

4. Suba o servidor:

```bash
php -S 127.0.0.1:8000 -t .
```

Acesse `http://127.0.0.1:8000/`. Em XAMPP/Laragon, coloque o projeto em `htdocs`/`www` e use a URL da subpasta. Os cabeçalhos de `.htaccess` são aplicados apenas em Apache com `AllowOverride` habilitado.

5. Primeiro acesso: cadastre uma conta em `auth/cadastro-usuario/cadastro-usuario.html` ou uma instituição em `auth/cadastro-instituicao/cadastro-instituicao.html`. Para acessar a moderação, promova a conta:

```sql
UPDATE Spark.Usuario SET tipo = 'admin' WHERE email = 'seu@email.com';
```

Transporte de e-mail e demais variáveis estão em [`docs/ARQUITETURA.md`](docs/ARQUITETURA.md) e [`docs/DEPLOY.md`](docs/DEPLOY.md).

## Testes e qualidade

| Comando | O que valida |
| --- | --- |
| `npm run check` | Lint PHP, sintaxe JS/MJS, links da documentação e proteção contra chave do Maps versionada |
| `npm run check:a11y` | Auditoria estática de acessibilidade e folha de estilo única |
| `npm run test:unit` | Testes unitários PHP de CSRF, upload, e-mail, HTTP e logs |
| `npm test` | Suíte funcional HTTP real (220 verificações) com cookies, CSRF, banco, uploads e e-mails |
| `npm run test:perf` | Teste de fumaça de performance nos endpoints de leitura |

```bash
npm run check
npm run check:a11y
npm run test:unit

# Antes dos testes funcionais, importe o seed e a fixture em um banco descartável
mysql -u root < database/banco-oficial.sql
mysql -u root < tests/fixtures/seed-testes.sql

php -S 127.0.0.1:8000 -t .
npm test
npm run test:perf
```

A suíte funcional grava dados e arquivos de teste; use um banco descartável ou reimporte `database/banco-oficial.sql` depois para voltar ao estado limpo. Por padrão, o teste de recuperação de senha lê os e-mails gerados em `storage/mail/` (transporte `file`); detalhes e variáveis opcionais estão em [`tests/README.md`](tests/README.md). O workflow [`.github/workflows/ci.yml`](.github/workflows/ci.yml) executa todas as verificações e a suíte em MariaDB a cada push/PR, importando o seed oficial e a fixture. O workflow [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml) é opcional: publica a imagem no GHCR em tags `v*`/execução manual e faz deploy SSH somente se os secrets `DEPLOY_*` existirem (ver [`docs/DEPLOY.md`](docs/DEPLOY.md)).

> **Limitações honestas:** o Docker Compose e o workflow de deploy SSH foram preparados e revisados estaticamente, mas não puderam ser executados nesta máquina (Docker CLI ausente / sem servidor de destino). Os testes unitários usam um runner PHP standalone versionado em `tests/unit/` em vez de PHPUnit/Composer. A publicação de uma demo pública é opcional e não exige VPS; a restrição da chave do Maps no Google Cloud segue como item manual do roadmap.

## Decisões técnicas e aprendizados

- **PHP procedural organizado em módulos**, sem framework, para consolidar fundamentos de HTTP, sessões, SQL e segurança antes de adotar abstrações de terceiros. Bibliotecas compartilhadas ficam em `includes/` e o código pode evoluir para Composer/PSR-4 quando fizer sentido.
- **Configuração centralizada:** `BASE_URL` é detectada automaticamente em `includes/config.php`; credenciais do banco, chave do Maps e transporte de e-mail ficam fora do versionamento.
- **Segurança como parte do fluxo:** CSRF, prepared statements, hash de senha, validação de upload, rate limit/token de recuperação, autorização por usuário/tipo e logs com redação de segredos foram aplicados de forma transversal e verificados por testes de runtime.
- **Documentação viva:** [`docs/ORGANIZACAO.md`](docs/ORGANIZACAO.md) registra a estrutura e o histórico; [`docs/MELHORIAS-PARA-CURRICULO.md`](docs/MELHORIAS-PARA-CURRICULO.md) mantém o backlog priorizado; [`docs/ARQUITETURA.md`](docs/ARQUITETURA.md) traz diagramas de arquitetura e ER; [`docs/adr/`](docs/adr/README.md) registra as decisões.
- **Reorganização final:** documentação em `docs/`, bibliotecas PHP em `includes/` e raiz enxuta com apenas entrypoints, configuração de exemplo, licença e README.

## Documentação

- [`docs/README.md`](docs/README.md) - índice da documentação técnica e de portfólio.
- [`docs/ARQUITETURA.md`](docs/ARQUITETURA.md) - visão de componentes, ciclo de requisição, segurança e diagrama ER (Mermaid).
- [`docs/DEPLOY.md`](docs/DEPLOY.md) - execução local (PHP/Docker/Apache), publicação opcional, CI/CD e release.
- [`docs/MELHORIAS-PARA-CURRICULO.md`](docs/MELHORIAS-PARA-CURRICULO.md) - roadmap vivo, backlog priorizado, evidências e métricas.
- [`docs/ORGANIZACAO.md`](docs/ORGANIZACAO.md) - mapa da estrutura ativa, convenções, arquivo morto e histórico de sessões.
- [`docs/APRESENTACAO.md`](docs/APRESENTACAO.md) - roteiro de apresentação (2 min) e perguntas frequentes.
- [`docs/DESAFIOS-TECNICOS.md`](docs/DESAFIOS-TECNICOS.md) - problemas reais e trade-offs.
- [`docs/ROTEIRO-VIDEO-GIF.md`](docs/ROTEIRO-VIDEO-GIF.md) - roteiro para gravar vídeo/GIF de portfólio.
- [`docs/POST-LINKEDIN.md`](docs/POST-LINKEDIN.md) - rascunho de post para LinkedIn.
- [`docs/adr/`](docs/adr/README.md) - registros de decisões de arquitetura.
- [`CHANGELOG.md`](CHANGELOG.md) - histórico resumido das mudanças do projeto.
- [`database/README.md`](database/README.md) - observações de esquema, seed limpo e fixture sintética de testes.
- [`tests/README.md`](tests/README.md) - pré-requisitos e variáveis dos testes funcionais, unitários e de performance.

## Licença

Distribuído sob a licença [MIT](LICENSE).
