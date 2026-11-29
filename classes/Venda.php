<?php
require_once __DIR__ . '/../config/conexao.php';

class Venda
{
    /** Formas de pagamento aceitas (chave = valor gravado no banco). */
    public const FORMAS = ['dinheiro' => 'Dinheiro', 'pix' => 'Pix', 'cartao' => 'Cartão', 'fiado' => 'Fiado'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    /** Vendas do intervalo, da mais recente para a mais antiga, já com o nome do produto. */
    public function listar(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            'SELECT v.*, p.nome AS produto
               FROM vendas v
               JOIN produtos p ON p.id = v.produto_id
              WHERE v.data BETWEEN :ini AND :fim
              ORDER BY v.data DESC, v.id DESC'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return $stmt->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vendas WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function criar(int $produtoId, int $quantidade, float $valor, string $forma, string $data, int $usuarioId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vendas (produto_id, quantidade, valor_total, forma_pagamento, data, usuario_id)
             VALUES (:produto, :qtd, :valor, :forma, :data, :usuario)'
        );
        $stmt->execute([
            ':produto' => $produtoId, ':qtd' => $quantidade, ':valor' => $valor,
            ':forma' => $forma, ':data' => $data, ':usuario' => $usuarioId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function atualizar(int $id, int $produtoId, int $quantidade, float $valor, string $forma, string $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE vendas
                SET produto_id = :produto, quantidade = :qtd, valor_total = :valor,
                    forma_pagamento = :forma, data = :data
              WHERE id = :id'
        );
        $stmt->execute([
            ':produto' => $produtoId, ':qtd' => $quantidade, ':valor' => $valor,
            ':forma' => $forma, ':data' => $data, ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM vendas WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
