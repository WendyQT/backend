<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "sendik";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Database: $database</h2>";

// Cek tabel permohonan
echo "<h3>Struktur tabel permohonan:</h3>";
$result = $conn->query("DESCRIBE permohonan");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
while($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Cek tabel permohonan_barang
echo "<h3>Struktur tabel permohonan_barang:</h3>";
$result2 = $conn->query("DESCRIBE permohonan_barang");
if ($result2 && $result2->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while($row = $result2->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>Tabel permohonan_barang tidak ditemukan!</p>";
}

// Cek data di tabel permohonan
echo "<h3>Data di tabel permohonan:</h3>";
$result3 = $conn->query("SELECT * FROM permohonan LIMIT 5");
if ($result3 && $result3->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr>";
    while($field = $result3->fetch_field()) {
        echo "<th>" . $field->name . "</th>";
    }
    echo "</tr>";
    while($row = $result3->fetch_assoc()) {
        echo "<tr>";
        foreach($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>Tidak ada data di tabel permohonan!</p>";
}

// Cek data di tabel permohonan_barang
echo "<h3>Data di tabel permohonan_barang:</h3>";
$result4 = $conn->query("SELECT * FROM permohonan_barang LIMIT 5");
if ($result4 && $result4->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr>";
    while($field = $result4->fetch_field()) {
        echo "<th>" . $field->name . "</th>";
    }
    echo "</tr>";
    while($row = $result4->fetch_assoc()) {
        echo "<tr>";
        foreach($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:orange'>Tabel permohonan_barang ada tapi tidak ada data atau tabel tidak memiliki kolom yang sesuai!</p>";
}

$conn->close();
?>