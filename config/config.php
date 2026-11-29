<?php
// Configurações gerais do sistema.
// Se mudar o nome da pasta em htdocs, ajuste BASE_URL.

define('APP_NOME', 'Três Graças');
define('BASE_URL', '/salgados/public');

define('DB_HOST', 'localhost');
define('DB_NAME', 'salgados');
define('DB_USER', 'root');   // padrão do XAMPP
define('DB_PASS', '');       // padrão do XAMPP: sem senha

// Datas do sistema (dia, semana e mês) seguem o horário de Brasília.
date_default_timezone_set('America/Sao_Paulo');
