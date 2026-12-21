# Rascunho de post para o LinkedIn

Ajuste o texto, anexe o vídeo/GIF e publique usando o link do repositório; a demo pública é opcional. Os campos entre colchetes precisam ser preenchidos manualmente.

---

**Texto sugerido**

Depois de várias iterações, estou apresentando o Spark — um projeto full-stack em PHP 8 + MariaDB para descobrir parques, organizar eventos e conectar pessoas. 🚀

O que começou como projeto integrador do Instituto Federal evoluiu para uma aplicação completa, com foco em fundamentos e boas práticas de engenharia:

🌳 Explorar parques no mapa (Google Maps/Places), com amenidades votadas pela comunidade
📅 Criar e participar de eventos, confirmar presença e avaliar com fotos
👥 Perfil social com seguidores, solicitações de amizade e favoritos de parques
🛡️ Moderação de denúncias restrita a administradores
🔐 Recuperação de senha com token de uso único por e-mail (hash SHA-256, expiração de 30 min e rate limit)
🧾 Logs estruturados em JSON Lines com correlação por request ID e redação de segredos

No backend, PHP procedural sem framework, com uma biblioteca compartilhada em `includes/` para configuração, conexão `mysqli` com prepared statements, CSRF, uploads validados de verdade, envio de e-mail e tratamento central de erros. No frontend, HTML, CSS com tokens e JavaScript puro.

Qualidade faz parte do fluxo: verificação estática (`npm run check`), auditoria de acessibilidade, 17 testes unitários PHP, 220 verificações funcionais via HTTP real (cookies, CSRF, banco, uploads e e-mails) e teste de fumaça de performance — tudo rodando em CI no GitHub Actions. Também deixei Docker Compose para execução local e um workflow de deploy que publica no GHCR e faz deploy via SSH quando configurado.

Aprendizados e próximos passos:
🔹 Segurança consistente em rotas HTML e JSON dá trabalho, mas vale muito a clareza de um contrato único de CSRF e autorização.
🔹 Testar autorização por recurso (quando um usuário tenta agir sobre dados de outro) encontra bugs que teste de caminho feliz nunca vê.
🔹 Próximo passo: restringir a chave do Maps no Google Cloud e evoluir a arquitetura sem perder a simplicidade.

Repositório: https://github.com/joaogmpereiradev/Spark
Demo pública (opcional, se publicada): [link da demo]

Feedbacks e sugestões são bem-vindos!

#PHP #MariaDB #JavaScript #FullStack #Segurança #TestesAutomatizados #Docker #GitHubActions #Portfólio

---

**Checklist antes de publicar**

- [ ] Confirmar link do repositório e, se houver, da demo pública opcional.
- [ ] Anexar vídeo/GIF de 30–60 s (ver `ROTEIRO-VIDEO-GIF.md`).
- [ ] Revisar se o texto corresponde ao estado real do projeto (não anunciar demo/deploy como concluídos se não estiverem).
- [ ] Confirmar que nenhuma chave/credencial aparece nos prints.
- [ ] Fixar o post no perfil, se fizer sentido para a busca por oportunidades.
