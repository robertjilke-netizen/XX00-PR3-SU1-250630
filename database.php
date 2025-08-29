<?php
// config/database.php - MySQL Datenbankverbindung
//Robert Jilke, XX00-PR3-SU1-250630, 29.08.2025
class Database {
    private $host = 'localhost';
    private $db_name = 'tierfutter_db';
    private $username = 'root';  // Standard XAMPP MySQL User
    private $password = '';      // Standard XAMPP MySQL Passwort (leer)
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            throw new Exception("Verbindungsfehler: " . $exception->getMessage());
        }

        return $this->conn;
    }
}
?>