DROP DATABASE IF EXISTS vidasaude;

CREATE DATABASE vidasaude
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE vidasaude;

CREATE TABLE cargos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL UNIQUE,
  perfil ENUM('admin', 'recepcionista', 'enfermeiro', 'medico') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE riscos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  descricao VARCHAR(50) NOT NULL UNIQUE,
  prioridade TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE estados_civis (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  descricao VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE estados (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(50) NOT NULL UNIQUE,
  sigla CHAR(2) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cidades (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  estado_id INT UNSIGNED NOT NULL,
  UNIQUE KEY uk_cidade_estado (nome, estado_id),
  CONSTRAINT fk_cidades_estado
    FOREIGN KEY (estado_id) REFERENCES estados(id)
) ENGINE=InnoDB;

CREATE TABLE funcionarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  sobrenome VARCHAR(120) NOT NULL,
  data_nascimento DATE NOT NULL,
  genero ENUM('Masculino', 'Feminino', 'Outro') NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  cargo_id INT UNSIGNED NOT NULL,
  numero_conselho VARCHAR(20) NULL,          -- CRM, COREN... (recepção/admin não têm)
  cns CHAR(15) NOT NULL UNIQUE,
  celular VARCHAR(11) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,        -- usado para fazer login
  senha_hash VARCHAR(255) NOT NULL,          -- resultado do password_hash()
  status ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
  data_cadastro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_funcionarios_cargo
    FOREIGN KEY (cargo_id) REFERENCES cargos(id)
) ENGINE=InnoDB;

CREATE TABLE pacientes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  cns CHAR(15) NOT NULL UNIQUE,
  data_nascimento DATE NOT NULL,
  genero ENUM('Masculino', 'Feminino', 'Outro') NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  endereco VARCHAR(200) NOT NULL,            -- rua, número e bairro
  cidade_id INT UNSIGNED NOT NULL,           -- cidade onde mora
  estado_civil_id INT UNSIGNED NOT NULL,
  telefone VARCHAR(11) NOT NULL,
  email VARCHAR(150) NOT NULL,
  naturalidade_id INT UNSIGNED NOT NULL,     -- cidade onde nasceu
  nome_mae VARCHAR(150) NOT NULL,
  escolaridade VARCHAR(50) NULL,             -- opcional
  nome_responsavel VARCHAR(150) NULL,        -- opcional
  data_cadastro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pacientes_nome (nome),           -- deixa a busca por nome rápida
  CONSTRAINT fk_pacientes_cidade
    FOREIGN KEY (cidade_id) REFERENCES cidades(id),
  CONSTRAINT fk_pacientes_estado_civil
    FOREIGN KEY (estado_civil_id) REFERENCES estados_civis(id),
  CONSTRAINT fk_pacientes_naturalidade
    FOREIGN KEY (naturalidade_id) REFERENCES cidades(id)
) ENGINE=InnoDB;

CREATE TABLE atendimentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  paciente_id INT UNSIGNED NOT NULL,
  recepcionista_id INT UNSIGNED NOT NULL,
  motivo VARCHAR(255) NOT NULL,              -- solicitação informada na recepção
  status ENUM('aguardando_triagem', 'aguardando_consulta', 'finalizado', 'cancelado')
    NOT NULL DEFAULT 'aguardando_triagem',
  data_abertura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_atendimentos_status (status),    -- deixa as filas rápidas
  CONSTRAINT fk_atendimentos_paciente
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
  CONSTRAINT fk_atendimentos_recepcionista
    FOREIGN KEY (recepcionista_id) REFERENCES funcionarios(id)
) ENGINE=InnoDB;

CREATE TABLE triagens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT UNSIGNED NOT NULL UNIQUE,
  enfermeiro_id INT UNSIGNED NOT NULL,
  temperatura DECIMAL(4,1) NOT NULL,         -- ex.: 36.5
  pressao_arterial VARCHAR(7) NOT NULL,      -- ex.: 120/80
  frequencia_cardiaca SMALLINT UNSIGNED NOT NULL,     -- batimentos por minuto
  frequencia_respiratoria SMALLINT UNSIGNED NOT NULL, -- respirações por minuto
  glicemia SMALLINT UNSIGNED NOT NULL,       -- mg/dL
  peso DECIMAL(5,2) NOT NULL,                -- kg, ex.: 70.50
  altura DECIMAL(3,2) NOT NULL,              -- metros, ex.: 1.75
  imc DECIMAL(5,2) AS (ROUND(peso / (altura * altura), 2)) STORED,
  alergias TEXT NOT NULL,                    -- escrever "Nenhuma" se não houver
  comorbidades TEXT NOT NULL,                -- escrever "Nenhuma" se não houver
  observacoes TEXT NOT NULL,
  risco_id INT UNSIGNED NOT NULL,
  data_triagem DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_triagens_medidas CHECK (peso > 0 AND altura > 0),
  CONSTRAINT fk_triagens_atendimento
    FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
  CONSTRAINT fk_triagens_enfermeiro
    FOREIGN KEY (enfermeiro_id) REFERENCES funcionarios(id),
  CONSTRAINT fk_triagens_risco
    FOREIGN KEY (risco_id) REFERENCES riscos(id)
) ENGINE=InnoDB;

CREATE TABLE consultas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT UNSIGNED NOT NULL UNIQUE,
  medico_id INT UNSIGNED NOT NULL,
  queixa_principal TEXT NOT NULL,
  anamnese TEXT NOT NULL,
  cid VARCHAR(10) NOT NULL,                  -- ex.: J11
  diagnostico VARCHAR(255) NOT NULL,
  relato_diagnostico TEXT NOT NULL,
  medicamentos TEXT NOT NULL,
  data_atendimento DATE NOT NULL,
  horario_final TIME NOT NULL,
  CONSTRAINT fk_consultas_atendimento
    FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
  CONSTRAINT fk_consultas_medico
    FOREIGN KEY (medico_id) REFERENCES funcionarios(id)
) ENGINE=InnoDB;

CREATE VIEW vw_historico_atendimentos AS
SELECT
  a.id                                    AS atendimento_id,
  a.data_abertura,
  a.motivo,
  a.status,
  p.id                                    AS paciente_id,
  p.nome                                  AS paciente_nome,
  p.cpf                                   AS paciente_cpf,
  t.data_triagem,
  CONCAT(fe.nome, ' ', fe.sobrenome)      AS enfermeiro_nome,
  r.descricao                             AS risco,
  t.temperatura,
  t.pressao_arterial,
  t.frequencia_cardiaca,
  t.frequencia_respiratoria,
  t.glicemia,
  t.peso,
  t.altura,
  t.imc,
  t.alergias,
  t.comorbidades,
  t.observacoes,
  CONCAT(fm.nome, ' ', fm.sobrenome)      AS medico_nome,
  c.queixa_principal,
  c.anamnese,
  c.cid,
  c.diagnostico,
  c.relato_diagnostico,
  c.medicamentos,
  c.data_atendimento,
  c.horario_final
FROM atendimentos a
INNER JOIN pacientes p      ON p.id  = a.paciente_id
LEFT JOIN triagens t        ON t.atendimento_id = a.id
LEFT JOIN funcionarios fe   ON fe.id = t.enfermeiro_id
LEFT JOIN riscos r          ON r.id  = t.risco_id
LEFT JOIN consultas c       ON c.atendimento_id = a.id
LEFT JOIN funcionarios fm   ON fm.id = c.medico_id;

INSERT INTO cargos (nome, perfil) VALUES
('Administrador',  'admin'),
('Recepcionista',  'recepcionista'),
('Enfermeiro(a)',  'enfermeiro'),
('Médico(a)',      'medico');

INSERT INTO riscos (descricao, prioridade) VALUES
('EMERGÊNCIA',    1),
('URGENTE',       2),
('POUCO URGENTE', 3);

INSERT INTO estados_civis (descricao) VALUES
('Solteiro(a)'),
('Casado(a)'),
('União estável'),
('Divorciado(a)'),
('Viúvo(a)');

INSERT INTO estados (nome, sigla) VALUES
('Acre', 'AC'), ('Alagoas', 'AL'), ('Amapá', 'AP'), ('Amazonas', 'AM'),
('Bahia', 'BA'), ('Ceará', 'CE'), ('Distrito Federal', 'DF'),
('Espírito Santo', 'ES'), ('Goiás', 'GO'), ('Maranhão', 'MA'),
('Mato Grosso', 'MT'), ('Mato Grosso do Sul', 'MS'), ('Minas Gerais', 'MG'),
('Pará', 'PA'), ('Paraíba', 'PB'), ('Paraná', 'PR'), ('Pernambuco', 'PE'),
('Piauí', 'PI'), ('Rio de Janeiro', 'RJ'), ('Rio Grande do Norte', 'RN'),
('Rio Grande do Sul', 'RS'), ('Rondônia', 'RO'), ('Roraima', 'RR'),
('Santa Catarina', 'SC'), ('São Paulo', 'SP'), ('Sergipe', 'SE'),
('Tocantins', 'TO');

INSERT INTO cidades (nome, estado_id)
SELECT c.nome, e.id
FROM (
  SELECT 'Fortaleza' AS nome UNION ALL
  SELECT 'Caucaia'           UNION ALL
  SELECT 'Maracanaú'         UNION ALL
  SELECT 'Eusébio'           UNION ALL
  SELECT 'Aquiraz'
) AS c
CROSS JOIN estados e
WHERE e.sigla = 'CE';

INSERT INTO funcionarios
(nome, sobrenome, data_nascimento, genero, cpf, cargo_id, cns, celular, email, senha_hash)
SELECT
  'Administrador',
  'Sistema',
  '2000-01-01',
  'Outro',
  '52998224725',
  c.id,
  '898001234567890',
  '85999999999',
  'admin@vidasaude.local',
  '$2y$12$JMWdpC/6c8oeSi8SrUAbtO9t04D0txrJDUEONRdLU9GFFS6gpp6By'
FROM cargos c
WHERE c.perfil = 'admin'
LIMIT 1;
