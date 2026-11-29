<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Produto.php';
require_once __DIR__ . '/../../classes/Upload.php';
exigirLogin();

// Só aceita POST (um link comum, GET, não pode apagar nada).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf($_POST['csrf'] ?? '')) {
    definirErro('Não foi possível excluir. Tente de novo.');
    header('Location: ' . BASE_URL . '/produtos/index.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

try {
    $modelo  = new Produto();
    $produto = $modelo->buscar($id);

    if ($produto === null) {
        definirErro('Produto não encontrado.');
    } elseif ($modelo->excluir($id)) {
        Upload::remover($produto['foto']);
        definirAviso('Produto excluído.');
    } else {
        definirErro('Este produto já tem vendas registradas e não pode ser excluído.');
    }
} catch (RuntimeException $ex) {
    definirErro($ex->getMessage());
}

header('Location: ' . BASE_URL . '/produtos/index.php');
exit;
