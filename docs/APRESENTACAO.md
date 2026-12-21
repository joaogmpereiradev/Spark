# Apresentação do Spark (roteiro de 2 minutos)

Use este roteiro para entrevistas, feira de projetos ou apresentação rápida do portfólio. Fale com calma; 2 minutos é o alvo, não uma obrigação.

## Roteiro cronometrado

**[0:00–0:20] Problema e proposta**

> "O Spark é uma aplicação web full-stack para descobrir parques, organizar eventos e conectar pessoas. A ideia é centralizar o que hoje fica espalhado em grupos de mensagens: encontrar um parque no mapa, ver a estrutura, criar ou entrar em um evento, avaliar e receber avisos. Nasceu como projeto integrador do Instituto Federal e evoluiu para um projeto de portfólio."

**[0:20–0:50] Funcionalidades principais**

> "Tem cadastro de usuário e de instituição, login com sessão regenerada, recuperação de senha com token de uso único por e-mail, feed de eventos com busca, criação de evento com upload de imagem, confirmação de presença, avaliações com foto, perfil social com seguir e amizades, favoritos de parques, mapa integrado ao Google Places e uma área de moderação de denúncias restrita a administradores."

**[0:50–1:25] Stack e decisões técnicas**

> "No backend uso PHP 8 procedural organizado em módulos, sem framework, com mysqli e prepared statements para todas as entradas. As bibliotecas compartilhadas ficam em `includes/`: configuração, conexão, CSRF, upload, e-mail e logs. O banco é MariaDB e o seed oficial versionado permite recriar o ambiente. No frontend é HTML, CSS com tokens de design e JavaScript puro. Proteções: CSRF em todos os endpoints de escrita, autorização por usuário e por tipo admin, validação real de uploads, token de recuperação só como hash SHA-256 com expiração, uso único e rate limit, logs JSON Lines com redação de segredos e erro 500 genérico."

**[1:25–1:50] Qualidade e entrega**

> "Tenho verificação estática em `npm run check`, auditoria de acessibilidade em `npm run check:a11y`, testes unitários PHP, uma suíte funcional de mais de 220 verificações HTTP reais com banco, cookies, CSRF e uploads, e um teste de fumaça de performance. Tudo roda no GitHub Actions com MariaDB. Também preparei Docker Compose e um workflow de deploy que publica imagem no GHCR e faz deploy via SSH quando os secrets existem."

**[1:50–2:00] Estado atual e convite**

> "A publicação de uma demo pública é opcional: o projeto sobe localmente com PHP embutido ou Docker Compose, sem depender de VPS. A documentação inclui diagrama de arquitetura e ER, ADRs, guia de deploy e roadmap vivo."

## Perguntas frequentes e respostas curtas

**Por que não usou um framework?**
> "Queria consolidar fundamentos de HTTP, sessões, SQL e segurança. Hoje o projeto está modular o suficiente para migrar para Composer/PSR-4 ou Laravel sem reescrever as regras; está registrado como evolução P3."

**Como evita SQL injection e XSS?**
> "Todas as consultas com entrada usam prepared statements e `bind_param`. Na saída uso escape de HTML e `textContent` no JS; dados dinâmicos de mapa vêm por APIs controladas."

**Como funciona o CSRF?**
> "Token aleatório por sessão em `includes/csrf.php`. Formulários recebem o campo via `assets/js/csrf.js`; `fetch` envia `X-CSRF-Token`; o servidor valida em todo POST e responde 403 se faltar ou estiver errado. Exclusões e moderação só aceitam POST."

**Onde está a autorização além do login?**
> "Endpoints JSON filtram sempre por `idUsuario` da sessão — por exemplo, ninguém remove favorito de outro usuário. A moderação verifica no servidor se `tipo = 'admin'`, não só esconde o link. A suíte funcional cobre 403 de usuário comum e tentativas de agir sobre recursos de terceiros."

**Como funciona a recuperação de senha?**
> "O usuário pede o link; geramos 32 bytes aleatórios, gravamos só o SHA-256 com validade de 30 minutos, invalidamos tokens anteriores e limitamos a 3 pedidos em 15 minutos. A resposta é genérica para não revelar contas. O e-mail sai por `file`, `mail` ou SMTP. Ao redefinir, validamos token + CSRF e marcamos o token como usado em transação."

**O que você faria diferente em produção?**
> "Configuraria SMTP real, rotação/coleta de logs, HTTPS, restrição da chave do Maps no Google Cloud, revisão de privilégios do banco, backup e observabilidade. Se o projeto crescer muito, migraria para Composer/PSR-4 e separaria repositórios/serviços."

**Qual foi o maior desafio?**
> "Manter a segurança consistente em um app procedural: CSRF em todos os fluxos, autorização por recurso, upload seguro e recuperação de senha sem enumeração, tudo coberto por testes reais. Ver `DESAFIOS-TECNICOS.md`."

## Demo ao vivo (checklist de 60 segundos)

1. Abrir o cadastro, criar uma conta local e entrar (o seed oficial vem limpo, sem contas de demonstração).
2. Mostrar o feed, usar a busca rápida e abrir um evento (crie um evento de exemplo pelo formulário antes, se necessário).
3. Confirmar presença ou avaliar um evento (upload de foto).
4. Abrir o mapa, mostrar um parque, favoritar e criar um evento pelo mapa.
5. Abrir "Minhas avaliações" e usar o deep link para o mapa.
6. Entrar com uma conta promovida a admin (`UPDATE Spark.Usuario SET tipo = 'admin' WHERE email = '...'`) e abrir "Moderação de Denúncias".
7. Se der tempo, mostrar `npm run check` / `npm test` no terminal.
