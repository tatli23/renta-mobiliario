<?php
require 'inc.php';

// Solo el cliente ve sus solicitudes
need('cliente');

// HU-09: cancelar de forma atómica únicamente una solicitud propia aún no entregada.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar'])) {
    csrf_check();
    $idCancelar = filter_var($_POST['cancelar'], FILTER_VALIDATE_INT);

    if ($idCancelar && $idCancelar > 0) {
        $actualizada = q(
            "UPDATE rentas SET estado = 'Cancelada'
             WHERE id = ? AND cliente_id = ? AND estado = 'Solicitado'",
            [$idCancelar, $_SESSION['uid']]
        )->rowCount();

        if ($actualizada) {
            flash('Solicitud cancelada. Sus artículos vuelven a estar disponibles en el inventario.');
        } else {
            flash('No se pudo cancelar: la solicitud no existe, no te pertenece o ya cambió de estado.');
        }
    } else {
        flash('Identificador de solicitud no válido.');
    }

    header('Location: mis.php');
    exit;
}

// Solicitudes del cliente, de la más reciente a la más antigua
$rows = q(
    'SELECT * FROM rentas WHERE cliente_id = ? ORDER BY id DESC',
    [$_SESSION['uid']]
)->fetchAll();

top('Mis solicitudes');
?>
<h2>Mis solicitudes</h2>

<?php if (!$rows): ?>
    <div class="card">Aún no tienes solicitudes. <a href="solicitud.php">Crea tu primera solicitud</a>.</div>
<?php endif ?>

<?php foreach ($rows as $r): ?>
    <div class="card">
        <b>#<?= $r['id'] ?></b> · <?= e($r['tipo']) ?> · <?= e($r['fecha']) ?> ·
        <span class="tag <?= tag_class($r['estado']) ?>"><?= e($r['estado']) ?></span>

        <table>
            <?php $subtotal = 0; foreach (items($r['id']) as $i): $subtotal += $i['precio'] * $i['cantidad']; ?>
                <tr>
                    <td><?= e($i['nombre']) ?></td>
                    <td><?= $i['cantidad'] ?> unidades</td>
                    <td><?= m($i['precio'] * $i['cantidad']) ?></td>
                </tr>
            <?php endforeach ?>
        </table>
        <p style="text-align:right;margin-top:10px"><small>Subtotal <?= m($subtotal) ?> · Total con IVA <b><?= m($subtotal * (1 + IVA)) ?></b></small></p>

        <p>
            <?php if ($r['estado'] == 'Solicitado'): ?>
                <form method="post" class="in" data-confirm="¿Cancelar la solicitud?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cancelar" value="<?= $r['id'] ?>">
                    <button class="rojo">Cancelar solicitud</button>
                </form>
            <?php endif ?>

            <a class="btn" href="nota.php?id=<?= $r['id'] ?>">Ver nota de venta</a>
        </p>
    </div>
<?php endforeach ?>
<?php
bottom();