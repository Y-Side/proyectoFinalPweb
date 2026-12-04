<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Titulo.php';
require_once __DIR__ . '/../models/Publicador.php';

/**
 * Controlador de títulos.
 *
 * Valida y normaliza los datos recibidos, comprueba que el publicador exista,
 * coordina las operaciones CRUD del modelo Titulo y devuelve resultados con la
 * forma ['success' => bool, 'message' => string, 'errors' => array].
 * No ejecuta SQL ni genera HTML.
 */
class TituloController
{
    // Longitud máxima de las columnas de texto de la tabla titulos (VARCHAR).
    private const MAX_LENGTHS = [
        'id_titulo' => 6,
        'titulo' => 60,
        'tipo' => 15,
        'id_pub' => 4,
        'notas' => 255,
    ];

    // Campos de texto obligatorios (además de fecha_pub y contrato).
    private const REQUIRED = ['id_titulo', 'titulo', 'id_pub'];

    // Nombres que se muestran en los mensajes de error.
    private const LABELS = [
        'id_titulo' => 'El identificador',
        'titulo' => 'El título',
        'tipo' => 'El tipo',
        'id_pub' => 'El publicador',
        'notas' => 'El campo notas',
        'precio' => 'El precio',
        'avance' => 'El avance',
        'total_ventas' => 'El total de ventas',
        'fecha_pub' => 'La fecha de publicación',
        'contrato' => 'El contrato',
    ];

    // Máximo de una columna INT con signo de MySQL.
    private const MAX_INT = 2147483647;

    // Códigos de error de MySQL que se traducen a mensajes comprensibles.
    private const MYSQL_DUPLICATE_KEY = 1062;
    private const MYSQL_INVALID_STRING = 1366;
    private const MYSQL_CHARSET_CONVERSION = 3988; // carácter que no existe en latin1

    private Titulo $tituloModel;
    private Publicador $publicadorModel;

    public function __construct(Titulo $tituloModel, Publicador $publicadorModel)
    {
        $this->tituloModel = $tituloModel;
        $this->publicadorModel = $publicadorModel;
    }

    /**
     * Devuelve todos los títulos con el nombre del publicador. Los errores de lectura se propagan.
     */
    public function index(): array
    {
        return $this->tituloModel->getAll();
    }

    /**
     * Devuelve un título o null si no existe. Los errores de lectura se propagan.
     */
    public function getById(string $id): ?array
    {
        return $this->tituloModel->getById($id);
    }

    /**
     * Devuelve los publicadores para el selector de los formularios. Los errores se propagan.
     */
    public function getPublicadores(): array
    {
        return $this->publicadorModel->getAll();
    }

    /**
     * Valida y registra un título nuevo.
     */
    public function create(array $data): array
    {
        try {
            $errors = $this->validate($data, true);
            if ($errors !== []) {
                return $this->result(false, 'Revise los datos del formulario.', $errors);
            }

            $clean = $this->normalize($data, true);

            if ($this->tituloModel->exists($clean['id_titulo'])) {
                return $this->duplicateIdResult();
            }

            if (!$this->tituloModel->create($clean)) {
                return $this->result(false, 'No se pudo registrar el título. Inténtelo de nuevo.');
            }
        } catch (PDOException $e) {
            return $this->databaseErrorResult($e, 'No se pudo registrar el título.');
        }

        return $this->result(true, 'Título registrado correctamente.');
    }

    /**
     * Valida y actualiza un título existente. El identificador no se modifica.
     */
    public function edit(string $id, array $data): array
    {
        try {
            if (!$this->tituloModel->exists($id)) {
                return $this->result(false, 'El título indicado no existe.');
            }

            $errors = $this->validate($data, false);
            if ($errors !== []) {
                return $this->result(false, 'Revise los datos del formulario.', $errors);
            }

            // normalize() descarta id_titulo: se usa siempre el $id recibido.
            if (!$this->tituloModel->update($id, $this->normalize($data, false))) {
                return $this->result(false, 'No se pudo actualizar el título. Inténtelo de nuevo.');
            }
        } catch (PDOException $e) {
            return $this->databaseErrorResult($e, 'No se pudo actualizar el título.');
        }

        return $this->result(true, 'Título actualizado correctamente.');
    }

    /**
     * Elimina un título si existe y no tiene registros asociados.
     */
    public function delete(string $id): array
    {
        try {
            if (!$this->tituloModel->exists($id)) {
                return $this->result(false, 'El título indicado no existe.');
            }

            if ($this->tituloModel->hasReferences($id)) {
                return $this->result(
                    false,
                    'No se puede eliminar el título porque tiene registros asociados (ventas, autores o derechos).'
                );
            }

            if (!$this->tituloModel->delete($id)) {
                return $this->result(false, 'No se pudo eliminar el título. Inténtelo de nuevo.');
            }
        } catch (PDOException $e) {
            return $this->databaseErrorResult($e, 'No se pudo eliminar el título.');
        }

        return $this->result(true, 'Título eliminado correctamente.');
    }

    /**
     * Valida los datos y devuelve los errores por campo (vacío si todo es correcto).
     * Comprueba también que el publicador exista (consulta de lectura).
     */
    private function validate(array $data, bool $isCreate): array
    {
        $errors = [];

        // Campos que deben llegar como texto (los formularios siempre envían texto).
        $fields = array_merge(array_keys(self::MAX_LENGTHS), ['precio', 'avance', 'total_ventas', 'fecha_pub', 'contrato']);
        $values = [];

        foreach ($fields as $field) {
            // En la edición el identificador no se valida porque no se modifica.
            if ($field === 'id_titulo' && !$isCreate) {
                continue;
            }

            $value = $data[$field] ?? '';
            $label = self::LABELS[$field];

            if (!is_string($value)) {
                $errors[$field] = "$label tiene un formato no válido.";
                continue;
            }
            if (preg_match('//u', $value) !== 1) {
                $errors[$field] = "$label contiene caracteres no válidos.";
                continue;
            }

            $values[$field] = trim($value);
        }

        // Textos: obligatorios y longitudes en caracteres.
        foreach (self::MAX_LENGTHS as $field => $max) {
            if (!isset($values[$field])) {
                continue;
            }
            $label = self::LABELS[$field];

            if (in_array($field, self::REQUIRED, true) && $values[$field] === '') {
                $errors[$field] = "$label es obligatorio.";
            } elseif ($this->length($values[$field]) > $max) {
                $errors[$field] = "$label no puede tener más de $max caracteres.";
            }
        }

        // Publicador: debe existir en la tabla publicadores (no hay clave foránea).
        if (!isset($errors['id_pub']) && isset($values['id_pub'])
            && $this->publicadorModel->getById($values['id_pub']) === null) {
            $errors['id_pub'] = 'El publicador seleccionado no existe.';
        }

        // Decimales opcionales y no negativos.
        foreach (['precio', 'avance'] as $field) {
            if (isset($values[$field]) && $values[$field] !== '') {
                $error = $this->decimalError($values[$field], self::LABELS[$field]);
                if ($error !== null) {
                    $errors[$field] = $error;
                }
            }
        }

        // Entero opcional entre 0 y el máximo de INT.
        if (isset($values['total_ventas']) && $values['total_ventas'] !== '') {
            $error = $this->integerError($values['total_ventas'], self::LABELS['total_ventas']);
            if ($error !== null) {
                $errors['total_ventas'] = $error;
            }
        }

        // Fecha obligatoria y real.
        if (isset($values['fecha_pub'])) {
            if ($values['fecha_pub'] === '') {
                $errors['fecha_pub'] = 'La fecha de publicación es obligatoria.';
            } elseif ($this->parseDate($values['fecha_pub']) === null) {
                $errors['fecha_pub'] = 'La fecha de publicación no es válida.';
            }
        }

        // Contrato: solo '0' o '1' (texto, no booleano).
        if (isset($values['contrato'])) {
            if ($values['contrato'] === '') {
                $errors['contrato'] = 'El contrato es obligatorio.';
            } elseif ($values['contrato'] !== '0' && $values['contrato'] !== '1') {
                $errors['contrato'] = 'El contrato debe ser 0 (no) o 1 (sí).';
            }
        }

        return $errors;
    }

    /**
     * Convierte los datos ya validados a los tipos que espera el modelo Titulo.
     * Solo devuelve los campos permitidos. Los numéricos vacíos se convierten en null.
     */
    private function normalize(array $data, bool $isCreate): array
    {
        $text = fn(string $field): string => trim((string) ($data[$field] ?? ''));

        $clean = [];
        if ($isCreate) {
            $clean['id_titulo'] = $text('id_titulo');
        }

        $clean['titulo'] = $text('titulo');
        $clean['tipo'] = $text('tipo');
        $clean['id_pub'] = $text('id_pub');
        $clean['precio'] = $text('precio') === '' ? null : (float) $text('precio');
        $clean['avance'] = $text('avance') === '' ? null : (float) $text('avance');
        $clean['total_ventas'] = $text('total_ventas') === '' ? null : (int) $text('total_ventas');
        $clean['notas'] = $text('notas');
        $clean['fecha_pub'] = (string) $this->parseDate($text('fecha_pub'));
        $clean['contrato'] = $text('contrato');

        return $clean;
    }

    /**
     * Devuelve el error de un decimal no negativo, o null si es válido.
     * Formato aceptado: dígitos con punto decimal opcional (12, 12.5, .5). Sin exponentes.
     */
    private function decimalError(string $value, string $label): ?string
    {
        if (preg_match('/^-?(\d+(\.\d*)?|\.\d+)$/', $value) !== 1) {
            return "$label debe ser un número válido (use punto como separador decimal).";
        }
        // Cualquier signo negativo se rechaza (también -0, que se guardaría como -0 en un DOUBLE).
        if ($value[0] === '-') {
            return "$label no puede ser negativo.";
        }
        if (!is_finite((float) $value)) {
            return "$label es demasiado grande.";
        }

        return null;
    }

    /**
     * Devuelve el error de un entero entre 0 y MAX_INT, o null si es válido.
     */
    private function integerError(string $value, string $label): ?string
    {
        if (preg_match('/^-?\d+$/', $value) !== 1) {
            return "$label debe ser un número entero, sin decimales.";
        }
        if ($value[0] === '-' && ltrim($value, '-0') !== '') {
            return "$label no puede ser negativo.";
        }

        // Se compara como texto para no depender del desbordamiento de enteros.
        $digits = ltrim(ltrim($value, '-'), '0');
        if (strlen($digits) > strlen((string) self::MAX_INT)
            || (strlen($digits) === strlen((string) self::MAX_INT) && strcmp($digits, (string) self::MAX_INT) > 0)) {
            return "$label no puede ser mayor que " . self::MAX_INT . '.';
        }

        return null;
    }

    /**
     * Convierte una fecha 'Y-m-d\TH:i', 'Y-m-d\TH:i:s' (datetime-local) o 'Y-m-d H:i:s' (SQL)
     * al formato 'Y-m-d H:i:s'. Devuelve null si no es una fecha real dentro del rango de DATETIME.
     */
    private function parseDate(string $value): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2})(?::(\d{2}))?| (\d{2}):(\d{2}):(\d{2}))$/', $value, $m) !== 1) {
            return null;
        }

        $year = (int) $m[1];
        $month = (int) $m[2];
        $day = (int) $m[3];
        // Grupos 4-6: formato con T; grupos 7-9: formato SQL con espacio.
        $isSql = isset($m[7]) && $m[7] !== '';
        $hour = (int) ($isSql ? $m[7] : $m[4]);
        $minute = (int) ($isSql ? $m[8] : $m[5]);
        $second = (int) ($isSql ? $m[9] : ($m[6] ?? '0'));

        // Rango de DATETIME en MySQL: 1000-01-01 00:00:00 a 9999-12-31 23:59:59.
        if ($year < 1000 || !checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
    }

    /**
     * Longitud en caracteres. Igual que en TiendaController: mb_strlen() si existe y,
     * si no (mbstring no está habilitado en este entorno), PCRE con el modificador /u.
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
        error_log('TituloController: ' . $e->getMessage());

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
            'id_titulo' => 'Ya existe un título con ese identificador.',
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
