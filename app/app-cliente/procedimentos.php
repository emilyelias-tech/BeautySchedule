<?php
declare(strict_types=1);
require_once __DIR__ . "/../init.php";

try {
    $pdo = database();
    
    $busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
    
    if (!empty($busca)) {
        $stmt = $pdo->prepare("SELECT DISTINCT * FROM procedimentos WHERE nome LIKE :busca OR categoria LIKE :busca ORDER BY id_procedimento DESC");
        $stmt->execute(['busca' => '%' . $busca . '%']);
    } else {
        $stmt = $pdo->query("SELECT DISTINCT * FROM procedimentos ORDER BY id_procedimento DESC");
    }
    
    $procedimentosFiltrados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $procedimentosFiltrados = [];
    $busca = '';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beauty Schedule - Produtos</title>
    <link rel="stylesheet" href="../css/produtos.css">
</head>
<body>

    <?php require_once __DIR__ . "/../nav-cli.php"; ?>

    <main class="secao-produtos">

        <h1 class="titulo">Nossos <span class="verde-claro">procedimetnos</span><br>para a sua beleza.</h1>

    <div class="fundo">
        <form method="GET" action="produtos.php" class="barra-pesquisa-container">
            <input type="text" name="busca" id="inputBusca" placeholder="Pesquisar produto..." value="<?php echo htmlspecialchars($busca ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="btn-buscar">Buscar</button>
            <?php if (!empty($busca)): ?>
                <a href="produtos.php" class="btn-limpar">Limpar</a>
            <?php endif; ?>
        </form>

        <div class="lista-cards">
            <?php if (count($procedimentosFiltrados) > 0): ?>
                <?php foreach ($procedimentosFiltrados as $item): ?>
                    <?php 
                        $imagemProcedimentos = !empty($proc['imagem']) ? $proc['imagem'] : 'imagens/procedimento-padrao.jpg';$imagemProcedimentos = !empty($item['imagem']) ? $item['imagem'] : '../imagens/procedimento-padrao.jpg';
                    ?>
                    <div class="card">
                        <a href="detalhes-procedimentos.php?id=<?php echo (int)$item['id_procedimento']; ?>" class="card-link">
                            <img src="<?php echo htmlspecialchars($imagemProcedimentos, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($item['nome'] ?? 'Produto', ENT_QUOTES, 'UTF-8'); ?>" class="card-imagem">
                            <div class="faixa-verde"></div>
                            <div class="card-info">
                                <p class="nome-produto"><?php echo htmlspecialchars($item['nome'] ?? 'Sem nome', ENT_QUOTES, 'UTF-8'); ?></p>
                                
                                <div class="card-rodape">
                                    <span class="preco">R$ <?php echo number_format((float)($item['valor'] ?? 0), 2, ',', '.'); ?></span>
                                    <span class="botao-seta">➔</span>
                                </div>
                            </div>
                        </a>

                        <div class="adicionar">
                            <a href="agendar-procedimento.php?id=<?php echo (int)$item['id']; ?>">
                                Agendar
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="sem-resultados">Nenhum produto encontrado para "<?php echo htmlspecialchars($busca, ENT_QUOTES, 'UTF-8'); ?>".</p>
            <?php endif; ?>
        </div>
        </div>
    </main>

</body>
</html>