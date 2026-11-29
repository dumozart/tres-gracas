<?php
require_once __DIR__ . '/../config/conexao.php';

class Despesa
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    public function categorias(): array
    {
        return $this->db->query('SELECT id, nome FROM categorias_despesa ORDER BY nome')->fetchAll();
    }

    public function categoriaExiste(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categorias_despesa WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    /** Despesas do intervalo, da mais recente para a mais antiga, com o nome da categoria. */
    public function listar(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, c.nome AS categoria
               FROM despesas d
               JOIN categorias_despesa c ON c.id = d.categoria_id
              WHERE d.data BETWEEN :ini AND :fim
              ORDER BY d.data DESC, d.id DESC'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return $stmt->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM despesas WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function criar(int $categoriaId, string $descricao, float $valor, string $data, int $usuarioId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO despesas (categoria_id, descricao, valor, data, usuario_id)
             VALUES (:categoria, :descricao, :valor, :data, :usuario)'
        );
        $stmt->execute([
            ':categoria' => $categoriaId, ':descricao' => $descricao,
            ':valor' => $valor, ':data' => $data, ':usuario' => $usuarioId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function atualizar(int $id, int $categoriaId, string $descricao, float $valor, string $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE despesas
                SET categoria_id = :categoria, descricao = :descricao, valor = :valor, data = :data
              WHERE id = :id'
        );
        $stmt->execute([
            ':categoria' => $categoriaId, ':descricao' => $descricao,
            ':valor' => $valor, ':data' => $data, ':id' => $id,
        ]);
    }

    public function excluir(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM despesas WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
