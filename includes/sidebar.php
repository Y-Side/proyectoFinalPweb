<?php
/**
 * Menú lateral del dashboard. Lo incluye includes/header.php, que ya preparó $activePage y $basePath
 * (un $activePage desconocido no marca ninguna opción).
 * En escritorio (>= 768 px) se muestra fijo a la izquierda; en móvil es un offcanvas de Bootstrap
 * que se abre con el botón de la barra superior y se cierra con su botón de cierre.
 */

declare(strict_types=1);

// Opciones del menú: clave de $activePage => [texto, ruta desde la raíz del proyecto].
$sidebarItems = [
    'inicio' => ['Inicio', 'index.php'],
    'tiendas' => ['Tiendas', 'views/tiendas/index.php'],
    'titulos' => ['Títulos', 'views/titulos/index.php'],
];
?>
<div class="sidebar border-end col-md-3 col-lg-2 p-0 bg-body-tertiary">
    <div class="offcanvas-md offcanvas-start bg-body-tertiary" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
        <div class="offcanvas-header border-bottom">
            <h2 class="offcanvas-title h5" id="sidebarMenuLabel">BookManager</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Cerrar el menú"></button>
        </div>
        <div class="offcanvas-body d-md-flex flex-column p-2 pt-md-3 overflow-y-auto">
            <nav aria-label="Menú principal">
                <ul class="nav nav-pills flex-column gap-1">
                    <?php foreach ($sidebarItems as $sidebarKey => [$sidebarLabel, $sidebarPath]): ?>
                        <?php $sidebarActive = $sidebarKey === $activePage; ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $sidebarActive ? ' active' : '' ?>"
                               href="<?= htmlspecialchars($basePath . $sidebarPath, ENT_QUOTES, 'UTF-8') ?>"<?= $sidebarActive ? ' aria-current="page"' : '' ?>>
                                <?= htmlspecialchars($sidebarLabel, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </div>
</div>
<?php
// No se dejan variables auxiliares en el ámbito de la página.
unset($sidebarItems, $sidebarKey, $sidebarLabel, $sidebarPath, $sidebarActive);
