<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Venda.php';
exigirLogin();

$m = (int) ($_POST['m'] ?? 0);
$a = (int) ($_POST['a'] ?? 0);
$voltar = BASE_URL . '/vendas/index.php' . ($m >= 1 && $m <= 12 && $a >= 2000 ? "?m=$m&a=$a" : '');

// Só aceita POST com token válido (um link comum, GET, não pode apagar nada).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf($_POST['csrf'] ?? '')) {
    definirErro('Não foi possível excluir. Tente de novo.');
    header('Location: ' . $voltar);
    exit;
}

try {
    $modelo = new Venda();
    $id = (int) ($_POST['id'] ?? 0);
    $venda = $modelo->buscar($id);
    if ($venda === null) {
        definirErro('Venda não encontrada.');
    } elseif ($venda['encomenda_id']) {
        definirErro('Esta venda veio de uma encomenda. Desfaça a entrega na tela de encomendas.');
    } else {
        $modelo->excluir($id);
        definirAviso('Venda excluída.');
    }
} catch (RuntimeException $ex) {
    definirErro($ex->getMessage());
}

header('Location: ' . $voltar);
exit;
