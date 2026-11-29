<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Usuario.php';
exigirVisitante();

$erros = [];
$nome  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome      = trim($_POST['nome'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $senha     = $_POST['senha'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if (!validarCsrf($_POST['csrf'] ?? '')) {
        $erros[] = 'A página expirou. Recarregue e tente de novo.';
    } else {
        if (mb_strlen($nome) < 3) {
            $erros[] = 'Informe o nome com pelo menos 3 letras.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'Informe um e-mail válido.';
        }
        if (strlen($senha) < 6) {
            $erros[] = 'A senha precisa ter pelo menos 6 caracteres.';
        }
        if ($senha !== $confirmar) {
            $erros[] = 'As senhas não são iguais.';
        }

        if (!$erros) {
            try {
                $usuario = new Usuario();
                if ($usuario->emailExiste($email)) {
                    $erros[] = 'Já existe uma conta com esse e-mail.';
                } else {
                    $usuario->cadastrar($nome, $email, $senha);
                    definirAviso('Conta criada. Entre com seu e-mail e senha.');
                    header('Location: ' . BASE_URL . '/login.php');
                    exit;
                }
            } catch (RuntimeException $ex) {
                $erros[] = $ex->getMessage();
            }
        }
    }
}

$titulo = 'Criar conta';
require __DIR__ . '/../includes/head.php';
?>
<body>
<main class="auth">
  <section class="auth-ledger" aria-hidden="true">
    <h1><?= e(APP_NOME) ?></h1>
    <p class="lead">Cada venda e cada gasto entram no caixa. O saldo se calcula sozinho.</p>
  </section>

  <section class="auth-form">
    <div class="auth-box">
      <h2>Criar conta</h2>

      <?php if ($erros): ?>
        <div class="alert alert-danger" role="alert">
          <ul class="mb-0 ps-3">
            <?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <?= csrfCampo() ?>
        <div class="mb-3">
          <label for="nome" class="form-label">Nome</label>
          <input type="text" class="form-control" id="nome" name="nome"
                 value="<?= e($nome) ?>" autocomplete="name" required autofocus>
        </div>
        <div class="mb-3">
          <label for="email" class="form-label">E-mail</label>
          <input type="email" class="form-control" id="email" name="email"
                 value="<?= e($email) ?>" autocomplete="email" required>
        </div>
        <div class="mb-3">
          <label for="senha" class="form-label">Senha</label>
          <input type="password" class="form-control" id="senha" name="senha"
                 autocomplete="new-password" required>
          <div class="form-text">Mínimo de 6 caracteres.</div>
        </div>
        <div class="mb-4">
          <label for="confirmar" class="form-label">Repetir senha</label>
          <input type="password" class="form-control" id="confirmar" name="confirmar"
                 autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-gold w-100">Criar conta</button>
      </form>

      <p class="mt-4 mb-0">Já tem conta? <a href="<?= BASE_URL ?>/login.php">Entrar</a></p>
    </div>
  </section>
</main>
</body>
</html>
