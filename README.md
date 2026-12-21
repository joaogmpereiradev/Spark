# Spark

> Aplicação web full-stack para descobrir parques, organizar eventos e conectar pessoas.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%2FMariaDB-database-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?logo=javascript&logoColor=black)
![Testes](https://img.shields.io/badge/testes-220%2F220%20runtime-1A9929)
![Unitários](https://img.shields.io/badge/unit%C3%A1rios-17%2F17%20PHP-777BB4)
![Status](https://img.shields.io/badge/status-em%20evolu%C3%A7%C3%A3o-5ED925)

<p align="center">
  <img src="https://github.com/user-attachments/assets/c8fa1750-b2eb-45f9-b7e7-47ffd47bcd82" width="800" alt="Tela de amenidades do parque no Spark" />
</p>
<p align="center">
  <img src="https://github.com/user-attachments/assets/109b0962-b4e4-4921-8483-44fe9d8e50d6" width="300" alt="Tela de detalhes do mapa no Spark" />
</p>

## Sobre o projeto

O **Spark** nasceu como projeto integrador do Instituto Federal (2025) e evoluiu para uma aplicação web completa de organização de eventos em parques. O sistema reúne descoberta de parques com Google Maps, criação e participação em eventos, avaliações com fotos, amizades/seguidores, perfis com upload de avatar, moderação de denúncias e um conjunto de proteções de segurança aplicadas no backend.

Além das funcionalidades, o repositório prioriza fundamentos de engenharia: código organizado em módulos (`auth/`, `telas/`, `includes/`, `assets/`, `database/`, `uploads/`, `docs/` e `tests/`), configuração centralizada, banco versionado, documentação viva, verificação estática e de acessibilidade (`npm run check` / `check:a11y`), CI em GitHub Actions, ambiente reproduzível com Docker Compose, deploy contínuo preparado (GHCR + SSH opcional), logs estruturados e uma suíte de testes com **220 verificações funcionais**, **17 testes unitários PHP** e **teste de fumaça de performance**.

## Funcionalidades

### Contas e autenticação
- Cadastro de usuário com validações assíncronas de CPF, e-mail e username.
- Cadastro de instituição com validação de CNPJ e opção de CNPJ vazio.
- Login com sessão regenerada (`session_regenerate_id`), logout e controle de acesso às telas privadas.
- Recuperação de senha com token aleatório de 64 caracteres hexadecimais enviado por e-mail: apenas o hash SHA-256 é armazenado em `Recuperacao_senha`, com expiração de 30 minutos, uso único, invalidação de tokens anteriores e limite de 3 solicitações por 15 minutos; a resposta é genérica para evitar enumeração de contas. Nova senha gravada com `password_hash` e login validado com `password_verify`.
- Envio de e-mail com transporte configurável em `includes/email.php`: `file` (padrão local, grava `.eml` em `storage/mail/` bloqueado na web), `mail` (função nativa do PHP) ou `smtp` (TLS/SSL e AUTH LOGIN).
- Sessões seguras: cookie de sessão, regeneração de ID no login, guard central `auth/verificacao.php` e logout.

### Eventos e parques
- Feed principal com busca rápida, filtros e eventos de amigos.
- Criação de eventos pelo formulário dedicado ou direto do mapa (com upload de imagem).
- Página de detalhes do evento, confirmação de presença, início/finalização e avaliações com nota, comentário e foto.
- Mapa integrado ao Google Places para buscar parques, ver horários, site, telefone, fotos e detalhes.
- Avaliações de parques, contagem de amenidades votadas pela comunidade e criação de eventos a partir do mapa.
- Tela “Minhas Avaliações” com deep link para o evento ou para o parque no mapa (quando o parque tem `place_id` cadastrado).

### Perfil e rede social
- Perfil público com estatísticas, eventos criados/participados e seguidores.
- Edição de perfil com pré-visualização e upload seguro de avatar.
- Seguir/deixar de seguir e solicitações de amizade (enviar, aceitar, recusar).
- Alteração de senha e página de contato/suporte.
- Parques favoritos: salvar/remover pelo painel do mapa (API JSON com CSRF e isolamento por usuário) e gerenciar na tela "Meus Favoritos", com busca e deep link de volta ao parque no mapa.

### Moderação e comunidade
- Denúncia de avaliações de evento e de parque por um modal acessível (motivo, detalhes opcionais e status), com validação de avaliação existente, bloqueio de auto-denúncia e de denúncia duplicada.
- Tabela `Denuncias` para registrar o relato e o histórico de análise (`pendente`, `em_analise`, `aceita`, `rejeitada`).
- Área restrita de moderação em `telas/admin/denuncias.php`, acessível somente a usuários `tipo = 'admin'` pelo menu "Moderação de Denúncias": resumo por status, visualização da avaliação denunciada, alteração de status, rejeição/aceite e remoção definitiva da avaliação (incluindo imagem no evento).

## Stack e arquitetura

| Camada | Tecnologias | Responsabilidade |
| --- | --- | --- |
| Frontend | HTML5, CSS3, JavaScript (ES6+) | Interfaces responsivas, formulários, modais e chamadas `fetch` |
| Backend | PHP 8 (procedural, sem framework) | Sessões, validação, regras de negócio e endpoints JSON |
| Banco de dados | MySQL/MariaDB (`mysqli` + prepared statements) | Persistência de usuários, eventos, parques, avaliações e relações sociais |
| Mapas | Google Maps JavaScript API + Places | Busca de parques, detalhes, amenidades e criação de eventos geolocalizados |
| Infra local | XAMPP/Laragon, servidor embutido do PHP ou Docker Compose, `.htaccess` | Execução local reproduzível e cabeçalhos/bloqueios no Apache |
| Qualidade | Node.js (`tests/run-tests.mjs`, `scripts/check.mjs`), `php -l`, `node --check`, GitHub Actions | Suíte funcional HTTP, verificações estáticas e CI |

```mermaid
flowchart LR
    U[Navegador<br/>HTML, CSS, JS] -->|HTTP / fetch JSON| P[PHP 8<br/>auth, telas e endpoints]
    P -->|mysqli prepared statements| DB[(MySQL / MariaDB)]
    P -->|upload validado| F[uploads/]
    JS[JavaScript] -->|Places API| GM[Google Maps]
    T[Suíte Node.js] -->|HTTP + SQL| P
```

### Estrutura de pastas

```text
Spark-main/
├── index.php                 # roteador inicial (sessão -> principal ou login)
├── csrf-token.php            # endpoint que entrega o token CSRF da sessão (JSON)
├── config.local.example.php  # modelo de config.local.php (não versionado)
├── 404.html                  # página de erro canônica
├── includes/                 # bibliotecas PHP compartilhadas (bloqueadas na web)
│   ├── config.php            # BASE_URL e chave do Google Maps via ambiente/config.local.php
│   ├── conexao.php           # conexão única com o banco (SPARK_DB_*)
│   ├── csrf.php              # geração, validação e exigência de token CSRF
│   ├── upload.php            # validação compartilhada de imagens
│   ├── email.php             # envio de e-mail (file, mail ou smtp)
│   └── http.php              # request ID, logs JSON Lines, erro 500 genérico
├── auth/                     # login, cadastros, recuperação de senha e guard de sessão
├── telas/                    # principal, atividades, evento, perfil, usuário, favoritos, mapa, denúncias, admin e criar-evento
├── assets/                   # CSS global + tokens (css/tokens.css) e JS compartilhado (csrf.js, denuncias.js)
├── storage/                  # e-mails locais (mail/) e logs (logs/), bloqueados na web
├── uploads/                  # imagens de runtime (avatars, categorias, eventos, avaliações)
├── database/                 # banco-oficial.sql (seed limpo) e README do banco
├── docs/                     # documentação técnica e de portfólio (ADRs, arquitetura, deploy, apresentação)
├── tests/                    # suíte funcional HTTP, testes unitários PHP, performance smoke e fixture sintética
├── scripts/                  # check.mjs (estático) e check-a11y.mjs (acessibilidade)
├── Dockerfile / docker/ / docker-compose.yml # ambiente reproduzível (PHP + Apache + MariaDB + seed)
├── .env.example              # modelo de variáveis do Docker Compose e e-mail
├── .github/workflows/        # ci.yml (checks/testes) e deploy.yml (GHCR + SSH opcional)
├── LICENSE                   # licença MIT
├── package.json              # scripts: check, check:a11y, test, test:unit, test:perf
├── CHANGELOG.md              # histórico resumido de mudanças
├── README.md
└── _arquivo/                 # material fora da área ativa (ignorado no git)
```

## Segurança e boas práticas

- **CSRF:** todos os formulários POST e endpoints de escrita exigem token (`csrf.php`, `csrf-token.php` e `assets/js/csrf.js`). Exclusões (evento/avaliação), favoritos, denúncias e ações de moderação só alteram dados via POST.
- **Autorização:** telas privadas usam `auth/verificacao.php`; endpoints JSON (favoritos, denúncias, presença, amizades etc.) validam a sessão no servidor e isolam os dados por usuário (`idUsuario`). A área de moderação verifica no servidor se o usuário autenticado tem `tipo = 'admin'` e responde 403 para os demais.
- **SQL:** consultas com prepared statements e `bind_param`; sem concatenação de entrada do usuário.
- **Senhas e tokens:** hash bcrypt com `password_hash` e verificação com `password_verify`; a sessão é regenerada no login. Tokens de recuperação são aleatórios (`random_bytes(32)`), armazenados apenas como SHA-256, expiram em 30 minutos, são de uso único e têm limite de solicitações (3 a cada 15 minutos); o link é enviado por e-mail com resposta genérica para evitar enumeração.
- **Uploads:** extensão permitida, limite de 5 MB e verificação de imagem real com `getimagesize` (`upload.php`). Os diretórios de upload têm `.htaccess` bloqueando execução de scripts.
- **Configuração:** credenciais do banco, chave do Google Maps e transporte de e-mail são lidos de variáveis de ambiente ou de `config.local.php` (não versionado). Use `config.local.example.php` e `.env.example` como modelos. E-mails de desenvolvimento ficam em `storage/mail/`, bloqueado por `storage/.htaccess` em Apache.
- **Cabeçalhos HTTP:** `.htaccess` da raiz adiciona `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` e `Permissions-Policy` em Apache com `mod_headers`. `includes/http.php` adiciona `X-Request-Id` e respostas 500 genéricas em HTML/JSON.
- **Logs e diagnóstico:** eventos relevantes e erros não tratados são gravados em JSON Lines em `storage/logs/app-AAAA-MM-DD.log` (diretório bloqueado na web, logs ignorados no Git) com redação de chaves sensíveis e correlação por `X-Request-Id`.
- **Acessibilidade e UI:** tokens globais em `assets/css/tokens.css` (paleta, foco visível reforçado e `prefers-reduced-motion`), labels/`aria-label` em controles, `alt` descritivo em imagens, `lang="pt-BR"` e botões de ícone com nome acessível; auditoria estática em `npm run check:a11y`.
- **Caminhos:** links e redirecionamentos usam `BASE_URL`, com detecção automática para subpastas ou raiz do domínio.

## Como rodar localmente

### Requisitos
- PHP 8.x com extensões `mysqli` e `gd`/`fileinfo` (conforme ambiente)
- MySQL 8 ou MariaDB 10.4+
- Navegador moderno
- Node.js 18+ (opcional, para a suíte de testes e `npm run check`)

### Atalho com Docker Compose

Com Docker e Docker Compose instalados, o ambiente completo (PHP 8.4 + Apache, MariaDB 11.4 e importação automática de `database/banco-oficial.sql`) sobe com um comando:

```bash
cp .env.example .env
docker compose up --build
```

Acesse `http://localhost:8080/` (ou a porta definida em `SPARK_PORT` no `.env`). O compose usa volumes nomeados para o banco, uploads e e-mails locais, e o `Dockerfile` já habilita `mod_headers`/`rewrite` e o `.htaccess` do projeto. Ajuste `SPARK_GOOGLE_MAPS_KEY`, `SPARK_APP_URL` e o transporte de e-mail no `.env` quando necessário.

### 1. Clonar o projeto

```bash
git clone https://github.com/joaogmpereiradev/Spark.git
cd Spark
```

### 2. Importar o banco oficial

Crie/importe `database/banco-oficial.sql` no MySQL/MariaDB (phpMyAdmin ou terminal). O arquivo cria o banco `Spark` (`IF NOT EXISTS`), as tabelas, os parques de referência, as categorias e as amenidades — **sem contas, eventos ou avaliações de demonstração**.

```bash
mysql -u root < database/banco-oficial.sql
```

Se necessário, ajuste as credenciais por variáveis de ambiente:

| Variável | Padrão local |
| --- | --- |
| `SPARK_DB_HOST` | `localhost` |
| `SPARK_DB_PORT` | `3306` |
| `SPARK_DB_USER` | `root` |
| `SPARK_DB_PASS` | vazio |
| `SPARK_DB_NAME` | `Spark` |

Para recuperação de senha e links em e-mails:

| Variável | Padrão local | Uso |
| --- | --- | --- |
| `SPARK_APP_URL` | URL da requisição | URL pública usada nos links dos e-mails |
| `SPARK_MAIL_TRANSPORT` | `file` | `file` (grava `.eml` em `storage/mail/`), `mail` ou `smtp` |
| `SPARK_MAIL_FROM` / `SPARK_MAIL_FROM_NAME` | `no-reply@spark.local` / `Spark` | Remetente |
| `SPARK_MAIL_FILE_DIR` | `storage/mail` | Diretório do transporte `file` |
| `SPARK_SMTP_HOST`, `SPARK_SMTP_PORT`, `SPARK_SMTP_USER`, `SPARK_SMTP_PASS` | vazio / `587` / vazio / vazio | Credenciais SMTP |
| `SPARK_SMTP_SECURE` / `SPARK_SMTP_VERIFY_PEER` | `tls` / `1` | Segurança e verificação TLS do SMTP |

### 3. Configurar o Google Maps (opcional para testar sem mapa)

Copie `config.local.example.php` para `config.local.php` e informe sua chave, ou defina `SPARK_GOOGLE_MAPS_KEY`. Sem chave, a aplicação funciona e a tela do mapa exibe um aviso de configuração.

> Restrinja a chave no Google Cloud (restrições de HTTP referrer e APIs habilitadas) antes de publicar uma demo.

### 4. Subir o servidor

Com XAMPP/Laragon, coloque o projeto em `htdocs`/`www` e inicie Apache + MySQL, acessando `http://localhost/Spark/`.

Ou use o servidor embutido do PHP na raiz do projeto:

```bash
php -S 127.0.0.1:8000 -t .
```

Acesse `http://127.0.0.1:8000/`. O `.htaccess` (cabeçalhos e bloqueio de scripts em uploads) só é aplicado em Apache com `AllowOverride` habilitado.

### Primeiro acesso

O banco oficial vem limpo: cadastre sua conta em `auth/cadastro-usuario/cadastro-usuario.html` (ou uma instituição em `auth/cadastro-instituicao/cadastro-instituicao.html`) e faça login normalmente. O cadastro gera o hash bcrypt automaticamente.

Para testar a moderação de denúncias ("Moderação de Denúncias" no menu da conta), promova sua conta a administradora:

```sql
UPDATE Spark.Usuario SET tipo = 'admin' WHERE email = 'seu@email.com';
```

Os testes automatizados usam uma fixture sintética separada (`tests/fixtures/seed-testes.sql`), com contas e eventos fictícios que nunca devem ser importados em produção. Detalhes em [`tests/README.md`](tests/README.md).

## Testes e qualidade

O projeto tem cinco camadas de verificação automatizada:

| Comando | O que valida |
| --- | --- |
| `npm run check` | Lint PHP, sintaxe JS/MJS, links relativos do Markdown e guarda contra chave do Maps versionada |
| `npm run check:a11y` | Auditoria estática de acessibilidade nas telas (`lang`, `title`, `alt`, labels/`aria-*`, botões de ícone, tokens e foco visível) |
| `npm run test:unit` | Testes unitários PHP (runner próprio, sem Composer/PHPUnit) para CSRF, upload, e-mail e helpers HTTP/logs |
| `npm run test:perf` | Fumaça de performance (latência p50/p95/máx, throughput e erros) nos endpoints de leitura com login real |
| `npm test` | Suíte funcional HTTP real com cookies, CSRF, banco MariaDB, uploads e arquivos de e-mail (**220/220 PASS** com seed oficial + fixture de testes) |

```bash
# Verificações estáticas (se o PHP não estiver no PATH, defina SPARK_PHP=/caminho/para/php)
npm run check
npm run check:a11y
npm run test:unit

# Importe o seed oficial + a fixture sintética em um banco descartável antes dos testes
mysql -u root < database/banco-oficial.sql
mysql -u root < tests/fixtures/seed-testes.sql

# Terminal 1 (com banco importado)
php -S 127.0.0.1:8000 -t .

# Terminal 2
npm run test:perf   # performance smoke (não cria dados de negócio)
npm test            # suíte funcional completa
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

## Autor

Projeto desenvolvido em grupo como projeto integrador do Instituto Federal (2025) e mantido como projeto de portfólio full-stack no repositório [joaogmpereiradev/Spark](https://github.com/joaogmpereiradev/Spark).
