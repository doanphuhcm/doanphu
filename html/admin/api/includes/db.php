<?php
/**
 * Simple PDO database wrapper used by the admin module.
 */
class Database
{
    /** @var \PDO */
    protected $pdo;

    /**
     * Build database connection using environment variables.
     */
    public function __construct()
    {
        $dsn = getenv('DB_DSN') ?: sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_NAME') ?: 'doanphu'
        );
        $username = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: '';
        $options = [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $this->pdo = new \PDO($dsn, $username, $password, $options);
    }

    /**
     * Execute a SQL query and return the PDOStatement instance.
     */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch associative array results.
     *
     * @param string $sql
     * @param int    $fetch_type 0 => all rows, 1 => single row.
     */
    public function fetch_assoc(string $sql, int $fetch_type = 0, array $params = [])
    {
        $stmt = $this->query($sql, $params);
        if (1 === $fetch_type) {
            return $stmt->fetch();
        }
        return $stmt->fetchAll();
    }

    /**
     * Count number of rows returned by a query.
     */
    public function num_rows(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Insert helper returning last insert id.
     */
    public function insert(string $sql, array $params = []): int
    {
        $this->query($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update/delete helper returning affected rows.
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }
}
