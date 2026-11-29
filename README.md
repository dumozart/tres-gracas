# Três Graças

Sistema web de gestão financeira para uma vendedora de salgados: vendas, despesas, clientes e encomendas, com indicadores diários, semanais e mensais, saldo do caixa e meta mensal.

Projeto final de Programação Web, IFMG Campus Bambuí (Prof. Ciniro Nametala). Feito em PHP orientado a objetos, MySQL e Bootstrap.

## Como rodar (XAMPP)
1. Copie a pasta `salgados` para `C:\xampp\htdocs\`.
2. No painel do XAMPP, inicie **Apache** e **MySQL**.
3. Abra `http://localhost/phpmyadmin`, vá em **Importar** e envie `sql/banco.sql`.
4. Acesse `http://localhost/salgados/public/`.

Se o MySQL tiver senha, ajuste `config/config.php`.

## Estrutura
- `config/` configurações e conexão PDO
- `classes/` uma classe por entidade (Usuario, Produto, Venda...)
- `includes/` autenticação, cabeçalho, menu e rodapé
- `public/` páginas acessadas no navegador
- `sql/` script de criação do banco

## Integrantes
- Eduardo Mozart Passos e Silva.
- Jhenefie Antônia Afonso de Sousa.
- Maria Vitória Monteiro Cândido.
