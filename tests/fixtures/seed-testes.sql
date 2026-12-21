-- Fixture sintética usada apenas pelos testes automatizados.
-- Importe DEPOIS de database/banco-oficial.sql:
--   mysql -u root < database/banco-oficial.sql
--   mysql -u root < tests/fixtures/seed-testes.sql
--
-- Todas as contas, e-mails, CPF/CNPJ e eventos abaixo são fictícios e existem
-- somente para exercitar login, permissões, avaliações e moderação nos testes.

USE Spark;

INSERT INTO Usuario (idUsuario, nome, username, tipo, email, senha, cpf, genero, data_nasc, status) VALUES
(1, 'Usuário Teste 1', 'usuario_teste1', 'comum', 'usuario1@example.com', '$2y$12$c3n49QZhKnNbzaQLl2S50udTZN8kXjADS5C/shL3mmfLGpC0HdvwO', '52998224725', 'Outro', '2000-01-01', 'ativo'),
(2, 'Usuário Teste 2', 'usuario_teste2', 'comum', 'usuario2@example.com', '$2y$12$XdS5picDjw.808x4L/8r4OxGkbtRGEpVi336idc7FyTKGBgXnL.LS', '11144477735', 'Outro', '2000-01-02', 'ativo'),
(3, 'Instituição Teste', 'instituicao_teste', 'instituicao', 'instituicao@example.com', '$2y$12$TkafFEJobOztjqZ.NofR8OyghNlMggA2k792YpLFN8o2T0JHhNCSe', NULL, NULL, '2000-01-03', 'ativo'),
(4, 'Admin Teste', 'admin_teste', 'admin', 'admin@example.com', '$2y$12$E6iMoeTNIpnyJZAx.B3epe6BktkcdoB9k10Tb0VwKhb3COYJnBm1K', NULL, NULL, '2000-01-04', 'ativo');

INSERT INTO Instituicao (idInstituicao, idUsuario, nome, senha, email, cnpj, tipo) VALUES
(1, 3, 'Instituição Teste', '$2y$12$TkafFEJobOztjqZ.NofR8OyghNlMggA2k792YpLFN8o2T0JHhNCSe', 'instituicao@example.com', '11222333000181', 'institucional');

INSERT INTO Avaliacao_parque (idUsuario, idParque, nota, comentario) VALUES
(1, 1, 4, 'Avaliação fictícia do primeiro parque para os testes.'),
(2, 2, 3, 'Avaliação fictícia do segundo parque para os testes.');

INSERT INTO Evento (idEvento, idParque, idInstituicao, idUsuario, nome, dia, horario_inicio, horario_termino, descricao, imagem_path, idCategoria) VALUES
(1, 2, 1, NULL, 'Oficina Teste da Instituição', '2025-05-25', '09:00:00', '10:30:00', 'Evento fictício vinculado à instituição de teste.', NULL, 4),
(2, 1, NULL, 1, 'Piquenique de Teste', '2025-10-25', '14:00:00', '17:00:00', 'Evento fictício futuro para os testes.', 'uploads/evento_piquenique.jpg', 6),
(3, 2, NULL, 2, 'Evento de Teste 3', '2025-11-15', '17:30:00', '18:30:00', 'Outro evento fictício futuro para os testes.', 'uploads/eventos/default_event.jpg', 6),
(4, 1, NULL, 1, 'Evento de Teste 4', '2025-09-20', '09:00:00', '13:00:00', 'Evento fictício passado para os testes.', 'uploads/eventos/default_event.jpg', 1),
(5, 2, NULL, 2, 'Evento de Teste Hoje', CURDATE(), '08:00:00', '09:00:00', 'Evento fictício na data atual para os testes.', NULL, NULL);

INSERT INTO Participantes (idUsuario, idEvento, dataInscricao, dataParticipacao, status) VALUES
(1, 1, '2025-05-01', '2025-05-03', 'inscrito'),
(2, 2, CURDATE(), CURDATE(), 'inscrito'),
(2, 4, '2025-09-18', '2025-09-20', 'participou'),
(1, 5, CURDATE(), CURDATE(), 'inscrito');

INSERT INTO Avaliacao_evento (idEvento, idUsuario, nota, comentario, imagem_path) VALUES
(4, 2, 5, 'Avaliação fictícia do evento de teste 4.', NULL),
(4, 1, 4, 'Segunda avaliação fictícia do evento de teste 4.', NULL),
(1, 1, 5, 'Avaliação fictícia do evento de teste 1.', NULL),
(2, 2, 4, 'Avaliação fictícia do evento de teste 2.', NULL);

INSERT INTO Seguidores (idSeguidor, idSeguido) VALUES (1, 2);
