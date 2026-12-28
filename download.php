<?php
$f = basename($_GET['f'] ?? '');
$file = 'assets/uploads/'.$f;
if(!preg_match('/\.(pdf|docx?)$/i',$f) || !is_file($file)){ http_response_code(404); exit('File tidak ditemukan'); }
header('Content-Type: application/octet-stream');
header('Content-Length: '.filesize($file));
header('Content-Disposition: attachment; filename="'.preg_replace('/^\d+_|"/','',$f).'"');
readfile($file);
