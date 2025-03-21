<?php

namespace App\Controllers;

use Exception;

class AuthController {
    private $usersFile = __DIR__ . '/../../data/users.json';
    private $sessionTimeout = 3600; // 1 hour

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Authenticate user with email and password
     */
    public function login(string $email, string $password): bool {
        $users = $this->loadUsers();
        
        foreach ($users['users'] as $user) {
            if ($user['email'] === $email) {
                // In a production environment, use password_verify()
                // This is just for demonstration
                if ($password === 'demo') {
                    $_SESSION['user'] = [
                        'id' => $user['id'],
                        'email' => $user['email'],
                        'name' => $user['name'],
                        'role' => $user['role'],
                        'permissions' => $user['permissions']
                    ];
                    $_SESSION['last_activity'] = time();
                    
                    // Update last login
                    $this->updateLastLogin($user['id']);
                    
                    return true;
                }
                break;
            }
        }
        
        return false;
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated(): bool {
        if (!isset($_SESSION['user']) || !isset($_SESSION['last_activity'])) {
            return false;
        }

        // Check session timeout
        if (time() - $_SESSION['last_activity'] > $this->sessionTimeout) {
            $this->logout();
            return false;
        }

        $_SESSION['last_activity'] = time();
        return true;
    }

    /**
     * Get current user data
     */
    public function getCurrentUser(): ?array {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Log out current user
     */
    public function logout(): void {
        session_destroy();
    }

    /**
     * Register a new user
     */
    public function register(array $userData): bool {
        $users = $this->loadUsers();
        
        // Check if email already exists
        foreach ($users['users'] as $user) {
            if ($user['email'] === $userData['email']) {
                throw new Exception('Email already registered');
            }
        }

        // Generate new user ID
        $userData['id'] = 'user_' . (count($users['users']) + 1);
        $userData['created_at'] = date('c');
        $userData['last_login'] = null;
        $userData['status'] = 'pending';

        $users['users'][] = $userData;
        
        return $this->saveUsers($users);
    }

    /**
     * Update user's last login timestamp
     */
    private function updateLastLogin(string $userId): void {
        $users = $this->loadUsers();
        
        foreach ($users['users'] as &$user) {
            if ($user['id'] === $userId) {
                $user['last_login'] = date('c');
                break;
            }
        }
        
        $this->saveUsers($users);
    }

    /**
     * Load users from JSON file
     */
    private function loadUsers(): array {
        if (!file_exists($this->usersFile)) {
            throw new Exception('Users file not found');
        }

        $data = file_get_contents($this->usersFile);
        return json_decode($data, true);
    }

    /**
     * Save users to JSON file
     */
    private function saveUsers(array $users): bool {
        return file_put_contents($this->usersFile, json_encode($users, JSON_PRETTY_PRINT));
    }

    /**
     * Check if user has specific permission
     */
    public function hasPermission(string $permission): bool {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return false;
        }

        if (in_array('all', $user['permissions'])) {
            return true;
        }

        return in_array($permission, $user['permissions']);
    }
} 