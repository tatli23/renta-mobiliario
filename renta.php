<?php
require 'inc.php';

// Solo el encargado de renta puede entrar
need('encargado');

// Buscar la renta con los datos del cliente (HU-06)
$id = (int)($_GET['id'] ?? 0);

$r = q(
    'SELECT r.*, u.nombre AS cliente, u.correo
    FROM rentas r
    JOIN usuarios u ON u.id = r.cliente_id
    WHERE r.id = ?',
    [$id]
)->fetch();

if (!$r) {
    http_response_code(404);
    exit('Renta no encontrada');
}

// HU-07, HU-08 y HU-10: confirmar, cambiar estado o registrar devolución
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['pago']) && $r['estado'] == 'Solicitado') {
        // Confirmar la renta y registrar la forma de pago
        q('UPDATE rentas SET pago = ?, confirmada = 1 WHERE id = ?', [$_POST['pago'], $id]);
        flash('Renta confirmada y forma de pago registrada.');
    } elseif (isset($_POST['estado']) && in_array($_POST['estado'], NEXT[$r['estado']])) {
        // Solo se permiten los cambios de estado definidos en el flujo
        if ($_POST['estado'] == 'Entregado' && !$r['confirmada']) {
            flash('Primero confirma la renta y su forma de pago.');
        } else {
            q('UPDATE rentas SET estado = ? WHERE id = ?', [$_POST['estado'], $id]);
            flash('Estado actualizado a ' . $_POST['estado'] . '.');
        }
    }

    header('Location: renta.php?id=' . $id);
    exit;
}

top('Renta #' . $id);
?>
<h2>Renta #<?= $id ?> <span class="tag"><?= e($r['estado']) ?></span></h2>

<div class="card">
    <b>Datos del cliente</b>
    <p>
        <?= e($r['cliente']) ?> · <?= e($r['correo']) ?> · Tel. <?= e($r['telefono']) ?><br>
        Evento: <?= e($r['tipo']) ?> el <?= e($r['fecha']) ?> · Lugar: <?= e($r['lugar']) ?>
    </p>
</div>

<div class="card">
    <table>
        <tr>
            <th>Producto</th>
            <th>Cantidad</th>
            <th>Precio</th>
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
</div>

<div class="card f">
    <?php if ($r['estado'] == 'Solicitado'): ?>
        <form method="post">
            <label>Forma de pago
                <select name="pago">
                    <?php foreach (['Efectivo', 'Transferencia', 'Tarjeta'] as $x): ?>
                        <option <?= $r['pago'] == $x ? 'selected' : '' ?>><?= $x ?></option>
                    <?php endforeach ?>
                </select>
            </label>

            <button>Confirmar renta</button>
        </form>
    <?php else: ?>
        <div>Pago: <b><?= e($r['pago'] ?: 'Pendiente') ?></b></div>
    <?php endif ?>

    <?php foreach (NEXT[$r['estado']] as $s): ?>
        <form method="post">
            <input type="hidden" name="estado" value="<?= $s ?>">
            <button class="<?= $s == 'Cancelada' ? 'rojo' : '' ?>">
                <?= $s == 'Devuelto' ? 'Registrar devolución' : 'Marcar como ' . $s ?>
            </button>
        </form>
    <?php endforeach ?>

    <a class="btn" href="nota.php?id=<?= $id ?>">Nota de venta</a>
</div>
<?php
bottom();