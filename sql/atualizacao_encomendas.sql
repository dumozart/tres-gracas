-- Rode UMA vez no phpMyAdmin (aba SQL) se você já tinha importado o banco.sql antigo.
-- Como o pagamento é na entrega, os status da encomenda passam a ser:
-- pendente, entregue (entregue e paga) e cancelada.
USE salgados;
ALTER TABLE encomendas
  MODIFY status ENUM('pendente','entregue','cancelada') NOT NULL DEFAULT 'pendente';
