<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Tienda.php';

/**
 * Controlador de tiendas.
 *
 * Valida los datos recibidos, coordina las operaciones CRUD del modelo Tienda
 * y devuelve resultados con la forma ['success' => bool, 'message' => string, 'errors' => array].
 * No ejecuta SQL ni genera HTML.
 */
class TiendaController
{
    // Longitud máxima de cada columna de la tabla tiendas (VARCHAR).
    private const MAX_LENGTHS = [
        'id_tienda' => 4,
        'nombre_tienda' => 40,
        'direcc_tienda' => 40,
        'ciudad' => 15,
        'estado' => 2,
        'pais' => 3,
        'cod_postal' => 5,
        'terminos' => 6,
    ];

    // Nombres que se muestran en los mensajes de error.
    private const LABELS = [
        'id_tienda' => 'El identificador',
        'nombre_tienda' => 'El nombre de la tienda',
        'direcc_tienda' => 'La dirección',
        'ciudad' => 'La ciudad',
        'estado' => 'El estado',
        'pais' => 'El país',
        'cod_postal' => 'El código postal',
        'terminos' => 'El campo términos',
    ];

    // Códigos de error de MySQL que se traducen a mensajes comprensibles.
    private const MYSQL_DUPLICATE_KEY = 1062;
    private const MYSQL_INVALID_STRING = 1366;
    private const MYSQL_CHARSET_CONVERSION = 3988; // carácter que no existe en latin1

    private Tienda $tiendaModel;

    public function __construct(Tienda $tiendaModel)
    {
        $this->tiendaModel = $tiendaModel;
    }

    /**
     * Devuelve todas las tiendas. Los errores de lectura se propagan.
     */
    public function index(): array
    {
        return $this->tiendaModel->getAll();
    }

    /**
     * Devuelve una tienda o null si no existe. Los errores de lectura se propagan.
     */
    public function getById(string $id): ?array
    {
        return $this->tiendaModel->getById($id);
    }

    /**
     * Valida y registra una tienda nueva.
     */
    public function create(array $data): array
    {
        $errors = $this->validate($data, true);
        if ($errors !== []) {
            return $this->result(false, 'Revise los datos del formulario.', $errors);
        }

        $clean = $this->normalize($data, true);

        try {
            if ($this->tiendaModel->exists($clean['id_tienda'])) {
                return $this->duplicateIdResult();
            }

            $this->tiendaModel->create($clean);
        } catch (PDOException $e) {
            return $this->databaseErrorResult($e, 'No se pudo registrar la tienda.');
        }

        return $this->result(true, 'Tienda registrada correctamente.');
    }

    /**
     * Valida y actualiza una tienda existente. El identificador no se modifica.
     */
    public function edit(string $id, array $data): array
    {
        try {
            if (!$this->tiendaModel->exists($id)) {
                return $this->result(false, 'La tienda indicada no existe.');
            }

            $errors = $this->validate($data, false);
            if ($errors !== []) {
                return $this->result(false, 'Revise los datos del formulario.', $errors);
            }

            // normalize() descarta id_tienda: se usa siempre el $id recibido.
            $this->tiendaModel->update($id, $this->normalize($data, false));
        } catch (PDOException $e) {
            return $this->databaseErrorResult($e, 'No se pudo actualizar la tienda.');
        }

        return $this->result(true, 'Tienda actualizada correctamente.');
    }

    /**
     * Elimina una tienda si existe y no tiene registros asociados.
     */
    public function delete(string $id): array
    {
        try {
            if (!$this->tiendaModel->exists($id)) {
                return $this->result(false, 'La tienda indicada no existe.');
            }

            if ($this->tiendaModel->hasReferences($id)) {
                return $this->result(
                    false,
                    'No se puede eliminar la tienda porque tiene registros asociados (ventas, descuentos o detalles de venta).'
                );
            }

            if (!$this->tiendaModel->delete($id)) {
                return $this->result(false, 'No se pudo eliminar la tienda. Inténtelo de nuevo.');
            }
        } catch (PDOException $e) {
            return $this->databaseErrorResult($e, 'No se pudo eliminar la tienda.');
        }

        return $this->result(true, 'Tienda eliminada correctamente.');
    }

    /**
     * Valida los datos y devuelve los errores por campo (vacío si todo es correcto).
     * Obligatorios: id_tienda (solo al crear) y nombre_tienda. Los demás admiten ''.
     */
    private function validate(array $data, bool $isCreate): array
    {
        $errors = [];

        foreach (self::MAX_LENGTHS as $field => $max) {
            // En la edición el identificador no se valida porque no se modifica.
            if ($field === 'id_tienda' && !$isCreate) {
                continue;
            }

            $value = $data[$field] ?? '';
            $label = self::LABELS[$field];

            if (!is_string($value)) {
                $errors[$field] = "$label tiene un formato no válido.";
                continue;
            }

            // Comprueba que el texto sea UTF-8 válido antes de medirlo.
            if (preg_match('//u', $value) !== 1) {
                $errors[$field] = "$label contiene caracteres no válidos.";
                continue;
            }

            $value = trim($value);
            $required = $field === 'nombre_tienda' || $field === 'id_tienda';

            if ($required && $value === '') {
                $errors[$field] = "$label es obligatorio.";
            } elseif ($this->length($value) > $max) {
                $errors[$field] = "$label no puede tener más de $max caracteres.";
            }
        }

        return $errors;
    }

    /**
     * Devuelve solo los campos permitidos, como texto y sin espacios en los extremos.
     * Se llama después de validate(), así que todos los valores presentes son string.
     */
    private function normalize(array $data, bool $isCreate): array
    {
        $clean = [];

        foreach (array_keys(self::MAX_LENGTHS) as $field) {
            if ($field === 'id_tienda' && !$isCreate) {
                continue;
            }
            $clean[$field] = trim((string) ($data[$field] ?? ''));
        }

        return $clean;
    }

    /**
     * Longitud en caracteres. mbstring no está habilitado en este entorno,
     * así que se usa mb_strlen() si existe y, si no, PCRE con el modificador /u.
     */
    private function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        return (int) preg_match_all('/./us', $value);
    }

    /**
     * Traduce una PDOException a un mensaje comprensible sin mostrar detalles internos.
     * El detalle técnico se registra en el log del servidor.
     */
    private function databaseErrorResult(PDOException $e, string $message): array
    {
        error_log('TiendaController: ' . $e->getMessage());

        $mysqlCode = (int) ($e->errorInfo[1] ?? 0);

        if ($mysqlCode === self::MYSQL_DUPLICATE_KEY) {
            return $this->duplicateIdResult();
        }

        if ($mysqlCode === self::MYSQL_INVALID_STRING || $mysqlCode === self::MYSQL_CHARSET_CONVERSION) {
            return $this->result(false, 'Algún campo contiene caracteres que la base de datos no admite.');
        }

        return $this->result(false, $message . ' Inténtelo más tarde.');
    }

    private function duplicateIdResult(): array
    {
        return $this->result(false, 'Revise los datos del formulario.', [
            'id_tienda' => 'Ya existe una tienda con ese identificador.',
        ]);
    }

    private function result(bool $success, string $message, array $errors = []): array
    {
        return [
            'success' => $success,
            'message' => $message,
            'errors' => $errors,
        ];
    }
}
