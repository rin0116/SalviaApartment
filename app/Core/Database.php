<?php

final class Database
{
    private static $instance = null;
    private $config;
    private $connection;
    private $lastInsertId = 0;
    private $lastAffectedRows = 0;

    private function __construct(array $config)
    {
        $this->config = $config;
        $this->connect();
    }

    public static function getInstance(array $config = null)
    {
        if (self::$instance === null) {
            if ($config === null) {
                $config = require dirname(dirname(__DIR__)) . '/config/app.php';
            }

            self::$instance = new self($config);
        }

        return self::$instance;
    }

    public function getConnection()
    {
        if (!$this->connection || !@$this->connection->ping()) {
            $this->connect();
        }

        return $this->connection;
    }

    public function prepare($sql)
    {
        $stmt = $this->getConnection()->prepare($sql);

        if (!$stmt) {
            error_log('Database prepare failed: ' . $this->getConnection()->error);
            throw new RuntimeException('The requested operation could not be completed.');
        }

        return $stmt;
    }

    public function execute($sql, $types = '', ...$params)
    {
        $stmt = $this->prepare($sql);

        if ($params) {
            $refs = [];
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key];
            }
            array_unshift($refs, $types);

            if (!call_user_func_array([$stmt, 'bind_param'], $refs)) {
                $stmt->close();
                throw new RuntimeException('The requested operation could not be completed.');
            }
        }

        if (!$stmt->execute()) {
            error_log('Database execute failed: ' . $stmt->error);
            $stmt->close();
            throw new RuntimeException('The requested operation could not be completed.');
        }

        $this->lastInsertId = (int) $this->connection->insert_id;
        $this->lastAffectedRows = (int) $this->connection->affected_rows;

        return $stmt;
    }

    public function fetchAll($sql, $types = '', ...$params)
    {
        $stmt = $this->execute($sql, $types, ...$params);
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        return $rows;
    }

    public function fetchOne($sql, $types = '', ...$params)
    {
        $stmt = $this->execute($sql, $types, ...$params);
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return $row;
    }

    public function begin()
    {
        if (!$this->getConnection()->begin_transaction()) {
            throw new RuntimeException('The requested operation could not be started.');
        }
    }

    public function commit()
    {
        if (!$this->getConnection()->commit()) {
            throw new RuntimeException('The requested operation could not be saved.');
        }
    }

    public function rollBack()
    {
        $this->getConnection()->rollback();
    }

    public function insertId()
    {
        return $this->lastInsertId;
    }

    public function affectedRows()
    {
        return $this->lastAffectedRows;
    }

    private function connect()
    {
        mysqli_report(MYSQLI_REPORT_OFF);

        $db = $this->config['db'];
        $connection = new mysqli(
            $db['host'],
            $db['username'],
            $db['password'],
            $db['database'],
            $db['port']
        );

        if ($connection->connect_errno) {
            error_log('Database connection failed: ' . $connection->connect_error);
            throw new RuntimeException('Database connection failed. Please try again later.');
        }

        if (!$connection->set_charset($db['charset'])) {
            error_log('Database charset failed: ' . $connection->error);
            throw new RuntimeException('Database connection could not be configured.');
        }

        $this->connection = $connection;
    }

    private function __clone()
    {
    }

    public function __wakeup()
    {
        throw new RuntimeException('Cannot unserialize singleton.');
    }
}
