<?php

abstract class Model
{
    protected $db;
    protected $conn;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->conn = $this->db->getConnection();
    }

    protected function fetchAll($sql, $types = '', ...$params)
    {
        return $this->db->fetchAll($sql, $types, ...$params);
    }

    protected function fetchOne($sql, $types = '', ...$params)
    {
        return $this->db->fetchOne($sql, $types, ...$params);
    }

    protected function execute($sql, $types = '', ...$params)
    {
        return $this->db->execute($sql, $types, ...$params);
    }

    protected function begin()
    {
        $this->db->begin();
    }

    protected function commit()
    {
        $this->db->commit();
    }

    protected function rollBack()
    {
        $this->db->rollBack();
    }

    protected function insertId()
    {
        return $this->db->insertId();
    }
}
