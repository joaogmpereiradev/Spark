# Changelog

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/).

## [Não lançado]

### Alterado
- **CSS unificado:** `assets/css/style.css` é a única folha de estilo ativa do projeto, com tokens globais, acessibilidade, estilos de todas as telas escopados pela classe `page-*` do `<body>` e classes compartilhadas para os componentes gerados por JavaScript.
- **Telas HTML/PHP e JavaScript:** as 22 páginas carregam apenas `assets/css/style.css` (além de Font Awesome/Google Maps quando necessário), com o escopo correto no `body`; blocos `<style>`, links duplicados de fontes e atributos `style` estáticos foram removidos. Restam inline apenas valores dinâmicos (cores de categoria/amenidade, imagem de capa e estados controlados por JS).
- **Auditoria de acessibilidade:** `scripts/check-a11y.mjs` exige a folha única e a regra `:focus-visible` nela.
- **Documentação:** removidos documentos de uso pessoal sem relação com o projeto; README, índice de `docs/`, guias técnicos, ADRs e changelog alinhados à estrutura atual.

### Removido
- Folhas de estilo por tela, substituídas por `assets/css/style.css`.

## [1.0.0] - 2026-12-21

### Adicionado
- Aplicação web full-stack para descobrir parques, organizar eventos e conectar pessoas: cadastro de usuário e instituição, login com sessão regenerada, recuperação de senha com token por e-mail, feed de eventos, criação e participação em eventos, avaliações com fotos, perfil social com seguidores e amizades, favoritos de parques, mapa com Google Places, denúncias e moderação restrita a administradores.
- Segurança transversal: CSRF em formulários e endpoints JSON, prepared statements com `mysqli`, `password_hash`/`password_verify`, validação real de uploads, autorização por recurso e por tipo de usuário, logs JSON Lines com `X-Request-Id` e resposta 500 genérica.
- Qualidade: verificação estática (`npm run check`), auditoria de acessibilidade (`npm run check:a11y`), testes unitários PHP (`npm run test:unit`), suíte funcional HTTP com 220 verificações (`npm test`), teste de fumaça de performance (`npm run test:perf`) e CI em GitHub Actions com MariaDB.
- Ambiente reproduzível com Docker Compose (PHP 8.4 + Apache + MariaDB), workflow de deploy para GHCR com SSH opcional, licença MIT e documentação técnica em `docs/` (arquitetura, organização, deploy, desafios técnicos e ADRs).
- Seed oficial limpo (`database/banco-oficial.sql`) com schema, parques, categorias e amenidades, além de fixture sintética em `tests/fixtures/seed-testes.sql` para testes e CI.

### Segurança
- Chave do Google Maps e credenciais do banco fora do versionamento, configuráveis por ambiente ou `config.local.php`.
- Tokens de recuperação de senha armazenados apenas como hash SHA-256, com expiração de 30 minutos, uso único e limite de solicitações.
- Diretórios `includes/`, `storage/` e `database/` bloqueados na web; execução de scripts bloqueada em `uploads/`.
