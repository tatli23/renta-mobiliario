<?php
require 'inc.php';

// Solo usuarios con sesión pueden ver el catálogo
need();

// HU-02: productos con su disponibilidad actual
$productos = q(DISP . ' ORDER BY nombre')->fetchAll();

top('Catálogo');
?>
<h2>Catálogo de mobiliario</h2>

<div class="card">
    <input id="buscar" placeholder="Buscar producto o categoría…">
</div>

<div class="g">
    <?php foreach ($productos as $p): ?>
        <?php
        // Estado visual según la cantidad disponible
        $d = (int)$p['disp'];

        if ($d <= 0) {
            $estado = 'Agotado';
            $clase = 'no';
        } elseif ($d <= 10) {
            $estado = 'Stock limitado';
            $clase = 'low';
        } else {
            $estado = 'Disponible';
            $clase = 'ok';
        }
        ?>
        <div class="card" data-t="<?= e(strtolower($p['nombre'] . ' ' . $p['categoria'])) ?>">
            <?php if ($p['foto']): ?>
                <img src="fotos/<?= e($p['foto']) ?>" style="width:100%;height:110px;object-fit:cover;border-radius:6px">
            <?php endif ?>

            <b><?= e($p['nombre']) ?></b><br>
            <small><?= e($p['categoria']) ?> · <?= m($p['precio']) ?></small>

            <p>
                <b><?= $d ?></b> disponibles
                <span class="tag <?= $clase ?>"><?= $estado ?></span>
            </p>
        </div>
    <?php endforeach ?>
</div>
<?php
bottom();