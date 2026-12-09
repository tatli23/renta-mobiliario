<?php
require 'inc.php';

// Solo el encargado de renta puede entrar
need('encargado');

// Todas las rentas con el nombre del cliente
$rows = q(
    'SELECT r.*, u.nombre AS cliente
    FROM rentas r
    JOIN usuarios u ON u.id = r.cliente_id
    ORDER BY r.id DESC'
)->fetchAll();

top('Rentas');
?>
<h2>Gestión de rentas</h2>

<div class="card">
    <table>
        <tr>
            <th>Folio</th>
            <th>Cliente</th>
            <th>Evento</th>
            <th>Fecha</th>
            <th>Estado</th>
            <th>Subtotal</th>
            <th></th>
        </tr>

        <?php foreach ($rows as $r): ?>
            <tr>
                <td>#<?= $r['id'] ?></td>
                <td><?= e($r['cliente']) ?></td>
                <td><?= e($r['tipo']) ?></td>
                <td><?= e($r['fecha']) ?></td>
                <td><span class="tag"><?= e($r['estado']) ?></span></td>
                <td><?= m(sub($r['id'])) ?></td>
                <td><a class="btn" href="renta.php?id=<?= $r['id'] ?>">Abrir</a></td>
            </tr>
        <?php endforeach ?>
    </table>
</div>
<?php
bottom();