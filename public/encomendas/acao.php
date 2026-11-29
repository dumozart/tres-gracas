<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Encomenda.php';
exigirLogin();

$status = $_POST['status'] ?? 'pendente';
$voltar = BASE_URL . '/encomendas/index.php?status=' . urlencode(in_array($status, ['pendente', 'entregue', 'cancelada', 'todas'], true) ? $status : 'pendente');

// Só aceita POST com token válido.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf($_POST['csrf'] ?? '')) {
    definirErro('Não foi possível concluir a ação. Tente de novo.');
    header('Location: ' . $voltar);
    exit;
}

$id   = (int) ($_POST['id'] ?? 0);
$acao = $_POST['acao'] ?? '';

try {
    $modelo = new Encomenda();
    switch ($acao) {
        case 'cancelar':
            $ok = $modelo->cancelar($id);
            $ok ? definirAviso('Encomenda cancelada.') : definirErro('Só é possível cancelar encomendas pendentes.');
            break;
        case 'desfazer':
            $ok = $modelo->desfazerEntrega($id);
            $ok ? definirAviso('Entrega desfeita. A encomenda voltou para pendente e as vendas dela foram apagadas.')
                : definirErro('Só é possível desfazer encomendas entregues.');
            break;
        case 'excluir':
            $ok = $modelo->excluir($id);
            $ok ? definirAviso('Encomenda excluída.') : definirErro('Encomendas entregues não podem ser excluídas. Desfaça a entrega primeiro.');
            break;
        default:
            definirErro('Ação desconhecida.');
    }
} catch (RuntimeException $ex) {
    definirErro($ex->getMessage());
}

header('Location: ' . $voltar);
exit;
