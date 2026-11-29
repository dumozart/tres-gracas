<?php
// Cabeçalho das páginas internas (já exige login e mostra o menu).
require_once __DIR__ . '/auth.php';
exigirLogin();
require __DIR__ . '/head.php';
?>
<body>
<?php require __DIR__ . '/menu.php'; ?>
<main class="container py-4">
