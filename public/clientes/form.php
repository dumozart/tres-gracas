<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../classes/Cliente.php';
exigirLogin();

$id      = (int) ($_GET['id'] ?? 0);
$erros   = [];
$cliente = ['nome' => '', 'telefone' => '', 'endereco' => ''];

try {
    $modelo = new Cliente();

    if ($id > 0) {
        $existente = $modelo->buscar($id);
        if ($existente === null) {
            definirErro('Cliente não encontrado.');
            header('Location: ' . BASE_URL . '/clientes/index.php');
            exit;
        }
        $cliente = $existente;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nome     = trim($_POST['nome'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $endereco = trim($_POST['endereco'] ?? '');
        $cliente  = ['nome' => $nome, 'telefone' => $telefone, 'endereco' => $endereco];

        if (!validarCsrf($_POST['csrf'] ?? '')) {
            $erros[] = 'A página expirou. Recarregue e tente de novo.';
        } else {
            if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
                $erros[] = 'Informe o nome do cliente (de 2 a 100 letras).';
            }
            if ($telefone !== '' && (strlen($telefone) > 20 || !preg_match('/^[0-9 ()+\-]+$/', $telefone))) {
                $erros[] = 'O telefone pode ter só números, espaço, parênteses, + e - (até 20 caracteres).';
            }
            if (mb_strlen($endereco) > 200) {
                $erros[] = 'O endereço pode ter até 200 caracteres.';
            }

            if (!$erros) {
                $telefone = $telefone === '' ? null : $telefone;
                $endereco = $endereco === '' ? null : $endereco;
                if ($id > 0) {
                    $modelo->atualizar($id, $nome, $telefone, $endereco);
                    definirAviso('Cliente atualizado.');
                } else {
                    $modelo->criar($nome, $telefone, $endereco);
                    definirAviso('Cliente cadastrado.');
                }
                header('Location: ' . BASE_URL . '/clientes/index.php');
                exit;
            }
        }
    }
} catch (RuntimeException $ex) {
    $erros[] = $ex->getMessage();
}

$titulo = $id > 0 ? 'Editar cliente' : 'Novo cliente';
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
    <label for="nome" class="form-label">Nome</label>
    <input type="text" class="form-control" id="nome" name="nome" value="<?= e($cliente['nome']) ?>" required autofocus>
  </div>
  <div class="mb-3">
    <label for="telefone" class="form-label">Telefone (opcional)</label>
    <input type="text" inputmode="tel" class="form-control" id="telefone" name="telefone" value="<?= e($cliente['telefone'] ?? '') ?>">
  </div>
  <div class="mb-4">
    <label for="endereco" class="form-label">Endereço (opcional)</label>
    <input type="text" class="form-control" id="endereco" name="endereco" value="<?= e($cliente['endereco'] ?? '') ?>">
  </div>
  <button type="submit" class="btn btn-gold">Salvar</button>
  <a class="btn btn-outline-dark" href="<?= BASE_URL ?>/clientes/index.php">Cancelar</a>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
