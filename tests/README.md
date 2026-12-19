# Testes funcionais do Spark

A suíte [`run-tests.mjs`](run-tests.mjs) exercita a aplicação por HTTP real (com cookies de sessão, token CSRF, banco e uploads): login, cadastros, recuperação de senha, eventos, presenças, avaliações, perfil/avatar, amizades, endpoints do mapa, favoritos e logout.

## Pré-requisitos

- PHP 8.x e MariaDB/MySQL em execução.
- Banco importado a partir de `database/banco-oficial.sql` (fonte oficial).
- Node.js 18 ou superior.
- Cliente `mariadb`/`mysql` disponível no `PATH` (ou caminho informado em `SPARK_MARIADB`).

## Como rodar

Na raiz do projeto:

```bash
# 1. Suba o servidor PHP embutido (ou use Apache/XAMPP apontando para a raiz)
php -S 127.0.0.1:8000 -t .

# 2. Em outro terminal, execute a suíte
node tests/run-tests.mjs
```

A suíte usa as contas de demonstração de `database/README.md` e cria dados/arquivos temporários com um sufixo único. **Use um banco descartável ou reimporte o seed depois** para deixar o ambiente limpo.

## Variáveis de ambiente opcionais

| Variável | Padrão | Uso |
| --- | --- | --- |
| `SPARK_TEST_BASE_URL` | `http://127.0.0.1:8000` | URL onde o PHP está servindo o projeto |
| `SPARK_MARIADB` | `mariadb` | Binário do cliente MariaDB/MySQL usado nas asserções |
| `SPARK_DB_HOST` | `127.0.0.1` | Host do banco usado pelos testes e pela aplicação |
| `SPARK_DB_PORT` | `3306` | Porta do banco |
| `SPARK_DB_USER` | `root` | Usuário do banco |
| `SPARK_DB_PASS` | vazio | Senha do banco, se houver |

As mesmas variáveis `SPARK_DB_*` são lidas por `conexao.php`, então o servidor PHP e a suíte devem apontar para o mesmo banco.

Saída esperada com o seed oficial: **139/139 PASS**.
