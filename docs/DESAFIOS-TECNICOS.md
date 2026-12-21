# Desafios técnicos reais

Quatro problemas enfrentados durante a evolução do Spark, com contexto, solução e trade-offs. Servem para explicar decisões em entrevistas e mostrar raciocínio de engenharia.

## 1. CSRF consistente em formulários HTML e endpoints `fetch`

**Problema.** O app mistura formulários POST tradicionais e endpoints JSON chamados por `fetch`. Havia ações destrutivas aceitando GET (`excluir-evento.php`) e outra com método divergente (`excluir_avaliacao.php` esperava POST, mas o JS chamava GET). Proteger só os formulários deixaria a API aberta; repetir código em cada página geraria esquecimentos.

**Solução.** Um token aleatório por sessão em `includes/csrf.php` com validação por campo `csrf_token` ou cabeçalho `X-CSRF-Token`. No frontend, `assets/js/csrf.js` injeta o campo em todo formulário POST e expõe helpers para o `fetch`. No login, `session_regenerate_id(true)` e novo token. No servidor, `spark_csrf_exigir()` responde 403 JSON/HTML. Exclusões e moderação passaram a aceitar somente POST.

**Trade-off.** Requer incluir `csrf.js` nas páginas e lembrar da chamada no servidor em cada novo endpoint; em compensação, não há dependência de framework e os testes cobrem explicitamente ausência/invalidez de token.

## 2. Uploads de imagem sem confiar no cliente

**Problema.** Avatares, imagens de evento e fotos de avaliação podiam aceitar arquivos renomeados (`.png` com conteúdo de texto), executar scripts dentro de `uploads/` em Apache ou gravar arquivos grandes demais.

**Solução.** `includes/upload.php` centraliza a validação: extensão permitida (JPG/PNG/GIF/WEBP), limite de 5 MB, verificação de imagem real com `getimagesize`, nome aleatório e criação de diretório. `.htaccess` em `uploads/` bloqueia execução de PHP/PHTML/PHAR e scripts; a aplicação também verifica que o caminho do avatar antigo é um arquivo regular antes de removê-lo. Os testes cobrem upload válido, extensão inválida e `.png` falso.

**Trade-off.** `getimagesize` valida cabeçalho de imagem, não conteúdo malicioso dentro de JPEG; para produção de alto risco valeria reencodar a imagem com GD (disponível no ambiente) ou validar em serviço separado. O bloqueio de execução via `.htaccess` só vale em Apache.

## 3. Recuperação de senha segura e testável offline

**Problema.** O fluxo inicial só checava se o e-mail existia e redefinia a senha usando estado de sessão, sem prova de posse do e-mail, sem expiração, sem limite de tentativas e sem proteção contra enumeração de contas. Também era difícil testar envio de e-mail sem servidor SMTP.

**Solução.** Tokens de 64 hex (`random_bytes(32)`) enviados por link; apenas SHA-256 é gravado em `Recuperacao_senha`, com `expira_em` de 30 minutos. Tokens anteriores são invalidados, há rate limit de 3 pedidos/15 min, resposta genérica para qualquer e-mail e uso único marcado em transação. `includes/email.php` abstrai transportes `file`, `mail` e `smtp`; o transporte `file` grava `.eml` em `storage/mail/` (bloqueado por `.htaccess`), permitindo que a suíte leia o token e teste expiração, uso único e limite.

**Trade-off.** Link por e-mail depende de SMTP confiável em produção e de o usuário ter acesso à caixa; o transporte `file` não serve para produção. Também não há fila assíncrona: o envio acontece na requisição.

## 4. Diagnóstico sem vazar segredos e sem quebrar a experiência

**Problema.** Erros internos apareciam em HTML/JSON, dificultando saber o que falhou sem expor stack trace/credenciais. Ao mesmo tempo, logs de aplicação não podem gravar senhas, tokens ou chaves.

**Solução.** `includes/http.php` define `spark_request_id()` (aceita `X-Request-Id` válido ou gera hex), `spark_log()` em JSON Lines diário com redação de chaves sensíveis, e um handler de exceções que registra o erro e responde 500 genérico em HTML ou JSON, sempre com `X-Request-Id` na resposta. Eventos de negócio (`login.sucesso`, `denuncia.criada`, `moderacao.acao`) também são logados. O handler CLI grava no STDERR e retorna código 1, testado pelo runner unitário próprio.

**Trade-off.** Logs em arquivo exigem rotação/coleta em produção e não substituem métricas/tracing distribuído; a implementação atual foi feita sem Monolog para manter zero dependências de runtime.

## Extra — autorização por recurso (IDOR) e consistência do seed

A suíte funcional foi ampliada para provar que um usuário não remove favorito de outro, não aceita solicitação de amizade alheia, não modera denúncias sem `tipo = 'admin'` e não inscreve em evento inexistente. Também foi corrigido o modelo institucional: o cadastro e a fixture sintética de testes (`tests/fixtures/seed-testes.sql`) vinculam corretamente `Usuario` (`tipo = 'instituicao'`) e `Instituicao`, e os testes consultam o banco em vez de fixar IDs. O seed público (`database/banco-oficial.sql`) ficou sem contas, eventos ou avaliações de demonstração.
