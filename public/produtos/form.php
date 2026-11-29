<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Produto.php';
require_once __DIR__ . '/../../classes/Upload.php';
exigirLogin();

$id      = (int) ($_GET['id'] ?? 0);
$erros   = [];
$produto = ['nome' => '', 'preco_venda' => '', 'custo' => '', 'foto' => null];

try {
    $modelo = new Produto();

    if ($id > 0) {
        $existente = $modelo->buscar($id);
        if ($existente === null) {
            definirErro('Produto não encontrado.');
            header('Location: ' . BASE_URL . '/produtos/index.php');
            exit;
        }
        $produto = $existente;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nome     = trim($_POST['nome'] ?? '');
        $precoTxt = trim($_POST['preco_venda'] ?? '');
        $custoTxt = trim($_POST['custo'] ?? '');
        $preco    = paraNumero($precoTxt);
        $custo    = $custoTxt === '' ? 0.0 : paraNumero($custoTxt);

        // mantém o que foi digitado caso haja erro
        $produto['nome']        = $nome;
        $produto['preco_venda'] = $precoTxt;
        $produto['custo']       = $custoTxt;

        if (!validarCsrf($_POST['csrf'] ?? '')) {
            $erros[] = 'A página expirou. Recarregue e tente de novo.';
        } else {
            if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
                $erros[] = 'Informe o nome do produto (de 2 a 100 letras).';
            }
            if ($preco === null || $preco <= 0) {
                $erros[] = 'Informe um preço de venda maior que zero.';
            }
            if ($custo === null || $custo < 0) {
                $erros[] = 'O custo precisa ser um número igual ou maior que zero.';
            }
        }

        if (!$erros) {
            try {
                $novaFoto = Upload::salvarImagem($_FILES['foto'] ?? []);
            } catch (RuntimeException $ex) {
                $erros[] = $ex->getMessage();
                $novaFoto = null;
            }
        }

        if (!$erros) {
            if ($id > 0) {
                $fotoFinal = $novaFoto ?? $existente['foto'];
                $modelo->atualizar($id, $nome, $preco, $custo, $fotoFinal);
                if ($novaFoto !== null) {
                    Upload::remover($existente['foto']); // apaga a foto antiga
                }
                definirAviso('Produto atualizado.');
            } else {
                $modelo->criar($nome, $preco, $custo, $novaFoto);
                definirAviso('Produto cadastrado.');
            }
            header('Location: ' . BASE_URL . '/produtos/index.php');
            exit;
        }
    }
} catch (RuntimeException $ex) {
    $erros[] = $ex->getMessage();
}

$titulo = $id > 0 ? 'Editar produto' : 'Novo produto';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($titulo) ?></h1>

<?php if ($erros): ?>
  <div class="alert alert-danger" role="alert">
    <ul class="mb-0 ps-3"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="painel form-estreito" novalidate>
  <?= csrfCampo() ?>
  <div class="mb-3">
    <label for="nome" class="form-label">Nome</label>
    <input type="text" class="form-control" id="nome" name="nome" value="<?= e($produto['nome']) ?>" required autofocus>
  </div>
  <div class="row">
    <div class="col-sm-6 mb-3">
      <label for="preco_venda" class="form-label">Preço de venda (R$)</label>
      <input type="text" inputmode="decimal" class="form-control" id="preco_venda" name="preco_venda"
             placeholder="1,00"
             value="<?= $produto['preco_venda'] !== '' && is_numeric($produto['preco_venda']) ? e(number_format((float) $produto['preco_venda'], 2, ',', '')) : e($produto['preco_venda']) ?>" required>
    </div>
    <div class="col-sm-6 mb-3">
      <label for="custo" class="form-label">Custo por unidade (R$, opcional)</label>
      <input type="text" inputmode="decimal" class="form-control" id="custo" name="custo"
             placeholder="0,00"
             value="<?= $produto['custo'] !== '' && is_numeric($produto['custo']) ? e(number_format((float) $produto['custo'], 2, ',', '')) : e($produto['custo']) ?>">
    </div>
  </div>
  <div class="mb-4">
    <label for="foto" class="form-label">Foto (JPG, PNG ou WEBP, até 2 MB)</label>
    <?php if ($produto['foto']): ?>
      <div class="mb-2">
        <img class="miniatura" src="<?= BASE_URL ?>/assets/uploads/<?= e($produto['foto']) ?>" alt="Foto atual">
        <span class="ms-2 text-secondary">Foto atual. Envie outra para trocar.</span>
      </div>
    <?php endif; ?>
    <input type="file" class="form-control" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
  </div>
  <button type="submit" class="btn btn-gold">Salvar</button>
  <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/produtos/index.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
