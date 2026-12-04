<?php

declare(strict_types=1);

// La sesión se inicia antes de cualquier salida HTML (CSRF y mensaje de éxito).
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Tienda.php';
require_once __DIR__ . '/../../controllers/TiendaController.php';
require_once __DIR__ . '/../../includes/csrf.php';

/**
 * Escapa un valor para mostrarlo en HTML (contenido o atributos).
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$tienda = null;
$message = null;      // error que se muestra sobre la confirmación (por ejemplo, token CSRF no válido)
$fatalError = null;   // error que impide mostrar la confirmación (400, 404, 500 o eliminación rechazada)

// Identificador de la URL: mismo criterio que editar.php (string no vacío de 1 a 4 caracteres UTF-8).
$id = $_GET['id'] ?? null;

if (!is_string($id) || trim($id) === '' || preg_match('/^.{1,4}$/us', $id) !== 1) {
    http_response_code(400);
    $fatalError = 'El identificador de la tienda no es válido.';
} else {
    try {
        $database = new Database();
        $db = $database->getConnection();
        $tiendaModel = new Tienda($db);
        $controller = new TiendaController($tiendaModel);

        $tienda = $controller->getById($id);

        if ($tienda === null) {
            http_response_code(404);
            $fatalError = 'La tienda solicitada no existe.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';

            if (!is_string($token) || !validateCsrfToken($token)) {
                http_response_code(400);
                $message = 'La sesión del formulario no es válida o ha caducado. Vuelva a intentarlo.';
            } else {
                // El controlador comprueba que exista y que no tenga registros asociados.
                $result = $controller->delete($id);

                if ($result['success'] === true) {
                    $_SESSION['success_message'] = $result['message'];
                    header('Location: index.php', true, 303);
                    exit;
                }

                // Tienda con referencias, eliminada mientras tanto o error de la base de datos.
                $fatalError = $result['message'];
            }
        }
    } catch (Throwable $exception) {
        // El detalle técnico va al log del servidor; al usuario solo se le muestra un mensaje general.
        error_log('views/tiendas/eliminar.php: ' . $exception->getMessage());
        http_response_code(500);
        $tienda = null;
        $fatalError = 'No se pudo conectar con la base de datos. Inténtelo más tarde.';
    }
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Eliminar tienda | BookManager</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body class="bg-light">
<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-header">
            <h1 class="h4 mb-0">Eliminar tienda</h1>
        </div>
        <div class="card-body">
            <?php if ($fatalError !== null || $tienda === null): ?>
                <div class="alert alert-danger" role="alert"><?= e($fatalError ?? 'La tienda solicitada no existe.') ?></div>
                <a href="index.php" class="btn btn-secondary">Volver al listado</a>
            <?php else: ?>
                <?php if ($message !== null): ?>
                    <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
                <?php endif; ?>

                <div class="alert alert-warning" role="alert">
                    ¿Está seguro de que desea eliminar esta tienda? <strong>Esta operación no se puede deshacer.</strong>
                </div>

                <dl class="row">
                    <dt class="col-sm-3">Identificador</dt>
                    <dd class="col-sm-9"><?= e($tienda['id_tienda']) ?></dd>
                    <dt class="col-sm-3">Nombre</dt>
                    <dd class="col-sm-9"><?= e($tienda['nombre_tienda']) ?></dd>
                    <dt class="col-sm-3">Dirección</dt>
                    <dd class="col-sm-9"><?= e($tienda['direcc_tienda']) ?></dd>
                    <dt class="col-sm-3">Ciudad</dt>
                    <dd class="col-sm-9"><?= e($tienda['ciudad']) ?></dd>
                </dl>

                <form method="post" action="eliminar.php?id=<?= e(rawurlencode($id)) ?>" class="d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn-danger">Eliminar tienda</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
