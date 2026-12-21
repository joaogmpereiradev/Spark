# Banco de dados do Spark

Importe `banco-oficial.sql` no MySQL/MariaDB (phpMyAdmin ou linha de comando). O arquivo cria o banco `Spark`, as 15 tabelas, os parques de referência, as categorias e as amenidades. O seed oficial **não** inclui usuários, eventos, avaliações ou denúncias de demonstração.

```bash
mysql -u root < database/banco-oficial.sql
```

Para usar o aplicativo localmente, cadastre a primeira conta pelo formulário de cadastro (o hash bcrypt é gerado automaticamente pela aplicação). Se quiser testar a moderação de denúncias, promova uma conta sua a administradora:

```sql
UPDATE Spark.Usuario SET tipo = 'admin' WHERE email = 'seu@email.com';
```

## Fixture de testes automatizados

Os testes funcionais e de performance usam uma fixture sintética separada, importada **depois** do seed oficial:

```bash
mysql -u root < database/banco-oficial.sql
mysql -u root < tests/fixtures/seed-testes.sql
```

`tests/fixtures/seed-testes.sql` contém contas, eventos, participações, avaliações e seguidores fictícios que existem apenas para exercitar login, permissões, avaliações e moderação nos testes. As credenciais e o passo a passo estão em [`tests/README.md`](../tests/README.md). Nunca importe essa fixture em produção e reimporte o seed oficial depois dos testes para deixar o ambiente limpo.

Os antigos arquivos `database/seeds/dados-teste.sql` e `database/seeds/eventos-teste.sql` foram removidos por conterem dados de exemplo e hashes inválidos; a fixture atual substitui ambos.

## Observações

- Os caminhos de imagem no banco são relativos à raiz do projeto (`uploads/...`).
- O arquivo `banco-oficial.sql` é a fonte oficial; os antigos `Banco-Spark.sql` estão em `_arquivo/sql/`.
- Instalações antigas devem ser reimportadas (ou receber `Parque.place_id`, as tabelas `Amizades`, `Favoritos`, `Recuperacao_senha` e `Denuncias` e `Instituicao.cnpj` anulável) para acompanhar o esquema atual.
- A tabela `Favoritos` guarda parques salvos por usuário (`idUsuario`, `place_id`, `nome`, `endereco`, `created_at`) com chave única por usuário/parque e remoção em cascata ao excluir o usuário.
- A tabela `Recuperacao_senha` guarda apenas o hash SHA-256 do token de redefinição, com `expira_em` (30 minutos), `usado_em` para uso único e `ip_solicitante`; tokens usados ou expirados não permitem redefinir a senha.
- A tabela `Denuncias` registra denúncias de avaliações (`tipoAvaliacao` `evento`/`parque`, `idAvaliacao`, `motivo`, `detalhes`, `status`, `resolvido_por`/`resolvido_em`), com chave única por tipo/avaliação/denunciante.
- O CNPJ de instituição é opcional e armazenado apenas com dígitos.
- O cadastro institucional cria registros em `Usuario` (`tipo = 'instituicao'`) e em `Instituicao`; não há mais instituição ou evento de exemplo no seed público.
- Não versione dados reais de usuários neste diretório.
