<?php

class Database
{
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private string $charset;
    private ?PDO $pdo = null;

    public function __construct(
        string $host = DB_HOST,
        string $dbName = DB_NAME,
        string $username = DB_USER,
        string $password = DB_PASS,
        string $charset = DB_CHARSET
    ) {
        $this->host = $host;
        $this->dbName = $dbName;
        $this->username = $username;
        $this->password = $password;
        $this->charset = $charset;
    }

    public function getConnection(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset={$this->charset}";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $ex) {

            error_log('Database connection error: ' . $ex->getMessage());
            http_response_code(500);
            die(
                '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Error</title>' .
                '<style>body{font-family:sans-serif;max-width:600px;margin:60px auto;padding:20px;line-height:1.5;color:#1f2937;}' .
                '.box{background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:20px;}' .
                'code{background:#f3f4f6;padding:2px 6px;border-radius:4px;}</style></head><body>' .
                '<div class="box"><h2>Could not connect to the database</h2>' .
                '<p>Please make sure MySQL is running, <code>sql/database.sql</code> has been imported, ' .
                'and your credentials in <code>config/config.php</code> are correct.</p></div></body></html>'
            );
        }

        return $this->pdo;
    }
}
