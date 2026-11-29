<?php
require_once __DIR__ . '/../config/conexao.php';

class Produto
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    public function listar(): array
    {
        return $this->db->query('SELECT * FROM produtos ORDER BY nome')->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM produtos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function criar(string $nome, float $preco, float $custo, ?string $foto): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO produtos (nome, preco_venda, custo, foto) VALUES (:nome, :preco, :custo, :foto)'
        );
        $stmt->execute([':nome' => $nome, ':preco' => $preco, ':custo' => $custo, ':foto' => $foto]);
        return (int) $this->db->lastInsertId();
    }

    public function atualizar(int $id, string $nome, float $preco, float $custo, ?string $foto): void
    {
        $stmt = $this->db->prepare(
            'UPDATE produtos SET nome = :nome, preco_venda = :preco, custo = :custo, foto = :foto WHERE id = :id'
        );
        $stmt->execute([':nome' => $nome, ':preco' => $preco, ':custo' => $custo, ':foto' => $foto, ':id' => $id]);
    }

    /**
     * Apaga o produto. Se ele já tem vendas, o banco recusa (chave estrangeira)
     * e devolvemos false, para não perder o histórico de vendas.
     */
    public function excluir(int $id): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM produtos WHERE id = :id');
            $stmt->execute([':id' => $id]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // violação de chave estrangeira
                return false;
            }
            throw $e;
        }
    }
}
