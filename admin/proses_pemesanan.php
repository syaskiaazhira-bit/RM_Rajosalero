<?php

require_once "admin/database.php";


if($_SERVER['REQUEST_METHOD'] != 'POST'){
    header("Location:index.php");
    exit;
}


// DATA CUSTOMER

$nama = $_POST['nama_pelanggan'];
$hp = $_POST['nomor_hp'];
$alamat = $_POST['alamat'];
$total = $_POST['total_harga'];
$metode = $_POST['metode_pembayaran'];


// SIMPAN PESANAN UTAMA

$query = mysqli_query(
$conn,

"INSERT INTO pesanan
(
nama_pelanggan,
nomor_hp,
alamat,
total_harga,
status,
metode_pembayaran
)

VALUES

(
'$nama',
'$hp',
'$alamat',
'$total',
'Menunggu',
'$metode'
)"

);



if($query){


    // ambil id pesanan terakhir

    $pesanan_id = mysqli_insert_id($conn);



    // ambil data item dari javascript

    $items = json_decode($_POST['items'], true);



    foreach($items as $item){


        $nama_menu = $item['nama'];
        $harga = $item['harga'];
        $jumlah = $item['jumlah'];

        $subtotal = $harga * $jumlah;



        mysqli_query(

        $conn,

        "INSERT INTO detail_pesanan

        (
        pesanan_id,
        nama_menu,
        harga,
        jumlah,
        subtotal
        )

        VALUES

        (
        '$pesanan_id',
        '$nama_menu',
        '$harga',
        '$jumlah',
        '$subtotal'
        )"

        );

    }



    echo "
    <script>
    alert('Pesanan berhasil dibuat');
    window.location='index.php';
    </script>
    ";



}else{


    echo mysqli_error($conn);


}


?>