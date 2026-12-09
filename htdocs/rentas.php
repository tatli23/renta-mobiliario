<?php
require 'inc.php';

// Solo el encargado de renta puede entrar
need('encargado');

// Filtros: por estado y por texto (folio o nombre del cliente)
$estados = array_keys(NEXT);
$estado = $_GET['estado'] ?? '';
$busca = trim($_GET['q'] ?? '');

if (!in_array($estado, $estados, true)) {
    $estado = '';
}

$where = [];
$args = [];

if ($estado !== '') {
    $where[] = 'r.estado = ?';
    $args[] = $estado;
}

if ($busca !== '') {
    $where[] = '(u.nombre LIKE ? OR r.id = ?)';
    $args[] = '%' . $busca . '%';
    $args[] = (int)ltrim($busca, '#');
}

// Todas las rentas con el nombre del cliente y su subtotal en una sola consulta
$rows = q(
    'SELECT r.*, u.nombre AS cliente,
        (SELECT COALESCE(SUM(i.precio * i.cantidad), 0) FROM renta_items i WHERE i.renta_id = r.id) AS subtotal
    FROM rentas r
    JOIN usuarios u ON u.id = r.cliente_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
    ' ORDER BY r.id DESC',
    $args
)->fetchAll();

// Conteo por estado para los filtros
$conteo = q('SELECT estado, COUNT(*) AS n FROM rentas GROUP BY estado')->fetchAll(PDO::FETCH_KEY_PAIR);

top('Rentas');
?>
<h2>Gestión de rentas</h2>

<div class="card">
    <form method="get" class="search-row">
        <input name="q" value="<?= e($busca) ?>" placeholder="Buscar por folio o nombre del cliente">
        <?php if ($estado !== ''): ?>
            <input type="hidden" name="estado" value="<?= e($estado) ?>">
        <?php endif ?>
        <button>Buscar</button>
    </form>

    <p class="chips">
        <a class="chip <?= $estado === '' ? 'active' : '' ?>" href="rentas.php<?= $busca !== '' ? '?q=' . urlencode($busca) : '' ?>">Todas (<?= array_sum($conteo) ?>)</a>
        <?php foreach ($estados as $s): ?>
            <a class="chip <?= $estado === $s ? 'active' : '' ?>"
               href="rentas.php?estado=<?= urlencode($s) ?><?= $busca !== '' ? '&q=' . urlencode($busca) : '' ?>"><?= e($s) ?> (<?= (int)($conteo[$s] ?? 0) ?>)</a>
        <?php endforeach ?>
    </p>

    <table>
        <tr>
            <th>Folio</th>
            <th>Cliente</th>
            <th>Evento</th>
            <th>Fecha</th>
            <th>Estado</th>
            <th>Subtotal</th>
            <th>Total con IVA</th>
            <th></th>
        </tr>

        <?php foreach ($rows as $r): ?>
            <tr>
                <td>#<?= $r['id'] ?></td>
                <td><?= e($r['cliente']) ?></td>
                <td><?= e($r['tipo']) ?></td>
                <td><?= e($r['fecha']) ?></td>
                <td><span class="tag <?= tag_class($r['estado']) ?>"><?= e($r['estado']) ?></span></td>
                <td><?= m($r['subtotal']) ?></td>
                <td><?= m($r['subtotal'] * (1 + IVA)) ?></td>
                <td><a class="btn" href="renta.php?id=<?= $r['id'] ?>">Abrir</a></td>
            </tr>
        <?php endforeach ?>
    </table>

    <?php if (!$rows): ?>
        <p class="empty-state">No hay rentas con ese filtro.</p>
    <?php endif ?>
</div>
<?php
bottom();
