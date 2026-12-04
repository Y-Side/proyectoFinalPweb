<?php

declare(strict_types=1);

/**
 * Modelo de la tabla `titulos`.
 *
 * Recibe la conexión PDO en el constructor y realiza las operaciones CRUD con
 * consultas preparadas. Las excepciones de PDO se propagan.
 *
 * Formato de $data que espera create()/update(), ya validado y normalizado por
 * TituloController:
 *   titulo, tipo, id_pub, notas  string
 *   fecha_pub                    string con formato 'Y-m-d H:i:s'
 *   contrato                     string de 1 carácter ('0' o '1'), no bool
 *   precio, avance               float o null (null = sin valor; no equivale a 0)
 *   total_ventas                 int o null
 *   id_titulo                    string, solo en create() (en update() se usa el $id recibido)
 * Los valores no se convierten: con strict_types, un tipo incorrecto (por ejemplo,
 * '' en precio) produce un TypeError en lugar de guardarse como 0.
 */
class Titulo
{
    private PDO $db;

    // Columnas de la tabla titulos.
    private string $idTitulo = '';     // id_titulo    VARCHAR(6), clave primaria manual
    private string $titulo = '';       // titulo       VARCHAR(60)
    private string $tipo = '';         // tipo         VARCHAR(15)
    private string $idPub = '';        // id_pub       VARCHAR(4), referencia lógica a publicadores (sin FK)
    private ?float $precio = null;     // precio       DOUBLE NULL
    private ?float $avance = null;     // avance       DOUBLE NULL
    private ?int $totalVentas = null;  // total_ventas INT NULL
    private string $notas = '';        // notas        VARCHAR(255) NOT NULL, admite ''
    private string $fechaPub = '';     // fecha_pub    DATETIME NOT NULL ('Y-m-d H:i:s')
    private string $contrato = '';     // contrato     VARCHAR(1) NOT NULL

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Devuelve todos los títulos ordenados por nombre, con el nombre del publicador.
     * LEFT JOIN: un título con un id_pub inexistente aparece con nombre_pub = null.
     */
    public function getAll(): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.id_titulo, t.titulo, t.tipo, t.id_pub, p.nombre_pub,
                    t.precio, t.avance, t.total_ventas, t.notas, t.fecha_pub, t.contrato
             FROM titulos t
             LEFT JOIN publicadores p ON p.id_pub = t.id_pub
             ORDER BY t.titulo'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Devuelve un título por su identificador, o null si no existe.
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_titulo, titulo, tipo, id_pub, precio, avance, total_ventas, notas, fecha_pub, contrato
             FROM titulos
             WHERE id_titulo = :id_titulo'
        );
        $stmt->execute([':id_titulo' => $id]);
        $titulo = $stmt->fetch();

        return $titulo === false ? null : $titulo;
    }

    /**
     * Inserta un título nuevo. El id_titulo se recibe en $data (no es AUTO_INCREMENT).
     */
    public function create(array $data): bool
    {
        $this->setData($data['id_titulo'] ?? '', $data);

        $stmt = $this->db->prepare(
            'INSERT INTO titulos (id_titulo, titulo, tipo, id_pub, precio, avance, total_ventas, notas, fecha_pub, contrato)
             VALUES (:id_titulo, :titulo, :tipo, :id_pub, :precio, :avance, :total_ventas, :notas, :fecha_pub, :contrato)'
        );

        return $stmt->execute($this->toParams());
    }

    /**
     * Actualiza los datos de un título (incluido el publicador). La clave primaria no se modifica.
     * Guardar los mismos datos no se considera un error.
     */
    public function update(string $id, array $data): bool
    {
        $this->setData($id, $data);

        $stmt = $this->db->prepare(
            'UPDATE titulos
             SET titulo = :titulo,
                 tipo = :tipo,
                 id_pub = :id_pub,
                 precio = :precio,
                 avance = :avance,
                 total_ventas = :total_ventas,
                 notas = :notas,
                 fecha_pub = :fecha_pub,
                 contrato = :contrato
             WHERE id_titulo = :id_titulo'
        );

        return $stmt->execute($this->toParams());
    }

    /**
     * Elimina un título si existe y no tiene referencias en otras tablas.
     * Devuelve false si no existe, si tiene referencias o si no se eliminó ninguna fila.
     */
    public function delete(string $id): bool
    {
        if (!$this->exists($id) || $this->hasReferences($id)) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM titulos WHERE id_titulo = :id_titulo');
        $stmt->execute([':id_titulo' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Indica si existe un título con ese identificador.
     */
    public function exists(string $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM titulos WHERE id_titulo = :id_titulo');
        $stmt->execute([':id_titulo' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Indica si el título tiene registros asociados en detalle_venta, titulo_autor o derechos.
     * Es necesario porque las tablas son MyISAM y no tienen claves foráneas.
     */
    public function hasReferences(string $id): bool
    {
        $stmt = $this->db->prepare(
            'SELECT
                EXISTS(SELECT 1 FROM detalle_venta WHERE id_titulo = :id_detalle)
                OR EXISTS(SELECT 1 FROM titulo_autor WHERE id_titulo = :id_autor)
                OR EXISTS(SELECT 1 FROM derechos WHERE id_titulo = :id_derechos)'
        );
        $stmt->execute([
            ':id_detalle' => $id,
            ':id_autor' => $id,
            ':id_derechos' => $id,
        ]);

        return (int) $stmt->fetchColumn() === 1;
    }

    /**
     * Asigna a las propiedades el identificador y los datos recibidos.
     * No convierte tipos: los campos numéricos ausentes quedan en null.
     */
    private function setData(string $id, array $data): void
    {
        $this->idTitulo = $id;
        $this->titulo = $data['titulo'] ?? '';
        $this->tipo = $data['tipo'] ?? '';
        $this->idPub = $data['id_pub'] ?? '';
        $this->precio = $data['precio'] ?? null;
        $this->avance = $data['avance'] ?? null;
        $this->totalVentas = $data['total_ventas'] ?? null;
        $this->notas = $data['notas'] ?? '';
        $this->fechaPub = $data['fecha_pub'] ?? '';
        $this->contrato = $data['contrato'] ?? '';
    }

    /**
     * Devuelve las propiedades como parámetros nombrados de PDO (null se guarda como NULL).
     */
    private function toParams(): array
    {
        return [
            ':id_titulo' => $this->idTitulo,
            ':titulo' => $this->titulo,
            ':tipo' => $this->tipo,
            ':id_pub' => $this->idPub,
            ':precio' => $this->doubleParam($this->precio),
            ':avance' => $this->doubleParam($this->avance),
            ':total_ventas' => $this->totalVentas,
            ':notas' => $this->notas,
            ':fecha_pub' => $this->fechaPub,
            ':contrato' => $this->contrato,
        ];
    }

    /**
     * Convierte un DOUBLE en el texto que se envía a MySQL sin perder precisión.
     * PDO convierte los float a texto con el ajuste `precision` de PHP (14 cifras), que redondea
     * valores como 0.30000000000000004 a 0.3. Con 17 cifras significativas el valor llega exacto.
     * %h (PHP 8) usa siempre el punto decimal; %g dependería de la configuración regional (LC_NUMERIC).
     */
    private function doubleParam(?float $value): ?string
    {
        return $value === null ? null : sprintf('%.17h', $value);
    }
}
