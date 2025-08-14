<?php
session_start();
$conn = new mysqli("localhost", "root", "", "ebooking");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["booking_id"])) {
    $id = intval($_POST["booking_id"]);

    // Hapus data berdasarkan ID
    $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: payment.php?msg=deleted");
    } else {
        echo "Gagal menghapus data.";
    }
    $stmt->close();
}
$conn->close();
?>
