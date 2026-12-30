<?php
require_once __DIR__.'/db_connect.php';

$doc = my_document($conn, 'id = ?', (int)($_GET['id'] ?? 0));
if(!$doc){
    echo '<div class="col-lg-12"><div class="alert alert-warning">Dokumen tidak ditemukan.</div></div>';
    return;
}
$id = $doc['id'];
$ftitle = $doc['title'];
$name = $doc['name'];
$nomor = $doc['nomor'];
$bidang = $doc['bidang'];
$description = $doc['description'];
$file_json = $doc['file_json'];
$year = $doc['year'];
$category = $doc['category'];
include 'new_document.php';
