<?php
session_start();
include 'db.php';
$conn = connect_db();

if (isset($_GET['id'])) {
    $idTicket = $_GET['id'];
    
    // تأكد أن سمية الـ function هي اللي عندك في db.php
    // وضروري تصيفط $conn حيت الـ functions ديالك كيحتاجوه
    if (deleteTicket($conn, $idTicket)) {
        // فاش كتمسح بنجاح، العداد غاينقص أوتوماتيكياً
        header("Location: selection_service.php?status=deleted");
    } else {
        echo "Erreur lors de l'annulation";
    }
}
?>