<?php
// Configurações gerais do sistema.

define('APP_NOME', 'Três Graças');

// Endereço da pasta "public" no navegador, descoberto sozinho a partir da URL atual.
// Assim funciona com qualquer nome de pasta em htdocs (salgados, tres-gracas-main...).
$caminhoScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$posicaoPublic = strpos($caminhoScript, '/public/');
define('BASE_URL', $posicaoPublic !== false ? substr($caminhoScript, 0, $posicaoPublic + 7) : '');

define('DB_HOST', 'localhost');
define('DB_NAME', 'salgados');
define('DB_USER', 'root');   // padrão do XAMPP
define('DB_PASS', '');       // padrão do XAMPP: sem senha

// Datas do sistema (dia, semana e mês) seguem o horário de Brasília.
date_default_timezone_set('America/Sao_Paulo');
