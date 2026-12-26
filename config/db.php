$flags = MYSQLI_CLIENT_SSL;
if ($sslCa !== '' && is_file($sslCa)) {
    $conn->ssl_set(null, null, $sslCa, null, null);
} elseif (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
    $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
}

if (!$conn->real_connect($host, $user, $pass, $db, $port, null, $flags)) {
    error_log('BrgySync DB connection error: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection failed.');
}