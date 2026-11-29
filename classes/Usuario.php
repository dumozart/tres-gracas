<?php
require_once __DIR__ . '/../config/conexao.php';

class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    public function emailExiste(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    /** Grava o usuário com a senha em hash e devolve o id criado. */
    public function cadastrar(string $nome, string $email, string $senha): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash) VALUES (:nome, :email, :hash)'
        );
        $stmt->execute([
            ':nome'  => $nome,
            ':email' => $email,
            ':hash'  => password_hash($senha, PASSWORD_DEFAULT),
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Devolve os dados do usuário se e-mail e senha conferem; senão, null. */
    public function autenticar(string $email, string $senha): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
            return $usuario;
        }
        return null;
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nome, email FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Há outro usuário (que não seja o próprio) usando este e-mail? */
    public function emailEmUsoPorOutro(string $email, int $idAtual): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM usuarios WHERE email = :email AND id <> :id LIMIT 1');
        $stmt->execute([':email' => $email, ':id' => $idAtual]);
        return (bool) $stmt->fetchColumn();
    }

    public function atualizarDados(int $id, string $nome, string $email): void
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET nome = :nome, email = :email WHERE id = :id');
        $stmt->execute([':nome' => $nome, ':email' => $email, ':id' => $id]);
    }

    /** Troca a senha só se a senha atual estiver correta. Devolve true se trocou. */
    public function alterarSenha(int $id, string $senhaAtual, string $novaSenha): bool
    {
        $stmt = $this->db->prepare('SELECT senha_hash FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($senhaAtual, $hash)) {
            return false;
        }

        $stmt = $this->db->prepare('UPDATE usuarios SET senha_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => password_hash($novaSenha, PASSWORD_DEFAULT), ':id' => $id]);
        return true;
    }
}
