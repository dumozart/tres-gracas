<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Encomenda.php';
exigirLogin();

$filtros = ['pendente' => 'Pendentes', 'entregue' => 'Entregues', 'cancelada' => 'Canceladas', 'todas' => 'Todas'];
$filtro  = $_GET['status'] ?? 'pendente';
if (!isset($filtros[$filtro])) {
    $filtro = 'pendente';
}

$hoje       = (new DateTimeImmutable('today'))->format('Y-m-d');
$aviso      = pegarAviso();
$erro       = pegarErro();
$encomendas = [];

try {
    $encomendas = (new Encomenda())->listar($filtro === 'todas' ? null : $filtro);
} catch (RuntimeException $ex) {
    $erro = $ex->getMessage();
}

$titulo = 'Encomendas';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Encomendas</h1>
  <a class="btn btn-gold" href="<?= BASE_URL ?>/encomendas/form.php">Nova encomenda</a>
</div>

<?php if ($aviso): ?><div class="alert alert-success" role="status"><?= e($aviso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>

<ul class="nav nav-pills periodo-nav mb-3">
  <?php foreach ($filtros as $chave => $nome): ?>
    <li class="nav-item">
      <a class="nav-link <?= $filtro === $chave ? 'active' : '' ?>"
         href="<?= BASE_URL ?>/encomendas/index.php?status=<?= e($chave) ?>"
         <?= $filtro === $chave ? 'aria-current="page"' : '' ?>><?= e($nome) ?></a>
    </li>
  <?php endforeach; ?>
</ul>

<?php if (!$encomendas): ?>
  <div class="painel"><p class="mb-0">Nenhuma encomenda nesta lista.</p></div>
<?php else: ?>
  <div class="table-responsive painel p-0">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Entrega</th>
          <th scope="col">Cliente</th>
          <th scope="col">Itens</th>
          <th scope="col" class="text-end">Valor</th>
          <th scope="col">Situação</th>
          <th scope="col" class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($encomendas as $en): ?>
          <?php $atrasada = $en['status'] === 'pendente' && $en['data_entrega'] < $hoje; ?>
          <tr>
            <td><?= e((new DateTimeImmutable($en['data_entrega']))->format('d/m/Y')) ?></td>
            <td><?= e($en['cliente']) ?></td>
            <td>
              <?= e($en['itens'] ?? '') ?>
              <?php if ($en['observacao']): ?><div class="text-secondary small"><?= e($en['observacao']) ?></div><?php endif; ?>
            </td>
            <td class="text-end"><?= e(dinheiro((float) $en['valor_total'])) ?></td>
            <td>
              <span class="badge-status badge-<?= e($en['status']) ?>"><?= e(Encomenda::STATUS[$en['status']]) ?></span>
              <?php if ($atrasada): ?><span class="badge-status badge-atrasada">Atrasada</span><?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <?php if ($en['status'] === 'pendente'): ?>
                <a class="btn btn-sm btn-gold" href="<?= BASE_URL ?>/encomendas/entregar.php?id=<?= (int) $en['id'] ?>">Entregar</a>
                <a class="btn btn-sm btn-outline-dark" href="<?= BASE_URL ?>/encomendas/form.php?id=<?= (int) $en['id'] ?>">Editar</a>
              <?php endif; ?>

              <?php
              // Cada botão abaixo é um formulário POST pequeno para acao.php
              $acoes = [];
              if ($en['status'] === 'pendente')  { $acoes['cancelar'] = ['Cancelar', 'Cancelar esta encomenda?']; }
              if ($en['status'] === 'entregue')  { $acoes['desfazer'] = ['Desfazer entrega', 'Desfazer a entrega? As vendas dela serão apagadas.']; }
              if ($en['status'] !== 'entregue')  { $acoes['excluir']  = ['Excluir', 'Excluir esta encomenda de vez?']; }
              foreach ($acoes as $nomeAcao => [$rotulo, $pergunta]):
              ?>
                <form method="post" action="<?= BASE_URL ?>/encomendas/acao.php" class="d-inline"
                      data-msg="<?= e($pergunta) ?>" onsubmit="return confirm(this.dataset.msg)">
                  <?= csrfCampo() ?>
                  <input type="hidden" name="id" value="<?= (int) $en['id'] ?>">
                  <input type="hidden" name="acao" value="<?= e($nomeAcao) ?>">
                  <input type="hidden" name="status" value="<?= e($filtro) ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><?= e($rotulo) ?></button>
                </form>
              <?php endforeach; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
