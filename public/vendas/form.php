<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Venda.php';
require_once __DIR__ . '/../../classes/Produto.php';
exigirLogin();

$id    = (int) ($_GET['id'] ?? 0);
$erros = [];
$hoje  = new DateTimeImmutable('today');

$venda = [
    'produto_id' => '', 'quantidade' => '', 'valor_total' => '',
    'forma_pagamento' => 'dinheiro', 'data' => $hoje->format('Y-m-d'),
];
$produtos = [];

try {
    $modeloVenda   = new Venda();
    $modeloProduto = new Produto();
    $produtos      = $modeloProduto->listar();

    if ($id > 0) {
        $existente = $modeloVenda->buscar($id);
        if ($existente === null) {
            definirErro('Venda não encontrada.');
            header('Location: ' . BASE_URL . '/vendas/index.php');
            exit;
        }
        if ($existente['encomenda_id']) {
            definirErro('Esta venda veio de uma encomenda. Desfaça a entrega na tela de encomendas.');
            header('Location: ' . BASE_URL . '/vendas/index.php');
            exit;
        }
        $venda = $existente;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $produtoId = (int) ($_POST['produto_id'] ?? 0);
        $qtdTxt    = trim($_POST['quantidade'] ?? '');
        $valorTxt  = trim($_POST['valor_total'] ?? '');
        $forma     = $_POST['forma_pagamento'] ?? '';
        $dataTxt   = $_POST['data'] ?? '';

        // mantém o que foi digitado caso haja erro
        $venda = ['produto_id' => $produtoId, 'quantidade' => $qtdTxt, 'valor_total' => $valorTxt,
                  'forma_pagamento' => $forma, 'data' => $dataTxt];

        if (!validarCsrf($_POST['csrf'] ?? '')) {
            $erros[] = 'A página expirou. Recarregue e tente de novo.';
        } else {
            $produto = $modeloProduto->buscar($produtoId);
            if ($produto === null) {
                $erros[] = 'Escolha um produto.';
            }

            $quantidade = filter_var($qtdTxt, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            if ($quantidade === false) {
                $erros[] = 'Informe a quantidade vendida (número inteiro, de 1 a 100000).';
            }

            $data = DateTimeImmutable::createFromFormat('Y-m-d', $dataTxt);
            if (!$data || $data->format('Y-m-d') !== $dataTxt) {
                $erros[] = 'Informe uma data válida.';
            }

            if (!isset(Venda::FORMAS[$forma])) {
                $erros[] = 'Escolha a forma de pagamento.';
            }

            // Valor: se ficar em branco, o sistema calcula quantidade × preço do produto.
            $valor = null;
            if ($valorTxt === '' && $produto !== null && $quantidade !== false) {
                $valor = round($quantidade * (float) $produto['preco_venda'], 2);
            } elseif ($valorTxt !== '') {
                $valor = paraNumero($valorTxt);
                if ($valor !== null) {
                    $valor = round($valor, 2);
                }
                if ($valor === null || $valor <= 0) {
                    $erros[] = 'O valor total precisa ser maior que zero.';
                }
            }

            if (!$erros) {
                if ($id > 0) {
                    $modeloVenda->atualizar($id, $produtoId, $quantidade, $valor, $forma, $dataTxt);
                    definirAviso('Venda atualizada.');
                } else {
                    $modeloVenda->criar($produtoId, $quantidade, $valor, $forma, $dataTxt, (int) $_SESSION['usuario_id']);
                    definirAviso('Venda registrada.');
                }
                header('Location: ' . BASE_URL . '/vendas/index.php?m=' . $data->format('n') . '&a=' . $data->format('Y'));
                exit;
            }
        }
    }
} catch (RuntimeException $ex) {
    $erros[] = $ex->getMessage();
}

// Preenche o valor sozinho conforme produto e quantidade, até a pessoa digitar um valor.
$manual = ($id > 0 || $venda['valor_total'] !== '') ? 'true' : 'false';
$scriptsExtra = <<<HTML
<script>
(function () {
  var produto = document.getElementById('produto_id');
  var qtd = document.getElementById('quantidade');
  var valor = document.getElementById('valor_total');
  var manual = $manual;
  valor.addEventListener('input', function () { manual = true; });
  function atualizar() {
    if (manual) { return; }
    var opcao = produto.options[produto.selectedIndex];
    var preco = parseFloat(opcao ? opcao.getAttribute('data-preco') : '0');
    var n = parseInt(qtd.value, 10);
    if (preco > 0 && n > 0) { valor.value = (preco * n).toFixed(2).replace('.', ','); }
  }
  produto.addEventListener('change', atualizar);
  qtd.addEventListener('input', atualizar);
})();
</script>
HTML;

$titulo = $id > 0 ? 'Editar venda' : 'Registrar venda';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($titulo) ?></h1>

<?php if ($erros): ?>
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0 ps-3"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<?php if (!$produtos): ?>
  <div class="painel form-estreito">
    <p class="mb-3">Antes de registrar vendas, cadastre pelo menos um produto.</p>
    <a class="btn btn-gold" href="<?= BASE_URL ?>/produtos/form.php">Cadastrar produto</a>
  </div>
<?php else: ?>
<form method="post" class="painel form-estreito" novalidate>
  <?= csrfCampo() ?>
  <div class="mb-3">
    <label for="produto_id" class="form-label">Salgado</label>
    <select class="form-select" id="produto_id" name="produto_id" required autofocus>
      <option value="">Escolha...</option>
      <?php foreach ($produtos as $p): ?>
        <option value="<?= (int) $p['id'] ?>" data-preco="<?= e($p['preco_venda']) ?>"
                <?= (int) $venda['produto_id'] === (int) $p['id'] ? 'selected' : '' ?>>
          <?= e($p['nome']) ?> (<?= e(dinheiro((float) $p['preco_venda'])) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="row">
    <div class="col-sm-6 mb-3">
      <label for="quantidade" class="form-label">Quantidade vendida</label>
      <input type="number" class="form-control" id="quantidade" name="quantidade" min="1"
             value="<?= e($venda['quantidade']) ?>" required>
    </div>
    <div class="col-sm-6 mb-3">
      <label for="valor_total" class="form-label">Valor total (R$)</label>
      <input type="text" inputmode="decimal" class="form-control" id="valor_total" name="valor_total"
             value="<?= $venda['valor_total'] !== '' && is_numeric($venda['valor_total']) ? e(number_format((float) $venda['valor_total'], 2, ',', '')) : e($venda['valor_total']) ?>">
      <div class="form-text">Preenchido sozinho. Só mude se houve desconto.</div>
    </div>
  </div>
  <div class="row">
    <div class="col-sm-6 mb-3">
      <label for="data" class="form-label">Data</label>
      <input type="date" class="form-control" id="data" name="data" value="<?= e($venda['data']) ?>" required>
    </div>
    <div class="col-sm-6 mb-4">
      <label for="forma_pagamento" class="form-label">Pagamento</label>
      <select class="form-select" id="forma_pagamento" name="forma_pagamento">
        <?php foreach (Venda::FORMAS as $chave => $nome): ?>
          <option value="<?= e($chave) ?>" <?= $venda['forma_pagamento'] === $chave ? 'selected' : '' ?>><?= e($nome) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <button type="submit" class="btn btn-gold">Salvar</button>
  <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/vendas/index.php">Cancelar</a>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
