<?php

declare(strict_types=1);

// Página de inicio (dashboard): totales de tiendas, títulos y publicadores, y accesos rápidos a los CRUD.

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/Tienda.php';
require_once __DIR__ . '/models/Titulo.php';
require_once __DIR__ . '/models/Publicador.php';
require_once __DIR__ . '/controllers/TiendaController.php';
require_once __DIR__ . '/controllers/TituloController.php';

// null = no se pudo obtener el dato (distinto de 0, que es un resultado válido).
$totalTiendas = null;
$totalTitulos = null;
$totalPublicadores = null;
$error = null;

try {
    $db = (new Database())->getConnection();

    $tiendaController = new TiendaController(new Tienda($db));
    $tituloController = new TituloController(new Titulo($db), new Publicador($db));

    $totalTiendas = count($tiendaController->index());
    $totalTitulos = count($tituloController->index());
    $totalPublicadores = count($tituloController->getPublicadores());
} catch (Throwable $exception) {
    // El detalle técnico va al log del servidor; al usuario solo se le muestra un mensaje general.
    error_log('index.php: ' . $exception->getMessage());
    $totalTiendas = $totalTitulos = $totalPublicadores = null;
    $error = 'No se pudieron cargar los datos del sistema. Compruebe la conexión con la base de datos e inténtelo más tarde.';
    http_response_code(500);
}

$pageTitle = 'Inicio';
$activePage = 'inicio';
$basePath = './';

// Tarjetas de resumen: [etiqueta, total, enlace al listado o null si no existe un CRUD].
$cards = [
    ['Tiendas registradas', $totalTiendas, ['views/tiendas/index.php', 'Ver tiendas']],
    ['Títulos registrados', $totalTitulos, ['views/titulos/index.php', 'Ver títulos']],
    ['Publicadores registrados', $totalPublicadores, null],
];

// Accesos rápidos a los CRUD: [texto, ruta desde la raíz, clase del botón].
$quickLinks = [
    ['Ver tiendas', 'views/tiendas/index.php', 'btn-outline-primary'],
    ['Ver títulos', 'views/titulos/index.php', 'btn-outline-primary'],
    ['Registrar tienda', 'views/tiendas/crear.php', 'btn-primary'],
    ['Registrar título', 'views/titulos/crear.php', 'btn-primary'],
];

require_once __DIR__ . '/includes/header.php';
?>
<div class="pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 mb-0">Dashboard</h1>
    <p class="text-body-secondary mb-0">Sistema de gestión de librerías</p>
</div>

<?php if ($error !== null): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
    <?php foreach ($cards as [$label, $total, $link]): ?>
        <div class="col">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h2 class="card-title h6 text-body-secondary"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($total !== null): ?>
                        <p class="display-6 fw-semibold text-primary mb-0"><?= $total ?></p>
                    <?php else: ?>
                        <p class="fs-5 text-body-secondary mb-0">No disponible</p>
                    <?php endif; ?>
                </div>
                <?php if ($link !== null): ?>
                    <div class="card-footer bg-transparent">
                        <a href="<?= htmlspecialchars($basePath . $link[0], ENT_QUOTES, 'UTF-8') ?>" class="link-primary"><?= htmlspecialchars($link[1], ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title h5">Bienvenido a BookManager</h2>
                <p class="card-text mb-0">
                    Desde este panel puede consultar y administrar las tiendas y los títulos de la librería.
                    Utilice el menú lateral o los accesos rápidos para registrar, editar o eliminar información.
                </p>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title h5">Accesos rápidos</h2>
                <div class="d-grid gap-2 d-sm-flex flex-sm-wrap">
                    <?php foreach ($quickLinks as [$text, $path, $class]): ?>
                        <a href="<?= htmlspecialchars($basePath . $path, ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $class ?>"><?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
