<?php

declare(strict_types=1);

// La sesión se inicia antes de cualquier salida HTML (mensajes de éxito de las operaciones de títulos).
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Titulo.php';
require_once __DIR__ . '/../../models/Publicador.php';
require_once __DIR__ . '/../../controllers/TituloController.php';

/**
 * Escapa un valor para mostrarlo en HTML (contenido o atributos).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Número con dos decimales, o el texto indicado si el valor es NULL (NULL no equivale a 0).
 */
function formatDecimal(mixed $value, string $nullText): string
{
    if ($value === null) {
        return $nullText;
    }

    return is_numeric($value) ? number_format((float) $value, 2) : (string) $value;
}

/**
 * Fecha 'Y-m-d H:i:s' de MySQL en formato d/m/Y H:i:s.
 * Si el formato no es el esperado, devuelve el valor original sin reinterpretarlo.
 */
function formatFecha(mixed $value): string
{
    $text = (string) $value;
    $date = DateTime::createFromFormat('!Y-m-d H:i:s', $text);

    if ($date === false || $date->format('Y-m-d H:i:s') !== $text) {
        return $text;
    }

    return $date->format('d/m/Y H:i:s');
}

/**
 * Contrato '1' → Sí, '0' → No. Otro valor se muestra tal cual (no se convierte en No).
 */
function formatContrato(mixed $value): string
{
    return match ((string) $value) {
        '1' => 'Sí',
        '0' => 'No',
        default => (string) $value,
    };
}

$titulos = [];
$error = null;

// Mensaje de éxito guardado por las páginas de títulos: se muestra una sola vez.
$success = $_SESSION['titulo_success_message'] ?? null;
unset($_SESSION['titulo_success_message']);

try {
    $database = new Database();
    $db = $database->getConnection();

    // Ambos modelos comparten la misma conexión PDO.
    $tituloModel = new Titulo($db);
    $publicadorModel = new Publicador($db);

    $controller = new TituloController($tituloModel, $publicadorModel);

    $titulos = $controller->index();
} catch (Throwable $exception) {
    // El detalle técnico va al log del servidor; al usuario solo se le muestra un mensaje general.
    error_log('views/titulos/index.php: ' . $exception->getMessage());
    http_response_code(500);
    $error = 'No se pudieron cargar los títulos. Compruebe la conexión con la base de datos e inténtelo más tarde.';
}

$total = count($titulos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestión de títulos | BookManager</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body class="bg-light">
<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h4 mb-0">Gestión de títulos</h1>
            <!-- crear.php se implementará en la tarea 3.5 -->
            <a href="crear.php" class="btn btn-primary disabled" role="button" aria-disabled="true" tabindex="-1"
               title="Disponible próximamente">Nuevo título</a>
        </div>
        <div class="card-body">
            <?php if (is_string($success)): ?>
                <div class="alert alert-success" role="alert"><?= e($success) ?></div>
            <?php endif; ?>

            <?php if ($error !== null): ?>
                <div class="alert alert-danger mb-0" role="alert"><?= e($error) ?></div>
            <?php elseif ($total === 0): ?>
                <div class="alert alert-info mb-0" role="alert">No hay títulos registrados.</div>
            <?php else: ?>
                <p class="text-muted">Total de títulos: <strong><?= $total ?></strong></p>
                <div class="alert alert-secondary py-2 small" role="note">
                    Las opciones Nuevo título, Editar y Eliminar estarán disponibles próximamente.
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                        <tr>
                            <th scope="col">Identificador</th>
                            <th scope="col">Título</th>
                            <th scope="col">Tipo</th>
                            <th scope="col">Publicador</th>
                            <th scope="col" class="text-end">Precio</th>
                            <th scope="col" class="text-end">Avance</th>
                            <th scope="col" class="text-end">Total de ventas</th>
                            <th scope="col">Notas</th>
                            <th scope="col">Fecha de publicación</th>
                            <th scope="col">Contrato</th>
                            <th scope="col" class="text-nowrap">Acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($titulos as $titulo): ?>
                            <?php $idUrl = rawurlencode((string) $titulo['id_titulo']); ?>
                            <tr>
                                <td><?= e((string) $titulo['id_titulo']) ?></td>
                                <td style="min-width: 14rem;"><?= e((string) $titulo['titulo']) ?></td>
                                <td><?= e((string) $titulo['tipo']) ?></td>
                                <td>
                                    <?php if ($titulo['nombre_pub'] !== null): ?>
                                        <?= e((string) $titulo['nombre_pub']) ?>
                                    <?php else: ?>
                                        <span class="text-muted">Publicador no disponible (<?= e((string) $titulo['id_pub']) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap"><?= e(formatDecimal($titulo['precio'], 'Sin precio')) ?></td>
                                <td class="text-end"><?= e(formatDecimal($titulo['avance'], '—')) ?></td>
                                <td class="text-end"><?= e($titulo['total_ventas'] === null ? '—' : (string) $titulo['total_ventas']) ?></td>
                                <td class="small" style="min-width: 18rem;"><?= e((string) $titulo['notas'] === '' ? '—' : (string) $titulo['notas']) ?></td>
                                <td class="text-nowrap"><?= e(formatFecha($titulo['fecha_pub'])) ?></td>
                                <td><?= e(formatContrato($titulo['contrato'])) ?></td>
                                <td class="text-nowrap">
                                    <!-- editar.php y eliminar.php se implementarán en las tareas 3.6 y 3.7.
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
