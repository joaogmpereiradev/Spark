-- BANCO OFICIAL DO SPARK (schema + dados públicos)
-- Atualizado em 21/12/2026: sem contas, eventos ou avaliações de demonstração.
-- Para testes automatizados, importe também tests/fixtures/seed-testes.sql.

CREATE DATABASE IF NOT EXISTS Spark CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE Spark;

-- Categorias de evento
CREATE TABLE Categorias (
    idCategoria INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL UNIQUE,
    imagem_url VARCHAR(255) NOT NULL,
    cor_fundo VARCHAR(7) NOT NULL
);

-- Tabela Usuario
CREATE TABLE Usuario (
    idUsuario INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(255) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    avatar_path VARCHAR(255) NULL,
    biografia TEXT NULL,
    tipo ENUM('comum', 'instituicao', 'admin') NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    cpf VARCHAR(14) UNIQUE,
    genero VARCHAR(30),
    data_nasc DATE NOT NULL,
    data_cadastro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_login TIMESTAMP NULL,
    status ENUM('ativo', 'inativo', 'suspenso') NOT NULL DEFAULT 'ativo'
);

-- Tabela Parque
CREATE TABLE Parque (
    idParque INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(255) NOT NULL,
    endereco VARCHAR(255) NOT NULL,
    cep VARCHAR(9) NOT NULL,
    place_id VARCHAR(255) NULL UNIQUE
);

-- Tabela Instituicao
CREATE TABLE Instituicao (
    idInstituicao INT PRIMARY KEY AUTO_INCREMENT,
    idUsuario INT NOT NULL,
    nome VARCHAR(255) NOT NULL UNIQUE,
    senha VARCHAR(320) NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    cnpj VARCHAR(18) NULL UNIQUE,
    tipo VARCHAR(20) NOT NULL,
    FOREIGN KEY (idUsuario) REFERENCES Usuario (idUsuario)
);

-- Tabela Evento
CREATE TABLE Evento (
    idEvento INT PRIMARY KEY AUTO_INCREMENT,
    idParque INT NOT NULL,
    idInstituicao INT NULL,
    idUsuario INT NULL,
    nome VARCHAR(255) NOT NULL,
    dia DATE NOT NULL,
    horario_inicio TIME NOT NULL,
    horario_termino TIME NOT NULL,
    descricao VARCHAR(255),
    imagem_path VARCHAR(255) NULL,
    idCategoria INT NULL,
    FOREIGN KEY (idParque) REFERENCES Parque (idParque),
    FOREIGN KEY (idInstituicao) REFERENCES Instituicao (idInstituicao),
    FOREIGN KEY (idUsuario) REFERENCES Usuario (idUsuario),
    FOREIGN KEY (idCategoria) REFERENCES Categorias (idCategoria)
);

-- Tabela Participantes
CREATE TABLE Participantes (
    idUsuario INT NOT NULL,
    idEvento INT NOT NULL,
    idParticipantes INT PRIMARY KEY AUTO_INCREMENT,
    dataInscricao DATE NOT NULL,
    dataParticipacao DATE NULL DEFAULT NULL,
    status ENUM('inscrito', 'ativo', 'participou') NOT NULL DEFAULT 'inscrito'
);

-- Avaliações de eventos
CREATE TABLE Avaliacao_evento (
    idAvaliacao INT PRIMARY KEY AUTO_INCREMENT,
    idEvento INT NOT NULL,
    idUsuario INT NOT NULL,
    nota INT NOT NULL,
    comentario TEXT NULL,
    imagem_path VARCHAR(255) NULL,
    data_avaliacao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (idEvento) REFERENCES Evento (idEvento),
    FOREIGN KEY (idUsuario) REFERENCES Usuario (idUsuario)
);

-- Avaliações de parques
CREATE TABLE Avaliacao_parque (
    idAvaliacao INT PRIMARY KEY AUTO_INCREMENT,
    idUsuario INT NOT NULL,
    idParque INT NOT NULL,
    nota INT NOT NULL,
    comentario VARCHAR(280),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (idUsuario) REFERENCES Usuario (idUsuario),
    FOREIGN KEY (idParque) REFERENCES Parque (idParque)
);

-- Seguidores (unidirecional)
CREATE TABLE Seguidores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idSeguidor INT NOT NULL,
    idSeguido INT NOT NULL,
    data_seguindo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_follow (idSeguidor, idSeguido),
    FOREIGN KEY (idSeguidor) REFERENCES Usuario(idUsuario) ON DELETE CASCADE,
    FOREIGN KEY (idSeguido) REFERENCES Usuario(idUsuario) ON DELETE CASCADE
);

-- Tabela de solicitações de amizade (usada por telas/perfil)
CREATE TABLE Amizades (
    idAmizade INT PRIMARY KEY AUTO_INCREMENT,
    idUsuarioSolicitante INT NOT NULL,
    idUsuarioRecebedor INT NOT NULL,
    status ENUM('pendente', 'aceita', 'recusada') NOT NULL DEFAULT 'pendente',
    data_solicitacao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_amizade (idUsuarioSolicitante, idUsuarioRecebedor),
    FOREIGN KEY (idUsuarioSolicitante) REFERENCES Usuario (idUsuario) ON DELETE CASCADE,
    FOREIGN KEY (idUsuarioRecebedor) REFERENCES Usuario (idUsuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de parques favoritos (usada pelo mapa e pela tela de favoritos)
CREATE TABLE Favoritos (
    idFavorito INT PRIMARY KEY AUTO_INCREMENT,
    idUsuario INT NOT NULL,
    place_id VARCHAR(255) NOT NULL,
    nome VARCHAR(255) NOT NULL,
    endereco VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorito (idUsuario, place_id),
    FOREIGN KEY (idUsuario) REFERENCES Usuario (idUsuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tokens de recuperação de senha (apenas o hash SHA-256 é armazenado)
CREATE TABLE Recuperacao_senha (
    idRecuperacao INT PRIMARY KEY AUTO_INCREMENT,
    idUsuario INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME NULL,
    ip_solicitante VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_token_recuperacao (token_hash),
    KEY idx_recuperacao_usuario (idUsuario, created_at),
    FOREIGN KEY (idUsuario) REFERENCES Usuario (idUsuario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Denúncias de avaliações (de evento ou de parque) para moderação
CREATE TABLE Denuncias (
    idDenuncia INT PRIMARY KEY AUTO_INCREMENT,
    tipoAvaliacao ENUM('evento', 'parque') NOT NULL,
    idAvaliacao INT NOT NULL,
    idUsuarioDenunciante INT NOT NULL,
    motivo VARCHAR(50) NOT NULL,
    detalhes VARCHAR(500) NULL,
    status ENUM('pendente', 'em_analise', 'aceita', 'rejeitada') NOT NULL DEFAULT 'pendente',
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolvido_por INT NULL,
    resolvido_em TIMESTAMP NULL,
    UNIQUE KEY unique_denuncia (tipoAvaliacao, idAvaliacao, idUsuarioDenunciante),
    KEY idx_denuncia_status (status, criado_em),
    FOREIGN KEY (idUsuarioDenunciante) REFERENCES Usuario (idUsuario) ON DELETE CASCADE,
    FOREIGN KEY (resolvido_por) REFERENCES Usuario (idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Amenidades de parques (avaliadas no mapa)
CREATE TABLE amenities (
    id_amenity INT NOT NULL AUTO_INCREMENT,
    amenity_name VARCHAR(100) NOT NULL UNIQUE,
    PRIMARY KEY (id_amenity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE park_amenities (
    place_id VARCHAR(255) NOT NULL,
    id_amenity INT NOT NULL,
    votes INT NOT NULL DEFAULT 0,
    PRIMARY KEY (place_id, id_amenity),
    CONSTRAINT fk_amenity FOREIGN KEY (id_amenity) REFERENCES amenities (id_amenity) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dados públicos iniciais (parques de referência, categorias e amenidades)
INSERT INTO Parque (nome, endereco, cep) VALUES
('Parque do Carmo – Olavo Egydio Setúbal', 'Av. Afonso de Sampaio e Sousa, 951', '03590-000'),
('Parque Jacuí', 'Rua Catleias, 911, Vila Jacuí, União de Vila Nova', '05459-900');

INSERT INTO Categorias (nome, imagem_url, cor_fundo) VALUES
('Esportes', 'uploads/categorias/esportes.png', '#FF00B2'),
('Saúde', 'uploads/categorias/saude.png', '#33FF00'),
('Música', 'uploads/categorias/musica.png', '#FFCC00'),
('Cultura', 'uploads/categorias/cultura.png', '#0700DF'),
('Gastronomia', 'uploads/categorias/gastronomia.png', '#FF9500'),
('Lazer', 'uploads/categorias/lazer.png', '#FF3300'),
('Família', 'uploads/categorias/familia.png', ''),
('Outros', 'uploads/categorias/outros.png', '#00BBFF');

INSERT INTO amenities (amenity_name) VALUES
('Bebedouro'),
('Banheiro'),
('Pista de Skate'),
('Quadra de Vôlei'),
('Quadra de Futebol'),
('Quadra de Basquete'),
('Bicicleta'),
('Pedalinho'),
('Museu'),
('Quiosque'),
('Lago'),
('Churrasqueira');
