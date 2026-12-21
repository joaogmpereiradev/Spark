# ADR 0004 — Recuperação de senha com token de uso único por e-mail

- **Data:** 2026-12-21
- **Status:** Aceita

## Contexto

O fluxo antigo apenas confirmava que o e-mail existia e permitia redefinir a senha a partir de estado de sessão, sem envio de link, prazo de validade ou limite de abuso.

## Decisão

- `auth/recuperar-senha/confirmaEmail.php` gera um token aleatório de 64 caracteres hexadecimais (`random_bytes(32)`), grava apenas o hash SHA-256 em `Recuperacao_senha` com validade de 30 minutos, invalida tokens anteriores e limita a 3 solicitações por 15 minutos por usuário/IP.
- A resposta é genérica (não revela se o e-mail existe) para evitar enumeração de contas.
- O link é enviado por `includes/email.php`, com transporte `file` (grava `.eml` em `storage/mail/`, bloqueado por `.htaccess`), `mail` ou `smtp` (TLS/SSL e AUTH LOGIN).
- `redefinir-senha.php` valida token + CSRF, grava a nova senha com `password_hash` e marca o token como usado em transação (uso único).

## Consequências

- Positivas: fluxo real de segurança, testável offline pelo transporte `file` e com senha nunca trafegada em texto no banco.
- Negativas: em produção é necessário configurar SMTP ou `mail` funcional; o transporte `file` é apenas para desenvolvimento/testes.

## Alternativas consideradas

- **Link assinado sem tabela:** simples, mas dificultaria rate limit e invalidação de tokens anteriores.
- **Código curto:** pior UX e menor entropia; o link por e-mail atende bem ao projeto.
