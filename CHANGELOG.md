# Changelog

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/).
O roadmap detalhado de evolução fica em [`MELHORIAS-PARA-CURRICULO.md`](MELHORIAS-PARA-CURRICULO.md).

## [Não lançado]

### Adicionado
- Favoritos de parques: tabela `Favoritos` no seed, API JSON (`telas/favoritos/api.php`) com CSRF, ações `list`/`status`/`toggle`/`add`/`remove`, isolamento por usuário, botão no painel do mapa e tela autenticada “Meus Favoritos” com busca e deep link para o parque.
- Script `npm run check` (`scripts/check.mjs`) para lint PHP, sintaxe JS, links da documentação e guarda de chaves.
- Workflow de CI no GitHub Actions (`.github/workflows/ci.yml`) com verificações estáticas e suíte funcional em MariaDB.
- `CHANGELOG.md`, `package.json` e documentação de qualidade/CI.
- Suíte funcional ampliada para **139 verificações** (favoritos e status anônimo/logado).

### Corrigido
- Deep link de avaliações de parque: `park_reviews.php` agora grava/atualiza `Parque.place_id`.
- Ação de denúncia de avaliação e tratamento de erro na exclusão de avaliações.

### Segurança
- Chave do Google Maps removida do versionamento (`SPARK_GOOGLE_MAPS_KEY` ou `config.local.php`).
- Suporte a `SPARK_DB_PORT` e conexão configurável por ambiente.

### Removido
- Protótipo estático `telas/favoritos/index.html` arquivado em `_arquivo/telas/favoritos/` e substituído por `telas/favoritos/index.php`.

## [0.13.0] - 2026-12-19

### Adicionado
- README de portfólio, backlog vivo `MELHORIAS-PARA-CURRICULO.md` e suíte funcional versionada em `tests/`.

### Alterado
- Avatar padrão unificado em `uploads/avatars/default_avatar.jpg`.
- Documentação de banco, organização e arquivo morto alinhada à curadoria.

### Removido
- Código morto no mapa/evento, CSS não utilizado e imagens duplicadas (arquivados em `_arquivo/`).
