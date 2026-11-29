<?php
// Menu principal. Cada módulo novo ganha um <li> aqui.
$paginaAtual = basename($_SERVER['SCRIPT_NAME']);
$secao       = basename(dirname($_SERVER['SCRIPT_NAME'])); // nome da pasta, ex.: produtos
?>
<nav class="navbar navbar-expand-lg navbar-caixa">
  <div class="container">
    <a class="navbar-brand" href="<?= BASE_URL ?>/dashboard.php"><?= e(APP_NOME) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
            aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menuPrincipal">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link <?= $paginaAtual === 'dashboard.php' ? 'active' : '' ?>"
             href="<?= BASE_URL ?>/dashboard.php">Painel</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $secao === 'vendas' ? 'active' : '' ?>"
             href="<?= BASE_URL ?>/vendas/index.php">Vendas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $secao === 'encomendas' ? 'active' : '' ?>"
             href="<?= BASE_URL ?>/encomendas/index.php">Encomendas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $secao === 'despesas' ? 'active' : '' ?>"
             href="<?= BASE_URL ?>/despesas/index.php">Despesas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $secao === 'clientes' ? 'active' : '' ?>"
             href="<?= BASE_URL ?>/clientes/index.php">Clientes</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $secao === 'produtos' ? 'active' : '' ?>"
             href="<?= BASE_URL ?>/produtos/index.php">Produtos</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $paginaAtual === 'meus_dados.php' ? 'active' : '' ?>"
             href="<?= BASE_URL ?>/meus_dados.php">Meus dados</a>
        </li>
        <!-- Próximo passo: Extrato -->
      </ul>
      <span class="navbar-text me-3">Olá, <?= e($_SESSION['usuario_nome'] ?? '') ?></span>
      <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/logout.php">Sair</a>
    </div>
  </div>
</nav>
