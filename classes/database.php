<?php

class Database
{

    private $host = "travelrequestapprovalsystem-travel-72uvpk";
    private $username = "root";
    private $password = "qb1ciuhwr3vk9f1v";
    private $dbname = "travelrequestapprovalsystem";

    protected $conn;

    public function connect()
    {
        try {
            $this->conn = new PDO(
                "mysql:host=$this->host;dbname=$this->dbname",
                $this->username,
                $this->password
            );

            // Set error mode to exception
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            return $this->conn;
        } catch (PDOException $e) {
            // Display error on server
            die("Connection failed: " . $e->getMessage());
        }
    }
}
