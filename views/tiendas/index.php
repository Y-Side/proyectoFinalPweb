<?php

declare(strict_types=1);

// La sesión se inicia antes de cualquier salida HTML (mensaje de éxito de crear.php).
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Tienda.php';
require_once __DIR__ . '/../../controllers/TiendaController.php';

/**
 * Escapa un valor para mostrarlo en HTML (contenido o atributos).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$tiendas = [];
$error = null;

// Mensaje de éxito guardado por otra página: se muestra una sola vez.
$success = $_SESSION['success_message'] ?? null;
unset($_SESSION['success_message']);

try {
    $database = new Database();
    $db = $database->getConnection();
    $tiendaModel = new Tienda($db);
    $controller = new TiendaController($tiendaModel);

    $tiendas = $controller->index();
} catch (Throwable $exception) {
    // El detalle técnico va al log del servidor; al usuario solo se le muestra un mensaje general.
    error_log('views/tiendas/index.php: ' . $exception->getMessage());
    $error = 'No se pudieron cargar las tiendas. Compruebe la conexión con la base de datos e inténtelo más tarde.';
}

$total = count($tiendas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestión de tiendas | BookManager</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body class="bg-light">
<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h4 mb-0">Gestión de tiendas</h1>
            <a href="crear.php" class="btn btn-primary">Nueva tienda</a>
        </div>
        <div class="card-body">
            <?php if (is_string($success)): ?>
                <div class="alert alert-success" role="alert"><?= e($success) ?></div>
            <?php endif; ?>

            <?php if ($error !== null): ?>
                <div class="alert alert-danger mb-0" role="alert"><?= e($error) ?></div>
            <?php elseif ($total === 0): ?>
                <div class="alert alert-info mb-0" role="alert">No hay tiendas registradas.</div>
            <?php else: ?>
                <p class="text-muted">Total de tiendas: <strong><?= $total ?></strong></p>
                <div class="alert alert-secondary py-2 small" role="note">
                    Las opciones Editar y Eliminar estarán disponibles próximamente.
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">Identificador</th>
                            <th scope="col">Nombre</th>
                            <th scope="col">Dirección</th>
                            <th scope="col">Ciudad</th>
                            <th scope="col">Estado</th>
                            <th scope="col">País</th>
                            <th scope="col">Código postal</th>
                            <th scope="col">Términos</th>
                            <th scope="col" class="text-nowrap">Acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($tiendas as $tienda): ?>
                            <?php $idUrl = rawurlencode($tienda['id_tienda']); ?>
                            <tr>
                                <td><?= e($tienda['id_tienda']) ?></td>
                                <td><?= e($tienda['nombre_tienda']) ?></td>
                                <td><?= e($tienda['direcc_tienda']) ?></td>
                                <td><?= e($tienda['ciudad']) ?></td>
                                <td><?= e($tienda['estado']) ?></td>
                                <td><?= e($tienda['pais']) ?></td>
                                <td><?= e($tienda['cod_postal']) ?></td>
                                <td><?= e($tienda['terminos']) ?></td>
                                <td class="text-nowrap">
                                    <!-- editar.php y eliminar.php se implementarán en tareas posteriores.
                                         eliminar.php mostrará una confirmación: la eliminación nunca se hará por GET. -->
                                    <a href="editar.php?id=<?= e($idUrl) ?>" class="btn btn-sm btn-outline-primary disabled"
                                       role="button" aria-disabled="true" tabindex="-1" title="Disponible próximamente">Editar</a>
                                    <a href="eliminar.php?id=<?= e($idUrl) ?>" class="btn btn-sm btn-outline-danger disabled"
                                       role="button" aria-disabled="true" tabindex="-1" title="Disponible próximamente">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
