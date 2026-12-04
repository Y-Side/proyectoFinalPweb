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

// Campos editables: nombre de la columna => longitud máxima. El id_tienda no se edita.
$fields = [
    'nombre_tienda' => 40,
    'direcc_tienda' => 40,
    'ciudad' => 15,
    'estado' => 2,
    'pais' => 3,
    'cod_postal' => 5,
    'terminos' => 6,
];

$labels = [
    'nombre_tienda' => 'Nombre',
    'direcc_tienda' => 'Dirección',
    'ciudad' => 'Ciudad',
    'estado' => 'Estado',
    'pais' => 'País',
    'cod_postal' => 'Código postal',
    'terminos' => 'Términos',
];
$required = ['nombre_tienda'];

$tienda = null;
$old = array_fill_keys(array_keys($fields), '');
$errors = [];
$message = null;      // error que se muestra encima del formulario
$fatalError = null;   // error que impide mostrar el formulario (400, 404 o fallo de conexión)

// 1. Identificador de la URL: string no vacío de 1 a 4 caracteres (UTF-8 válido).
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
            $data = [];
            foreach (array_keys($fields) as $field) {
                // Se pasan tal cual al controlador, que valida el tipo y la longitud.
                // El id_tienda enviado en el formulario se ignora: la clave es siempre la de la URL.
                $data[$field] = $_POST[$field] ?? '';
                $old[$field] = is_string($data[$field]) ? $data[$field] : '';
            }

            $token = $_POST['csrf_token'] ?? '';

            if (!is_string($token) || !validateCsrfToken($token)) {
                http_response_code(400);
                $message = 'La sesión del formulario no es válida o ha caducado. Vuelva a enviarlo.';
            } else {
                $result = $controller->edit($id, $data);

                if ($result['success'] === true) {
                    $_SESSION['success_message'] = $result['message'];
                    header('Location: index.php', true, 303);
                    exit;
                }

                $message = $result['message'];
                $errors = $result['errors'];
            }
        } else {
            // GET: datos actuales de la tienda.
            foreach (array_keys($fields) as $field) {
                $old[$field] = $tienda[$field];
            }
        }
    } catch (Throwable $exception) {
        // El detalle técnico va al log del servidor; al usuario solo se le muestra un mensaje general.
        error_log('views/tiendas/editar.php: ' . $exception->getMessage());
        http_response_code(500);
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
    <title>Editar tienda | BookManager</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
</head>
<body class="bg-light">
<div class="container-fluid py-4">
    <div class="card shadow-sm">
        <div class="card-header">
            <h1 class="h4 mb-0">Editar tienda</h1>
        </div>
        <div class="card-body">
            <?php if ($fatalError !== null || $tienda === null): ?>
                <div class="alert alert-danger" role="alert"><?= e($fatalError ?? 'La tienda solicitada no existe.') ?></div>
                <a href="index.php" class="btn btn-secondary">Volver al listado</a>
            <?php else: ?>
                <?php if ($message !== null): ?>
                    <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
                <?php endif; ?>

                <p class="text-muted small">Los campos marcados con <span class="text-danger">*</span> son obligatorios.</p>

                <form method="post" action="editar.php?id=<?= e(rawurlencode($id)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="id_tienda" class="form-label">Identificador</label>
                            <!-- Solo informativo: no tiene name, así que no se envía. El servidor usa el id de la URL. -->
                            <input type="text" id="id_tienda" class="form-control" value="<?= e($tienda['id_tienda']) ?>"
                                   maxlength="4" readonly>
                            <div class="form-text">El identificador no se puede modificar.</div>
                        </div>

                        <?php foreach ($fields as $field => $maxLength): ?>
                            <?php
                            $hasError = isset($errors[$field]) && is_string($errors[$field]);
                            $isRequired = in_array($field, $required, true);
                            ?>
                            <div class="col-md-6">
                                <label for="<?= e($field) ?>" class="form-label">
                                    <?= e($labels[$field]) ?>
                                    <?php if ($isRequired): ?><span class="text-danger">*</span><?php endif; ?>
                                </label>
                                <input type="text"
                                       id="<?= e($field) ?>"
                                       name="<?= e($field) ?>"
                                       class="form-control<?= $hasError ? ' is-invalid' : '' ?>"
                                       value="<?= e($old[$field]) ?>"
                                       maxlength="<?= $maxLength ?>"
                                       <?= $isRequired ? 'required' : '' ?>
                                       <?= $hasError ? 'aria-describedby="' . e($field) . '-error"' : '' ?>>
                                <?php if ($hasError): ?>
                                    <div id="<?= e($field) ?>-error" class="invalid-feedback"><?= e($errors[$field]) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                        <a href="index.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
