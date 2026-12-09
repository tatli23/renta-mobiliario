<?php
require 'inc.php';

// Solo usuarios con sesión pueden ver el catálogo
need();

// HU-02: productos con su disponibilidad actual
$productos = q(DISP . ' ORDER BY nombre')->fetchAll();

top('Catálogo');
?>
<section class="catalog-intro">
    <div>
        <span class="eyebrow">RENTA DE MOBILIARIO</span>
        <h2>Encuentra lo que necesitas para tu evento</h2>
        <p>Explora nuestro catálogo y descubre las opciones disponibles para hacer especial tu celebración.</p>
        <?php if (($_SESSION['rol'] ?? '') === 'cliente'): ?>
            <p style="margin-top:18px"><a class="btn light" href="solicitud.php">Solicitar mobiliario</a></p>
        <?php endif ?>
    </div>
    <div class="intro-decoration" aria-hidden="true">✦</div>
</section>

<div class="card search-panel">
    <label for="buscar">¿Qué estás buscando?</label>
    <input id="buscar" placeholder="Buscar por nombre o categoría…">
</div>

<div class="catalog-heading">
    <div>
        <h3>Nuestro mobiliario</h3>
        <small><?= count($productos) ?> productos en el catálogo</small>
    </div>
</div>

<div class="g" id="catalogo">
    <?php foreach ($productos as $p): ?>
        <?php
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
        <article class="card product-card" data-t="<?= e(strtolower($p['nombre'] . ' ' . $p['categoria'])) ?>">
            <div class="product-media">
                <?php if (!empty($p['foto'])): ?>
                    <img src="fotos/<?= e($p['foto']) ?>" alt="<?= e($p['nombre']) ?>">
                <?php else: ?>
                    <div class="product-placeholder" aria-label="Imagen pendiente">
                        🪑
                        <span>Imagen próximamente</span>
                    </div>
                <?php endif ?>
            </div>
            <div class="product-info">
                <b><?= e($p['nombre']) ?></b>
                <span class="meta"><?= e($p['categoria']) ?> · <?= m($p['precio']) ?></span>
                <p>
                    <strong><?= $d ?></strong>
                    <span>disponibles</span>
                    <span class="tag <?= $clase ?>"><?= $estado ?></span>
                </p>
            </div>
        </article>
    <?php endforeach ?>
</div>
<p class="empty-state" id="sin-resultados" hidden>No encontramos productos con esa búsqueda.</p>
<?php
bottom();
