<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Usuario.php';
exigirVisitante();

$erro  = '';
$email = '';
$aviso = pegarAviso();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!validarCsrf($_POST['csrf'] ?? '')) {
        $erro = 'A página expirou. Recarregue e tente de novo.';
    } elseif ($email === '' || $senha === '') {
        $erro = 'Informe e-mail e senha.';
    } else {
        try {
            $usuario = (new Usuario())->autenticar($email, $senha);
            if ($usuario) {
                session_regenerate_id(true); // evita fixação de sessão
                $_SESSION['usuario_id']   = (int) $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                header('Location: ' . BASE_URL . '/dashboard.php');
                exit;
            }
            $erro = 'E-mail ou senha incorretos.';
        } catch (RuntimeException $ex) {
            $erro = $ex->getMessage();
        }
    }
}

$titulo = 'Entrar';
require __DIR__ . '/../includes/head.php';
?>
<body>
<main class="auth">
  <section class="auth-ledger" aria-hidden="true">
    <h1><?= e(APP_NOME) ?></h1>
    <p class="lead">Vendas, gastos e lucro do dia no mesmo lugar.</p>
    <div class="ledger">
      <div class="ledger-title">Exemplo de um dia</div>
      <div class="ledger-row"><span>40 pães de queijo vendidos</span><span class="in">+ R$ 40,00</span></div>
      <div class="ledger-row"><span>Gás de cozinha</span><span class="out">− R$ 110,00</span></div>
      <div class="ledger-row"><span>Encomenda de pastéis</span><span class="in">+ R$ 85,00</span></div>
      <div class="ledger-row ledger-total"><span>Saldo do dia</span><span>R$ 15,00</span></div>
    </div>
  </section>

  <section class="auth-form">
    <div class="auth-box">
      <h2>Entrar</h2>

      <?php if ($aviso): ?>
        <div class="alert alert-success" role="status"><?= e($aviso) ?></div>
      <?php endif; ?>
      <?php if ($erro): ?>
        <div class="alert alert-danger" role="alert"><?= e($erro) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <?= csrfCampo() ?>
        <div class="mb-3">
          <label for="email" class="form-label">E-mail</label>
          <input type="email" class="form-control" id="email" name="email"
                 value="<?= e($email) ?>" autocomplete="email" required autofocus>
        </div>
        <div class="mb-4">
          <label for="senha" class="form-label">Senha</label>
          <input type="password" class="form-control" id="senha" name="senha"
                 autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-gold w-100">Entrar</button>
      </form>

      <p class="mt-4 mb-0">Ainda não tem conta? <a href="<?= BASE_URL ?>/cadastro.php">Criar conta</a></p>
    </div>
  </section>
</main>
</body>
</html>
