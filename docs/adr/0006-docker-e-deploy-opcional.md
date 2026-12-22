# ADR 0006 — Docker Compose para ambiente local e deploy opcional por tag

- **Data:** 2026-12-21
- **Status:** Aceita

## Contexto

O projeto depende de PHP com extensões, MariaDB/MySQL e Apache com `.htaccess`. Configurar isso manualmente gera atrito para quem for executar localmente, e o deploy em produção precisa de um caminho reproduzível.

## Decisão

- `Dockerfile`: PHP 8.4 + Apache com `mysqli`, `mod_headers` e `mod_rewrite`; diretórios de upload/log/mail criados com permissão do `www-data`.
- `docker-compose.yml`: serviço `app` (imagem configurável por `SPARK_IMAGE`, porta `SPARK_PORT`) + MariaDB 11.4 com healthcheck e importação automática de `database/banco-oficial.sql`; volumes nomeados para banco, uploads, e-mails e logs.
- CI (`.github/workflows/ci.yml`) valida estáticos, acessibilidade, testes unitários, performance smoke e suíte funcional em MariaDB a cada push/PR.
- Deploy (`.github/workflows/deploy.yml`) publica a imagem no GHCR em tags `v*`/execução manual e tenta deploy SSH somente se os secrets `DEPLOY_*` estiverem presentes; caso contrário, apenas ignora com aviso.

## Consequências

- Positivas: onboarding em um comando (`docker compose up --build`), CI reproduzível e deploy auditável.
- Negativas: o ambiente Docker exige Docker instalado para execução; o workflow de deploy depende de um servidor preparado (ver `docs/DEPLOY.md`).

## Alternativas consideradas

- **Deploy apenas manual:** menos automação; o workflow preparado cobre build da imagem e deploy SSH quando configurado.
