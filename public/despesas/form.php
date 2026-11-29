<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Despesa.php';
exigirLogin();

$id      = (int) ($_GET['id'] ?? 0);
$erros   = [];
$hoje    = new DateTimeImmutable('today');
$despesa = ['categoria_id' => '', 'descricao' => '', 'valor' => '', 'data' => $hoje->format('Y-m-d')];
$categorias = [];

try {
    $modelo     = new Despesa();
    $categorias = $modelo->categorias();

    if ($id > 0) {
        $existente = $modelo->buscar($id);
        if ($existente === null) {
            definirErro('Despesa não encontrada.');
            header('Location: ' . BASE_URL . '/despesas/index.php');
            exit;
        }
        $despesa = $existente;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $categoriaId = (int) ($_POST['categoria_id'] ?? 0);
        $descricao   = trim($_POST['descricao'] ?? '');
        $valorTxt    = trim($_POST['valor'] ?? '');
        $dataTxt     = $_POST['data'] ?? '';

        // mantém o que foi digitado caso haja erro
        $despesa = ['categoria_id' => $categoriaId, 'descricao' => $descricao, 'valor' => $valorTxt, 'data' => $dataTxt];

        if (!validarCsrf($_POST['csrf'] ?? '')) {
            $erros[] = 'A página expirou. Recarregue e tente de novo.';
        } else {
            if (!$modelo->categoriaExiste($categoriaId)) {
                $erros[] = 'Escolha uma categoria.';
            }
            if (mb_strlen($descricao) < 2 || mb_strlen($descricao) > 150) {
                $erros[] = 'Descreva o gasto (de 2 a 150 letras).';
            }
            $valor = paraNumero($valorTxt);
            if ($valor === null || $valor <= 0) {
                $erros[] = 'Informe um valor maior que zero.';
            } else {
                $valor = round($valor, 2);
            }
            $data = DateTimeImmutable::createFromFormat('Y-m-d', $dataTxt);
            if (!$data || $data->format('Y-m-d') !== $dataTxt) {
                $erros[] = 'Informe uma data válida.';
            }

            if (!$erros) {
                if ($id > 0) {
                    $modelo->atualizar($id, $categoriaId, $descricao, $valor, $dataTxt);
                    definirAviso('Despesa atualizada.');
                } else {
                    $modelo->criar($categoriaId, $descricao, $valor, $dataTxt, (int) $_SESSION['usuario_id']);
                    definirAviso('Despesa registrada.');
                }
                header('Location: ' . BASE_URL . '/despesas/index.php?m=' . $data->format('n') . '&a=' . $data->format('Y'));
                exit;
            }
        }
    }
} catch (RuntimeException $ex) {
    $erros[] = $ex->getMessage();
}

$titulo = $id > 0 ? 'Editar despesa' : 'Registrar despesa';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($titulo) ?></h1>

<?php if ($erros): ?>
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0 ps-3"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="post" class="painel form-estreito" novalidate>
  <?= csrfCampo() ?>
  <div class="mb-3">
    <label for="descricao" class="form-label">O que foi gasto</label>
    <input type="text" class="form-control" id="descricao" name="descricao" maxlength="150"
           placeholder="Ex.: botijão de gás" value="<?= e($despesa['descricao']) ?>" required autofocus>
  </div>
  <div class="row">
    <div class="col-sm-6 mb-3">
      <label for="valor" class="form-label">Valor (R$)</label>
      <input type="text" inputmode="decimal" class="form-control" id="valor" name="valor" placeholder="0,00"
             value="<?= $despesa['valor'] !== '' && is_numeric($despesa['valor']) ? e(number_format((float) $despesa['valor'], 2, ',', '')) : e($despesa['valor']) ?>" required>
    </div>
    <div class="col-sm-6 mb-3">
      <label for="data" class="form-label">Data</label>
      <input type="date" class="form-control" id="data" name="data" value="<?= e($despesa['data']) ?>" required>
    </div>
  </div>
  <div class="mb-4">
    <label for="categoria_id" class="form-label">Categoria</label>
    <select class="form-select" id="categoria_id" name="categoria_id" required>
      <option value="">Escolha...</option>
      <?php foreach ($categorias as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= (int) $despesa['categoria_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-gold">Salvar</button>
  <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/despesas/index.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
