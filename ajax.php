<?php
ob_start();
$action = $_GET['action'];
include 'admin_class.php';
$crud = new Action();
if($action == 'login'){
	$login = $crud->login();
	if($login)
		echo $login;
}
if($action == 'logout'){
	$logout = $crud->logout();
	if($logout)
		echo $logout;
}
if($action == 'save_user'){
	$save = $crud->save_user();
	if($save)
		echo $save;
}
if($action == 'update_user'){
	$save = $crud->update_user();
	if($save)
		echo $save;
}
if($action == 'upload_file'){
	$save = $crud->upload_file();
	if($save)
		echo $save;
	// var_dump($_FILES);
}
if($action == 'remove_file'){
	$delete = $crud->remove_file();
	if($delete)
		echo $delete;
}

if($action == 'save_upload'){
	$save = $crud->save_upload();
	if($save)
		echo $save;
}
if($action == 'delete_file'){
	$delete = $crud->delete_file();
	if($delete)
		echo $delete;
}
if($action == 'delete_user'){
	$save = $crud->delete_user();
	if($save)
		echo $save;
}

function save_upload(){
    ob_start(); // Start output buffering to capture any unintended output
    extract($_POST);

    // Validate inputs
    if (empty($title) || empty($description) || empty($name) || empty($year) || empty($category)) {
        ob_end_clean();
        return json_encode(['error' => 'All fields are required']);
    }

    // Sanitize inputs
    $title = $this->db->real_escape_string($title);
    $description = htmlentities(str_replace("'", "’", $description));
    $name = $this->db->real_escape_string($name);
    $year = $this->db->real_escape_string($year);
    $category = $this->db->real_escape_string($category);
    $user_id = $_SESSION['login_id'];
    $file_json = json_encode(is_array($fname) ? $fname : []);

    // Log inputs for debugging
    error_log("save_upload inputs: title=$title, name=$name, year=$year, category=$category, user_id=$user_id, file_json=$file_json");

    // Prepare SQL query
    if (empty($id)) {
        $query = "INSERT INTO documents (title, description, name, user_id, file_json, year, category) VALUES (?, ?, ?, ?, ?, ?, ?)";
    } else {
        $query = "UPDATE documents SET title = ?, description = ?, name = ?, user_id = ?, file_json = ?, year = ?, category = ? WHERE id = ?";
    }

    $stmt = $this->db->prepare($query);
    if (!$stmt) {
        ob_end_clean();
        return json_encode(['error' => 'Prepare failed: ' . $this->db->error]);
    }

    if (empty($id)) {
        $stmt->bind_param("sssisss", $title, $description, $name, $user_id, $file_json, $year, $category);
    } else {
        $stmt->bind_param("sssisssi", $title, $description, $name, $user_id, $file_json, $year, $category, $id);
    }

    if ($stmt->execute()) {
        $stmt->close();
        ob_end_clean();
        return json_encode(['status' => 1]); // Return valid JSON
    } else {
        $error = $stmt->error;
        $stmt->close();
        ob_end_clean();
        return json_encode(['error' => 'Query failed: ' . $error]);
    }
}

function upload_file(){
    ob_start(); // Start output buffering
    $files = $_FILES['upload'];
    $fnames = [];
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['tmp_name'][$i] != '') {
            $fname = strtotime(date('y-m-d H:i')).'_'.$files['name'][$i];
            $move = move_uploaded_file($files['tmp_name'][$i], 'assets/uploads/'. $fname);
            if ($move) {
                $fnames[] = $fname;
            } else {
                error_log("Failed to move file: " . $files['name'][$i]);
            }
        }
    }
    ob_end_clean();
    if (!empty($fnames)) {
        return json_encode(array("status" => 1, "fname" => $fnames));
    } else {
        return json_encode(array("status" => 0, "error" => "No files uploaded or upload failed"));
    }
}

ob_end_flush();
?>
