<?php
require 'inc.php';

// Solo el cliente ve sus solicitudes
need('cliente');

// HU-09: cancelar una solicitud antes de la entrega
if (isset($_POST['cancelar'])) {
    $r = q(
        'SELECT * FROM rentas WHERE id = ? AND cliente_id = ?',
        [$_POST['cancelar'], $_SESSION['uid']]
    )->fetch();

    if ($r && $r['estado'] == 'Solicitado') {
        q("UPDATE rentas SET estado = 'Cancelada' WHERE id = ?", [$r['id']]);
        flash('Solicitud cancelada. Las cantidades vuelven a estar disponibles.');
    } else {
        flash('Esta solicitud ya no se puede cancelar.');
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
    <div class="card">Aún no tienes solicitudes.</div>
<?php endif ?>

<?php foreach ($rows as $r): ?>
    <div class="card">
        <b>#<?= $r['id'] ?></b> · <?= e($r['tipo']) ?> · <?= e($r['fecha']) ?> ·
        <span class="tag"><?= e($r['estado']) ?></span>

        <table>
            <?php foreach (items($r['id']) as $i): ?>
                <tr>
                    <td><?= e($i['nombre']) ?></td>
                    <td><?= $i['cantidad'] ?> unidades</td>
                </tr>
            <?php endforeach ?>
        </table>

        <p>
            <?php if ($r['estado'] == 'Solicitado'): ?>
                <form method="post" class="in" data-confirm="¿Cancelar la solicitud?">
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