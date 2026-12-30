<?php
require_once __DIR__.'/helpers.php';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', getenv('DB_NAME') ?: 'odss_db');
if($conn->connect_errno){
	http_response_code(500);
	exit('Tidak bisa terhubung ke database. Pastikan MySQL menyala dan database odss_db sudah diimpor.');
}
$conn->set_charset('utf8mb4');
upgrade_schema($conn);
