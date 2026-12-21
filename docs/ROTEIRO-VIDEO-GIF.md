# Roteiro de vídeo/GIF para portfólio (30–60 s)

Objetivo: mostrar o produto funcionando de ponta a ponta sem depender de deploy público. Grave em 1280×720 ou 1920×1080, sem áudio obrigatório (adicione legendas curtas), e exporte também um GIF/WebP curto para o README.

## Preparação

1. Suba o ambiente local com o seed oficial (`php -S 127.0.0.1:8000 -t .` ou `docker compose up --build`).
2. Reimporte `database/banco-oficial.sql` para começar limpo (o seed não traz contas nem eventos) e cadastre uma conta local pelo formulário.
3. Crie 2–3 eventos de exemplo pelo próprio formulário para o feed; se for mostrar moderação, promova uma conta a admin (`UPDATE Spark.Usuario SET tipo = 'admin' WHERE email = '...'`). Nunca use a fixture de testes em produção.
4. Feche notificações, use uma janela anônima e deixe as contas locais à mão.
5. Se possível, configure a chave do Maps para o mapa aparecer completo; sem chave, foque nas telas de feed/evento ou mostre o aviso como fallback.
6. Faça um ensaio sem gravar para cronometrar.

## Roteiro (45–60 s)

| Tempo | Tela/ação | Narração/legenda sugerida |
| --- | --- | --- |
| 0–5 s | Tela de login (`auth/login/login.php`) | "Spark: parques, eventos e comunidade em um só lugar." |
| 5–15 s | Login na conta local → feed (`telaprincipal.php`), rolar eventos e usar a busca rápida | "Feed com busca rápida, filtros e eventos da comunidade." |
| 15–25 s | Abrir um evento (`tela-evento.php`), mostrar participantes e confirmar presença | "Confirme presença e veja quem vai." |
| 25–35 s | Avaliar evento com uma foto curta | "Avalie com nota, comentário e foto." |
| 35–45 s | Mapa (`telas/mapa/index.php`): abrir um parque, favoritar | "Explore parques no mapa e salve seus favoritos." |
| 45–52 s | "Meus Favoritos" (`telas/favoritos/index.php`) e/ou "Minhas Avaliações" com deep link | "Favoritos com busca e deep link direto para o parque." |
| 52–60 s | Login admin → "Moderação de Denúncias" (`telas/admin/denuncias.php`) | "Moderação de denúncias restrita a administradores." |

Versão GIF (10–15 s): cortes rápidos de feed → evento → mapa/favoritos → moderação, com legenda fixa "Spark — PHP, MariaDB, JS e testes automatizados".

## Checklist de gravação

- [ ] Resolução mínima 1280×720, texto legível.
- [ ] Cursor visível e movimentos lentos; evitar scroll brusco.
- [ ] Nenhuma aba pessoal, notificação ou segredo visível (cuidado com a chave do Maps).
- [ ] Dados de teste não aparecem pela metade (reimportar seed e recriar a conta/eventos locais antes).
- [ ] Se mostrar terminal, apenas comandos curtos: `npm run check`, `npm test` (resumo final).
- [ ] Exportar MP4 (H.264) para LinkedIn/GitHub e GIF/WebP otimizado para o README.
- [ ] Salvar em `docs/` ou no serviço de anexos do GitHub e inserir no topo do `README.md`.
- [ ] Registrar a gravação como concluída no backlog (`docs/MELHORIAS-PARA-CURRICULO.md`).

## Dica de edição

- Adicione legendas em português com frases de até 6 palavras por corte.
- Se o vídeo passar de 60 s, acelere trechos de navegação (2×) e mantenha 1× nas ações importantes.
- Grave também um print estático da tela de moderação e do mapa para o post do LinkedIn.
