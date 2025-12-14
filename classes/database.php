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
        $this->conn = new PDO(
            "mysql:host=$this->host;dbname=$this->dbname",
            $this->username,
            $this->password
        );

        return $this->conn;
    }
}
