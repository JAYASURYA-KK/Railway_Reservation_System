<?php
$host = getenv("DB_HOST");
$user = getenv("DB_USER");
$pass = getenv("DB_PASS");
$db   = getenv("DB_NAME");
$port = (int) (getenv("DB_PORT") ?: 4000);

// System CA bundle on Debian/Ubuntu (php:8.2-apache on Render)
$ca_path = getenv("DB_SSL_CA") ?: "/etc/ssl/certs/ca-certificates.crt";

// Initialize connection
$conn = mysqli_init();

// Configure TLS/SSL for TiDB Cloud Starter
if (file_exists($ca_path)) {
    mysqli_options($conn, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
    mysqli_ssl_set($conn, NULL, NULL, $ca_path, NULL, NULL);
} else {
    mysqli_ssl_set($conn, NULL, NULL, NULL, NULL, NULL);
}

// Connect securely
if (!mysqli_real_connect($conn, $host, $user, $pass, $db, $port, NULL, MYSQLI_CLIENT_SSL)) {
    error_log("Database connection failed: " . mysqli_connect_error());
    http_response_code(500);
    die("Database connection failed. Please try again later.");
}

mysqli_set_charset($conn, "utf8mb4");

// optional cleanup
unset($host, $user, $pass, $db, $port, $ca_path);
?>