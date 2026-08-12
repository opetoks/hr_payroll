<?php

class Database
{
    private string $host;
    private string $user;
    private string $pass;
    private string $dbname;
    private ?PDO $conn = null;
    private ?string $error = null;
    private ?PDOStatement $stmt = null;

    public function __construct(string $host, string $user, string $pass, string $dbname)
    {
        $this->host = $host;
        $this->user = $user;
        $this->pass = $pass;
        $this->dbname = $dbname;

        $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->dbname . ';charset=utf8mb4';
        $options = array(
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        );

        try {
            $this->conn = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function isConnected(): bool
    {
        return $this->conn instanceof PDO;
    }

    public function getConnection(): ?PDO
    {
        return $this->conn;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function query(string $query): void
    {
        if (!$this->conn) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->stmt = $this->conn->prepare($query);
    }

    public function bind(string $param, mixed $value, ?int $type = null): void
    {
        if (!$this->stmt) {
            throw new RuntimeException('No prepared statement is available for binding.');
        }

        if ($type === null) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }

        $this->stmt->bindValue($param, $value, $type);
    }

    public function execute(): bool
    {
        if (!$this->stmt) {
            throw new RuntimeException('No prepared statement is available for execution.');
        }

        return $this->stmt->execute();
    }

    public function resultSet(): array
    {
        ini_set('memory_limit', '256M');
        $this->execute();

        return $this->stmt ? $this->stmt->fetchAll() : array();
    }

    public function single(): array|false
    {
        $this->execute();

        return $this->stmt ? $this->stmt->fetch() : false;
    }

    public function rowCount(): int
    {
        return $this->stmt ? $this->stmt->rowCount() : 0;
    }

    public function lastInsertId(): string|false
    {
        return $this->conn ? $this->conn->lastInsertId() : false;
    }

    public function beginTransaction(): bool
    {
        return $this->conn ? $this->conn->beginTransaction() : false;
    }

    public function inTransaction(): bool
    {
        return $this->conn ? $this->conn->inTransaction() : false;
    }

    public function endTransaction(): bool
    {
        if ($this->conn && $this->conn->inTransaction()) {
            return $this->conn->commit();
        }

        return false;
    }

    public function cancelTransaction(): bool
    {
        if ($this->conn && $this->conn->inTransaction()) {
            return $this->conn->rollBack();
        }

        return false;
    }

    public function commit(): bool
    {
        if ($this->conn && $this->conn->inTransaction()) {
            return $this->conn->commit();
        }

        return false;
    }

    public function rollBack(): bool
    {
        if ($this->conn && $this->conn->inTransaction()) {
            return $this->conn->rollBack();
        }

        return false;
    }

    public function getLastError(): array
    {
        return $this->conn ? $this->conn->errorInfo() : array($this->error);
    }

    public function rawPrepare(string $sql): PDOStatement
    {
        if (!$this->conn) {
            throw new RuntimeException('Database connection is not available.');
        }

        return $this->conn->prepare($sql);
    }
}
