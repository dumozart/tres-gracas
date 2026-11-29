<?php
require_once __DIR__ . '/config.php';

/**
 * Entrega sempre a mesma conexão PDO (padrão Singleton),
 * assim não abrimos uma conexão nova a cada classe.
 */
class Conexao
{
    private static ?PDO $pdo = null;

    public static function obter(): PDO
    {
        if (self::$pdo === null) {
            try {
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                throw new RuntimeException(
                    'Não foi possível conectar ao banco. Confira se o MySQL está ligado no XAMPP e se o banco "salgados" foi importado.'
                );
            }
        }
        return self::$pdo;
    }
}
