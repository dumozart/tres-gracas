<?php
require_once __DIR__ . '/../includes/auth.php';
header('Location: ' . BASE_URL . (estaLogado() ? '/dashboard.php' : '/login.php'));
exit;
