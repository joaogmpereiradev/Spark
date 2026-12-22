# ADR 0002 — `mysqli` com prepared statements e transações pontuais

- **Data:** 2026-12-10
- **Status:** Aceita

## Contexto

Os primeiros cadastros e buscas usavam concatenação de SQL com `real_escape_string`, gerando risco de injeção e corrupção de nomes com apóstrofo. A conexão também era criada repetidamente em cada tela.

## Decisão

- Uma única conexão em `includes/conexao.php`, configurável por `SPARK_DB_HOST`, `SPARK_DB_PORT`, `SPARK_DB_USER`, `SPARK_DB_PASS` e `SPARK_DB_NAME`.
- Todas as consultas com entrada externa usam prepared statements e `bind_param`.
- Operações que alteram mais de uma tabela (redefinição de senha, aceite de denúncia com remoção de avaliação/imagem, cadastros) usam transações com commit/rollback.
- O schema oficial e os dados iniciais ficam em `database/banco-oficial.sql`.

## Consequências

- Positivas: elimina injeção de SQL nas rotas ativas, evita conexões duplicadas e mantém o seed reproduzível.
- Negativas: mais linhas por consulta e necessidade de lembrar `bind_param`/`close`; migração para PDO/Composer fica como evolução futura opcional.

## Alternativas consideradas

- **PDO:** também adequado, mas `mysqli` já era usado no ambiente do projeto (XAMPP) e a migração não traria ganho de segurança aqui.
- **ORM:** adicionaria dependência e complexidade sem necessidade para o escopo atual.
