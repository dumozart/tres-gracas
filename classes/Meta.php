<?php
require_once __DIR__ . '/../config/conexao.php';

/** Meta de lucro de cada mês (uma por mês/ano). */
class Meta
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    /** Valor da meta do mês, ou null se ainda não foi definida. */
    public function obter(int $mes, int $ano): ?float
    {
        $stmt = $this->db->prepare('SELECT valor_meta FROM metas WHERE mes = :mes AND ano = :ano');
        $stmt->execute([':mes' => $mes, ':ano' => $ano]);
        $valor = $stmt->fetchColumn();
        return $valor === false ? null : (float) $valor;
    }

    /** Cria a meta ou, se o mês já tem uma, troca o valor (a chave única é mes + ano). */
    public function definir(int $mes, int $ano, float $valor): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO metas (mes, ano, valor_meta) VALUES (:mes, :ano, :valor)
             ON DUPLICATE KEY UPDATE valor_meta = VALUES(valor_meta)'
        );
        $stmt->execute([':mes' => $mes, ':ano' => $ano, ':valor' => $valor]);
    }
}
