# Guia de execução local, deploy e release

Este guia cobre três cenários: rodar localmente (foco principal), publicar uma demo pública opcional e usar o workflow de deploy preparado. Não é necessário contratar VPS: o projeto roda localmente e a publicação pública, quando desejada, pode usar qualquer hospedagem com PHP 8 + MySQL/MariaDB. O status real de cada item está em [`MELHORIAS-PARA-CURRICULO.md`](MELHORIAS-PARA-CURRICULO.md).

## 1. Rodar localmente

### Opção A — PHP embutido + MariaDB/MySQL

Requisitos: PHP 8.x com `mysqli`, `gd` e `fileinfo`, MariaDB 10.4+/MySQL 8, Node.js 18+ (testes) e banco importado.

```bash
# importar o seed oficial (cria o banco Spark)
mysql -u root < database/banco-oficial.sql

# subir o servidor na raiz do projeto
php -S 127.0.0.1:8000 -t .
```

Acesse `http://127.0.0.1:8000/` e cadastre sua conta pelo formulário — o seed oficial vem sem contas, eventos ou avaliações de demonstração. Para rodar os testes automatizados, importe também a fixture sintética (`tests/fixtures/seed-testes.sql`) em um banco descartável. Variáveis úteis: `SPARK_DB_HOST`, `SPARK_DB_PORT`, `SPARK_DB_USER`, `SPARK_DB_PASS`, `SPARK_DB_NAME`; para e-mail, `SPARK_MAIL_TRANSPORT=file` grava `.eml` em `storage/mail/`.

### Opção B — Docker Compose

Requisitos: Docker + Docker Compose.

```bash
cp .env.example .env
# edite .env se quiser porta, senha do root, chave do Maps ou SMTP
docker compose up --build
```

- App em `http://localhost:8080/` (ou `SPARK_PORT`).
- MariaDB 11.4 com healthcheck e importação automática de `database/banco-oficial.sql` na primeira subida do volume.
- Volumes nomeados: banco, `uploads/`, `storage/mail/` e `storage/logs/`.
- Para usar uma imagem já publicada no GHCR, defina `SPARK_IMAGE=ghcr.io/<owner>/spark:<tag>` e rode `docker compose pull app && docker compose up -d --no-deps app`.

> **Limitação registrada:** o Docker CLI não estava disponível na máquina de desenvolvimento da Fase 15/16. O `Dockerfile`, o `docker-compose.yml` e o `docker/apache.conf` foram revisados estaticamente; a validação `docker compose up --build` permanece manual.

### Opção C — Apache/XAMPP/Laragon

Copie o projeto para `htdocs`/`www`, inicie Apache + MySQL e acesse `http://localhost/Spark/`. O `BASE_URL` é detectado automaticamente por `includes/config.php`. O `.htaccess` da raiz (cabeçalhos de segurança, bloqueio de scripts em `uploads/` e `includes/`) só é aplicado em Apache com `AllowOverride` habilitado. Configure `ErrorDocument 404` conforme a pasta pública, se desejado.

## 2. Checklist de publicação pública (opcional)

Publicar uma demo pública é opcional e não exige VPS; o projeto foi validado para execução local. Se quiser publicar, itens marcados com **(manual)** dependem de contas/credenciais fora do repositório:

1. **(manual)** Escolher uma hospedagem com PHP 8.4 + MySQL/MariaDB (PaaS gratuito, container ou servidor já disponível; VPS não é obrigatória). Importar `database/banco-oficial.sql` no banco gerenciado (o seed cria apenas schema, parques, categorias e amenidades).
2. **(manual)** Configurar variáveis de ambiente no provedor:
   - `SPARK_DB_HOST`, `SPARK_DB_PORT`, `SPARK_DB_USER`, `SPARK_DB_PASS`, `SPARK_DB_NAME`
   - `SPARK_APP_URL` (URL pública HTTPS, usada nos links de e-mail)
   - `SPARK_GOOGLE_MAPS_KEY` (ou `config.local.php` fora do Git)
   - transporte de e-mail (`SPARK_MAIL_TRANSPORT=smtp` + credenciais SMTP, ou `mail`)
3. **(manual)** Restringir a chave do Google Maps no Google Cloud: restrição por HTTP referrer do domínio da demo e apenas as APIs usadas (Maps JavaScript API/Places). Sem isso, a chave fica exposta a uso indevido.
4. **(manual)** Nunca importar `tests/fixtures/seed-testes.sql` em produção. Criar a primeira conta pelo formulário de cadastro após o deploy; se precisar de uma conta administradora, cadastrá-la normalmente e promover com `UPDATE Usuario SET tipo = 'admin' WHERE email = '...'`.
5. **(manual)** Garantir HTTPS e `AllowOverride All` em Apache (ou regras equivalentes em Nginx: negar `includes/`, `storage/`, `_arquivo/`, `database/`, `.env`, `.git`; bloquear execução de scripts em `uploads/`).
6. **(manual)** Garantir escrita em `uploads/` e `storage/mail/`/`storage/logs/` para o usuário do servidor web. Em container, os volumes já cobrem isso.
7. Validar após o deploy: `GET /auth/login/login.php` (200), cadastro/login com uma conta criada no formulário, criação/remoção de um evento de teste, denúncia + acesso admin, favoritos e recuperação de senha com e-mail real.
8. **(manual, opcional)** Se a demo pública for publicada, atualizar o README com o link e registrar screenshots/GIF.

## 3. CI (`.github/workflows/ci.yml`)

A cada push/PR em `master`/`main` ou execução manual, o workflow:

1. Instala PHP 8.4 (`mysqli`, `gd`, `fileinfo`), Node 20 e MariaDB;
2. Importa `database/banco-oficial.sql` e `tests/fixtures/seed-testes.sql` e cria o usuário `spark`;
3. Roda `npm run check`, `npm run check:a11y` e `npm run test:unit`;
4. Sobe `php -S 127.0.0.1:8000 -t .` e roda `npm run test:perf` e `npm test`;
5. Publica o log do servidor em caso de falha e encerra o servidor.

## 4. Deploy contínuo preparado (`.github/workflows/deploy.yml`)

Dispara em tags `v*` e em `workflow_dispatch` (com opção `deploy`). Sempre publica a imagem no GitHub Container Registry (GHCR); o deploy SSH só executa se os secrets existirem — sem VPS/servidor configurado, o build da imagem continua funcionando e a etapa de deploy é ignorada.

### Secrets necessários (todos opcionais para o deploy SSH)

| Secret | Uso |
| --- | --- |
| `DEPLOY_HOST` | IP/hostname do servidor |
| `DEPLOY_USER` | Usuário SSH com acesso ao Docker |
| `DEPLOY_SSH_KEY` | Chave privada autorizada no servidor |
| `DEPLOY_PORT` | Porta SSH (padrão 22) |
| `DEPLOY_PATH` | Diretório no servidor com `docker-compose.yml` e `.env` |

O job de deploy usa `environment: production` (pode exigir aprovação manual no GitHub). No servidor, o script faz login no GHCR com o `GITHUB_TOKEN`, define `SPARK_IMAGE=ghcr.io/<owner>/spark:<tag>`, executa `docker compose pull app`, `docker compose up -d --no-deps app` e limpa imagens antigas. A tag é `vX.Y.Z` em push de tag ou `sha-<7>` em execução manual.

### Preparação manual do servidor (uma vez)

1. Instalar Docker + Docker Compose no servidor e criar o diretório `DEPLOY_PATH` com um `docker-compose.yml` apontando para o banco/volumes de produção (pode ser uma cópia ajustada do arquivo do repositório).
2. Configurar `.env` de produção (ver checklist acima) e subir `db` antes do primeiro deploy do `app`.
3. Autorizar a chave SSH usada em `DEPLOY_SSH_KEY` e testar o login.
4. Se o ambiente exigir aprovação, configurar reviewers em **Settings → Environments → production**.
5. Sem os secrets configurados, o workflow continua verde até a etapa de build no GHCR e ignora o deploy com uma anotação (`::notice`).

> O workflow de deploy não foi executado contra um servidor real nesta fase; a sintaxe foi revisada e o script é idempotente (`pull` + `up -d`).

## 5. Release/tag `v1.0.0` (manual)

```bash
git tag -a v1.0.0 -m "Spark v1.0.0"
git push origin v1.0.0
```

Depois, no GitHub: **Releases → Draft a new release**, selecionar a tag, usar os destaques do `CHANGELOG.md` e anexar o link da demo quando publicada. O push da tag também dispara o workflow de deploy (imagem GHCR + SSH se configurado).

## 6. Rollback

- **Aplicação:** no servidor, rodar `SPARK_IMAGE=ghcr.io/<owner>/spark:<tag_anterior> docker compose up -d --no-deps app`.
- **Banco:** restaurar um dump anterior. O seed oficial é destrutivo apenas em banco novo (`banco-oficial.sql` usa `CREATE DATABASE IF NOT EXISTS` e `CREATE TABLE`).
- **CI:** se um deploy falhar, os logs de `php-server.log` e dos jobs de check/testes ficam disponíveis na aba Actions.
