<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Cliente.php';
exigirLogin();

$aviso    = pegarAviso();
$erro     = pegarErro();
$clientes = [];

try {
    $clientes = (new Cliente())->listar();
} catch (RuntimeException $ex) {
    $erro = $ex->getMessage();
}

$titulo = 'Clientes';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Clientes</h1>
  <a class="btn btn-gold" href="<?= BASE_URL ?>/clientes/form.php">Novo cliente</a>
</div>

<?php if ($aviso): ?><div class="alert alert-success" role="status"><?= e($aviso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>

<?php if (!$clientes): ?>
  <div class="painel"><p class="mb-0">Nenhum cliente cadastrado ainda.</p></div>
<?php else: ?>
  <div class="table-responsive painel p-0">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Nome</th>
          <th scope="col">Telefone</th>
          <th scope="col">Endereço</th>
          <th scope="col" class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clientes as $c): ?>
          <tr>
            <td><?= e($c['nome']) ?></td>
            <td><?= e($c['telefone'] ?? '') ?></td>
            <td><?= e($c['endereco'] ?? '') ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-dark" href="<?= BASE_URL ?>/clientes/form.php?id=<?= (int) $c['id'] ?>">Editar</a>
              <form method="post" action="<?= BASE_URL ?>/clientes/excluir.php" class="d-inline"
                    data-msg="Excluir o cliente <?= e($c['nome']) ?>?" onsubmit="return confirm(this.dataset.msg)">
                <?= csrfCampo() ?>
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Excluir</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
