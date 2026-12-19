# Spark

> Aplicação web full-stack para descobrir parques, organizar eventos e conectar pessoas.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%2FMariaDB-database-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?logo=javascript&logoColor=black)
![Testes](https://img.shields.io/badge/testes-139%2F139%20runtime-1A9929)
![Status](https://img.shields.io/badge/status-em%20evolu%C3%A7%C3%A3o-5ED925)

<p align="center">
  <img src="https://github.com/user-attachments/assets/c8fa1750-b2eb-45f9-b7e7-47ffd47bcd82" width="800" alt="Tela de amenidades do parque no Spark" />
</p>
<p align="center">
  <img src="https://github.com/user-attachments/assets/109b0962-b4e4-4921-8483-44fe9d8e50d6" width="300" alt="Tela de detalhes do mapa no Spark" />
</p>

## Sobre o projeto

O **Spark** nasceu como projeto integrador do Instituto Federal (2025) e evoluiu para uma aplicação web completa de organização de eventos em parques. O sistema reúne descoberta de parques com Google Maps, criação e participação em eventos, avaliações com fotos, amizades/seguidores, perfis com upload de avatar e um conjunto de proteções de segurança aplicadas no backend.

Além das funcionalidades, o repositório prioriza fundamentos de engenharia: código organizado em módulos (`auth/`, `telas/`, `assets/`, `database/`, `uploads/` e `tests/`), configuração centralizada, banco versionado, documentação viva, verificações estáticas com `npm run check`, CI em GitHub Actions e uma suíte funcional automatizada com **139 verificações** executadas em runtime real (PHP + MariaDB).

## Funcionalidades

### Contas e autenticação
- Cadastro de usuário com validações assíncronas de CPF, e-mail e username.
- Cadastro de instituição com validação de CNPJ e opção de CNPJ vazio.
- Login com sessão regenerada (`session_regenerate_id`), logout e controle de acesso às telas privadas.
- Recuperação e redefinição de senha com `password_hash`/`password_verify`.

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
- Parques favoritos: salvar/remover pelo painel do mapa (API JSON com CSRF e isolamento por usuário) e gerenciar na tela “Meus Favoritos”, com busca e deep link de volta ao parque no mapa.

## Stack e arquitetura

| Camada | Tecnologias | Responsabilidade |
| --- | --- | --- |
| Frontend | HTML5, CSS3, JavaScript (ES6+) | Interfaces responsivas, formulários, modais e chamadas `fetch` |
| Backend | PHP 8 (procedural, sem framework) | Sessões, validação, regras de negócio e endpoints JSON |
| Banco de dados | MySQL/MariaDB (`mysqli` + prepared statements) | Persistência de usuários, eventos, parques, avaliações e relações sociais |
| Mapas | Google Maps JavaScript API + Places | Busca de parques, detalhes, amenidades e criação de eventos geolocalizados |
| Infra local | XAMPP/Laragon ou servidor embutido do PHP, `.htaccess` | Execução local e cabeçalhos/bloqueios no Apache |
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
├── config.php                # BASE_URL e detecção automática do caminho
├── conexao.php               # conexão única com o banco (variáveis de ambiente)
├── csrf.php / csrf-token.php # geração, validação e entrega do token CSRF
├── upload.php                # validação compartilhada de imagens
├── auth/                     # login, cadastros, recuperação de senha e guard de sessão
├── telas/                    # principal, atividades, evento, perfil, usuário, favoritos, mapa e criar-evento
├── assets/                   # CSS global e JS compartilhado (ex.: assets/js/csrf.js)
├── uploads/                  # imagens de runtime (avatars, categorias, eventos, avaliações)
├── database/                 # banco-oficial.sql, seeds e documentação do banco
├── tests/                    # suíte funcional automatizada (Node.js)
├── scripts/check.mjs         # lint PHP, sintaxe JS, links Markdown e guarda de chaves
├── .github/workflows/ci.yml  # CI: verificações estáticas + suíte funcional com MariaDB
├── package.json              # scripts npm run check / npm test
├── CHANGELOG.md              # histórico resumido de mudanças
├── MELHORIAS-PARA-CURRICULO.md # roadmap vivo de evolução e portfólio
├── ORGANIZACAO.md            # guia de organização e histórico de mudanças
└── _arquivo/                 # material fora da área ativa (ignorado no git)
```

## Segurança e boas práticas

- **CSRF:** todos os formulários POST e endpoints de escrita exigem token (`csrf.php`, `csrf-token.php` e `assets/js/csrf.js`). Exclusões (evento/avaliação) e favoritos só alteram dados via POST.
- **Autorização:** telas privadas usam `auth/verificacao.php`; endpoints JSON (favoritos, presença, amizades etc.) validam a sessão no servidor e isolam os dados por usuário (`idUsuario`).
- **SQL:** consultas com prepared statements e `bind_param`; sem concatenação de entrada do usuário.
- **Senhas:** hash bcrypt com `password_hash` e verificação com `password_verify`; a sessão é regenerada no login.
- **Uploads:** extensão permitida, limite de 5 MB e verificação de imagem real com `getimagesize` (`upload.php`). Os diretórios de upload têm `.htaccess` bloqueando execução de scripts.
- **Configuração:** credenciais do banco e chave do Google Maps lidas de variáveis de ambiente ou de `config.local.php` (não versionado). Use `config.local.example.php` como modelo.
- **Cabeçalhos HTTP:** `.htaccess` da raiz adiciona `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` e `Permissions-Policy` em Apache com `mod_headers`.
- **Caminhos:** links e redirecionamentos usam `BASE_URL`, com detecção automática para subpastas ou raiz do domínio.

## Como rodar localmente

### Requisitos
- PHP 8.x com extensões `mysqli` e `gd`/`fileinfo` (conforme ambiente)
- MySQL 8 ou MariaDB 10.4+
- Navegador moderno
- Node.js 18+ (opcional, para a suíte de testes e `npm run check`)

### 1. Clonar o projeto

```bash
git clone https://github.com/joaogmpereiradev/Spark.git
cd Spark
```

### 2. Importar o banco oficial

Crie/importe `database/banco-oficial.sql` no MySQL/MariaDB (phpMyAdmin ou terminal). O arquivo cria o banco `Spark`, as tabelas, categorias e dados iniciais.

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

### Contas de demonstração

| E-mail | Senha |
| --- | --- |
| `murilobaskas72@gmail.com` | `corinthiansbasquete` |
| `rezendog.adr@gmail.com` | `aliancaDoResende` |

O banco também traz uma instituição de exemplo (`Capoeira Social`) vinculada ao usuário 1 e ao evento de demonstração. Como o login consulta a tabela `Usuario`, ela não tem credenciais próprias; para testar o fluxo institucional, cadastre uma nova instituição pelo formulário.

## Testes e qualidade

A suíte [`tests/run-tests.mjs`](tests/run-tests.mjs) cobre login, CSRF, sessões, cadastros, recuperação/redefinição de senha, perfil/avatar, eventos, presenças, avaliações, amizades, endpoints do mapa, favoritos (API, isolamento por usuário e tela) e logout.

```bash
# Verificações estáticas (PHP lint, sintaxe JS, links Markdown e guarda de chaves)
# Se o PHP não estiver no PATH, defina SPARK_PHP=/caminho/para/php
npm run check

# Terminal 1 (com banco importado)
php -S 127.0.0.1:8000 -t .

# Terminal 2
npm test   # equivale a: node tests/run-tests.mjs
```

A saída esperada com o seed oficial é **139/139 PASS**. A suíte grava dados e arquivos de teste; use um banco descartável ou reimporte `database/banco-oficial.sql` depois. Detalhes e variáveis opcionais estão em [`tests/README.md`](tests/README.md). O workflow [`.github/workflows/ci.yml`](.github/workflows/ci.yml) executa as mesmas verificações e a suíte em MariaDB a cada push/PR.

## Decisões técnicas e aprendizados

- **PHP procedural organizado em módulos**, sem framework, para consolidar fundamentos de HTTP, sessões, SQL e segurança antes de adotar abstrações de terceiros. A estrutura atual já separa autenticação, telas e endpoints e pode evoluir para Composer/PSR-4 quando fizer sentido.
- **Configuração centralizada:** `BASE_URL` é detectada automaticamente em `config.php`; credenciais e chave do Maps ficam fora do versionamento.
- **Segurança como parte do fluxo:** CSRF, prepared statements, hash de senha e validação de upload foram aplicados de forma transversal e verificados por testes de runtime.
- **Documentação viva:** `ORGANIZACAO.md` registra a estrutura e o histórico; `MELHORIAS-PARA-CURRICULO.md` mantém o backlog priorizado de evolução do projeto.

## Documentação

- [`MELHORIAS-PARA-CURRICULO.md`](MELHORIAS-PARA-CURRICULO.md) — roadmap vivo de melhorias, prioridades e itens concluídos.
- [`CHANGELOG.md`](CHANGELOG.md) — histórico resumido das mudanças do projeto.
- [`ORGANIZACAO.md`](ORGANIZACAO.md) — mapa da estrutura ativa, arquivo morto, convenções e histórico de sessões.
- [`database/README.md`](database/README.md) — observações de esquema, seeds e contas de demonstração.
- [`tests/README.md`](tests/README.md) — pré-requisitos e variáveis da suíte funcional.

## Autor

Desenvolvido por [@joaogmpereiradev](https://github.com/joaogmpereiradev) como projeto integrador do Instituto Federal (2025) e mantido como projeto de portfólio full-stack.
