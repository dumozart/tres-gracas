<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Cliente.php';
exigirLogin();

// Só aceita POST com token válido (um link comum, GET, não pode apagar nada).
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf($_POST['csrf'] ?? '')) {
    definirErro('Não foi possível excluir. Tente de novo.');
    header('Location: ' . BASE_URL . '/clientes/index.php');
    exit;
}

try {
    $modelo = new Cliente();
    $id = (int) ($_POST['id'] ?? 0);
    if ($modelo->buscar($id) === null) {
        definirErro('Cliente não encontrado.');
    } elseif ($modelo->excluir($id)) {
        definirAviso('Cliente excluído.');
    } else {
        definirErro('Este cliente já tem encomendas e não pode ser excluído.');
    }
} catch (RuntimeException $ex) {
    definirErro($ex->getMessage());
}

header('Location: ' . BASE_URL . '/clientes/index.php');
exit;
