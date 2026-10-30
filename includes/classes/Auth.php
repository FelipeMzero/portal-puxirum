<?php

class Auth {
    private static $instance = null;
    private $db;

    private function __construct() {
        $this->db = db();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Register a new student
     */
    public function register(array $data): int {
        $sql = "INSERT INTO users (name, email, cpf, phone, password) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);

        // Normaliza CPF: remove formatação antes de salvar
        $cpf = preg_replace('/[^0-9]/', '', $data['cpf']);

        $stmt->execute([
            $data['name'],
            $data['email'],
            $cpf,
            $data['phone'] ?? null,
            $hashedPassword
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Login student
     */
    public function login(string $email, string $password): bool {
        $sql = "SELECT id, name, email, password, temp_password, temp_password_expires_at FROM users WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();

        if ($user && password_verify(trim($password), $user['password'])) {
            // Check temp password expiration
            if ($user['temp_password']) {
                $expires = strtotime($user['temp_password_expires_at']);
                if ($expires && time() > $expires) {
                    return false; // Expired
                }
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['login_time'] = time();
            $_SESSION['must_change_pwd'] = (bool)$user['temp_password'];
            logActivity('login_aluno', 'Login: ' . $user['email'], 'aluno', $user['id'], $user['name']);
            return true;
        }

        return false;
    }

    /**
     * Login admin
     */
    public function loginAdmin(string $email, string $password): bool {
        $sql = "SELECT id, name, email, password, role, permissions, active, temp_password, temp_password_expires_at FROM admin_users WHERE LOWER(email) = LOWER(?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([trim($email)]);
        $admin = $stmt->fetch();

        if ($admin && (!isset($admin['active']) || (int)$admin['active'] === 1) && password_verify(trim($password), $admin['password'])) {
            if ($admin['temp_password'] && !empty($admin['temp_password_expires_at'])) {
                $expires = strtotime($admin['temp_password_expires_at']);
                if ($expires && time() > $expires) {
                    return false;
                }
            }
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_name'] = $admin['name'] ?: $admin['email'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['admin_permissions'] = $admin['permissions'] ?? '[]';
            $_SESSION['login_time'] = time();
            if ($admin['temp_password']) {
                $_SESSION['admin_must_change_pwd'] = true;
            }
            return true;
        }

        return false;
    }

    public function logout(): void {
        if (isset($_SESSION['user_id'])) {
            logActivity('logout_aluno', 'Logout', 'aluno', $_SESSION['user_id'], $_SESSION['user_name'] ?? null);
        }
        session_destroy();
    }

    public function isUserLoggedIn(): bool {
        if (!isset($_SESSION['user_id'])) return false;
        if (time() - ($_SESSION['login_time'] ?? 0) > SESSION_LIFETIME) {
            $this->logout();
            return false;
        }
        $_SESSION['login_time'] = time();
        return true;
    }

    public function isAdminLoggedIn(): bool {
        return isset($_SESSION['admin_id']);
    }

    public function getUser(): ?array {
        if (!$this->isUserLoggedIn()) return null;
        
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch() ?: null;
    }

    public function updatePassword(int $userId, string $newPassword): bool {
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $sql = "UPDATE users SET password = ?, temp_password = 0, temp_password_expires_at = NULL WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$hashed, $userId]);
    }
}
