# Três Graças

Sistema web de gestão financeira para a Três Graças, que vende pão de queijo, rosquinha e pastel. Registra vendas, despesas, clientes e encomendas e mostra indicadores diários, semanais e mensais, saldo do caixa e meta mensal de lucro.

Projeto final de Programação Web, IFMG Campus Bambuí (Prof. Ciniro Nametala).

## Funcionalidades
- **Acesso:** cadastro e login de usuários, com a tela "Meus dados" para alterar nome, e-mail e senha.
- **Produtos:** cadastro com preço e foto.
- **Vendas:** quantidade vendida de cada salgado, com forma de pagamento.
- **Despesas:** gastos com valor, data e categoria.
- **Clientes e encomendas:** o pagamento é na entrega; ao marcar a encomenda como entregue, as vendas dela entram no caixa.
- **Painel:** filtro por dia, semana ou mês, com vendas, despesas, lucro (se houve lucro ou não), saldo do caixa, gráfico, salgados vendidos, gastos por categoria, encomendas a entregar e meta mensal.

## Tecnologias
PHP orientado a objetos com PDO, MySQL, Bootstrap 5 e Chart.js.

## Como rodar no XAMPP

**Pré-requisito:** ter o [XAMPP](https://www.apachefriends.org/) instalado.

1. **Baixe o projeto:** nesta página do GitHub, clique no botão verde **Code** e depois em **Download ZIP**. Extraia o arquivo.
2. **Copie a pasta extraída** para `C:\xampp\htdocs\`. O nome da pasta pode ser qualquer um (por exemplo `tres-gracas`). Dentro dela devem aparecer as pastas `classes`, `config`, `includes`, `public` e `sql`.
3. **Ligue o servidor:** no painel do XAMPP, inicie o **Apache** e o **MySQL**.
4. **Crie o banco:** abra `http://localhost/phpmyadmin`, vá em **Importar**, escolha o arquivo `sql/banco.sql` e confirme.
5. **Abra o sistema:** acesse `http://localhost/NOME-DA-PASTA/public/` (troque `NOME-DA-PASTA` pelo nome que você usou no passo 2) e clique em **Criar conta**.

Se o seu MySQL tiver senha, ajuste `config/config.php`.

### Dados de exemplo (opcional)
Depois de criar sua conta, importe pelo phpMyAdmin:
1. `sql/dados_teste.sql`: produtos, vendas e despesas dos últimos dias.
2. `sql/dados_teste_encomendas.sql`: clientes e encomendas pendentes.

Para apagar os dados de exemplo antes do uso real, use `sql/limpar_dados_teste.sql`. Ele apaga todas as vendas, despesas e produtos.

### Já tinha uma versão antiga do banco?
Rode `sql/atualizacao_encomendas.sql` na aba SQL do phpMyAdmin.

## Estrutura de pastas
```
classes/   uma classe por entidade (Usuario, Produto, Venda, Despesa, Cliente, Encomenda, Banco, Meta)
config/    configurações e conexão com o banco (PDO)
includes/  autenticação, cabeçalho, menu e rodapé
public/    páginas acessadas no navegador (login, painel, produtos, vendas...)
sql/       criação do banco e dados de exemplo
```

## Integrantes
- Eduardo Mozart Passos e Silva
- Jhenefie Antônia Afonso de Sousa
- Maria Vitória Monteiro Cândido
