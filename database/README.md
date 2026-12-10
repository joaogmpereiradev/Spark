# Banco de dados do Spark

Ordem recomendada de importação (MySQL/MariaDB):

1. `banco-oficial.sql` — cria o banco `Spark`, as tabelas, categorias e dados iniciais.
2. `seeds/eventos-teste.sql` — cria o procedimento que gera 100 eventos fictícios.
3. `seeds/dados-teste.sql` — adiciona usuários, eventos, presenças e avaliações de teste.

Observações:

- Os caminhos de imagem no banco são relativos à raiz do projeto (`uploads/...`).
- O arquivo `banco-oficial.sql` é a fonte oficial; os antigos `Banco-Spark.sql` estão em `_arquivo/sql/`.
- Não versione dados reais de usuários neste diretório.
