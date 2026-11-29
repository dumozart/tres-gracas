<?php
require_once __DIR__ . '/../config/conexao.php';

/**
 * Encomenda: pedido feito por um cliente para entregar em outra data.
 * O pagamento é na entrega, então a encomenda só vira dinheiro no caixa
 * quando é marcada como entregue: nesse momento criamos as vendas dela.
 */
class Encomenda
{
    public const STATUS = ['pendente' => 'Pendente', 'entregue' => 'Entregue', 'cancelada' => 'Cancelada'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    /** Lista com o nome do cliente e um resumo dos itens (ex.: "100 Pão de queijo, 20 Pastel"). */
    public function listar(?string $status): array
    {
        $sql = "SELECT e.*, c.nome AS cliente,
                       (SELECT GROUP_CONCAT(CONCAT(i.quantidade, ' ', p.nome) ORDER BY p.nome SEPARATOR ', ')
                          FROM encomenda_itens i
                          JOIN produtos p ON p.id = i.produto_id
                         WHERE i.encomenda_id = e.id) AS itens
                  FROM encomendas e
                  JOIN clientes c ON c.id = e.cliente_id";
        $params = [];
        if ($status !== null && isset(self::STATUS[$status])) {
            $sql .= ' WHERE e.status = :status';
            $params[':status'] = $status;
        }
        // Pendentes: as que vencem primeiro vêm no topo. Demais: as mais recentes primeiro.
        $sql .= $status === 'pendente' ? ' ORDER BY e.data_entrega ASC, e.id ASC' : ' ORDER BY e.data_entrega DESC, e.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT e.*, c.nome AS cliente FROM encomendas e JOIN clientes c ON c.id = e.cliente_id WHERE e.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function itens(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT i.*, p.nome AS produto
               FROM encomenda_itens i
               JOIN produtos p ON p.id = i.produto_id
              WHERE i.encomenda_id = :id
              ORDER BY i.id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    /** $itens: lista de ['produto_id' => int, 'quantidade' => int, 'valor_unitario' => float]. */
    public function criar(int $clienteId, string $dataEntrega, ?string $observacao, array $itens): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO encomendas (cliente_id, data_entrega, valor_total, observacao)
                 VALUES (:cliente, :data, :total, :obs)'
            );
            $stmt->execute([
                ':cliente' => $clienteId, ':data' => $dataEntrega,
                ':total' => $this->total($itens), ':obs' => $observacao,
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->gravarItens($id, $itens);
            $this->db->commit();
            return $id;
        } catch (Throwable $t) {
            $this->db->rollBack();
            throw $t;
        }
    }

    public function atualizar(int $id, int $clienteId, string $dataEntrega, ?string $observacao, array $itens): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE encomendas
                    SET cliente_id = :cliente, data_entrega = :data, valor_total = :total, observacao = :obs
                  WHERE id = :id AND status = \'pendente\''
            );
            $stmt->execute([
                ':cliente' => $clienteId, ':data' => $dataEntrega,
                ':total' => $this->total($itens), ':obs' => $observacao, ':id' => $id,
            ]);
            // Troca todos os itens pelos novos (mais simples que comparar um a um).
            $this->db->prepare('DELETE FROM encomenda_itens WHERE encomenda_id = :id')->execute([':id' => $id]);
            $this->gravarItens($id, $itens);
            $this->db->commit();
        } catch (Throwable $t) {
            $this->db->rollBack();
            throw $t;
        }
    }

    /**
     * Marca como entregue e paga e lança uma venda para cada item.
     * Tudo numa transação: ou acontece por inteiro, ou nada acontece.
     * Devolve false se a encomenda não estava pendente.
     */
    public function entregar(int $id, string $forma, string $data, int $usuarioId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT status FROM encomendas WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            if ($stmt->fetchColumn() !== 'pendente') {
                $this->db->rollBack();
                return false;
            }

            $this->db->prepare('UPDATE encomendas SET status = \'entregue\' WHERE id = :id')->execute([':id' => $id]);

            $venda = $this->db->prepare(
                'INSERT INTO vendas (produto_id, encomenda_id, quantidade, valor_total, forma_pagamento, data, usuario_id)
                 VALUES (:produto, :encomenda, :qtd, :valor, :forma, :data, :usuario)'
            );
            foreach ($this->itens($id) as $item) {
                $venda->execute([
                    ':produto' => $item['produto_id'], ':encomenda' => $id, ':qtd' => $item['quantidade'],
                    ':valor' => round($item['quantidade'] * (float) $item['valor_unitario'], 2),
                    ':forma' => $forma, ':data' => $data, ':usuario' => $usuarioId,
                ]);
            }
            $this->db->commit();
            return true;
        } catch (Throwable $t) {
            $this->db->rollBack();
            throw $t;
        }
    }

    /** Desfaz uma entrega marcada por engano: apaga as vendas dela e volta para pendente. */
    public function desfazerEntrega(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE encomendas SET status = \'pendente\' WHERE id = :id AND status = \'entregue\'');
            $stmt->execute([':id' => $id]);
            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }
            $this->db->prepare('DELETE FROM vendas WHERE encomenda_id = :id')->execute([':id' => $id]);
            $this->db->commit();
            return true;
        } catch (Throwable $t) {
            $this->db->rollBack();
            throw $t;
        }
    }

    public function cancelar(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE encomendas SET status = \'cancelada\' WHERE id = :id AND status = \'pendente\'');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Só apaga encomenda pendente ou cancelada. Os itens vão junto (ON DELETE CASCADE). */
    public function excluir(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM encomendas WHERE id = :id AND status IN (\'pendente\', \'cancelada\')');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function gravarItens(int $encomendaId, array $itens): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO encomenda_itens (encomenda_id, produto_id, quantidade, valor_unitario)
             VALUES (:encomenda, :produto, :qtd, :valor)'
        );
        foreach ($itens as $item) {
            $stmt->execute([
                ':encomenda' => $encomendaId, ':produto' => $item['produto_id'],
                ':qtd' => $item['quantidade'], ':valor' => $item['valor_unitario'],
            ]);
        }
    }

    private function total(array $itens): float
    {
        $soma = 0.0;
        foreach ($itens as $item) {
            $soma += $item['quantidade'] * $item['valor_unitario'];
        }
        return round($soma, 2);
    }
}
