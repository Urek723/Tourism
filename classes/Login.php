<?php
require_once '../config.php';

class Login extends DBConnection
{
    private $settings;

    // ── Brute-force config ────────────────────────────────────────────────────
    const MAX_ATTEMPTS    = 5;
    const LOCKOUT_SECONDS = 900; // 15 minutes

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
        ini_set('display_error', 1);
    }

    public function __destruct()
    {
        parent::__destruct();
    }

    public function index()
    {
        echo "<h1>Access Denied</h1> <a href='" . base_url . "'>Go Back.</a>";
    }

    // ── Security helpers ──────────────────────────────────────────────────────

    /** Returns the real client IP. */
    private function getClientIP(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Logs a security event to the `security_logs` table.
     *
     * @param string $identifier  Username submitted at login
     * @param string $action      'login_success' | 'login_failed' | 'suspicious_attempt'
     */
    private function logSecurityEvent(string $identifier, string $action): void
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO security_logs (user_identifier, ip_address, action) VALUES (?, ?, ?)"
        );
        if ($stmt) {
            $ip = $this->getClientIP();
            $stmt->bind_param("sss", $identifier, $ip, $action);
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
     * Checks whether the current IP is locked out.
     * Returns true when attempts >= MAX_ATTEMPTS within LOCKOUT_SECONDS.
     */
    private function isLockedOut(): bool
    {
        $ip   = $this->getClientIP();
        $stmt = $this->conn->prepare(
            "SELECT attempts, last_attempt FROM login_attempts WHERE ip_address = ?"
        );
        if (!$stmt) return false;

        $stmt->bind_param("s", $ip);
        $stmt->execute();
        $result = $stmt->get_result();
        $row    = $result->fetch_assoc();
        $stmt->close();

        if (!$row) return false;

        $elapsed = time() - strtotime($row['last_attempt']);

        // Reset stale lockout window
        if ($elapsed > self::LOCKOUT_SECONDS) {
            $del = $this->conn->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
            if ($del) { $del->bind_param("s", $ip); $del->execute(); $del->close(); }
            return false;
        }

        return (int)$row['attempts'] >= self::MAX_ATTEMPTS;
    }


    private function recordFailedAttempt(): void
    {
        $ip   = $this->getClientIP();
        $stmt = $this->conn->prepare(
            "INSERT INTO login_attempts (ip_address, attempts, last_attempt)
             VALUES (?, 1, NOW())
             ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()"
        );
        if ($stmt) { $stmt->bind_param("s", $ip); $stmt->execute(); $stmt->close(); }
    }

    
    private function clearAttempts(): void
    {
        $ip   = $this->getClientIP();
        $stmt = $this->conn->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
        if ($stmt) { $stmt->bind_param("s", $ip); $stmt->execute(); $stmt->close(); }
    }



    public function login()
    {
        extract($_POST);

   
        if ($this->isLockedOut()) {
            $this->logSecurityEvent($username ?? 'unknown', 'suspicious_attempt');
            return json_encode(['status' => 'incorrect', 'message' => 'Too many failed attempts. Try again in 15 minutes.']);
        }


        $username = trim($username ?? '');
        $password = $password ?? '';
        if (empty($username) || empty($password)) {
            return json_encode(['status' => 'incorrect', 'message' => 'All fields are required.']);
        }

   
        $stmt = $this->conn->prepare(
            "SELECT * FROM users WHERE username = ? AND type = 1 LIMIT 1"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();


        if ($user && $this->verifyPassword($password, $user['password'])) {
            $this->clearAttempts();
            $this->logSecurityEvent($username, 'login_success');

        
            session_regenerate_id(true);

            foreach ($user as $k => $v) {
                if (!is_numeric($k) && $k !== 'password') {
                    $this->settings->set_userdata($k, $v);
                }
            }
            $this->settings->set_userdata('login_type', 1);
            return json_encode(['status' => 'success', 'redirect' => '/admin/index.php']);
        } else {
            $this->recordFailedAttempt();
            $this->logSecurityEvent($username, 'login_failed');
            return json_encode(['status' => 'incorrect', 'message' => 'Invalid admin credentials.']);
        }
    }

    // ── User Login ────────────────────────────────────────────────────────────

    public function login_user()
    {
        extract($_POST);

       
        if ($this->isLockedOut()) {
            $this->logSecurityEvent($username ?? 'unknown', 'suspicious_attempt');
            return json_encode(['status' => 'incorrect', 'message' => 'Too many failed attempts. Try again in 15 minutes.']);
        }

       
        $username = trim($username ?? '');
        $password = $password ?? '';
        if (empty($username) || empty($password)) {
            return json_encode(['status' => 'incorrect']);
        }

      
        $stmt = $this->conn->prepare(
            "SELECT * FROM users WHERE username = ? AND type = 0 LIMIT 1"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if ($user && $this->verifyPassword($password, $user['password'])) {
       
            $this->clearAttempts();
            $this->logSecurityEvent($username, 'login_success');

       
            session_regenerate_id(true);

            foreach ($user as $k => $v) {
                if (!is_numeric($k) && $k !== 'password') {
                    $this->settings->set_userdata($k, $v);
                }
            }
            $this->settings->set_userdata('login_type', 0);

            
            $resp['status']            = 'success';
$resp['redirect']          = '/index.php';
$resp['preferences_set'] = !empty($user['preference']);

        } else {
            // ── Failed login ──────────────────────────────────────────────────
            $this->recordFailedAttempt();
            $this->logSecurityEvent($username, 'login_failed');
            $resp['status'] = 'incorrect';
        }

        return json_encode($resp);
    }

    // ── Password verification helper ──────────────────────────────────────────

    /**
     * Verifies a plain-text password against a stored hash.
     * Supports both modern password_hash() bcrypt hashes and legacy md5 hashes.
     * When a legacy md5 match is found, the hash is automatically upgraded to bcrypt.
     *
     * @param string $plainPassword  The submitted plain-text password
     * @param string $storedHash     The hash stored in the database
     * @param int|null $userId       User ID for hash upgrade (optional)
     */
    private function verifyPassword(string $plainPassword, string $storedHash, ?int $userId = null): bool
    {
        // Modern bcrypt hash
        if (password_verify($plainPassword, $storedHash)) {
            return true;
        }

        // Legacy md5 fallback — supports existing accounts
        if (md5($plainPassword) === $storedHash) {
            // Upgrade hash to bcrypt in the background if we have the user ID
            if ($userId) {
                $newHash = password_hash($plainPassword, PASSWORD_BCRYPT);
                $stmt = $this->conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt) { $stmt->bind_param("si", $newHash, $userId); $stmt->execute(); $stmt->close(); }
            }
            return true;
        }

        return false;
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public function logout()
    {
        if ($this->settings->sess_des()) {
            redirect('admin/login.php');
        }
    }
}

$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$auth   = new Login();

switch ($action) {
    case 'login':
        echo $auth->login();
        break;
    case 'login_user':
        echo $auth->login_user();
        break;
    case 'logout':
        echo $auth->logout();
        break;
    default:
        echo $auth->index();
        break;
}