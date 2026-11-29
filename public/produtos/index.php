<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Produto.php';
exigirLogin();

$aviso    = pegarAviso();
$erro     = pegarErro();
$produtos = [];

try {
    $produtos = (new Produto())->listar();
} catch (RuntimeException $ex) {
    $erro = $ex->getMessage();
}

$titulo = 'Produtos';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Produtos</h1>
  <a class="btn btn-gold" href="<?= BASE_URL ?>/produtos/form.php">Novo produto</a>
</div>

<?php if ($aviso): ?><div class="alert alert-success" role="status"><?= e($aviso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>

<?php if (!$produtos): ?>
  <div class="painel">
    <p class="mb-0">Nenhum produto cadastrado ainda. Comece cadastrando pão de queijo, rosquinha e pastel.</p>
  </div>
<?php else: ?>
  <div class="table-responsive painel p-0">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Foto</th>
          <th scope="col">Produto</th>
          <th scope="col" class="text-end">Preço</th>
          <th scope="col" class="text-end">Custo</th>
          <th scope="col" class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($produtos as $p): ?>
          <tr>
            <td>
              <?php if ($p['foto']): ?>
                <img class="miniatura" src="<?= BASE_URL ?>/assets/uploads/<?= e($p['foto']) ?>" alt="Foto de <?= e($p['nome']) ?>">
              <?php else: ?>
                <span class="miniatura miniatura-vazia" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['nome'], 0, 1))) ?></span>
              <?php endif; ?>
            </td>
            <td><?= e($p['nome']) ?></td>
            <td class="text-end"><?= e(dinheiro((float) $p['preco_venda'])) ?></td>
            <td class="text-end"><?= e(dinheiro((float) $p['custo'])) ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-dark" href="<?= BASE_URL ?>/produtos/form.php?id=<?= (int) $p['id'] ?>">Editar</a>
              <form method="post" action="<?= BASE_URL ?>/produtos/excluir.php" class="d-inline"
                    data-msg="Excluir o produto <?= e($p['nome']) ?>?" onsubmit="return confirm(this.dataset.msg)">
                <?= csrfCampo() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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
