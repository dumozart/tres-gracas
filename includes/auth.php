<?php
// Incluído no topo de TODA página: inicia a sessão e traz as funções de apoio.
require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Escapa texto antes de imprimir no HTML (evita XSS). */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function estaLogado(): bool
{
    return isset($_SESSION['usuario_id']);
}

/** Páginas internas chamam isto: quem não está logado volta para o login. */
function exigirLogin(): void
{
    if (!estaLogado()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/** Login e cadastro chamam isto: quem já está logado vai direto ao painel. */
function exigirVisitante(): void
{
    if (estaLogado()) {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

// Proteção CSRF: cada formulário leva um token que só a nossa sessão conhece.
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfCampo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function validarCsrf(string $token): bool
{
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

// Mensagem que sobrevive a um redirecionamento (ex.: "Conta criada").
function definirAviso(string $mensagem): void
{
    $_SESSION['aviso'] = $mensagem;
}

function pegarAviso(): string
{
    $mensagem = $_SESSION['aviso'] ?? '';
    unset($_SESSION['aviso']);
    return $mensagem;
}

/** Formata um número como dinheiro: R$ 1.234,50 (negativo vira − R$ 10,00). */
function dinheiro(float $valor): string
{
    $texto = 'R$ ' . number_format(abs($valor), 2, ',', '.');
    return $valor < 0 ? '− ' . $texto : $texto;
}

/** Converte o que a pessoa digitou ("1.500,50" ou "1500.50") em número; null se inválido. */
function paraNumero(string $texto): ?float
{
    $v = str_replace(['R$', ' '], '', trim($texto));
    if (strpos($v, ',') !== false) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    }
    return is_numeric($v) ? (float) $v : null;
}

// Igual ao aviso, mas para erros (aparece em vermelho).
function definirErro(string $mensagem): void
{
    $_SESSION['erro_flash'] = $mensagem;
}

function pegarErro(): string
{
    $mensagem = $_SESSION['erro_flash'] ?? '';
    unset($_SESSION['erro_flash']);
    return $mensagem;
}
