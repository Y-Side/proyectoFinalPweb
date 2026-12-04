<?php

declare(strict_types=1);

/**
 * Modelo de la tabla `publicadores` (solo consulta).
 *
 * Se usa para cargar el selector de publicadores en los formularios de títulos
 * y para comprobar que el publicador elegido existe. Recibe la conexión PDO en
 * el constructor; las excepciones de PDO se propagan.
 */
class Publicador
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Devuelve todos los publicadores ordenados por nombre.
     */
    public function getAll(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_pub, nombre_pub, ciudad, estado
             FROM publicadores
             ORDER BY nombre_pub'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Devuelve un publicador por su identificador, o null si no existe.
     */
    public function getById(string $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_pub, nombre_pub, ciudad, estado
             FROM publicadores
             WHERE id_pub = :id_pub'
        );
        $stmt->execute([':id_pub' => $id]);
        $publicador = $stmt->fetch();

        return $publicador === false ? null : $publicador;
    }
}
