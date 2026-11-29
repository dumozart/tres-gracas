<?php
require_once __DIR__ . '/../config/conexao.php';

/**
 * O "banco" do estabelecimento. Não guarda saldo em lugar nenhum:
 * tudo é calculado na hora somando vendas e despesas.
 * Assim, se uma venda for editada ou apagada, os números nunca ficam errados.
 */
class Banco
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Conexao::obter();
    }

    public function totalVendas(string $inicio, string $fim): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(valor_total), 0) FROM vendas WHERE data BETWEEN :ini AND :fim'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return (float) $stmt->fetchColumn();
    }

    public function totalDespesas(string $inicio, string $fim): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(valor), 0) FROM despesas WHERE data BETWEEN :ini AND :fim'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return (float) $stmt->fetchColumn();
    }

    /** Saldo do caixa desde o começo: tudo que entrou menos tudo que saiu. */
    public function saldoGeral(): float
    {
        $sql = 'SELECT (SELECT COALESCE(SUM(valor_total), 0) FROM vendas)
                     - (SELECT COALESCE(SUM(valor), 0) FROM despesas)';
        return (float) $this->db->query($sql)->fetchColumn();
    }

    /**
     * Vendas, despesas e lucro de cada dia do intervalo (dias sem lançamento vêm com zero).
     * Usa GROUP BY data + SUM, uma consulta para vendas e outra para despesas.
     */
    public function porDia(string $inicio, string $fim): array
    {
        $vendas = $this->somaPorData(
            'SELECT data, SUM(valor_total) AS total FROM vendas
             WHERE data BETWEEN :ini AND :fim GROUP BY data',
            $inicio, $fim
        );
        $despesas = $this->somaPorData(
            'SELECT data, SUM(valor) AS total FROM despesas
             WHERE data BETWEEN :ini AND :fim GROUP BY data',
            $inicio, $fim
        );

        $dias = [];
        $dia  = new DateTimeImmutable($inicio);
        $ultimo = new DateTimeImmutable($fim);
        while ($dia <= $ultimo) {
            $chave = $dia->format('Y-m-d');
            $v = $vendas[$chave] ?? 0.0;
            $d = $despesas[$chave] ?? 0.0;
            $dias[] = ['data' => $chave, 'vendas' => $v, 'despesas' => $d, 'lucro' => $v - $d];
            $dia = $dia->modify('+1 day');
        }
        return $dias;
    }

    private function somaPorData(string $sql, string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        $mapa = [];
        foreach ($stmt->fetchAll() as $linha) {
            $mapa[$linha['data']] = (float) $linha['total'];
        }
        return $mapa;
    }

    /** Produto com mais unidades vendidas no período, ou null se não houve venda. */
    public function produtoMaisVendido(string $inicio, string $fim): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.nome, SUM(v.quantidade) AS quantidade
               FROM vendas v
               JOIN produtos p ON p.id = v.produto_id
              WHERE v.data BETWEEN :ini AND :fim
              GROUP BY p.id, p.nome
              ORDER BY quantidade DESC
              LIMIT 1'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return $stmt->fetch() ?: null;
    }

    /** Categoria em que mais se gastou no período, ou null se não houve despesa. */
    public function categoriaMaiorGasto(string $inicio, string $fim): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.nome, SUM(d.valor) AS total
               FROM despesas d
               JOIN categorias_despesa c ON c.id = d.categoria_id
              WHERE d.data BETWEEN :ini AND :fim
              GROUP BY c.id, c.nome
              ORDER BY total DESC
              LIMIT 1'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Quantidade e valor vendidos de cada produto no período, do mais vendido para o menos vendido.
     * É o que mostra "quantos pedidos de cada salgado" no painel.
     */
    public function vendasPorProduto(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.nome, SUM(v.quantidade) AS quantidade, SUM(v.valor_total) AS total
               FROM vendas v
               JOIN produtos p ON p.id = v.produto_id
              WHERE v.data BETWEEN :ini AND :fim
              GROUP BY p.id, p.nome
              ORDER BY quantidade DESC, p.nome'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return $stmt->fetchAll();
    }

    /** Quanto se gastou em cada categoria no período, da que mais pesou para a que menos pesou. */
    public function despesasPorCategoria(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.nome, SUM(d.valor) AS total, COUNT(*) AS lancamentos
               FROM despesas d
               JOIN categorias_despesa c ON c.id = d.categoria_id
              WHERE d.data BETWEEN :ini AND :fim
              GROUP BY c.id, c.nome
              ORDER BY total DESC, c.nome'
        );
        $stmt->execute([':ini' => $inicio, ':fim' => $fim]);
        return $stmt->fetchAll();
    }

    /**
     * Encomendas ainda não entregues: quantas são, quanto há a receber (o pagamento é na entrega)
     * e as próximas a entregar.
     */
    public function encomendasPendentes(int $limite = 5): array
    {
        $resumo = $this->db->query(
            "SELECT COUNT(*) AS quantidade, COALESCE(SUM(valor_total), 0) AS total
               FROM encomendas WHERE status = 'pendente'"
        )->fetch();

        $stmt = $this->db->prepare(
            "SELECT e.id, e.data_entrega, e.valor_total, c.nome AS cliente,
                    (SELECT GROUP_CONCAT(CONCAT(i.quantidade, ' ', p.nome) ORDER BY p.nome SEPARATOR ', ')
                       FROM encomenda_itens i JOIN produtos p ON p.id = i.produto_id
                      WHERE i.encomenda_id = e.id) AS itens
               FROM encomendas e
               JOIN clientes c ON c.id = e.cliente_id
              WHERE e.status = 'pendente'
              ORDER BY e.data_entrega ASC, e.id ASC
              LIMIT :limite"
        );
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'quantidade' => (int) $resumo['quantidade'],
            'total'      => (float) $resumo['total'],
            'proximas'   => $stmt->fetchAll(),
        ];
    }
}
