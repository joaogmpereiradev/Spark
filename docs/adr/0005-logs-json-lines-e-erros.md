# ADR 0005 — Logs JSON Lines com redação de segredos e erro 500 genérico

- **Data:** 2026-12-21
- **Status:** Aceita

## Contexto

Erros internos podiam expor detalhes em HTML/JSON, e não havia correlação entre requisições e eventos de negócio para depuração.

## Decisão

- `includes/http.php` fornece `spark_request_id()` (aceita `X-Request-Id` seguro ou gera hexadecimal), `spark_log()` (JSON Lines diário em `storage/logs/app-AAAA-MM-DD.log`, com redação de chaves sensíveis), `spark_http_registrar()` (guarda exceções não tratadas e responde 500 genérico em HTML/JSON) e `spark_http_resposta_erro()`.
- O identificador da requisição é ecoado no cabeçalho `X-Request-Id`.
- Endpoints e fluxos relevantes registram eventos como `login.sucesso`, `denuncia.criada` e `moderacao.acao`; `storage/logs/*.log` é ignorado no Git e bloqueado na web (`.htaccess`).

## Consequências

- Positivas: diagnóstico por requisição, formato fáceis de coletar (JSON Lines), nenhum segredo em log e respostas 500 sem vazamento de stack trace.
- Negativas: não há rotação/agregação automática; em produção é recomendável logrotate ou agente de coleta.

## Alternativas consideradas

- **`error_log` puro:** simples, mas sem estrutura, correlação ou redação.
- **Biblioteca PSR-3/Monolog:** exigiria Composer; a implementação atual atende ao porte do projeto.
