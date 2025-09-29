<?php
    //Deklarasi variable server
    $servername="localhost";
    $username="root";
    $password="root";
    $dbname="db_lazisnu";

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    //membuat Koneksi
    try{
        $conn=new mysqli($servername,$username,$password,$dbname);
        //echo "Connect Sukses";
    }catch(mysqli_sql_exception $e){
        die("Koneksi gagal: " . $e->getmessage());
    };
?>