-- Dados de EXEMPLO do Três Graças para testar o painel.
-- Rode UMA vez (phpMyAdmin > Importar), depois de criar pelo menos uma conta no sistema.
-- Se já tinha importado a versão antiga (coxinha, risole...), rode antes o limpar_dados_teste.sql.
USE salgados;

SET @u := (SELECT MIN(id) FROM usuarios);

INSERT INTO produtos (nome, preco_venda) VALUES
  ('Pão de queijo', 1.00), ('Rosquinha', 1.00), ('Pastel', 1.00), ('Pastel grande', 3.00);

SET @pao      := (SELECT id FROM produtos WHERE nome = 'Pão de queijo'  ORDER BY id DESC LIMIT 1);
SET @rosquinha := (SELECT id FROM produtos WHERE nome = 'Rosquinha'     ORDER BY id DESC LIMIT 1);
SET @pastel   := (SELECT id FROM produtos WHERE nome = 'Pastel'         ORDER BY id DESC LIMIT 1);
SET @pastelg  := (SELECT id FROM produtos WHERE nome = 'Pastel grande'  ORDER BY id DESC LIMIT 1);

INSERT INTO vendas (produto_id, quantidade, valor_total, forma_pagamento, data, usuario_id) VALUES
  (@pao,       40, 40.00, 'dinheiro', CURDATE() - INTERVAL 0 DAY,  @u),
  (@pastel,    25, 25.00, 'pix',      CURDATE() - INTERVAL 0 DAY,  @u),
  (@pastelg,    8, 24.00, 'pix',      CURDATE() - INTERVAL 0 DAY,  @u),
  (@pao,       60, 60.00, 'pix',      CURDATE() - INTERVAL 1 DAY,  @u),
  (@rosquinha, 30, 30.00, 'dinheiro', CURDATE() - INTERVAL 1 DAY,  @u),
  (@rosquinha, 45, 45.00, 'dinheiro', CURDATE() - INTERVAL 2 DAY,  @u),
  (@pastelg,   10, 30.00, 'pix',      CURDATE() - INTERVAL 2 DAY,  @u),
  (@pastel,    40, 40.00, 'pix',      CURDATE() - INTERVAL 3 DAY,  @u),
  (@pao,       35, 35.00, 'dinheiro', CURDATE() - INTERVAL 3 DAY,  @u),
  (@pao,       50, 50.00, 'dinheiro', CURDATE() - INTERVAL 4 DAY,  @u),
  (@pastelg,   12, 36.00, 'pix',      CURDATE() - INTERVAL 4 DAY,  @u),
  (@rosquinha, 38, 38.00, 'dinheiro', CURDATE() - INTERVAL 5 DAY,  @u),
  (@pao,       80, 80.00, 'pix',      CURDATE() - INTERVAL 6 DAY,  @u),
  (@pastel,    30, 30.00, 'dinheiro', CURDATE() - INTERVAL 6 DAY,  @u),
  (@pastelg,    9, 27.00, 'pix',      CURDATE() - INTERVAL 6 DAY,  @u),
  (@pastel,    45, 45.00, 'dinheiro', CURDATE() - INTERVAL 8 DAY,  @u),
  (@pao,       55, 55.00, 'pix',      CURDATE() - INTERVAL 9 DAY,  @u),
  (@rosquinha, 40, 40.00, 'dinheiro', CURDATE() - INTERVAL 11 DAY, @u),
  (@pastelg,    7, 21.00, 'pix',      CURDATE() - INTERVAL 11 DAY, @u),
  (@pao,       70, 70.00, 'dinheiro', CURDATE() - INTERVAL 13 DAY, @u),
  (@rosquinha, 30, 30.00, 'pix',      CURDATE() - INTERVAL 15 DAY, @u),
  (@pastel,    20, 20.00, 'dinheiro', CURDATE() - INTERVAL 15 DAY, @u);

INSERT INTO despesas (categoria_id, descricao, valor, data, usuario_id) VALUES
  ((SELECT id FROM categorias_despesa WHERE nome = 'Gás'),          'Botijão de gás',       110.00, CURDATE() - INTERVAL 0 DAY,  @u),
  ((SELECT id FROM categorias_despesa WHERE nome = 'Ingredientes'), 'Polvilho e queijo',     45.40, CURDATE() - INTERVAL 1 DAY,  @u),
  ((SELECT id FROM categorias_despesa WHERE nome = 'Embalagens'),   'Sacos e caixas',       22.00, CURDATE() - INTERVAL 2 DAY,  @u),
  ((SELECT id FROM categorias_despesa WHERE nome = 'Ingredientes'), 'Farinha e óleo',        60.00, CURDATE() - INTERVAL 4 DAY,  @u),
  ((SELECT id FROM categorias_despesa WHERE nome = 'Transporte'),   'Entregas',              15.00, CURDATE() - INTERVAL 6 DAY,  @u),
  ((SELECT id FROM categorias_despesa WHERE nome = 'Contas fixas'), 'Conta de luz',          90.00, CURDATE() - INTERVAL 8 DAY,  @u),
  ((SELECT id FROM categorias_despesa WHERE nome = 'Ingredientes'), 'Carne e frango',        54.90, CURDATE() - INTERVAL 10 DAY, @u),
  ((SELECT id FROM categorias_despesa WHERE nome = 'Outros'),       'Material de limpeza',   18.00, CURDATE() - INTERVAL 14 DAY, @u);
