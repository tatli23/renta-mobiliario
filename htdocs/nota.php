<?php
require 'inc.php';

// Pueden verla el encargado y el cliente
need('encargado', 'cliente');

// Buscar la renta con el nombre del cliente
$id = (int)($_GET['id'] ?? 0);

$r = q(
    'SELECT r.*, u.nombre AS cliente
    FROM rentas r
    JOIN usuarios u ON u.id = r.cliente_id
    WHERE r.id = ?',
    [$id]
)->fetch();

// Un cliente solo puede ver sus propias notas
if (!$r || ($_SESSION['rol'] == 'cliente' && $r['cliente_id'] != $_SESSION['uid'])) {
    http_response_code(403);
    exit('Sin acceso');
}

// HU-11: subtotal, IVA del 16% y total
$subtotal = sub($id);
$iva = round($subtotal * IVA, 2);
$total = $subtotal + $iva;

top('Nota de venta');
?>
<div class="card">
    <h2>Nota de venta #<?= $id ?></h2>

    <p>
        Cliente: <?= e($r['cliente']) ?> · Evento: <?= e($r['tipo']) ?> el <?= e($r['fecha']) ?><br>
        Lugar: <?= e($r['lugar']) ?> · Pago: <?= e($r['pago'] ?: 'Pendiente') ?> · Estado: <?= e($r['estado']) ?>
    </p>

    <table>
        <tr>
            <th>Producto</th>
            <th>Cant.</th>
            <th>P. unit.</th>
            <th>Importe</th>
        </tr>

        <?php foreach (items($id) as $i): ?>
            <tr>
                <td><?= e($i['nombre']) ?></td>
                <td><?= $i['cantidad'] ?></td>
                <td><?= m($i['precio']) ?></td>
                <td><?= m($i['precio'] * $i['cantidad']) ?></td>
            </tr>
        <?php endforeach ?>
    </table>

    <p style="text-align:right">
        Subtotal: <?= m($subtotal) ?><br>
        IVA 16%: <?= m($iva) ?><br>
        <b>Total: <?= m($total) ?></b>
    </p>

    <button class="np" onclick="print()">Imprimir / guardar como PDF</button>
</div>
<?php
bottom();
