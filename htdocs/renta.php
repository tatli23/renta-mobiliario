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

// HU-07, HU-08 y HU-10: validar cada operación y aplicar cambios condicionales.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['pago'])) {
        $pago = $_POST['pago'];
        $formasPermitidas = ['Efectivo', 'Transferencia', 'Tarjeta'];

        if ($r['estado'] !== 'Solicitado') {
            flash('La forma de pago solo puede confirmarse mientras la renta está solicitada.');
        } elseif (!in_array($pago, $formasPermitidas, true)) {
            flash('Selecciona una forma de pago válida.');
        } else {
            $n = q(
                "UPDATE rentas SET pago = ?, confirmada = 1, estado = 'Rentado' WHERE id = ? AND estado = 'Solicitado'",
                [$pago, $id]
            )->rowCount();
            flash($n ? 'Renta confirmada: ahora está en estado Rentado y la forma de pago quedó registrada.' : 'La renta cambió de estado; actualiza la página.');
        }
    } elseif (isset($_POST['estado'])) {
        $nuevoEstado = $_POST['estado'];
        $permitidos = NEXT[$r['estado']] ?? [];

        if (!in_array($nuevoEstado, $permitidos, true)) {
            flash('Ese cambio de estado no está permitido.');
        } elseif ($nuevoEstado === 'Entregado' && !$r['confirmada']) {
            flash('Primero confirma la renta y su forma de pago.');
        } else {
            if ($nuevoEstado === 'Devuelto') {
                $n = q(
                    "UPDATE rentas SET estado = 'Devuelto', fecha_devolucion = NOW()
                     WHERE id = ? AND estado = ? AND fecha_devolucion IS NULL",
                    [$id, $r['estado']]
                )->rowCount();
            } else {
                $n = q(
                    'UPDATE rentas SET estado = ? WHERE id = ? AND estado = ?',
                    [$nuevoEstado, $id, $r['estado']]
                )->rowCount();
            }
            flash($n ? ($nuevoEstado === 'Devuelto' ? 'Devolución registrada. Las unidades vuelven a estar disponibles.' : 'Estado actualizado a ' . $nuevoEstado . '.') : 'La renta ya fue modificada por otro usuario. Actualiza la página.');
        }
    }

    header('Location: renta.php?id=' . $id);
    exit;
}

top('Renta #' . $id);
?>
<h2>Renta #<?= $id ?> <span class="tag <?= tag_class($r['estado']) ?>"><?= e($r['estado']) ?></span></h2>

<div class="card">
    <b>Datos del cliente</b>
    <p>
        <strong>Cliente:</strong> <?= e($r['cliente']) ?><br>
        <strong>Correo:</strong> <?= e($r['correo']) ?><br>
        <strong>Teléfono de contacto:</strong> <?= e($r['telefono']) ?><br>
        <strong>Tipo de evento:</strong> <?= e($r['tipo']) ?><br>
        <strong>Fecha del evento:</strong> <?= e($r['fecha']) ?><br>
        <strong>Lugar:</strong> <?= e($r['lugar']) ?>
        <?php if (!empty($r['fecha_devolucion'])): ?><br><strong>Devolución registrada:</strong> <?= e($r['fecha_devolucion']) ?><?php endif ?>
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
            <?= csrf_field() ?>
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
        <form method="post" <?= $s == 'Devuelto' ? 'data-confirm="¿Confirmas que el mobiliario de esta renta fue devuelto? Esta acción no se puede repetir."' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="estado" value="<?= $s ?>">
            <button class="<?= $s == 'Cancelada' ? 'rojo' : '' ?>">
                <?= ['Entregado' => 'Marcar como entregado', 'Pagado' => 'Marcar como pagado', 'Devuelto' => 'Registrar devolución', 'Cancelada' => 'Marcar como cancelado'][$s] ?? 'Marcar como ' . $s ?>
            </button>
        </form>
    <?php endforeach ?>

    <a class="btn" href="nota.php?id=<?= $id ?>">Nota de venta</a>
</div>
<?php
bottom();