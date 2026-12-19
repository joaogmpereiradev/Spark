# Banco de dados do Spark

Importe `banco-oficial.sql` no MySQL/MariaDB (phpMyAdmin ou linha de comando). O arquivo cria o banco `Spark`, as tabelas, as categorias e os dados iniciais.

Observações:

- Os caminhos de imagem no banco são relativos à raiz do projeto (`uploads/...`).
- O arquivo `banco-oficial.sql` é a fonte oficial; os antigos `Banco-Spark.sql` estão em `_arquivo/sql/`.
- Instalações antigas devem ser reimportadas (ou receber `Parque.place_id`, a tabela `Amizades` e `Instituicao.cnpj` anulável) para acompanhar o esquema atual.
- O CNPJ de instituição é opcional e armazenado apenas com dígitos.
- Não versione dados reais de usuários neste diretório.

## Contas de demonstração

As senhas dos usuários de exemplo já estão gravadas com hash bcrypt (compatível com `password_verify`):

| E-mail | Senha |
| --- | --- |
| `murilobaskas72@gmail.com` | `corinthiansbasquete` |
| `rezendog.adr@gmail.com` | `aliancaDoResende` |

A instituição de exemplo (`capoeirasocial@gmail.com`) usa a senha `capoeiradaora`.

> Para criar novas contas, use o formulário de cadastro: a aplicação aplica `password_hash` automaticamente.
