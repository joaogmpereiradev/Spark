# ADRs — Decisões de Arquitetura do Spark

Registros curtos no formato ADR (Architecture Decision Record): contexto, decisão, consequências e alternativas consideradas. Eles explicam o "porquê" por trás do código para quem avalia o projeto ou vai mantê-lo.

| ADR | Decisão | Status |
| --- | --- | --- |
| [0001](0001-php-procedural-sem-framework.md) | PHP procedural organizado em módulos, sem framework | Aceita |
| [0002](0002-mysqli-prepared-statements.md) | `mysqli` com prepared statements e transações pontuais | Aceita |
| [0003](0003-csrf-token-por-sessao.md) | Token CSRF por sessão, com POST obrigatório para escritas | Aceita |
| [0004](0004-recuperacao-senha-token-email.md) | Recuperação de senha com token de uso único por e-mail | Aceita |
| [0005](0005-logs-json-lines-e-erros.md) | Logs JSON Lines com redação de segredos e erro 500 genérico | Aceita |
| [0006](0006-docker-e-deploy-opcional.md) | Docker Compose para ambiente local e deploy opcional por tag | Aceita (Docker não executado localmente) |
