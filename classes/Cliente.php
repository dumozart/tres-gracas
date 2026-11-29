<?php
require_once __DIR__ . '/../config/conexao.php';

class Cliente
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    public function listar(): array
    {
        return $this->db->query('SELECT * FROM clientes ORDER BY nome')->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM clientes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function criar(string $nome, ?string $telefone, ?string $endereco): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO clientes (nome, telefone, endereco) VALUES (:nome, :telefone, :endereco)'
        );
        $stmt->execute([':nome' => $nome, ':telefone' => $telefone, ':endereco' => $endereco]);
        return (int) $this->db->lastInsertId();
    }

    public function atualizar(int $id, string $nome, ?string $telefone, ?string $endereco): void
    {
        $stmt = $this->db->prepare(
            'UPDATE clientes SET nome = :nome, telefone = :telefone, endereco = :endereco WHERE id = :id'
        );
        $stmt->execute([':nome' => $nome, ':telefone' => $telefone, ':endereco' => $endereco, ':id' => $id]);
    }

    /** Se o cliente já tem encomendas o banco recusa (chave estrangeira) e devolvemos false. */
    public function excluir(int $id): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM clientes WHERE id = :id');
            $stmt->execute([':id' => $id]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }
}
