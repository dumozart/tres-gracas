<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Banco.php';
require_once __DIR__ . '/../classes/Meta.php';
exigirLogin();

$meses = [1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril', 5 => 'maio', 6 => 'junho',
          7 => 'julho', 8 => 'agosto', 9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro'];

// 1) Qual período e qual data de referência a pessoa escolheu (dia, semana ou mês)
$periodo = $_GET['periodo'] ?? 'mes';
if (!in_array($periodo, ['dia', 'semana', 'mes'], true)) {
    $periodo = 'mes';
}

$hoje = new DateTimeImmutable('today');
$ref  = $hoje;
if (!empty($_GET['data'])) {
    $lida = DateTimeImmutable::createFromFormat('Y-m-d', $_GET['data']);
    if ($lida && $lida->format('Y-m-d') === $_GET['data']) {
        $ref = $lida->setTime(0, 0);
    }
}

// 2) Início e fim do período, e as datas dos botões "anterior" e "próximo"
if ($periodo === 'dia') {
    $inicio   = $ref;
    $fim      = $ref;
    $anterior = $ref->modify('-1 day');
    $proximo  = $ref->modify('+1 day');
    $rotulo   = 'Dia ' . $ref->format('d/m/Y');
    $graficoInicio = $ref->modify('-6 days'); // para o dia, o gráfico mostra os últimos 7 dias
    $graficoFim    = $ref;
} elseif ($periodo === 'semana') {
    $inicio   = $ref->modify('monday this week');
    $fim      = $inicio->modify('+6 days');
    $anterior = $ref->modify('-7 days');
    $proximo  = $ref->modify('+7 days');
    $rotulo   = 'Semana de ' . $inicio->format('d/m') . ' a ' . $fim->format('d/m/Y');
    $graficoInicio = $inicio;
    $graficoFim    = $fim;
} else {
    $inicio   = $ref->modify('first day of this month');
    $fim      = $ref->modify('last day of this month');
    $anterior = $ref->modify('first day of previous month');
    $proximo  = $ref->modify('first day of next month');
    $rotulo   = ucfirst($meses[(int) $ref->format('n')]) . ' de ' . $ref->format('Y');
    $graficoInicio = $inicio;
    $graficoFim    = $fim;
}

$link = fn(string $p, DateTimeImmutable $d): string =>
    BASE_URL . '/dashboard.php?periodo=' . $p . '&data=' . $d->format('Y-m-d');
$urlAtual = $link($periodo, $ref);

// A meta é sempre do mês da data de referência
$mesRef    = (int) $ref->format('n');
$anoRef    = (int) $ref->format('Y');
$iniMes    = $ref->modify('first day of this month')->format('Y-m-d');
$fimMes    = $ref->modify('last day of this month')->format('Y-m-d');
$nomeMes   = $meses[$mesRef] . ' de ' . $anoRef;

$erroBanco = '';
$erroMeta  = '';
$aviso     = pegarAviso();

try {
    $banco = new Banco();
    $metas = new Meta();

    // 3) Salvar a meta (formulário do próprio painel)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $valorMeta = paraNumero($_POST['valor_meta'] ?? '');
        if (!validarCsrf($_POST['csrf'] ?? '')) {
            $erroMeta = 'A página expirou. Recarregue e tente de novo.';
        } elseif ($valorMeta === null || $valorMeta <= 0) {
            $erroMeta = 'Informe um valor de meta maior que zero.';
        } else {
            $metas->definir($mesRef, $anoRef, $valorMeta);
            definirAviso('Meta de ' . $nomeMes . ' salva.');
            header('Location: ' . $urlAtual);
            exit;
        }
    }

    // 4) Números do período
    $ini = $inicio->format('Y-m-d');
    $fi  = $fim->format('Y-m-d');

    $vendas   = $banco->totalVendas($ini, $fi);
    $despesas = $banco->totalDespesas($ini, $fi);
    $lucro    = $vendas - $despesas;
    $saldo    = $banco->saldoGeral();

    $maisVendido = $banco->produtoMaisVendido($ini, $fi);
    $maiorGasto  = $banco->categoriaMaiorGasto($ini, $fi);

    $pendentes      = $banco->encomendasPendentes();
    $porCategoria   = $banco->despesasPorCategoria($ini, $fi);
    $maxGasto       = $porCategoria ? (float) $porCategoria[0]['total'] : 1.0;
    $porProduto     = $banco->vendasPorProduto($ini, $fi);
    $totalUnidades  = (int) array_sum(array_column($porProduto, 'quantidade'));
    $maxUnidades    = $porProduto ? (int) $porProduto[0]['quantidade'] : 1;

    $dias = $banco->porDia($graficoInicio->format('Y-m-d'), $graficoFim->format('Y-m-d'));
    $temDadosNoGrafico = false;
    foreach ($dias as $d) {
        if ($d['vendas'] > 0 || $d['despesas'] > 0) {
            $temDadosNoGrafico = true;
            break;
        }
    }

    // 5) Meta do mês: lucro do mês inteiro comparado com a meta
    $meta     = $metas->obter($mesRef, $anoRef);
    $lucroMes = ($periodo === 'mes') ? $lucro : $banco->totalVendas($iniMes, $fimMes) - $banco->totalDespesas($iniMes, $fimMes);
    $percentual = ($meta !== null && $meta > 0) ? max(0, min(100, $lucroMes / $meta * 100)) : 0;
} catch (RuntimeException $ex) {
    $erroBanco = $ex->getMessage();
}

// Gráfico (Chart.js) montado só quando há dados
$scriptsExtra = '';
if (!$erroBanco && $temDadosNoGrafico) {
    $flags    = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
    $rotulos  = json_encode(array_map(fn($d) => (new DateTimeImmutable($d['data']))->format('d/m'), $dias), $flags);
    $serieV   = json_encode(array_map(fn($d) => round($d['vendas'], 2), $dias));
    $serieD   = json_encode(array_map(fn($d) => round($d['despesas'], 2), $dias));
    $serieL   = json_encode(array_map(fn($d) => round($d['lucro'], 2), $dias));
    $scriptsExtra = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('grafico'), {
  data: {
    labels: $rotulos,
    datasets: [
      { type: 'bar',  label: 'Vendas',   data: $serieV, backgroundColor: '#2f7d4f' },
      { type: 'bar',  label: 'Despesas', data: $serieD, backgroundColor: '#b3342b' },
      { type: 'line', label: 'Lucro',    data: $serieL, borderColor: '#1f2a27', backgroundColor: '#1f2a27', tension: 0.25 }
    ]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    scales: { y: { ticks: { callback: function (v) { return 'R$ ' + v; } } } }
  }
});
</script>
HTML;
}

$titulo = 'Painel';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Painel</h1>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-gold" href="<?= BASE_URL ?>/vendas/form.php">Registrar venda</a>
    <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/despesas/form.php">Registrar despesa</a>
  </div>
</div>

<?php if ($erroBanco): ?>
  <div class="alert alert-danger" role="alert"><?= e($erroBanco) ?></div>
<?php else: ?>

<?php if ($aviso): ?>
  <div class="alert alert-success" role="status"><?= e($aviso) ?></div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <ul class="nav nav-pills periodo-nav">
    <?php foreach (['dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês'] as $chave => $nome): ?>
      <li class="nav-item">
        <a class="nav-link <?= $periodo === $chave ? 'active' : '' ?>"
           href="<?= e($link($chave, $ref)) ?>"
           <?= $periodo === $chave ? 'aria-current="page"' : '' ?>><?= $nome ?></a>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="d-flex flex-wrap align-items-center gap-2">
    <a class="btn btn-sm btn-outline-dark" href="<?= e($link($periodo, $anterior)) ?>">Anterior</a>
    <a class="btn btn-sm btn-outline-dark" href="<?= e($link($periodo, $hoje)) ?>">Hoje</a>
    <a class="btn btn-sm btn-outline-dark" href="<?= e($link($periodo, $proximo)) ?>">Próximo</a>
    <form method="get" class="d-flex gap-2">
      <input type="hidden" name="periodo" value="<?= e($periodo) ?>">
      <label for="data" class="visually-hidden">Data de referência</label>
      <input type="date" class="form-control form-control-sm" id="data" name="data" value="<?= e($ref->format('Y-m-d')) ?>">
      <button type="submit" class="btn btn-sm btn-gold">Ir</button>
    </form>
  </div>
</div>

<p class="fw-semibold mb-2"><?= e($rotulo) ?></p>

<?php
// Indicador geral: houve lucro, prejuízo ou empate no período?
$parte   = ['dia' => 'neste dia', 'semana' => 'nesta semana', 'mes' => 'neste mês'][$periodo];
$lucroR  = round($lucro, 2);
if ($vendas == 0 && $despesas == 0) {
    $status = 'vazio';
} elseif ($lucroR > 0) {
    $status = 'lucro';
} elseif ($lucroR < 0) {
    $status = 'prejuizo';
} else {
    $status = 'zero';
}
$margem = $vendas > 0 ? $lucro / $vendas * 100 : null;
$pesoGastos = $vendas > 0 ? $despesas / $vendas * 100 : null;
?>
<div class="status status-<?= $status ?>" role="status">
  <?php if ($status === 'lucro'): ?>
    <strong>Houve lucro <?= $parte ?>: <?= e(dinheiro($lucroR)) ?></strong>
    <span>Sobrou <?= (int) round($margem) ?>% do que foi vendido depois dos gastos.</span>
  <?php elseif ($status === 'prejuizo'): ?>
    <strong>Não houve lucro <?= $parte ?>: prejuízo de <?= e(dinheiro(abs($lucroR))) ?></strong>
    <span>Os gastos passaram das vendas em <?= e(dinheiro(abs($lucroR))) ?>.</span>
  <?php elseif ($status === 'zero'): ?>
    <strong>Vendas e gastos empataram <?= $parte ?></strong>
    <span>Não houve lucro nem prejuízo.</span>
  <?php else: ?>
    <strong>Sem movimentação <?= $parte ?></strong>
    <span>Registre vendas e despesas para ver o resultado.</span>
  <?php endif; ?>
</div>

<section class="resumo mb-4" aria-label="Resumo do período">
  <div class="resumo-item">
    <div class="resumo-rotulo">Vendas</div>
    <div class="resumo-valor"><?= e(dinheiro($vendas)) ?></div>
  </div>
  <div class="resumo-item">
    <div class="resumo-rotulo">Despesas</div>
    <div class="resumo-valor"><?= e(dinheiro($despesas)) ?></div>
  </div>
  <div class="resumo-item">
    <div class="resumo-rotulo">Lucro</div>
    <div class="resumo-valor <?= $lucro < 0 ? 'negativo' : 'positivo' ?>"><?= e(dinheiro($lucro)) ?></div>
  </div>
  <div class="resumo-item">
    <div class="resumo-rotulo">Saldo do caixa</div>
    <div class="resumo-valor <?= $saldo < 0 ? 'negativo' : '' ?>"><?= e(dinheiro($saldo)) ?></div>
  </div>
</section>

<section class="painel mb-4">
  <h2 class="h5">
    <?= $periodo === 'dia' ? 'Últimos 7 dias' : ($periodo === 'semana' ? 'Dias da semana' : 'Dias do mês') ?>
  </h2>
  <?php if ($temDadosNoGrafico): ?>
    <div class="grafico">
      <canvas id="grafico" role="img"
              aria-label="Gráfico de vendas, despesas e lucro por dia no período mostrado"></canvas>
    </div>
  <?php else: ?>
    <p class="mb-0 text-secondary">Ainda não há vendas nem despesas lançadas neste período.</p>
  <?php endif; ?>
</section>

<section class="painel mb-4">
  <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-2">
    <h2 class="h5">Salgados vendidos no período</h2>
    <span class="fw-semibold"><?= $totalUnidades ?> <?= $totalUnidades === 1 ? 'unidade' : 'unidades' ?></span>
  </div>
  <?php if ($porProduto): ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Produto</th>
            <th scope="col" class="text-end">Quantidade</th>
            <th scope="col" class="text-end">Valor</th>
            <th scope="col" class="d-none d-sm-table-cell">Participação</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($porProduto as $linha): ?>
            <tr>
              <td><?= e($linha['nome']) ?></td>
              <td class="text-end"><?= (int) $linha['quantidade'] ?></td>
              <td class="text-end"><?= e(dinheiro((float) $linha['total'])) ?></td>
              <td class="d-none d-sm-table-cell">
                <div class="barra" aria-hidden="true"><span style="width: <?= round((int) $linha['quantidade'] / $maxUnidades * 100) ?>%"></span></div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="mb-0 text-secondary">Nenhuma venda registrada neste período.</p>
  <?php endif; ?>
</section>

<section class="painel mb-4">
  <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-2">
    <h2 class="h5">Gastos no período</h2>
    <span class="fw-semibold">
      <?= e(dinheiro($despesas)) ?>
      <?php if ($pesoGastos !== null): ?>
        <span class="text-secondary fw-normal">(<?= (int) round($pesoGastos) ?>% das vendas)</span>
      <?php endif; ?>
    </span>
  </div>
  <?php if ($porCategoria): ?>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Categoria</th>
            <th scope="col" class="text-end">Lançamentos</th>
            <th scope="col" class="text-end">Valor</th>
            <th scope="col" class="d-none d-sm-table-cell">Peso</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($porCategoria as $linha): ?>
            <tr>
              <td><?= e($linha['nome']) ?></td>
              <td class="text-end"><?= (int) $linha['lancamentos'] ?></td>
              <td class="text-end"><?= e(dinheiro((float) $linha['total'])) ?></td>
              <td class="d-none d-sm-table-cell">
                <div class="barra barra-gasto" aria-hidden="true"><span style="width: <?= round((float) $linha['total'] / $maxGasto * 100) ?>%"></span></div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="mb-0 text-secondary">Nenhuma despesa registrada neste período.</p>
  <?php endif; ?>
</section>

<section class="painel mb-4">
  <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-2">
    <h2 class="h5">Encomendas a entregar</h2>
    <span class="fw-semibold">
      <?= $pendentes['quantidade'] ?> <?= $pendentes['quantidade'] === 1 ? 'encomenda' : 'encomendas' ?>,
      a receber <?= e(dinheiro($pendentes['total'])) ?>
    </span>
  </div>
  <?php if ($pendentes['proximas']): ?>
    <div class="table-responsive">
      <table class="table align-middle mb-2">
        <thead>
          <tr>
            <th scope="col">Entrega</th>
            <th scope="col">Cliente</th>
            <th scope="col">Itens</th>
            <th scope="col" class="text-end">Valor</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendentes['proximas'] as $en): ?>
            <tr>
              <td>
                <?= e((new DateTimeImmutable($en['data_entrega']))->format('d/m')) ?>
                <?php if ($en['data_entrega'] < $hoje->format('Y-m-d')): ?><span class="badge-status badge-atrasada">Atrasada</span><?php endif; ?>
              </td>
              <td><?= e($en['cliente']) ?></td>
              <td><?= e($en['itens'] ?? '') ?></td>
              <td class="text-end"><?= e(dinheiro((float) $en['valor_total'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <a href="<?= BASE_URL ?>/encomendas/index.php">Ver todas as encomendas</a>
  <?php else: ?>
    <p class="mb-0 text-secondary">Nenhuma encomenda pendente.
      <a href="<?= BASE_URL ?>/encomendas/form.php">Registrar encomenda</a></p>
  <?php endif; ?>
</section>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="painel h-100">
      <h2 class="h5">Meta de lucro de <?= e($nomeMes) ?></h2>

      <?php if ($erroMeta): ?>
        <div class="alert alert-danger" role="alert"><?= e($erroMeta) ?></div>
      <?php endif; ?>

      <?php if ($meta !== null): ?>
        <p class="mb-2">
          Lucro do mês: <strong><?= e(dinheiro($lucroMes)) ?></strong> de <strong><?= e(dinheiro($meta)) ?></strong>
          (<?= (int) round($percentual) ?>%)
        </p>
        <div class="progress mb-2" role="progressbar" aria-label="Progresso da meta do mês"
             aria-valuenow="<?= (int) round($percentual) ?>" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-bar" style="width: <?= round($percentual, 1) ?>%"></div>
        </div>
        <p class="mb-3">
          <?= $lucroMes >= $meta ? 'Meta batida.' : 'Faltam ' . e(dinheiro($meta - $lucroMes)) . ' para bater a meta.' ?>
        </p>
      <?php else: ?>
        <p>Nenhuma meta definida para este mês.</p>
      <?php endif; ?>

      <form method="post" action="<?= e($urlAtual) ?>" class="d-flex flex-wrap align-items-end gap-2" novalidate>
        <?= csrfCampo() ?>
        <div>
          <label for="valor_meta" class="form-label mb-1"><?= $meta !== null ? 'Alterar meta (R$)' : 'Definir meta (R$)' ?></label>
          <input type="text" inputmode="decimal" class="form-control" id="valor_meta" name="valor_meta"
                 placeholder="2000,00" value="<?= $meta !== null ? e(number_format($meta, 2, ',', '')) : '' ?>">
        </div>
        <button type="submit" class="btn btn-gold">Salvar meta</button>
      </form>
    </section>
  </div>

  <div class="col-lg-5">
    <section class="painel h-100">
      <h2 class="h5">Destaques do período</h2>
      <dl class="mb-0">
        <dt>Produto mais vendido</dt>
        <dd>
          <?= $maisVendido ? e($maisVendido['nome']) . ' (' . (int) $maisVendido['quantidade'] . ' unidades)' : 'Sem vendas no período.' ?>
        </dd>
        <dt>Categoria em que mais gastou</dt>
        <dd class="mb-0">
          <?= $maiorGasto ? e($maiorGasto['nome']) . ' (' . e(dinheiro((float) $maiorGasto['total'])) . ')' : 'Sem despesas no período.' ?>
        </dd>
      </dl>
    </section>
  </div>
</div>

<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
