<?php

namespace App;

class AuthManager
{
    private string $usersFile;

    public function __construct(string $usersFile)
    {
        $this->usersFile = $usersFile;
        if (!file_exists($this->usersFile)) {
            error_log("AuthManager: Creating users.json file.");
            file_put_contents($this->usersFile, json_encode([]));
        }
    }

    private function getUsers(): array
    {
        $content = file_get_contents($this->usersFile);
        $users = json_decode($content, true);
        if ($users === null && json_last_error() !== JSON_ERROR_NONE) {
            error_log("AuthManager: Error decoding users.json: " . json_last_error_msg());
            return [];
        }
        error_log("AuthManager: Loaded users: " . print_r($users, true));
        return $users;
    }

    private function saveUsers(array $users): void
    {
        $json = json_encode($users, JSON_PRETTY_PRINT);
        if ($json === false) {
            error_log("AuthManager: Error encoding users to JSON: " . json_last_error_msg());
            return;
        }
        file_put_contents($this->usersFile, $json);
        error_log("AuthManager: Saved users: " . print_r($users, true));
    }

    public function register(string $username, string $password): ?User
    {
        error_log("AuthManager: Registering user: " . $username);
        $users = $this->getUsers();
        foreach ($users as $userData) {
            if ($userData['username'] === $username) {
                error_log("AuthManager: Registration failed - user already exists: " . $username);
                return null; // User already exists
            }
        }

        $id = uniqid();
        $newUser = new User($id, $username, $password); // In real app, hash password
        $users[] = $newUser->toArray();
        $this->saveUsers($users);
        error_log("AuthManager: User registered successfully: " . $username);
        return $newUser;
    }

    public function login(string $username, string $password): ?User
    {
        error_log("AuthManager: Login attempt for user: " . $username);
        $users = $this->getUsers();
        foreach ($users as $userData) {
            if ($userData['username'] === $username && $userData['password'] === $password) {
                $user = User::fromArray($userData);
                $_SESSION['user_id'] = $user->id;
                $_SESSION['username'] = $user->username;
                $_SESSION['expires_at'] = time() + (2 * 60 * 60); // 2 hours
                error_log("AuthManager: Login successful for user: " . $username);
                error_log("AuthManager: Session set: " . print_r($_SESSION, true));
                session_write_close(); // Explicitly write and close session
                return $user;
            }
        }
        error_log("AuthManager: Login failed - invalid credentials for user: " . $username);
        return null;
    }

    public function logout(): void
    {
        error_log("AuthManager: User logged out.");
        session_unset();
        session_destroy();
    }

    public function getCurrentUser(): ?User
    {
        error_log("AuthManager: Checking current user. Session: " . print_r($_SESSION, true));
        if (isset($_SESSION['user_id']) && isset($_SESSION['expires_at']) && $_SESSION['expires_at'] > time()) {
            $users = $this->getUsers();
            foreach ($users as $userData) {
                if ($userData['id'] === $_SESSION['user_id']) {
                    error_log("AuthManager: Current user found: " . $userData['username']);
                    return User::fromArray($userData);
                }
            }
        }
        error_log("AuthManager: No current user or session expired/invalid.");
        $this->logout(); // Clear session if expired or user not found
        return null;
    }
}
