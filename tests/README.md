# Testes e qualidade do Spark

O repositório tem cinco camadas de verificação:

| Comando | Arquivo | Precisa de servidor/banco? | O que cobre |
| --- | --- | --- | --- |
| `npm run check` | `scripts/check.mjs` | Não (só PHP/Node) | Lint PHP (`php -l`), sintaxe JS/MJS, links relativos do Markdown e guarda de chave `AIza...` do Maps |
| `npm run check:a11y` | `scripts/check-a11y.mjs` | Não | Acessibilidade estática: `lang`, `title`, `alt`, labels/`aria-*`, botões de ícone, folha única `assets/css/style.css` e foco visível |
| `npm run test:unit` | `tests/unit/run-unit.mjs` | Não | Testes unitários PHP de `includes/csrf.php`, `upload.php`, `email.php` e `http.php` (17 verificações) |
| `npm run test:perf` | `tests/perf-smoke.mjs` | Sim | Fumaça de performance nos endpoints de leitura: latência (média/p50/p95/máx), throughput e erros |
| `npm test` | `tests/run-tests.mjs` | Sim | Suíte funcional HTTP completa: 220 verificações com cookies, CSRF, banco, uploads e e-mails |

## Pré-requisitos (suíte funcional e performance)

- PHP 8.x com extensões `mysqli`, `gd` e `fileinfo`.
- MariaDB/MySQL em execução com o schema oficial e a fixture de testes importados:
  - `database/banco-oficial.sql` — schema, parques, categorias e amenidades (sem usuários/eventos demo);
  - `tests/fixtures/seed-testes.sql` — dados sintéticos usados apenas pelos testes (contas, eventos e avaliações fictícias).
- Node.js 18 ou superior.
- Cliente `mariadb`/`mysql` no `PATH` (ou caminho em `SPARK_MARIADB`).
- Diretórios `storage/mail/` e `storage/logs/` graváveis; transporte de e-mail do servidor em `file` (padrão) para a suíte capturar o link de recuperação.

```bash
# Preparar um banco descartável com schema + fixture de testes
mysql -u root < database/banco-oficial.sql
mysql -u root < tests/fixtures/seed-testes.sql
```

As contas da fixture (apenas para testes automatizados; nunca use em produção) são:

| E-mail | Senha | Perfil |
| --- | --- | --- |
| `usuario1@example.com` | `TesteSpark#1` | `comum` |
| `usuario2@example.com` | `TesteSpark#2` | `comum` |
| `instituicao@example.com` | `TesteSpark#3` | `instituicao` |
| `admin@example.com` | `TesteSpark#4` | `admin` |

O banco oficial limpo não traz contas: para usar o app localmente, cadastre um usuário pelo formulário. Para testar a moderação de denúncias com uma conta própria, cadastre-se normalmente e promova-a com `UPDATE Usuario SET tipo = 'admin' WHERE email = 'seu@email.com';`.

## Como rodar

Na raiz do projeto:

```bash
# 1. Suba o servidor PHP embutido (ou use Apache/XAMPP apontando para a raiz)
php -S 127.0.0.1:8000 -t .

# 2. Em outro terminal
npm run check
npm run check:a11y
npm run test:unit
npm run test:perf
npm test
```

Se o PHP não estiver no `PATH`, defina `SPARK_PHP=/caminho/para/php`.

A suíte funcional cria dados/arquivos temporários com sufixo único. **Use um banco descartável ou reimporte o seed oficial depois.** O teste de performance não cria dados de negócio; o único efeito é atualizar `Usuario.ultimo_login` da conta da fixture usada no login (`usuario1@example.com` por padrão).

## Variáveis de ambiente

| Variável | Padrão | Usado por | Uso |
| --- | --- | --- | --- |
| `SPARK_TEST_BASE_URL` | `http://127.0.0.1:8000` | funcional, performance | URL do servidor PHP |
| `SPARK_MARIADB` | `mariadb` | funcional | Binário do cliente MariaDB/MySQL para asserções SQL |
| `SPARK_DB_HOST` | `127.0.0.1` | ambos + app | Host do banco |
| `SPARK_DB_PORT` | `3306` | ambos + app | Porta do banco |
| `SPARK_DB_USER` | `root` | ambos + app | Usuário do banco |
| `SPARK_DB_PASS` | vazio | ambos + app | Senha do banco |
| `SPARK_DB_NAME` | `Spark` | app | Nome do banco |
| `SPARK_MAIL_FILE_DIR` | `storage/mail` do projeto | funcional + app | Diretório dos `.eml` do transporte `file` |
| `SPARK_PHP` | `php` | check, unitários | Binário PHP |
| `SPARK_PERF_ITERATIONS` | `25` | performance | Medições por endpoint (após 3 de aquecimento) |
| `SPARK_PERF_MAX_P95_MS` | `1500` | performance | Limite de p95 por endpoint |
| `SPARK_PERF_MAX_MS` | `5000` | performance | Limite de latência máxima |
| `SPARK_PERF_MIN_RPS` | `5` | performance | Throughput mínimo total (req/s) |
| `SPARK_PERF_LOGIN_EMAIL` / `SPARK_PERF_LOGIN_PASS` | conta `usuario1@example.com` / `TesteSpark#1` da fixture | performance | Credenciais do login usado no smoke |

O servidor PHP e os testes devem apontar para o mesmo banco (`SPARK_DB_*`) e para o mesmo diretório de e-mails (`SPARK_MAIL_FILE_DIR` + `SPARK_MAIL_TRANSPORT=file`).

## Saídas esperadas com seed oficial + fixture

- `npm run check`: PHP lint, sintaxe JS/MJS, links Markdown e guarda de chaves OK.
- `npm run check:a11y`: **Acessibilidade estática: OK** (22 arquivos de tela auditados).
- `npm run test:unit`: **17/17 PASS** (o runner próprio imprime `RESUMO: 17/17 PASS`).
- `npm run test:perf`: **Performance smoke: OK** (latências e throughput dentro dos limites; em máquina local o p95 fica na casa de dezenas de ms).
- `npm test`: **220/220 PASS** (inclui recuperação de senha por token, denúncias/moderação, favoritos, fixture institucional, logs JSON, `X-Request-Id` e casos de borda/autorização).

## Limpeza após os testes

A suíte funcional pode deixar arquivos/registros temporários. Para restaurar o ambiente:

1. Reimporte `database/banco-oficial.sql` em um banco vazio/descartável (isso deixa o app sem dados de teste).
2. Remova `.eml` gerados em `storage/mail/` e logs de teste em `storage/logs/`.
3. Remova uploads de teste em `uploads/avatars/`, `uploads/eventos/` e `uploads/avaliacoes/` (mantendo os assets versionados do seed).

## Notas de implementação

- `tests/unit/` usa um runner PHP standalone (`run.php` + `bootstrap.php`) sem dependências externas (Composer/PHPUnit); o CI executa o mesmo runner via `npm run test:unit`.
- O teste de performance é sequencial (adequado ao servidor embutido de thread única) e usa `redirect: 'manual'`, validando status, JSON/HTML e ausência de erros PHP.
- O workflow `.github/workflows/ci.yml` roda checks, acessibilidade, unitários, performance e funcionais em MariaDB, importando o seed oficial e a fixture de testes. O `.github/workflows/deploy.yml` é separado e executado em tags/execução manual (ver `docs/DEPLOY.md`).
