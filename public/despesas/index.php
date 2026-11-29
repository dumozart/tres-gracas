<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Despesa.php';
exigirLogin();

$meses = [1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril', 5 => 'maio', 6 => 'junho',
          7 => 'julho', 8 => 'agosto', 9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro'];

// Mês que está sendo mostrado (padrão: o mês atual)
$hoje = new DateTimeImmutable('today');
$m = (int) ($_GET['m'] ?? $hoje->format('n'));
$a = (int) ($_GET['a'] ?? $hoje->format('Y'));
if ($m < 1 || $m > 12)      { $m = (int) $hoje->format('n'); }
if ($a < 2000 || $a > 2100) { $a = (int) $hoje->format('Y'); }

$ref      = new DateTimeImmutable(sprintf('%04d-%02d-01', $a, $m));
$inicio   = $ref->format('Y-m-d');
$fim      = $ref->modify('last day of this month')->format('Y-m-d');
$anterior = $ref->modify('-1 month');
$proximo  = $ref->modify('+1 month');
$link = fn(DateTimeImmutable $d): string =>
    BASE_URL . '/despesas/index.php?m=' . $d->format('n') . '&a=' . $d->format('Y');

$aviso    = pegarAviso();
$erro     = pegarErro();
$despesas = [];
$totalGasto = 0.0;

try {
    $despesas = (new Despesa())->listar($inicio, $fim);
    foreach ($despesas as $d) {
        $totalGasto += (float) $d['valor'];
    }
} catch (RuntimeException $ex) {
    $erro = $ex->getMessage();
}

$titulo = 'Despesas';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Despesas</h1>
  <a class="btn btn-gold" href="<?= BASE_URL ?>/despesas/form.php">Registrar despesa</a>
</div>

<?php if ($aviso): ?><div class="alert alert-success" role="status"><?= e($aviso) ?></div><?php endif; ?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <a class="btn btn-sm btn-outline-dark" href="<?= e($link($anterior)) ?>">Mês anterior</a>
  <a class="btn btn-sm btn-outline-dark" href="<?= e($link($proximo)) ?>">Próximo mês</a>
  <form method="get" class="d-flex flex-wrap align-items-center gap-2 ms-lg-3">
    <label for="m" class="visually-hidden">Mês</label>
    <select class="form-select form-select-sm w-auto" id="m" name="m">
      <?php foreach ($meses as $num => $nome): ?>
        <option value="<?= $num ?>" <?= $num === $m ? 'selected' : '' ?>><?= ucfirst($nome) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="a" class="visually-hidden">Ano</label>
    <input type="number" class="form-control form-control-sm" style="width: 6rem" id="a" name="a" value="<?= $a ?>" min="2000" max="2100">
    <button type="submit" class="btn btn-sm btn-gold">Ver</button>
  </form>
</div>

<p class="fw-semibold mb-2"><?= e(ucfirst($meses[$m]) . ' de ' . $a) ?></p>

<?php if (!$despesas): ?>
  <div class="painel"><p class="mb-0">Nenhuma despesa registrada neste mês.</p></div>
<?php else: ?>
  <div class="table-responsive painel p-0">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Data</th>
          <th scope="col">Descrição</th>
          <th scope="col">Categoria</th>
          <th scope="col" class="text-end">Valor</th>
          <th scope="col" class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($despesas as $d): ?>
          <tr>
            <td><?= e((new DateTimeImmutable($d['data']))->format('d/m/Y')) ?></td>
            <td><?= e($d['descricao']) ?></td>
            <td><?= e($d['categoria']) ?></td>
            <td class="text-end"><?= e(dinheiro((float) $d['valor'])) ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-dark" href="<?= BASE_URL ?>/despesas/form.php?id=<?= (int) $d['id'] ?>">Editar</a>
              <form method="post" action="<?= BASE_URL ?>/despesas/excluir.php" class="d-inline"
                    data-msg="Excluir a despesa <?= e($d['descricao']) ?>?" onsubmit="return confirm(this.dataset.msg)">
                <?= csrfCampo() ?>
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <input type="hidden" name="m" value="<?= $m ?>">
                <input type="hidden" name="a" value="<?= $a ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger">Excluir</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr class="fw-semibold">
          <td colspan="3">Total gasto no mês</td>
          <td class="text-end"><?= e(dinheiro($totalGasto)) ?></td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
