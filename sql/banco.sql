-- Três Graças - estrutura completa do banco
-- Importe este arquivo no phpMyAdmin (aba "Importar") ou rode no MySQL do XAMPP.

CREATE DATABASE IF NOT EXISTS salgados
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE salgados;

CREATE TABLE IF NOT EXISTS usuarios (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nome        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  senha_hash  VARCHAR(255) NOT NULL,
  criado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categorias_despesa (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  nome  VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS produtos (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nome         VARCHAR(100) NOT NULL,
  preco_venda  DECIMAL(10,2) NOT NULL,
  custo        DECIMAL(10,2) NOT NULL DEFAULT 0,
  foto         VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS clientes (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(100) NOT NULL,
  telefone  VARCHAR(20) NULL,
  endereco  VARCHAR(200) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS encomendas (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id    INT NOT NULL,
  data_entrega  DATE NOT NULL,
  status        ENUM('pendente','entregue','cancelada') NOT NULL DEFAULT 'pendente',
  valor_total   DECIMAL(10,2) NOT NULL DEFAULT 0,
  observacao    VARCHAR(255) NULL,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS encomenda_itens (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  encomenda_id    INT NOT NULL,
  produto_id      INT NOT NULL,
  quantidade      INT NOT NULL,
  valor_unitario  DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (encomenda_id) REFERENCES encomendas(id) ON DELETE CASCADE,
  FOREIGN KEY (produto_id)   REFERENCES produtos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vendas (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  produto_id       INT NOT NULL,
  encomenda_id     INT NULL,
  quantidade       INT NOT NULL,
  valor_total      DECIMAL(10,2) NOT NULL,
  forma_pagamento  ENUM('dinheiro','pix','cartao','fiado') NOT NULL DEFAULT 'dinheiro',
  data             DATE NOT NULL,
  usuario_id       INT NOT NULL,
  FOREIGN KEY (produto_id)   REFERENCES produtos(id),
  FOREIGN KEY (encomenda_id) REFERENCES encomendas(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS despesas (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id  INT NOT NULL,
  descricao     VARCHAR(150) NOT NULL,
  valor         DECIMAL(10,2) NOT NULL,
  data          DATE NOT NULL,
  usuario_id    INT NOT NULL,
  FOREIGN KEY (categoria_id) REFERENCES categorias_despesa(id),
  FOREIGN KEY (usuario_id)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS metas (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  mes         TINYINT NOT NULL,
  ano         SMALLINT NOT NULL,
  valor_meta  DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uq_meta_periodo (mes, ano)
) ENGINE=InnoDB;

INSERT IGNORE INTO categorias_despesa (nome) VALUES
  ('Ingredientes'), ('Gás'), ('Embalagens'),
  ('Contas fixas'), ('Transporte'), ('Outros');
