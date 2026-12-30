<?php
$host = "localhost";
$username = "root";
$password = ""; // Leave blank for default XAMPP setup
$database = "inventory_management_system";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

if (!function_exists('format_inr')) {
    function format_inr($amount)
    {
        $formatted = number_format((float) $amount, 2, '.', '');
        [$integer, $decimal] = explode('.', $formatted, 2);

        if (strlen($integer) > 3) {
            $last_three = substr($integer, -3);
            $remaining = substr($integer, 0, -3);
            $integer = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining) . ',' . $last_three;
        }

        return $integer . '.' . $decimal;
    }
}
?>
