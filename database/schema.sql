-- Schema MySQL para base de dados de codigos postais / arruamentos
-- Compatível com MySQL 8+ (XAMPP)

CREATE DATABASE IF NOT EXISTS arruamentos_pt
  CHARACTER SET latin1
  COLLATE latin1_swedish_ci;

USE arruamentos_pt;

CREATE TABLE IF NOT EXISTS distritos (
  dd CHAR(2) NOT NULL,
  nome VARCHAR(120) NOT NULL,
  PRIMARY KEY (dd)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS concelhos (
  dd CHAR(2) NOT NULL,
  cc CHAR(2) NOT NULL,
  nome VARCHAR(160) NOT NULL,
  PRIMARY KEY (dd, cc),
  CONSTRAINT fk_concelhos_distritos
    FOREIGN KEY (dd) REFERENCES distritos(dd)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS codigos_postais (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  dd CHAR(2) NOT NULL,
  cc CHAR(2) NOT NULL,
  llll VARCHAR(4) NOT NULL,
  localidade VARCHAR(200) NOT NULL,
  art_cod VARCHAR(20) NULL,
  art_tipo VARCHAR(80) NULL,
  pri_prep VARCHAR(40) NULL,
  art_titulo VARCHAR(100) NULL,
  seg_prep VARCHAR(40) NULL,
  art_desig VARCHAR(200) NULL,
  art_local VARCHAR(200) NULL,
  troco VARCHAR(255) NULL,
  porta VARCHAR(60) NULL,
  cliente VARCHAR(200) NULL,
  cp4 CHAR(4) NOT NULL,
  cp3 CHAR(3) NOT NULL,
  cpalf VARCHAR(200) NOT NULL,
  codigo_postal_normalizado CHAR(7) NULL,
  codigo_postal_formatado CHAR(8) NULL,
  PRIMARY KEY (id),
  KEY idx_cp (cp4, cp3),
  KEY idx_cp_normalizado (codigo_postal_normalizado),
  KEY idx_dd_cc (dd, cc),
  CONSTRAINT fk_codigos_concelhos
    FOREIGN KEY (dd, cc) REFERENCES concelhos(dd, cc)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Importacao CSV
-- O script importa os ficheiros .txt existentes no diretorio, sem exigir alteracoes
-- de extensao ou conversao manual. Usa uma codificacao compatível com ficheiros ANSI/Windows.

DELETE FROM codigos_postais;
DELETE FROM concelhos;
DELETE FROM distritos;

LOAD DATA LOCAL INFILE 'distritos.txt'
INTO TABLE distritos
CHARACTER SET latin1
FIELDS TERMINATED BY ';'
OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\r\n'
(@dd, @nome)
SET
  dd = LPAD(TRIM(@dd), 2, '0'),
  nome = TRIM(@nome);

LOAD DATA LOCAL INFILE 'concelhos.txt'
INTO TABLE concelhos
CHARACTER SET latin1
FIELDS TERMINATED BY ';'
OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\r\n'
(@dd, @cc, @nome)
SET
  dd = LPAD(TRIM(@dd), 2, '0'),
  cc = LPAD(TRIM(@cc), 2, '0'),
  nome = TRIM(@nome);

-- Nota: o ficheiro todos_cp.txt usa 17 campos por linha;
-- o último campo (cpalf) vem no fim da linha, sem o campo extra adicional.
LOAD DATA LOCAL INFILE 'todos_cp.txt'
INTO TABLE codigos_postais
CHARACTER SET latin1
FIELDS TERMINATED BY ';'
OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\r\n'
(
  @dd, @cc, @llll, @localidade,
  @art_cod, @art_tipo, @pri_prep, @art_titulo, @seg_prep, @art_desig, @art_local,
  @troco, @porta, @cliente,
  @cp4, @cp3, @cpalf
)
SET
  dd = LPAD(TRIM(@dd), 2, '0'),
  cc = LPAD(TRIM(@cc), 2, '0'),
  llll = TRIM(@llll),
  localidade = TRIM(@localidade),
  art_cod = NULLIF(TRIM(@art_cod), ''),
  art_tipo = NULLIF(TRIM(@art_tipo), ''),
  pri_prep = NULLIF(TRIM(@pri_prep), ''),
  art_titulo = NULLIF(TRIM(@art_titulo), ''),
  seg_prep = NULLIF(TRIM(@seg_prep), ''),
  art_desig = NULLIF(TRIM(@art_desig), ''),
  art_local = NULLIF(TRIM(@art_local), ''),
  troco = NULLIF(TRIM(@troco), ''),
  porta = NULLIF(TRIM(@porta), ''),
  cliente = NULLIF(TRIM(@cliente), ''),
  cp4 = LPAD(TRIM(@cp4), 4, '0'),
  cp3 = LPAD(TRIM(@cp3), 3, '0'),
  cpalf = TRIM(@cpalf),
  codigo_postal_normalizado = CONCAT(LPAD(TRIM(@cp4), 4, '0'), LPAD(TRIM(@cp3), 3, '0')),
  codigo_postal_formatado = CONCAT(LPAD(TRIM(@cp4), 4, '0'), '-', LPAD(TRIM(@cp3), 3, '0'));
