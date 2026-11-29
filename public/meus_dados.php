<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Usuario.php';
exigirLogin();

$idUsuario  = (int) $_SESSION['usuario_id'];
$erros      = [];
$errosSenha = [];
$aviso      = pegarAviso();

try {
    $modelo  = new Usuario();
    $usuario = $modelo->buscarPorId($idUsuario);
} catch (RuntimeException $ex) {
    $usuario = null;
    $erros[] = $ex->getMessage();
}

// Usuário apagado do banco com a sessão ainda aberta: encerra a sessão.
if ($usuario === null && !$erros) {
    header('Location: ' . BASE_URL . '/logout.php');
    exit;
}

if ($usuario && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if (!validarCsrf($_POST['csrf'] ?? '')) {
        $erros[] = 'A página expirou. Recarregue e tente de novo.';
    } elseif ($acao === 'dados') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $usuario['nome']  = $nome;   // mantém o que foi digitado se houver erro
        $usuario['email'] = $email;

        if (mb_strlen($nome) < 3) {
            $erros[] = 'Informe o nome com pelo menos 3 letras.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um e-mail válido.';
        } elseif ($modelo->emailEmUsoPorOutro($email, $idUsuario)) {
            $erros[] = 'Esse e-mail já está em uso por outra conta.';
        }

        if (!$erros) {
            $modelo->atualizarDados($idUsuario, $nome, $email);
            $_SESSION['usuario_nome'] = $nome;
            definirAviso('Dados salvos.');
            header('Location: ' . BASE_URL . '/meus_dados.php');
            exit;
        }
    } elseif ($acao === 'senha') {
        $atual     = $_POST['senha_atual'] ?? '';
        $nova      = $_POST['nova_senha'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';

        if ($atual === '') {
            $errosSenha[] = 'Informe a senha atual.';
        }
        if (strlen($nova) < 6) {
            $errosSenha[] = 'A nova senha precisa ter pelo menos 6 caracteres.';
        }
        if ($nova !== $confirmar) {
            $errosSenha[] = 'A nova senha e a confirmação não são iguais.';
        }

        if (!$errosSenha) {
            if ($modelo->alterarSenha($idUsuario, $atual, $nova)) {
                session_regenerate_id(true);
                definirAviso('Senha alterada.');
                header('Location: ' . BASE_URL . '/meus_dados.php');
                exit;
            }
            $errosSenha[] = 'A senha atual está incorreta.';
        }
    }
}

$titulo = 'Meus dados';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4">Meus dados</h1>

<?php if ($aviso): ?>
  <div class="alert alert-success" role="status"><?= e($aviso) ?></div>
<?php endif; ?>

<?php if ($usuario): ?>
<div class="row g-4">
  <div class="col-lg-6">
    <h2 class="h5 mb-3">Nome e e-mail</h2>
    <?php if ($erros): ?>
      <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
    <form method="post" novalidate>
      <?= csrfCampo() ?>
      <input type="hidden" name="acao" value="dados">
      <div class="mb-3">
        <label for="nome" class="form-label">Nome</label>
        <input type="text" class="form-control" id="nome" name="nome" value="<?= e($usuario['nome']) ?>" required>
      </div>
      <div class="mb-3">
        <label for="email" class="form-label">E-mail</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e($usuario['email']) ?>" required>
      </div>
      <button type="submit" class="btn btn-gold">Salvar dados</button>
    </form>
  </div>

  <div class="col-lg-6">
    <h2 class="h5 mb-3">Alterar senha</h2>
    <?php if ($errosSenha): ?>
      <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($errosSenha as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
    <form method="post" novalidate>
      <?= csrfCampo() ?>
      <input type="hidden" name="acao" value="senha">
      <div class="mb-3">
        <label for="senha_atual" class="form-label">Senha atual</label>
        <input type="password" class="form-control" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
      </div>
      <div class="mb-3">
        <label for="nova_senha" class="form-label">Nova senha</label>
        <input type="password" class="form-control" id="nova_senha" name="nova_senha" autocomplete="new-password" required>
        <div class="form-text">Mínimo de 6 caracteres.</div>
      </div>
      <div class="mb-3">
        <label for="confirmar" class="form-label">Repetir nova senha</label>
        <input type="password" class="form-control" id="confirmar" name="confirmar" autocomplete="new-password" required>
      </div>
      <button type="submit" class="btn btn-gold">Alterar senha</button>
    </form>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
