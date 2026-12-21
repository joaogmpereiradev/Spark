# ADR 0003 — Token CSRF por sessão, com POST obrigatório para escritas

- **Data:** 2026-12-10
- **Status:** Aceita

## Contexto

Formulários e endpoints `fetch` alteravam dados sem validação de origem. Em particular, `excluir-evento.php` aceitava GET e `excluir_avaliacao.php` esperava POST enquanto o JavaScript chamava GET.

## Decisão

- `includes/csrf.php` mantém um token aleatório em `$_SESSION['csrf_token']` (`random_bytes(32)` em hexadecimal), com funções para gerar/embutir em HTML, validar por campo `csrf_token` ou cabeçalho `X-CSRF-Token` e exigir token (resposta HTML 403 ou JSON 403).
- `csrf-token.php` entrega o token atual em JSON sem cache; `assets/js/csrf.js` injeta o campo em formulários POST e expõe o token para requisições AJAX.
- Toda escrita exige POST; exclusões de evento/avaliação e moderação só aceitam POST com token.
- O login regenera o ID de sessão e emite um novo token CSRF.

## Consequências

- Positivas: bloqueia CSRF em formulários e endpoints JSON; testes cobrem ausência/invalidade de token (403).
- Negativas: cada novo endpoint de escrita precisa lembrar de chamar `spark_csrf_exigir()` e o front precisa enviar o token (já automatizado para forms; `fetch` usa `sparkCsrfHeaders`).

## Alternativas consideradas

- **SameSite=Strict apenas:** útil, mas não cobre todos os navegadores/fluxos e não substitui validação explícita no servidor.
- **Tokens por formulário:** aumentariam a complexidade sem ganho relevante para o app.
