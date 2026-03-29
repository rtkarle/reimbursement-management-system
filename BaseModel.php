<?php
/**
 * BaseModel — PDO wrapper with common query helpers.
 * All models extend this to get DB access + safe query methods.
 */
namespace App\Models;

use PDO;

abstract class BaseModel {
    protected PDO $db;

    public function __construct() {
        $this->db = \getDB();
    }

    /** Run a SELECT and return all rows */
    protected function query(string $sql, array $params = []): array {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Run a SELECT and return one row */
    protected function queryOne(string $sql, array $params = []): array|false {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Run a SELECT and return a single scalar value */
    protected function queryScalar(string $sql, array $params = []): mixed {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /** Run INSERT/UPDATE/DELETE, return affected rows */
    protected function execute(string $sql, array $params = []): int {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** Run INSERT, return last insert ID */
    protected function insert(string $sql, array $params = []): int {
        $this->db->prepare($sql)->execute($params);
        return (int)$this->db->lastInsertId();
    }

    protected function beginTransaction(): void  { $this->db->beginTransaction(); }
    protected function commit(): void            { $this->db->commit(); }
    protected function rollback(): void          { $this->db->rollBack(); }
}
