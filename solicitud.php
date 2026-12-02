<?php
require 'inc.php';

// Solo el cliente puede crear solicitudes
need('cliente');

// Productos con su disponibilidad actual
$prods = q(DISP . ' ORDER BY nombre')->fetchAll();

// HU-05: procesar la solicitud
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $its = [];
    $ok = true;

    // Revisar la cantidad pedida de cada producto
    foreach ($prods as $p) {
        $cant = (int)($_POST['q' . $p['id']] ?? 0);

        // No se puede pedir más de lo disponible
        if ($cant > $p['disp']) {
            flash('Solo hay ' . $p['disp'] . ' disponibles de ' . $p['nombre'] . '.');
            $ok = false;
            break;
        }

        if ($cant > 0) {
            $its[] = [$p, $cant];
        }
    }

    // Validar los datos del evento y que haya al menos un producto
    if ($ok && (!$its || !$_POST['fecha'] || !trim($_POST['lugar']) || !trim($_POST['telefono']))) {
        flash('Completa los datos del evento y selecciona al menos un producto.');
        $ok = false;
    }

    if ($ok) {
        // Registrar la renta con estado Solicitado
        q(
            "INSERT INTO rentas (cliente_id, fecha, tipo, lugar, telefono, estado)
            VALUES (?, ?, ?, ?, ?, 'Solicitado')",
            [$_SESSION['uid'], $_POST['fecha'], $_POST['tipo'], $_POST['lugar'], $_POST['telefono']]
        );

        $rid = $pdo->lastInsertId();

        // Guardar los productos de la renta
        foreach ($its as [$p, $cant]) {
            q(
                'INSERT INTO renta_items (renta_id, producto_id, nombre, precio, cantidad)
                VALUES (?, ?, ?, ?, ?)',
                [$rid, $p['id'], $p['nombre'], $p['precio'], $cant]
            );
        }

        flash('Solicitud #' . $rid . ' registrada con estado Solicitado.');
        header('Location: mis.php');
        exit;
    }
}

top('Nueva solicitud');
?>
<h2>Nueva solicitud de renta</h2>

<form method="post">
    <div class="card f">
        <label>Fecha del evento
            <input type="date" name="fecha" required>
        </label>

        <label>Tipo de evento
            <input name="tipo" placeholder="Boda / cumpleaños" required>
        </label>

        <label>Lugar o dirección
            <input name="lugar" required>
        </label>

        <label>Teléfono
            <input name="telefono" required>
        </label>
    </div>

    <div class="card">
        <table>
            <tr>
                <th>Producto</th>
                <th>Disponible</th>
                <th>Cantidad</th>
            </tr>

            <?php foreach ($prods as $p): ?>
                <tr>
                    <td><?= e($p['nombre']) ?></td>
                    <td><?= $p['disp'] ?></td>
                    <td>
                        <input class="qty" type="number" min="0" max="<?= max(0, $p['disp']) ?>"
                            name="q<?= $p['id'] ?>" <?= $p['disp'] <= 0 ? 'disabled' : '' ?> style="width:90px">
                    </td>
                </tr>
            <?php endforeach ?>
        </table>

        <p>Artículos en total: <b id="total">0</b></p>
    </div>

    <button>Enviar solicitud</button>
</form>
<?php
bottom();