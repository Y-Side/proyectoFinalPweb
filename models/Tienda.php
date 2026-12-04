<?php

declare(strict_types=1);

/**
 * Modelo de la tabla `tiendas`.
 *
 * Recibe la conexión PDO en el constructor y realiza las operaciones CRUD
 * con consultas preparadas. Las validaciones de formularios se hacen en
 * TiendaController; las excepciones de PDO se propagan.
 */
class Tienda
{
    private PDO $db;

    // Columnas de la tabla tiendas (todas VARCHAR NOT NULL).
    private string $idTienda = '';      // id_tienda     VARCHAR(4), clave primaria manual
    private string $nombreTienda = '';  // nombre_tienda VARCHAR(40)
    private string $direccTienda = '';  // direcc_tienda VARCHAR(40)
    private string $ciudad = '';        // ciudad        VARCHAR(15)
    private string $estado = '';        // estado        VARCHAR(2)
    private string $pais = '';          // pais          VARCHAR(3)
    private string $codPostal = '';     // cod_postal    VARCHAR(5)
    private string $terminos = '';      // terminos      VARCHAR(6)

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Devuelve todas las tiendas ordenadas por nombre.
     */
    public function getAll(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_tienda, nombre_tienda, direcc_tienda, ciudad, estado, pais, cod_postal, terminos
             FROM tiendas
             ORDER BY nombre_tienda'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Devuelve una tienda por su identificador, o null si no existe.
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_tienda, nombre_tienda, direcc_tienda, ciudad, estado, pais, cod_postal, terminos
             FROM tiendas
             WHERE id_tienda = :id_tienda'
        );
        $stmt->execute([':id_tienda' => $id]);
        $tienda = $stmt->fetch();

        return $tienda === false ? null : $tienda;
    }

    /**
     * Inserta una tienda nueva. El id_tienda se recibe en $data (no es AUTO_INCREMENT).
     */
    public function create(array $data): bool
    {
        $this->setData((string) ($data['id_tienda'] ?? ''), $data);

        $stmt = $this->db->prepare(
            'INSERT INTO tiendas (id_tienda, nombre_tienda, direcc_tienda, ciudad, estado, pais, cod_postal, terminos)
             VALUES (:id_tienda, :nombre_tienda, :direcc_tienda, :ciudad, :estado, :pais, :cod_postal, :terminos)'
        );

        return $stmt->execute($this->toParams());
    }

    /**
     * Actualiza los datos de una tienda. La clave primaria no se modifica.
     * Guardar los mismos datos no se considera un error.
     */
    public function update(string $id, array $data): bool
    {
        $this->setData($id, $data);

        $stmt = $this->db->prepare(
            'UPDATE tiendas
             SET nombre_tienda = :nombre_tienda,
                 direcc_tienda = :direcc_tienda,
                 ciudad = :ciudad,
                 estado = :estado,
                 pais = :pais,
                 cod_postal = :cod_postal,
                 terminos = :terminos
             WHERE id_tienda = :id_tienda'
        );

        return $stmt->execute($this->toParams());
    }

    /**
     * Elimina una tienda si existe y no tiene referencias en otras tablas.
     * Devuelve false si no existe o si tiene referencias.
     */
    public function delete(string $id): bool
    {
        if (!$this->exists($id) || $this->hasReferences($id)) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM tiendas WHERE id_tienda = :id_tienda');
        $stmt->execute([':id_tienda' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Indica si existe una tienda con ese identificador.
     */
    public function exists(string $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tiendas WHERE id_tienda = :id_tienda');
        $stmt->execute([':id_tienda' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Indica si la tienda tiene registros asociados en ventas, descuento o detalle_venta.
     * Es necesario porque las tablas son MyISAM y no tienen claves foráneas.
     */
    public function hasReferences(string $id): bool
    {
        $stmt = $this->db->prepare(
            'SELECT
                EXISTS(SELECT 1 FROM ventas WHERE id_tienda = :id_ventas)
                OR EXISTS(SELECT 1 FROM descuento WHERE id_tienda = :id_descuento)
                OR EXISTS(SELECT 1 FROM detalle_venta WHERE id_tienda = :id_detalle)'
        );
        $stmt->execute([
            ':id_ventas' => $id,
            ':id_descuento' => $id,
            ':id_detalle' => $id,
        ]);

        return (int) $stmt->fetchColumn() === 1;
    }

    /**
     * Asigna a las propiedades el identificador y los datos recibidos.
     */
    private function setData(string $id, array $data): void
    {
        $this->idTienda = $id;
        $this->nombreTienda = (string) ($data['nombre_tienda'] ?? '');
        $this->direccTienda = (string) ($data['direcc_tienda'] ?? '');
        $this->ciudad = (string) ($data['ciudad'] ?? '');
        $this->estado = (string) ($data['estado'] ?? '');
        $this->pais = (string) ($data['pais'] ?? '');
        $this->codPostal = (string) ($data['cod_postal'] ?? '');
        $this->terminos = (string) ($data['terminos'] ?? '');
    }

    /**
     * Devuelve las propiedades como parámetros nombrados de PDO.
     */
    private function toParams(): array
    {
        return [
            ':id_tienda' => $this->idTienda,
            ':nombre_tienda' => $this->nombreTienda,
            ':direcc_tienda' => $this->direccTienda,
            ':ciudad' => $this->ciudad,
            ':estado' => $this->estado,
            ':pais' => $this->pais,
            ':cod_postal' => $this->codPostal,
            ':terminos' => $this->terminos,
        ];
    }
}
