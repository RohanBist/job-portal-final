<?php
class Database
{
    private $_connect = null;
    private static $_instance;

    public function __construct()
    {
        $this->openConnection();
    }

    // Errors are thrown, so the global handler logs them and shows a friendly page
    private function openConnection()
    {
        try {
            $this->_connect = new PDO(
                'mysql:host=' . Config::get('database/host') . ';dbname=' . Config::get('database/name'),
                Config::get('database/username'),
                Config::get('database/password')
            );
            $this->_connect->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage());
        }
    }

    public function insert($table, $data = array())
    {
        if (empty($table) || empty($data)) {
            return false;
        }

        $fields = implode(',', array_keys($data));
        $placeholders = implode(',', array_fill(0, count($data), '?'));

        $stmt = $this->_connect->prepare("INSERT INTO $table ($fields) VALUES ($placeholders)");

        return $stmt->execute(array_values($data)) ? $this->_connect->lastInsertId() : false;
    }

    public function select($table, $column = "*", $criteria = "", $value = array(), $clause = "")
    {
        if (empty($table)) return false;

        $sql = "SELECT " . $column . " FROM " . $table;
        if (!empty($criteria)) $sql .= " WHERE " . $criteria;
        if (!empty($clause)) $sql .= " " . $clause;

        $stmt = $this->_connect->prepare($sql);

        return $stmt->execute($value) ? $stmt->fetchAll(PDO::FETCH_CLASS) : false;
    }

    public function count($table = "", $criteria = "", $value = array())
    {
        if (empty($table)) throw new Exception("Error Processing Request");

        $sql = "SELECT count(*) FROM " . $table;
        if (!empty($criteria) && !empty($value)) $sql .= " WHERE " . $criteria;

        $stmt = $this->_connect->prepare($sql);
        if (!$stmt->execute($value)) return false;

        return $stmt->fetchAll(PDO::FETCH_COLUMN)[0];
    }

    public function update($table, $data = array(), $criteria = "", $value = array())
    {
        if (empty($table) || empty($data) || empty($criteria) || empty($value)) return false;

        $sql = "UPDATE " . $table . " SET " . implode('= ?,', array_keys($data)) . " = ? WHERE " . $criteria;

        $this->_connect->prepare($sql)->execute(array_merge(array_values($data), $value));
        return true;
    }

    public function delete($table, $criteria, $value = array())
    {
        if (empty($table) || empty($criteria)) return false;

        $this->_connect->prepare("DELETE FROM " . $table . " WHERE " . $criteria)->execute($value);
        return true;
    }

    // Kept for older callers; same as delete()
    public function debugDelete($table, $criteria, $value = array())
    {
        return $this->delete($table, $criteria, $value);
    }

    // All-or-nothing saves (tables must use InnoDB)
    public function beginTransaction() { return $this->_connect->beginTransaction(); }
    public function commit() { return $this->_connect->commit(); }
    public function rollBack() { return $this->_connect->inTransaction() && $this->_connect->rollBack(); }

    public static function instantiate()
    {
        if (!isset(self::$_instance)) {
            self::$_instance = new Database();
        }
        return self::$_instance;
    }
}