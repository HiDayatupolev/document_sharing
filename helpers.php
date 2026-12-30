<?php
// Fungsi bantu yang dipakai di seluruh aplikasi

function start_session(){
	if(session_status() === PHP_SESSION_ACTIVE) return;
	session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax']);
	session_start();
}

// Amankan teks sebelum ditampilkan di HTML
function e($s){
	return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Nama bidang: ubah di sini, otomatis berlaku di menu, form, daftar, dan dashboard
function bidang_list(){
	return [1=>'Bidang 1', 2=>'Bidang 2', 3=>'Bidang 3', 4=>'Bidang 4'];
}

function bidang_name($id){
	return bidang_list()[(int)$id] ?? '-';
}

// Database lama belum punya kolom nomor dan bidang: tambahkan otomatis
function upgrade_schema($conn){
	static $done = false;
	if($done) return;
	$done = true;
	$res = $conn->query("SHOW COLUMNS FROM documents");
	if(!$res) return;
	$columns = array_column($res->fetch_all(MYSQLI_ASSOC), 'Field');
	if(!in_array('nomor', $columns)) $conn->query("ALTER TABLE documents ADD nomor varchar(100) NOT NULL DEFAULT ''");
	if(!in_array('bidang', $columns)) $conn->query("ALTER TABLE documents ADD bidang tinyint(1) NOT NULL DEFAULT 0");
}

function is_admin(){
	return ($_SESSION['login_type'] ?? 0) == 1;
}

// Jalankan query dengan parameter (mencegah SQL injection)
function db_run($conn, $sql, $params = []){
	$st = $conn->prepare($sql);
	if(!$st) return false;
	if($params) $st->bind_param(str_repeat('s', count($params)), ...$params);
	if(!$st->execute()) return false;
	$res = $st->get_result();
	return $res === false ? true : $res;
}

// Dokumen yang boleh diakses pengguna yang sedang login (admin: semua)
function my_document($conn, $where, $value){
	if(empty($_SESSION['login_id'])) return null;
	$sql = "SELECT * FROM documents WHERE $where";
	$params = [$value];
	if(!is_admin()){
		$sql .= " AND user_id = ?";
		$params[] = $_SESSION['login_id'];
	}
	$res = db_run($conn, $sql, $params);
	return $res ? $res->fetch_assoc() : null;
}

function upload_dir(){
	$dir = __DIR__.'/assets/uploads/';
	if(!is_dir($dir)) @mkdir($dir, 0755, true);
	// Dokumen hanya boleh diambil lewat download.php
	if(is_dir($dir) && !is_file($dir.'.htaccess')){
		@file_put_contents($dir.'.htaccess',
			"Options -Indexes\n<FilesMatch \"(?i)\\.(pdf|docx?|php[0-9]?|phtml|phar)$\">\n\tRequire all denied\n</FilesMatch>\n");
	}
	return $dir;
}

// Kunci rahasia untuk link berbagi, dibuat otomatis sekali saja
function share_secret(){
	$file = upload_dir().'_secret.php';
	if(!is_file($file))
		@file_put_contents($file, "<?php return '".bin2hex(random_bytes(32))."';\n", LOCK_EX);
	$secret = is_file($file) ? include $file : '';
	if(!is_string($secret) || strlen($secret) < 32){
		http_response_code(500);
		exit('Folder assets/uploads tidak bisa ditulisi.');
	}
	return $secret;
}

// Token berbagi: tidak bisa ditebak seperti md5(id)
function share_token($id){
	return (int)$id.'-'.substr(hash_hmac('sha256', (string)(int)$id, share_secret()), 0, 32);
}

function share_id($token){
	if(!preg_match('/^(\d+)-[a-f0-9]{32}$/', (string)$token, $m)) return 0;
	return hash_equals(share_token($m[1]), $token) ? (int)$m[1] : 0;
}

// Nama file asli tanpa awalan waktu (contoh: 1700000000_surat_tugas.pdf -> surat_tugas.pdf)
function display_name($file){
	return preg_replace('/^\d+_/', '', $file);
}

// Saring HTML dari editor deskripsi: hanya format teks yang diizinkan
function clean_html($html){
	if(trim((string)$html) === '') return '';
	$allowed = ['p','br','b','strong','i','em','u','s','strike','sup','sub','span','font','div','h1','h2','h3','h4','h5','h6','ol','ul','li','table','thead','tbody','tr','td','th','blockquote','pre','a','hr'];
	$dom = new DOMDocument();
	$prev = libxml_use_internal_errors(true);
	$dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
	libxml_clear_errors();
	libxml_use_internal_errors($prev);
	$root = $dom->getElementsByTagName('div')->item(0);
	if(!$root) return '';
	clean_node($root, $allowed);
	$out = '';
	foreach($root->childNodes as $child) $out .= $dom->saveHTML($child);
	return trim($out);
}

function clean_node($node, $allowed){
	foreach(iterator_to_array($node->childNodes) as $child){
		if($child instanceof DOMText) continue;
		if(!($child instanceof DOMElement)){ $node->removeChild($child); continue; }
		$tag = strtolower($child->nodeName);
		if(in_array($tag, ['script','style','iframe','object','embed','svg','math','template','noscript'])){
			$node->removeChild($child);
			continue;
		}
		clean_node($child, $allowed);
		if(!in_array($tag, $allowed)){
			while($child->firstChild) $node->insertBefore($child->firstChild, $child);
			$node->removeChild($child);
			continue;
		}
		foreach(iterator_to_array($child->attributes) as $attr){
			$name = strtolower($attr->nodeName);
			$value = trim($attr->value);
			$ok = in_array($name, ['colspan','rowspan','color','face','size','class'])
				|| ($name === 'href' && preg_match('#^(https?://|mailto:)#i', $value))
				|| ($name === 'style' && !preg_match('/url\s*\(|expression|position\s*:|\\\\|@import/i', $value));
			if(!$ok) $child->removeAttributeNode($attr);
		}
		if($tag === 'a') $child->setAttribute('rel', 'noopener noreferrer');
	}
}
