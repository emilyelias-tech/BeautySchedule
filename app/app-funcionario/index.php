<<<<<<< HEAD

<?php

require_once __DIR__ . '/../init.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pdo = database();

$funcionarioId = $_SESSION['funcionario_id'] ?? 0;
$funcionarioId = (int) $funcionarioId;

$stmt = $pdo->prepare("
    SELECT nome
    FROM funcionarios
    WHERE id = :id
");

$stmt->execute(['id' => $funcionarioId]);
$funcionario = $stmt->fetch(PDO::FETCH_ASSOC);

$nomeFuncionario = $funcionario['nome'] ?? 'Funcionário';

$dias = [
    'Sunday' => 'DOMINGO',
    'Monday' => 'SEGUNDA-FEIRA',
    'Tuesday' => 'TERÇA-FEIRA',
    'Wednesday' => 'QUARTA-FEIRA',
    'Thursday' => 'QUINTA-FEIRA',
    'Friday' => 'SEXTA-FEIRA',
    'Saturday' => 'SÁBADO'
];

$meses = [
    1 => 'JANEIRO',
    2 => 'FEVEREIRO',
    3 => 'MARÇO',
    4 => 'ABRIL',
    5 => 'MAIO',
    6 => 'JUNHO',
    7 => 'JULHO',
    8 => 'AGOSTO',
    9 => 'SETEMBRO',
    10 => 'OUTUBRO',
    11 => 'NOVEMBRO',
    12 => 'DEZEMBRO'
];

$dataHoje = $dias[date('l')] . ', ' . date('d') . ' DE ' . $meses[(int)date('m')];

$horaAtual = date('H');

if ($horaAtual < 12) {
    $saudacao = 'Bom dia';
} elseif ($horaAtual < 18) {
    $saudacao = 'Boa tarde';
} else {
    $saudacao = 'Boa noite';
}

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM agendamentos
    WHERE id_funcionario = :id
    AND data = CURDATE()
    AND status <> 'Cancelado'
");

$stmt->execute(['id' => $funcionarioId]);

$agendamentosHoje = (int) $stmt->fetchColumn();
$stmt = $pdo->prepare("
    SELECT
        a.horario,
        c.nome AS cliente

    FROM agendamentos a

    INNER JOIN clientes c
        ON a.id_cliente = c.id

    WHERE a.id_funcionario = :id
    AND CONCAT(a.data, ' ', a.horario) >= NOW()
    AND a.status <> 'Cancelado'

    ORDER BY a.data ASC, a.horario ASC

    LIMIT 1
");

$stmt->execute(['id' => $funcionarioId]);

$proximoAtendimento = $stmt->fetch(PDO::FETCH_ASSOC);
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM clientes
    WHERE MONTH(data_cadastro) = MONTH(CURDATE())
    AND YEAR(data_cadastro) = YEAR(CURDATE())
");

$clientesMes = (int) $stmt->fetchColumn();
$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM procedimentos
");

$totalProcedimentos = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT
        a.data,
        a.horario,
        a.status,
        c.nome AS cliente,
        p.nome AS procedimento

    FROM agendamentos a

    INNER JOIN clientes c
        ON a.id_cliente = c.id

    INNER JOIN procedimentos p
        ON a.id_procedimento = p.id_procedimento

    WHERE a.id_funcionario = :id
    AND CONCAT(a.data, ' ', a.horario) >= NOW()
    AND a.status <> 'Cancelado'

    ORDER BY a.data ASC, a.horario ASC

    LIMIT 4
");

$stmt->execute(['id' => $funcionarioId]);

$listaAgendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
$inicioSemana = date('Y-m-d', strtotime('monday this week'));
$fimSemana = date('Y-m-d', strtotime('saturday this week'));
$stmt = $pdo->prepare("
    SELECT
        data,
        COUNT(*) AS total

    FROM agendamentos

    WHERE id_funcionario = :id
    AND data BETWEEN :inicio AND :fim
    AND status <> 'Cancelado'

    GROUP BY data
");

$stmt->execute([
    'id' => $funcionarioId,
    'inicio' => $inicioSemana,
    'fim' => $fimSemana
]);

$resultadoSemana = $stmt->fetchAll(PDO::FETCH_ASSOC);
$atendimentosSemana = [];

foreach ($resultadoSemana as $resultado) {
    $atendimentosSemana[$resultado['data']] = (int) $resultado['total'];
}

$diasGrafico = ['SEG', 'TER', 'QUA', 'QUI', 'SEX', 'SÁB'];

$dadosGrafico = [];
$totalSemana = 0;

for ($i = 0; $i < 6; $i++) {

    $dataDia = date('Y-m-d', strtotime($inicioSemana . " +$i days"));

    $quantidade = $atendimentosSemana[$dataDia] ?? 0;

    $dadosGrafico[] = [
        'dia' => $diasGrafico[$i],
        'quantidade' => $quantidade
    ];

    $totalSemana += $quantidade;
}
$maiorQuantidade = 1;

foreach ($dadosGrafico as $dado) {
    if ($dado['quantidade'] > $maiorQuantidade) {
        $maiorQuantidade = $dado['quantidade'];
    }
}
$stmt = $pdo->prepare("
    SELECT SUM(p.valor)

    FROM agendamentos a

    INNER JOIN procedimentos p
        ON a.id_procedimento = p.id_procedimento

    WHERE a.id_funcionario = :id
    AND a.data BETWEEN :inicio AND :fim
    AND a.status <> 'Cancelado'
");

$stmt->execute([
    'id' => $funcionarioId,
    'inicio' => $inicioSemana,
    'fim' => $fimSemana
]);

$valorSemana = (float) ($stmt->fetchColumn() ?? 0);

$valorFormatado = number_format($valorSemana, 2, ',', '.');

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Início | Beauty Schedule</title>

    <link rel="stylesheet" href="/app/css/css-func/index.css">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

    <?php require_once __DIR__ . "/../nav-fun.php" ?>

    <main class="conteudo">
        <section class="cabecalho">
            <div>
                <p class="data-atual">
                    <?= $dataHoje ?>
                </p>

                <h1>
                    <?= $saudacao ?>, <?= htmlspecialchars($nomeFuncionario) ?>.
                </h1>

                <p class="subtitulo">
                    Veja o que está acontecendo no seu espaço hoje.
                </p>
            </div>

            <a href="agenda.php" class="botao-agendamento">
                <i class="fa-solid fa-plus"></i>
                Novo agendamento
            </a>

        </section>
        <section class="cartoes">
            <div class="cartao">
                <div class="icone">
                    <i class="fa-regular fa-calendar"></i>
                </div>

                <div class="informacoes">
                    <p>Agendamentos hoje</p>

                    <h2><?= $agendamentosHoje ?></h2>

                    <span>Atendimentos do dia</span>
                </div>
            </div>
            <div class="cartao">

                <div class="icone">
                    <i class="fa-regular fa-clock"></i>
                </div>

                <div class="informacoes">
                    <p>Próximo atendimento</p>

                    <h2>
                        <?php if ($proximoAtendimento): ?>
                            <?= date('H:i', strtotime($proximoAtendimento['horario'])) ?>
                        <?php else: ?>
                            --
                        <?php endif; ?>
                    </h2>

                    <span>
                        <?= $proximoAtendimento
                            ? htmlspecialchars($proximoAtendimento['cliente'])
                            : 'Nenhum agendamento' ?>
                    </span>
                </div>

            </div>

            <div class="cartao">
                <div class="icone">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div class="informacoes">
                    <p>Clientes no mês</p>

                    <h2><?= $clientesMes ?></h2>

                    <span>Novos cadastros</span>
                </div>

            </div>

            <div class="cartao">

                <div class="icone">
                    <i class="fa-solid fa-sparkles"></i>
                </div>

                <div class="informacoes">
                    <p>Procedimentos cadastrados</p>

                    <h2><?= $totalProcedimentos ?></h2>

                    <span>Total disponível no sistema</span>
                </div>

            </div>

        </section>

        <section class="area-inferior">

            <div class="painel agenda-painel">

                <div class="titulo-painel">

                    <div>
                        <p class="identificacao">AGENDA DE HOJE</p>

                        <h2>Próximos atendimentos</h2>
                    </div>

                    <a href="agenda.php">
                        Ver agenda
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>

                <div class="lista-agendamentos">

                    <?php if (count($listaAgendamentos) > 0): ?>

                        <?php foreach ($listaAgendamentos as $agendamento): ?>

                            <?php
                            $status = $agendamento['status'];

                            $classeStatus = 'pendente';

                            if ($status === 'Confirmado') {
                                $classeStatus = 'confirmado';
                            } elseif ($status === 'Concluído') {
                                $classeStatus = 'concluido';
                            }
                            ?>

                            <div class="agendamento">

                                <div class="horario">
                                    <?= date('H:i', strtotime($agendamento['horario'])) ?>
                                </div>

                                <div class="ponto"></div>

                                <div class="detalhes">

                                    <strong>
                                        <?= htmlspecialchars($agendamento['cliente']) ?>
                                    </strong>

                                    <span>
                                        <?= htmlspecialchars($agendamento['procedimento']) ?>
                                    </span>

                                    <small>
                                        <?= date('d/m', strtotime($agendamento['data'])) ?>
                                    </small>

                                </div>

                                <span class="status <?= $classeStatus ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>

                                <i class="fa-solid fa-chevron-right seta"></i>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="sem-agendamentos">
                            Você não possui próximos atendimentos.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </main>

</body>
</html>
=======
<?php
declare(strict_types=1);
require_once __DIR__ . '/../init.php';

if (empty($_SESSION['id_funcionario'])) {
    $_SESSION['id_funcionario'] = 1;
    $_SESSION['funcionario_nome'] = 'Fernanda Lima';
    $_SESSION['funcionario_cargo'] = 'Cabeleireira';
}

$idFuncionario = (int) $_SESSION['id_funcionario'];
$hoje = date('Y-m-d');

$stmtHoje = $pdo->prepare("
    SELECT a.id_agendamento, a.data, a.horario, a.status, a.duracao_minutos,
           c.nome AS cliente_nome, c.telefone AS cliente_telefone,
           p.nome AS procedimento_nome, p.valor AS procedimento_valor
    FROM agendamentos a
    INNER JOIN clientes c ON c.id = a.id_cliente
    INNER JOIN procedimentos p ON p.id_procedimento = a.id_procedimento
    WHERE a.id_funcionario = :id_func AND a.data = :hoje
    ORDER BY a.horario ASC
");
$stmtHoje->execute(['id_func' => $idFuncionario, 'hoje' => $hoje]);
$agendamentosHoje = $stmtHoje->fetchAll();

$stmtProximos = $pdo->prepare("
    SELECT a.id_agendamento, a.data, a.horario, a.status,
           c.nome AS cliente_nome, p.nome AS procedimento_nome, p.valor
    FROM agendamentos a
    INNER JOIN clientes c ON c.id = a.id_cliente
    INNER JOIN procedimentos p ON p.id_procedimento = a.id_procedimento
    WHERE a.id_funcionario = :id_func AND a.data >= :hoje AND a.status <> 'Cancelado'
    ORDER BY a.data ASC, a.horario ASC
    LIMIT 6
");
$stmtProximos->execute(['id_func' => $idFuncionario, 'hoje' => $hoje]);
$proximosAtendimentos = $stmtProximos->fetchAll();

$totalClientes = (int) $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$totalServicos = (int) $pdo->query("SELECT COUNT(*) FROM procedimentos")->fetchColumn();

$stmtFaturamento = $pdo->prepare("
    SELECT COALESCE(SUM(p.valor), 0)
    FROM agendamentos a
    INNER JOIN procedimentos p ON p.id_procedimento = a.id_procedimento
    WHERE a.id_funcionario = :id_func AND a.status IN ('Confirmado', 'Concluído')
");
$stmtFaturamento->execute(['id_func' => $idFuncionario]);
$faturamentoEstimado = (float) $stmtFaturamento->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Profissional - Beauty Schedule</title>
   <link rel="stylesheet" href="/app/css/css-func/funcionario-agenda.css">
</head>
<body>
<div class="layout-funcionario">
    <?php require_once __DIR__ . '/../nav-fun.php'; ?>

    <main class="conteudo-principal">
        <header class="topo-pagina">
            <div>
                <h1>Olá, <?= htmlspecialchars($_SESSION['funcionario_nome'] ?? 'Profissional', ENT_QUOTES, 'UTF-8') ?></h1>
                <p>Resumo da sua rotina e atendimentos no Beauty Schedule.</p>
            </div>
            <div class="acoes-topo">
                <a href="novo-horario.php" class="btn-primario"><i class="fa-solid fa-plus"></i> Novo Agendamento</a>
            </div>
        </header>

        <section class="cards-resumo">
            <article class="card-metrica">
                <span>Atendimentos Hoje</span>
                <strong><?= count($agendamentosHoje) ?></strong>
            </article>
            <article class="card-metrica">
                <span>Clientes Cadastrados</span>
                <strong><?= $totalClientes ?></strong>
            </article>
            <article class="card-metrica">
                <span>Serviços Ativos</span>
                <strong><?= $totalServicos ?></strong>
            </article>
            <article class="card-metrica">
                <span>Receita Confirmada</span>
                <strong>R$ <?= number_format($faturamentoEstimado, 2, ',', '.') ?></strong>
            </article>
        </section>

        <section class="painel-card">
            <div class="painel-header">
                <h2>Próximos Atendimentos</h2>
                <a href="agenda.php" class="link-acao">Ver agenda completa</a>
            </div>

            <?php if (empty($proximosAtendimentos)): ?>
                <p class="estado-vazio">Nenhum atendimento futuro agendado.</p>
            <?php else: ?>
                <table class="tabela-padrao">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Horário</th>
                            <th>Cliente</th>
                            <th>Procedimento</th>
                            <th>Valor</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proximosAtendimentos as $item): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($item['data'])) ?></td>
                                <td><?= substr($item['horario'], 0, 5) ?></td>
                                <td><?= htmlspecialchars($item['cliente_nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($item['procedimento_nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>R$ <?= number_format((float) $item['valor'], 2, ',', '.') ?></td>
                                <td><span class="badge status-<?= strtolower($item['status']) ?>"><?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
>>>>>>> e458c7c (Atualiza arquivos)
