<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Encomenda.php';
require_once __DIR__ . '/../../classes/Venda.php';
exigirLogin();

$id    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$erros = [];
$hoje  = new DateTimeImmutable('today');
$forma = 'dinheiro';
$dataTxt = $hoje->format('Y-m-d');

try {
    $modelo    = new Encomenda();
    $encomenda = $modelo->buscar($id);

    if ($encomenda === null || $encomenda['status'] !== 'pendente') {
        definirErro('Esta encomenda não está pendente.');
        header('Location: ' . BASE_URL . '/encomendas/index.php');
        exit;
    }
    $itens = $modelo->itens($id);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $forma   = $_POST['forma_pagamento'] ?? '';
        $dataTxt = $_POST['data'] ?? '';

        if (!validarCsrf($_POST['csrf'] ?? '')) {
            $erros[] = 'A página expirou. Recarregue e tente de novo.';
        } else {
            if (!isset(Venda::FORMAS[$forma])) {
                $erros[] = 'Escolha a forma de pagamento.';
            }
            $data = DateTimeImmutable::createFromFormat('Y-m-d', $dataTxt);
            if (!$data || $data->format('Y-m-d') !== $dataTxt) {
                $erros[] = 'Informe uma data válida.';
            }
            if (!$erros) {
                if ($modelo->entregar($id, $forma, $dataTxt, (int) $_SESSION['usuario_id'])) {
                    definirAviso('Encomenda entregue. ' . dinheiro((float) $encomenda['valor_total']) . ' entraram no caixa.');
                } else {
                    definirErro('Esta encomenda não está pendente.');
                }
                header('Location: ' . BASE_URL . '/encomendas/index.php?status=entregue');
                exit;
            }
        }
    }
} catch (RuntimeException $ex) {
    $erros[] = $ex->getMessage();
    $encomenda = $encomenda ?? null;
    $itens = $itens ?? [];
}

$titulo = 'Entregar encomenda';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 mb-3">Entregar encomenda</h1>

<?php if ($erros): ?>
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0 ps-3"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<?php if ($encomenda): ?>
<div class="painel form-estreito">
  <p class="mb-1"><strong><?= e($encomenda['cliente']) ?></strong>, entrega em <?= e((new DateTimeImmutable($encomenda['data_entrega']))->format('d/m/Y')) ?></p>
  <ul class="mb-3">
    <?php foreach ($itens as $it): ?>
      <li><?= (int) $it['quantidade'] ?> × <?= e($it['produto']) ?> (<?= e(dinheiro((float) $it['valor_unitario'])) ?> cada)</li>
    <?php endforeach; ?>
  </ul>
  <p class="h5 mb-4">Receber: <?= e(dinheiro((float) $encomenda['valor_total'])) ?></p>

  <form method="post" novalidate>
    <?= csrfCampo() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="row">
      <div class="col-sm-6 mb-3">
        <label for="forma_pagamento" class="form-label">Forma de pagamento</label>
        <select class="form-select" id="forma_pagamento" name="forma_pagamento">
          <?php foreach (Venda::FORMAS as $chave => $nome): ?>
            <option value="<?= e($chave) ?>" <?= $forma === $chave ? 'selected' : '' ?>><?= e($nome) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 mb-4">
        <label for="data" class="form-label">Data do recebimento</label>
        <input type="date" class="form-control" id="data" name="data" value="<?= e($dataTxt) ?>" required>
      </div>
    </div>
    <button type="submit" class="btn btn-gold">Confirmar entrega e pagamento</button>
    <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/encomendas/index.php">Voltar</a>
  </form>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
