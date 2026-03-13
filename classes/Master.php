<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once('../config.php');
class Master extends DBConnection
{
	private $settings;
	public function __construct()
	{
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct()
	{
		parent::__destruct();
	}

	function save_package()
	{
		extract($_POST);
		$data = "";
	
		// Define fields to include in the SQL query, excluding id, description, and category
		$fields = [
			'title',
			'tour_location',
			'cost',
			'status',
			'budget_accommodation',
			'budget_food_drinks',
			'budget_transportation',
			'budget_activities',
			'budget_souvenirs'
		];
	
		// Build SQL data string for simple fields
		foreach ($fields as $field) {
			if (isset($_POST[$field])) {
				$value = $this->conn->real_escape_string($_POST[$field]);
				if (!empty($data)) $data .= ",";
				$data .= " `{$field}`='{$value}' ";
			}
		}
	
		// Handle description separately to apply addslashes and htmlentities
		if (isset($_POST['description'])) {
			$description = addslashes(htmlentities($_POST['description']));
			if (!empty($data)) $data .= ",";
			$data .= " `description`='{$description}' ";
		}
	
		// Handle category as JSON
		$categories = isset($_POST['category']) && is_array($_POST['category']) ? $_POST['category'] : array();
		$category_json = $this->conn->real_escape_string(json_encode($categories));
		if (!empty($data)) $data .= ",";
		$data .= " `category`='{$category_json}' ";
	
		// Insert or update the package
		if (empty($id)) {
			$sql = "INSERT INTO `location` SET {$data} "; // Use `location` table since `packages` is a view
			$save = $this->conn->query($sql);
			$id = $this->conn->insert_id;
		} else {
			$sql = "UPDATE `location` SET {$data} WHERE id = '{$this->conn->real_escape_string($id)}' ";
			$save = $this->conn->query($sql);
		}
	
		if ($save) {
			// Handle image uploads
			if (isset($_FILES['img']) && count($_FILES['img']['tmp_name']) > 0) {
				if (!is_dir(base_app . 'uploads/package_' . $id)) {
					mkdir(base_app . 'uploads/package_' . $id);
				}
				$upload_path = 'uploads/package_' . $id;
				$this->conn->query("UPDATE `location` SET `upload_path`='{$this->conn->real_escape_string($upload_path)}' WHERE id = '{$id}' ");
				foreach ($_FILES['img']['tmp_name'] as $k => $v) {
					if (!empty($_FILES['img']['tmp_name'][$k])) {
						move_uploaded_file($_FILES['img']['tmp_name'][$k], base_app . $upload_path . '/' . $_FILES['img']['name'][$k]);
					}
				}
			}
	
			// Handle video upload
			if (isset($_FILES['video']) && $_FILES['video']['error'] == 0) {
				$video_path = 'uploads/video_' . $id . '/';
				if (!is_dir(base_app . $video_path)) {
					mkdir(base_app . $video_path, 0777, true);
				}
				$video_directory = 'uploads/video_' . $id;
				$this->conn->query("UPDATE `location` SET `upload_path_video`='{$this->conn->real_escape_string($video_directory)}' WHERE id = '{$id}' ");
				$video_filename = time() . '_' . $_FILES['video']['name'];
				$video_full_path = $video_path . $video_filename;
				if (move_uploaded_file($_FILES['video']['tmp_name'], base_app . $video_full_path)) {
					// Video uploaded successfully
				}
			}
	
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['err'] = $this->conn->error . "[{$sql}]";
		}
	
		return json_encode($resp);
	}




	function delete_p_img()
	{
		extract($_POST);
		if (is_file($path)) {
			if (unlink($path)) {
				$resp['status'] = 'success';
			} else {
				$resp['status'] = 'failed';
				$resp['error'] = 'unlink file failed.';
			}
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = 'unlink file failed. File do not exist.';
		}
		return json_encode($resp);
	}


	function delete_p_video()
	{

		extract($_POST);


		$fullPath = $path;
		if (strpos($path, base_app) !== 0) {
			$fullPath = base_app . $path;
		}


		error_log("Attempting to delete video at: " . $fullPath);


		if (is_file($fullPath)) {

			if (unlink($fullPath)) {

				$resp['status'] = 'success';
			} else {

				$resp['status'] = 'failed';
				$resp['message'] = 'Could not delete file. Check permissions.';
				$resp['error'] = error_get_last();
			}
		} else {

			$resp['status'] = 'failed';
			$resp['message'] = 'File does not exist at path: ' . $fullPath;
		}

		return json_encode($resp);
	}

	function delete_package()
	{
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `packages` where id = '{$id}'");
		if ($del) {
			$resp['status'] = 'success';
			if (is_dir(base_app . 'uploads/package_' . $id)) {
				$file = scandir(base_app . 'uploads/package_' . $id);
				foreach ($file as $img) {
					if (in_array($img, array('..', '.')))
						continue;
					unlink(base_app . 'uploads/package_' . $id . '/' . $img);
				}
				rmdir(base_app . 'uploads/package_' . $id);
			}
			$this->settings->set_flashdata('success', "Location Details successfully deleted.");
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function book_tour()
	{
		extract($_POST);
		$data = " user_id = '" . $this->settings->userdata('id') . "' ";
		foreach ($_POST as $k => $v) {
			$data .= ", `{$k}` = '{$v}' ";
		}
		$save = $this->conn->query("INSERT INTO `book_list` set $data");
		if ($save) {
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function update_book_status()
	{
		extract($_POST);
		$update = $this->conn->query("UPDATE `book_list` set `status` = '{$status}' where id ='{$id}' ");
		if ($update) {
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success', "Book successfully updated.");
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
function register()
	{
		extract($_POST);
		$resp = [];

		// ── Required fields ───────────────────────────────────────────────────
		if (empty($firstname) || empty($lastname) || empty($username) || empty($password)) {
			$resp['status'] = 'failed';
			$resp['msg']    = 'All fields are required.';
			return json_encode($resp);
		}

		// ── Input length limits ───────────────────────────────────────────────
		if (strlen($username) > 100 || strlen($password) > 255 ||
			strlen($firstname) > 100 || strlen($lastname) > 100) {
			$resp['status'] = 'failed';
			$resp['msg']    = 'Input exceeds allowed length.';
			return json_encode($resp);
		}

		// ── Duplicate username check — prepared statement ─────────────────────
		$check_stmt = $this->conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
		if ($check_stmt === false) {
			$resp['status'] = 'failed';
			$resp['msg']    = 'Database error.';
			return json_encode($resp);
		}
		$check_stmt->bind_param("s", $username);
		$check_stmt->execute();
		$check_stmt->store_result();
		if ($check_stmt->num_rows > 0) {
			$check_stmt->close();
			$resp['status'] = 'failed';
			$resp['msg']    = 'Username already exists.';
			return json_encode($resp);
		}
		$check_stmt->close();

		// ── Hash password with bcrypt ─────────────────────────────────────────
		$hashed_password = password_hash($password, PASSWORD_BCRYPT);

		// ── Handle preference — comma-separated string (matches edit_account) ─
		$preference = '';
		if (isset($_POST['preference']) && is_array($_POST['preference'])) {
			$preference = implode(',', $_POST['preference']);
		}

		// ── Insert user — prepared statement ──────────────────────────────────
		$stmt = $this->conn->prepare(
			"INSERT INTO users (firstname, lastname, username, password, preference) VALUES (?, ?, ?, ?, ?)"
		);
		if ($stmt === false) {
			$resp['status'] = 'failed';
			$resp['msg']    = 'Database error: ' . $this->conn->error;
			return json_encode($resp);
		}

		$stmt->bind_param("sssss", $firstname, $lastname, $username, $hashed_password, $preference);

		if ($stmt->execute()) {
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['msg']    = 'Something went wrong during registration.';
		}

		$stmt->close();
		return json_encode($resp);
	}

	function update_account()
	{
		extract($_POST);
		$resp = [];

		$check = $this->conn->query("SELECT * FROM `users` WHERE `username` = '{$username}' AND `id` != {$id}")->num_rows;
		if ($check > 0) {
			$resp['status'] = 'failed';
			$resp['msg'] = "Username already taken.";
			return json_encode($resp);
		}


		if (!empty($password)) {

			$stmt = $this->conn->prepare("SELECT `password` FROM `users` WHERE `id` = ?");
			$stmt->bind_param("i", $id);
			$stmt->execute();
			$result = $stmt->get_result();
			$stored_password = $result->fetch_assoc()['password'];
			$stmt->close();


			if (md5($cpassword) !== $stored_password) {
				$resp['status'] = 'failed';
				$resp['msg'] = "Current Password is Incorrect";
				return json_encode($resp);
			}

			$_POST['password'] = md5($password);
		}


		if (isset($_POST['preference']) && is_array($_POST['preference'])) {
			$_POST['preference'] = implode(',', $_POST['preference']);
		} else {
			$_POST['preference'] = '';
		}


		$data = "";
		foreach ($_POST as $k => $v) {
			if ($k == 'cpassword' || ($k == 'password' && empty($v))) {
				continue;
			}
			if (!empty($data)) {
				$data .= ", ";
			}
			$v = $this->conn->real_escape_string($v);
			$data .= " `{$k}`='{$v}' ";
		}


		$save = $this->conn->query("UPDATE `users` SET $data WHERE id = {$id}");
		if ($save) {

			foreach ($_POST as $k => $v) {
				if ($k != 'cpassword') {
					$this->settings->set_userdata($k, $v);
				}
			}
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}

		return json_encode($resp);
	}



	function save_inquiry()
	{
		extract($_POST);
		$data = "";
		foreach ($_POST as $k => $v) {
			if (!empty($data)) $data .= ",";
			$data .= " `{$k}`='{$v}' ";
		}
		$save = $this->conn->query("INSERT INTO `inquiry` set $data");
		if ($save) {
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function rate_review()
	{
		extract($_POST);
		$review = addslashes(htmlentities($review));
		$user_id = $_SESSION['userdata']['id'] ?? 0;
		$date_created = date('Y-m-d H:i:s');
		if ($user_id == 0) {
			return json_encode(['status' => 'failed', 'error' => 'User not logged in.']);
		}
		$check = $this->conn->query("SELECT id FROM `rate_review` WHERE package_id = '$package_id' AND user_id = '$user_id'");
		if ($check->num_rows > 0) {
			$save = $this->conn->query("UPDATE `rate_review` SET rate='$rate', review='$review', date_created='$date_created' 
								  WHERE package_id='$package_id' AND user_id='$user_id'");
		} else {
			$save = $this->conn->query("INSERT INTO `rate_review` (`package_id`, `user_id`, `rate`, `review`, `date_created`) 
								  VALUES ('$package_id', '$user_id', '$rate', '$review', '$date_created')");
		}
		if ($save) {
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}

		return json_encode($resp);
	}
	function delete_inquiry()
	{
		$del = $this->conn->query("DELETE FROM `inquiry` where id='{$_POST['id']}'");
		if ($del) {
			$resp['status'] = 'success';
			$this->settings->set_flashdata("success", "Inquiry Deleted.");
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function delete_review()
	{
		$del = $this->conn->query("DELETE FROM `rate_review` where id='{$_POST['id']}'");
		if ($del) {
			$resp['status'] = 'success';
			$this->settings->set_flashdata("success", "Feedback Deleted.");
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function delete_booking()
	{
		$del = $this->conn->query("DELETE FROM `book_list` where id='{$_POST['id']}'");
		if ($del) {
			$resp['status'] = 'success';
			$this->settings->set_flashdata("success", "Booking Deleted.");
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function save_policy()
	{
		extract($_POST);
		$policy = addslashes(htmlentities($policy));
		$check = $this->conn->query("SELECT id FROM `system_info` WHERE meta_field = 'policy'");
		if ($check->num_rows > 0) {
			$save = $this->conn->query("UPDATE `system_info` SET meta_value = '$policy' WHERE meta_field = 'policy'");
		} else {
			$save = $this->conn->query("INSERT INTO `system_info` (meta_field, meta_value) VALUES ('policy', '$policy')");
		}
		if ($save) {
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function delete_highlight()
	{
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `highlights` WHERE id = '{$id}'");
		if ($del) {
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success', 'Highlight successfully deleted.');
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function get_highlights($package_id)
	{
		$sql = "SELECT h.id, h.highlight, u.name, h.date_created 
				FROM `highlights` h 
				LEFT JOIN `users` u ON h.user_id = u.id
				WHERE h.package_id = '{$package_id}' ORDER BY h.date_created DESC";
		$result = $this->conn->query($sql);

		$highlights = [];
		if ($result->num_rows > 0) {
			while ($row = $result->fetch_assoc()) {
				$highlights[] = $row;
			}
		}

		return $highlights;
	}
	function save_comment()
	{
		extract($_POST);

		$resp = [];


		if (!isset($_SESSION['userdata']['id']) || !$_SESSION['userdata']['id']) {
			echo json_encode(['status' => 'failed', 'error' => 'User not logged in.']);
			exit;
		}

		$user_id = $_SESSION['userdata']['id'];
		$comment = addslashes(htmlentities($comment ?? ''));
		$package_id = $package_id ?? 0;
		$parent_id = isset($parent_id) ? $parent_id : NULL;

		$sql = "INSERT INTO `comments` (`package_id`, `user_id`, `comment`, `parent_id`) 
            VALUES ('$package_id', '$user_id', '$comment', " . ($parent_id ? "'$parent_id'" : "NULL") . ")";

		$save = $this->conn->query($sql);

		if ($save) {
			$resp['status'] = 'success';
			$resp['comment_id'] = $this->conn->insert_id;
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}

		echo json_encode($resp);
		exit;
	}



	function delete_comment()
	{
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `comments` where id='{$id}'");
		if ($del) {
			$resp['status'] = 'success';
			$this->settings->set_flashdata("success", "Comment Deleted.");
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function get_comments($package_id)
	{
		$sql = "SELECT c.*, CONCAT(u.firstname, ' ', u.lastname) as name 
            FROM `comments` c 
            INNER JOIN `users` u ON c.user_id = u.id
            WHERE c.package_id = '{$package_id}' 
            ORDER BY c.date_created ASC";

		$result = $this->conn->query($sql);
		$comments = [];

		if ($result->num_rows > 0) {
			while ($row = $result->fetch_assoc()) {
				$comments[] = $row;
			}
		}

		return $comments;
	}
	function save_emergency_contact()
	{
		extract($_POST);
		$resp = [];


		$fields = ['name', 'phone_number', 'address', 'description', 'lat', 'lng', 'status'];
		$data = [];
		foreach ($fields as $field) {
			$data[$field] = isset($_POST[$field]) ? $_POST[$field] : '';
		}

		foreach ($data as $key => $value) {
			$data[$key] = $this->conn->real_escape_string($value);
		}


		if (empty($id)) {

			$sql = "INSERT INTO `emergency_contacts` (`name`, `phone_number`, `address`, `description`, `lat`, `lng`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?)";
			$stmt = $this->conn->prepare($sql);
			if ($stmt === false) {
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occurred: " . $this->conn->error;
				echo json_encode($resp);
				exit;
			}
			$stmt->bind_param("sssssss", $data['name'], $data['phone_number'], $data['address'], $data['description'], $data['lat'], $data['lng'], $data['status']);
		} else {

			$sql = "UPDATE `emergency_contacts` SET `name`=?, `phone_number`=?, `address`=?, `description`=?, `lat`=?, `lng`=?, `status`=? WHERE `id`=?";
			$stmt = $this->conn->prepare($sql);
			if ($stmt === false) {
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occurred: " . $this->conn->error;
				echo json_encode($resp);
				exit;
			}
			$stmt->bind_param("sssssssi", $data['name'], $data['phone_number'], $data['address'], $data['description'], $data['lat'], $data['lng'], $data['status'], $id);
		}

		$save = $stmt->execute();

		if ($save) {
			$resp['status'] = 'success';
			if (empty($id)) {
				$resp['msg'] = "Emergency contact successfully added.";
				$this->settings->set_flashdata('success', "Emergency contact successfully added.");
			} else {
				$resp['msg'] = "Emergency contact successfully updated.";
				$this->settings->set_flashdata('success', "Emergency contact successfully updated.");
			}
		} else {
			$resp['status'] = 'failed';
			$resp['msg'] = "An error occurred: " . $stmt->error;
		}

		$stmt->close();
		echo json_encode($resp);
		exit;
	}

	function delete_emergency_contact()
	{
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `emergency_contacts` where id = '{$id}'");
		if ($del) {
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success', "Emergency contact successfully deleted.");
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function get_emergency_contacts()
	{
		$query = $this->conn->query("SELECT * FROM `emergency_contacts` WHERE status = 1 ORDER BY name ASC");
		$contacts = array();

		while ($row = $query->fetch_assoc()) {
			$contacts[] = $row;
		}

		return $contacts;
	}
	// Category management functions
	function save_category()
	{
		global $conn;
		extract($_POST);

		$data = " name = '$name' ";
		$data .= ", description = '$description' ";

		if (empty($id)) {
			$sql = "INSERT INTO categories SET $data";
		} else {
			$sql = "UPDATE categories SET $data WHERE id = $id";
		}

		$save = $conn->query($sql);

		if ($save) {
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $conn->error;
		}

		return json_encode($resp);
	}

	function get_category()
	{
		global $conn;
		extract($_POST);

		$sql = "SELECT * FROM categories WHERE id = $id";
		$qry = $conn->query($sql);

		$resp['status'] = 'success';
		$resp['data'] = $qry->fetch_assoc();

		return json_encode($resp);
	}

	function delete_category()
	{
		global $conn;
		extract($_POST);

		$delete = $conn->query("DELETE FROM categories WHERE id = $id");

		if ($delete) {
			$resp['status'] = 'success';
		} else {
			$resp['status'] = 'failed';
			$resp['error'] = $conn->error;
		}

		return json_encode($resp);
	}
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$sysset = new SystemSettings();
switch ($action) {
	case 'save_package':
		echo $Master->save_package();
		break;
	case 'delete_p_video':
		echo $Master->delete_p_video();
		break;
	case 'delete_package':
		echo $Master->delete_package();
		break;
	case 'delete_p_img':
		echo $Master->delete_p_img();
		break;
	case 'book_tour':
		echo $Master->book_tour();
		break;
	case 'update_book_status':
		echo $Master->update_book_status();
		break;
	case 'save_emergency_contact':
		echo $Master->save_emergency_contact();
		break;
	case 'delete_emergency_contact':
		echo $Master->delete_emergency_contact();
		break;
	case 'register':
		echo $Master->register();
		break;
	case 'update_account':
		echo $Master->update_account();
		break;
	case 'save_inquiry':
		echo $Master->save_inquiry();
		break;
	case 'rate_review':
		echo $Master->rate_review();
		break;

	case 'delete_inquiry':
		echo $Master->delete_inquiry();
		break;
	case 'delete_booking':
		echo $Master->delete_booking();
		break;
	case 'delete_highlight':
		echo $Master->delete_highlight();
		break;
	case 'save_policy':
		echo $Master->save_policy();
		break;
	case 'save_comment':
		echo $Master->save_comment();
		break;
	case 'delete_comment':
		echo $Master->delete_comment();
		break;
	case 'delete_review':
		echo $Master->delete_review();
		break;
	case 'save_category':
		echo $Master->save_category();
		break;
	case 'get_category':
		echo $Master->get_category();
		break;
	case 'delete_category':
		echo $Master->delete_category();
		break;
	default:
		// echo $sysset->index();
		break;
}
