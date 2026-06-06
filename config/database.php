<?php

class Database
{
    private $host = "localhost";
    private $db_name = "student_management_system";
    private $username = "root";
    private $password = "";

    public $conn;

    public function connect()
    {
        $this->conn = null;

        try {

            $this->conn = new mysqli(
                $this->host,
                $this->username,
                $this->password,
                $this->db_name
            );

            if ($this->conn->connect_error) {
                die("Connection Failed: " . $this->conn->connect_error);
            }
        } catch (Exception $e) {

            echo "Database Error: " . $e->getMessage();
        }

        return $this->conn;
    }
}
