<?php
class Conexion {
    public static function conectar() {
        $host = "localhost";
        $port = "5432";
        $dbname = "ciepe3";
        $user = "postgres";
        $password = "12345678";

        $conn_string = "host=$host port=$port dbname=$dbname user=$user password=$password";
        $conn = pg_connect($conn_string);

        if (!$conn) {
            die("Error de conexión a la base de datos PostgreSQL.");
        }

        return $conn;
    }
}
?>
	