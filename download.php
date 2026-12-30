<?php
require_once __DIR__.'/db_connect.php';
start_session();

$f = basename((string)($_GET['f'] ?? ''));
$file = upload_dir().$f;
if(!preg_match('/\.(pdf|docx?)$/i', $f) || !is_file($file)){ http_response_code(404); exit('File tidak ditemukan'); }

// Boleh diunduh oleh: admin, pemilik dokumen, atau pemegang link berbagi
$shared = share_id($_GET['s'] ?? '');
$allowed = false;
$res = db_run($conn, "SELECT id, user_id, file_json FROM documents");
while($res && ($doc = $res->fetch_assoc())){
	if(!in_array($f, json_decode((string)$doc['file_json'], true) ?: [], true)) continue;
	$mine = !empty($_SESSION['login_id']) && (is_admin() || $doc['user_id'] == $_SESSION['login_id']);
	if($mine || $shared == $doc['id']){ $allowed = true; break; }
}
if(!$allowed){ http_response_code(403); exit('Akses ditolak'); }

header('Content-Type: application/octet-stream');
header('X-Content-Type-Options: nosniff');
header('Content-Length: '.filesize($file));
header('Content-Disposition: attachment; filename="'.str_replace(['"',"\r","\n"], '', display_name($f)).'"');
readfile($file);
