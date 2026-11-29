<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Encomenda.php';
require_once __DIR__ . '/../../classes/Cliente.php';
require_once __DIR__ . '/../../classes/Produto.php';
exigirLogin();

/** Desenha uma linha de item (produto + quantidade). Usada nas linhas existentes e no modelo do JavaScript. */
function linhaItem(array $produtos, $produtoId, $quantidade): string
{
    $opcoes = '<option value="">Escolha o salgado...</option>';
    foreach ($produtos as $p) {
        $sel = (string) $produtoId === (string) $p['id'] ? ' selected' : '';
        $opcoes .= '<option value="' . (int) $p['id'] . '" data-preco="' . e($p['preco_venda']) . '"' . $sel . '>'
                 . e($p['nome']) . ' (' . e(dinheiro((float) $p['preco_venda'])) . ')</option>';
    }
    return '<div class="item-linha">'
         . '<select class="form-select" name="item_produto[]" aria-label="Salgado">' . $opcoes . '</select>'
         . '<input type="number" class="form-control" name="item_qtd[]" min="1" placeholder="Qtd" aria-label="Quantidade" value="' . e($quantidade) . '">'
         . '<button type="button" class="btn btn-outline-danger remover-item">Remover</button>'
         . '</div>';
}

$id    = (int) ($_GET['id'] ?? 0);
$erros = [];
$hoje  = new DateTimeImmutable('today');

$encomenda = ['cliente_id' => '', 'data_entrega' => $hoje->format('Y-m-d'), 'observacao' => ''];
$linhas    = [['', '']]; // [produto_id, quantidade] de cada linha mostrada
$clientes  = [];
$produtos  = [];

try {
    $modelo        = new Encomenda();
    $modeloCliente = new Cliente();
    $modeloProduto = new Produto();
    $clientes      = $modeloCliente->listar();
    $produtos      = $modeloProduto->listar();

    if ($id > 0) {
        $existente = $modelo->buscar($id);
        if ($existente === null) {
            definirErro('Encomenda não encontrada.');
            header('Location: ' . BASE_URL . '/encomendas/index.php');
            exit;
        }
        if ($existente['status'] !== 'pendente') {
            definirErro('Só é possível editar encomendas pendentes.');
            header('Location: ' . BASE_URL . '/encomendas/index.php');
            exit;
        }
        $encomenda = $existente;
        $linhas = [];
        foreach ($modelo->itens($id) as $item) {
            $linhas[] = [$item['produto_id'], $item['quantidade']];
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $clienteId  = (int) ($_POST['cliente_id'] ?? 0);
        $dataTxt    = $_POST['data_entrega'] ?? '';
        $observacao = trim($_POST['observacao'] ?? '');
        $ids  = is_array($_POST['item_produto'] ?? null) ? array_values($_POST['item_produto']) : [];
        $qtds = is_array($_POST['item_qtd'] ?? null) ? array_values($_POST['item_qtd']) : [];

        // mantém o que foi digitado caso haja erro
        $encomenda = ['cliente_id' => $clienteId, 'data_entrega' => $dataTxt, 'observacao' => $observacao];
        $linhas = [];
        foreach ($ids as $i => $pid) {
            $linhas[] = [$pid, $qtds[$i] ?? ''];
        }
        if (!$linhas) {
            $linhas = [['', '']];
        }

        if (!validarCsrf($_POST['csrf'] ?? '')) {
            $erros[] = 'A página expirou. Recarregue e tente de novo.';
        } else {
            if ($modeloCliente->buscar($clienteId) === null) {
                $erros[] = 'Escolha o cliente.';
            }
            $data = DateTimeImmutable::createFromFormat('Y-m-d', $dataTxt);
            if (!$data || $data->format('Y-m-d') !== $dataTxt) {
                $erros[] = 'Informe uma data de entrega válida.';
            }
            if (mb_strlen($observacao) > 255) {
                $erros[] = 'A observação pode ter até 255 caracteres.';
            }

            // Monta os itens: o preço vem do cadastro do produto, nunca do formulário.
            $precos = [];
            foreach ($produtos as $p) {
                $precos[(int) $p['id']] = (float) $p['preco_venda'];
            }
            $itens = [];
            foreach ($linhas as [$pid, $qtd]) {
                $pid = trim((string) $pid);
                $qtd = trim((string) $qtd);
                if ($pid === '' && $qtd === '') {
                    continue; // linha em branco
                }
                $quantidade = filter_var($qtd, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
                if (!isset($precos[(int) $pid]) || $quantidade === false) {
                    $erros[] = 'Em cada item, escolha o salgado e informe a quantidade (inteiro maior que zero).';
                    break;
                }
                $itens[] = ['produto_id' => (int) $pid, 'quantidade' => $quantidade, 'valor_unitario' => $precos[(int) $pid]];
            }
            if (!$itens && !$erros) {
                $erros[] = 'Inclua pelo menos um item na encomenda.';
            }

            if (!$erros) {
                $obs = $observacao === '' ? null : $observacao;
                if ($id > 0) {
                    $modelo->atualizar($id, $clienteId, $dataTxt, $obs, $itens);
                    definirAviso('Encomenda atualizada.');
                } else {
                    $modelo->criar($clienteId, $dataTxt, $obs, $itens);
                    definirAviso('Encomenda registrada.');
                }
                header('Location: ' . BASE_URL . '/encomendas/index.php');
                exit;
            }
        }
    }
} catch (RuntimeException $ex) {
    $erros[] = $ex->getMessage();
}

// JavaScript: adicionar/remover linhas de item e mostrar o total estimado.
$scriptsExtra = <<<'HTML'
<script>
(function () {
  var lista = document.getElementById('itens');
  var modelo = document.getElementById('linha-modelo');
  var total = document.getElementById('total');
  if (!lista || !modelo) { return; }

  function recalcular() {
    var soma = 0;
    lista.querySelectorAll('.item-linha').forEach(function (linha) {
      var sel = linha.querySelector('select');
      var opcao = sel.options[sel.selectedIndex];
      var preco = parseFloat(opcao ? opcao.getAttribute('data-preco') : '0');
      var qtd = parseInt(linha.querySelector('input').value, 10);
      if (preco > 0 && qtd > 0) { soma += preco * qtd; }
    });
    total.textContent = 'R$ ' + soma.toFixed(2).replace('.', ',');
  }

  document.getElementById('add-item').addEventListener('click', function () {
    lista.appendChild(modelo.content.cloneNode(true));
    recalcular();
  });

  lista.addEventListener('click', function (ev) {
    var botao = ev.target.closest('.remover-item');
    if (!botao) { return; }
    var linha = botao.closest('.item-linha');
    if (lista.querySelectorAll('.item-linha').length > 1) {
      linha.remove();
    } else {
      linha.querySelector('select').value = '';
      linha.querySelector('input').value = '';
    }
    recalcular();
  });

  lista.addEventListener('input', recalcular);
  lista.addEventListener('change', recalcular);
  recalcular();
})();
</script>
HTML;

$titulo = $id > 0 ? 'Editar encomenda' : 'Nova encomenda';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($titulo) ?></h1>

<?php if ($erros): ?>
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0 ps-3"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<?php if (!$clientes || !$produtos): ?>
  <div class="painel form-estreito">
    <p>Para registrar uma encomenda você precisa ter pelo menos um cliente e um produto cadastrados.</p>
    <?php if (!$clientes): ?><a class="btn btn-gold" href="<?= BASE_URL ?>/clientes/form.php">Cadastrar cliente</a><?php endif; ?>
    <?php if (!$produtos): ?><a class="btn btn-gold" href="<?= BASE_URL ?>/produtos/form.php">Cadastrar produto</a><?php endif; ?>
  </div>
<?php else: ?>
<form method="post" class="painel form-estreito" novalidate>
  <?= csrfCampo() ?>
  <div class="mb-3">
    <label for="cliente_id" class="form-label">Cliente</label>
    <select class="form-select" id="cliente_id" name="cliente_id" required autofocus>
      <option value="">Escolha...</option>
      <?php foreach ($clientes as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= (int) $encomenda['cliente_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="mb-3">
    <label for="data_entrega" class="form-label">Data da entrega</label>
    <input type="date" class="form-control" id="data_entrega" name="data_entrega" value="<?= e($encomenda['data_entrega']) ?>" required>
  </div>

  <fieldset class="mb-3">
    <legend class="form-label fs-6">Itens</legend>
    <div id="itens">
      <?php foreach ($linhas as [$pid, $qtd]): ?><?= linhaItem($produtos, $pid, $qtd) ?><?php endforeach; ?>
    </div>
    <template id="linha-modelo"><?= linhaItem($produtos, '', '') ?></template>
    <button type="button" class="btn btn-sm btn-outline-dark mt-1" id="add-item">Adicionar outro item</button>
    <p class="mt-3 mb-0">Total estimado: <strong id="total">R$ 0,00</strong></p>
    <div class="form-text">O valor final usa o preço de cada produto no cadastro.</div>
  </fieldset>

  <div class="mb-4">
    <label for="observacao" class="form-label">Observação (opcional)</label>
    <input type="text" class="form-control" id="observacao" name="observacao" maxlength="255" value="<?= e($encomenda['observacao'] ?? '') ?>">
  </div>

  <button type="submit" class="btn btn-gold">Salvar</button>
  <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/encomendas/index.php">Cancelar</a>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
