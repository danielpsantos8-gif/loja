<?php
require_once 'conexao.php';

$mensagem = "";
$tipo_mensagem = "";
$produtos = [];
$exibir_lista = false;

// 1. LÓGICA DE CADASTRO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar') {
    $nome = trim($_POST['nome'] ?? '');
    $tipo = $_POST['tipo'] ?? '';
    $tamanho = trim($_POST['tamanho'] ?? '');
    $cor = trim($_POST['cor'] ?? '');
    $quantidade = (int) ($_POST['quantidade'] ?? -1);
    $preco = (float) ($_POST['preco'] ?? -1);

    if (!empty($nome) && in_array($tipo, ['Bermuda', 'Camisa']) && !empty($tamanho) && !empty($cor) && $quantidade >= 0 && $preco >= 0) {
        $sql = "INSERT INTO produtos (nome, tipo, tamanho, cor, quantidade, preco) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("ssssid", $nome, $tipo, $tamanho, $cor, $quantidade, $preco);
            if ($stmt->execute()) {
                $mensagem = "Cadastro concluído!";
                $tipo_mensagem = "sucesso";
            } else {
                $mensagem = "Erro ao cadastrar: " . $stmt->error;
                $tipo_mensagem = "erro";
            }
            $stmt->close();
        } else {
            $mensagem = "Erro na preparação da consulta: " . $conn->error;
            $tipo_mensagem = "erro";
        }
    } else {
        $mensagem = "Preencha todos os campos corretamente sem valores negativos.";
        $tipo_mensagem = "erro";
    }
}

// 2. LÓGICA DE LISTAGEM (Consultando idprodutos)
if (isset($_GET['listar']) || (isset($_POST['acao']) && $_POST['acao'] === 'listar')) {
    $exibir_lista = true;
    $sql = "SELECT idprodutos, nome, tipo, tamanho, cor, preco, quantidade FROM produtos ORDER BY idprodutos DESC";
    $resultado = $conn->query($sql);

    if ($resultado) {
        if ($resultado->num_rows > 0) {
            while ($linha = $resultado->fetch_assoc()) {
                $produtos[] = $linha;
            }
        } else {
            $mensagem = "Nenhum produto cadastrado ainda.";
            $tipo_mensagem = "aviso";
        }
    } else {
        $mensagem = "Erro ao consultar o banco: " . $conn->error;
        $tipo_mensagem = "erro";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos | Estoque Minimalista</title>
    <style>
        :root {
            --bg-color: #fafafa;
            --card-bg: #ffffff;
            --text-main: #18181b;
            --text-muted: #71717a;
            --border-color: #e4e4e7;
            --primary: #18181b;
            --primary-hover: #27272a;
            --secondary-bg: #f4f4f5;
            --secondary-hover: #e4e4e7;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 48px 20px;
            line-height: 1.5;
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 32px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        h2 {
            font-size: 1.25rem;
            font-weight: 600;
            letter-spacing: -0.02em;
            margin-bottom: 24px;
            color: var(--text-main);
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        input, select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.95rem;
            color: var(--text-main);
            background-color: #fff;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }

        input:focus, select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(24, 24, 27, 0.08);
        }

        .botoes-wrapper {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        button, .btn-link {
            flex: 1;
            padding: 11px 16px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
        }

        .btn-cadastrar {
            background-color: var(--primary);
            color: #ffffff;
        }

        .btn-cadastrar:hover {
            background-color: var(--primary-hover);
        }

        .btn-listar {
            background-color: var(--secondary-bg);
            color: var(--text-main);
            border: 1px solid var(--border-color);
        }

        .btn-listar:hover {
            background-color: var(--secondary-hover);
        }

        .alerta {
            margin-top: 20px;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            text-align: center;
        }

        .alerta.sucesso {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alerta.erro {
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .alerta.aviso {
            background-color: #f4f4f5;
            color: #3f3f46;
            border: 1px solid #e4e4e7;
        }

        .tabela-card {
            width: 100%;
            max-width: 820px;
            margin-top: 32px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            overflow-x: auto;
        }

        .tabela-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .tabela-header h3 {
            font-size: 1.1rem;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th {
            text-align: left;
            padding: 12px;
            color: var(--text-muted);
            font-weight: 500;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-main);
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background-color: #fafafa;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 500;
            background-color: var(--secondary-bg);
            color: var(--text-main);
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Novo Produto</h2>

    <form method="POST" action="index.php">
        <input type="hidden" name="acao" value="cadastrar">

        <div class="form-group">
            <label for="nome">Nome do produto</label>
            <input type="text" id="nome" name="nome" placeholder="Ex: Camisa Básica Algodão" required>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo" required>
                    <option value="" disabled selected>Selecione</option>
                    <option value="Bermuda">Bermuda</option>
                    <option value="Camisa">Camisa</option>
                </select>
            </div>

            <div class="form-group">
                <label for="tamanho">Tamanho</label>
                <input type="text" id="tamanho" name="tamanho" placeholder="P, M, G ou 40" required>
            </div>
        </div>

        <div class="form-group">
            <label for="cor">Cor</label>
            <input type="text" id="cor" name="cor" placeholder="Ex: Preto" required>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="quantidade">Quantidade</label>
                <input type="number" id="quantidade" name="quantidade" min="0" step="1" placeholder="0" required>
            </div>

            <div class="form-group">
                <label for="preco">Preço (R$)</label>
                <input type="number" id="preco" name="preco" min="0" step="0.01" placeholder="0,00" required>
            </div>
        </div>

        <div class="botoes-wrapper">
            <button type="submit" class="btn-cadastrar">Cadastrar</button>
            <a href="index.php?listar=1" class="btn-link btn-listar">Listar</a>
        </div>
    </form>

    <?php if (!empty($mensagem)): ?>
        <div class="alerta <?php echo $tipo_mensagem; ?>">
            <?php echo htmlspecialchars($mensagem); ?>
        </div>
    <?php endif; ?>
</div>
<?php if ($exibir_lista): ?>

    <div class="tabela-card">
        <h3>Lista de Produtos</h3>

        <?php if (count($produtos) > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Tipo</th>
                        <th>Tamanho</th>
                        <th>Cor</th>
                        <th>Preço</th>
                        <th>Quantidade</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($produtos as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['idprodutos']) ?></td>
                            <td><?= htmlspecialchars($p['nome']) ?></td>
                            <td><?= htmlspecialchars($p['tipo']) ?></td>
                            <td><?= htmlspecialchars($p['tamanho']) ?></td>
                            <td><?= htmlspecialchars($p['cor']) ?></td>
                            <td>R$ <?= number_format($p['preco'], 2, ',', '.') ?></td>
                            <td><?= htmlspecialchars($p['quantidade']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <p>Nenhum produto cadastrado.</p>
        <?php endif; ?>
    </div>

<?php endif; ?>
