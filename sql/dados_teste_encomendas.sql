-- Dados de EXEMPLO de clientes e encomendas pendentes. Rode UMA vez (phpMyAdmin > Importar).
-- Precisa que os produtos Pão de queijo, Pastel e Pastel grande já estejam cadastrados.
USE salgados;

INSERT INTO clientes (nome, telefone, endereco) VALUES
  ('Marta Souza', '(37) 99999-1111', 'Rua das Flores, 120'),
  ('Seu João', '(37) 99999-2222', 'Praça Central, 5');

SET @marta := (SELECT id FROM clientes WHERE nome = 'Marta Souza' ORDER BY id DESC LIMIT 1);
SET @joao  := (SELECT id FROM clientes WHERE nome = 'Seu João'    ORDER BY id DESC LIMIT 1);
SET @pao     := (SELECT id FROM produtos WHERE nome = 'Pão de queijo' ORDER BY id DESC LIMIT 1);
SET @pastel  := (SELECT id FROM produtos WHERE nome = 'Pastel'        ORDER BY id DESC LIMIT 1);
SET @pastelg := (SELECT id FROM produtos WHERE nome = 'Pastel grande' ORDER BY id DESC LIMIT 1);

INSERT INTO encomendas (cliente_id, data_entrega, status, valor_total, observacao) VALUES
  (@marta, CURDATE() + INTERVAL 2 DAY, 'pendente', 120.00, 'Festa de aniversário'),
  (@joao,  CURDATE() - INTERVAL 1 DAY, 'pendente',  45.00, NULL);
SET @e2 := LAST_INSERT_ID();   -- id da encomenda do Seu João
SET @e1 := @e2 - 1;            -- id da encomenda da Marta

INSERT INTO encomenda_itens (encomenda_id, produto_id, quantidade, valor_unitario) VALUES
  (@e1, @pao,     100, 1.00),
  (@e1, @pastel,   20, 1.00),
  (@e2, @pastelg,  15, 3.00);
