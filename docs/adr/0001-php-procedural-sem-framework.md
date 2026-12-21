# ADR 0001 — PHP procedural organizado em módulos, sem framework

- **Data:** 2026-12-19
- **Status:** Aceita

## Contexto

O Spark nasceu como projeto integrador do Instituto Federal (2025) e evoluiu para uma aplicação web completa. O objetivo é demonstrar fundamentos de HTTP, sessões, SQL, segurança e organização de código antes de depender de abstrações de framework.

## Decisão

Manter PHP 8 procedural, dividido por responsabilidade:

- `auth/` — fluxos de autenticação, cadastro, recuperação de senha e guard de sessão (`verificacao.php`).
- `telas/` — páginas e endpoints agrupados por domínio (`principal/`, `evento/`, `perfil/`, `mapa/`, `favoritos/`, `denuncias/`, `admin/`, etc.).
- `includes/` — bibliotecas compartilhadas (`config.php`, `conexao.php`, `csrf.php`, `upload.php`, `email.php`, `http.php`).
- `assets/` — CSS global, tokens de design e JavaScript compartilhado.
- `scripts/` e `tests/` — verificação estática, acessibilidade, suíte funcional, testes unitários e performance.

## Consequências

- Positivas: controle total do ciclo de requisição, zero dependências de runtime, leitura simples do fluxo e ótimo material para entrevistas sobre fundamentos.
- Negativas: sem roteamento central nem injeção de dependências; o crescimento exige disciplina de convenções e pode motivar migração futura para Composer/PSR-4.

## Alternativas consideradas

- **Laravel/Symfony:** aceleraria CRUDs, mas esconderia os fundamentos que o projeto quer demonstrar e aumentaria o custo de hospedagem.
- **Micro-framework (Slim):** meio-termo viável no futuro, porém desnecessário para o tamanho atual.
