<?php

// Temporarily set display_errors to 1 for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Explicitly set session save path
$sessionSavePath = __DIR__ . '/../tmp';
if (!is_dir($sessionSavePath)) {
    mkdir($sessionSavePath, 0777, true);
}
if (!is_writable($sessionSavePath)) {
    die("Error: Session save path is not writable. Please check permissions for " . $sessionSavePath);
}
ini_set('session.save_path', $sessionSavePath);

// Set session cookie parameters (simplified)
session_set_cookie_params([
    'lifetime' => 0, // Session cookie lasts until browser is closed
    'path' => '/',
    // 'domain' => '', // Removed for maximum localhost compatibility
    'secure' => false, // Not secure for HTTP (localhost)
    'httponly' => true, // Prevent JavaScript access to cookie
    // 'samesite' => 'Lax' // Removed for maximum localhost compatibility
]);

// Start PHP session
session_start();

require_once __DIR__ . '/../vendor/autoload.php';

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use App\AuthManager;
use App\TicketManager;

// Check and create data directory if it doesn't exist
$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}
// Ensure data directory is writable
if (!is_writable($dataDir)) {
    die("Error: Data directory is not writable. Please check permissions for " . $dataDir);
}

// Twig setup
$loader = new FilesystemLoader(__DIR__ . '/../templates');
$twig = new Environment($loader, [
    // 'cache' => __DIR__ . '/../cache',
]);

// Pass session data to all Twig templates
$twig->addGlobal('session', $_SESSION);

// Managers setup
$authManager = new AuthManager(__DIR__ . '/../data/users.json');
$ticketManager = new TicketManager(__DIR__ . '/../data/tickets.json');

// Get current user (for protected routes and navbar display)
$currentUser = $authManager->getCurrentUser();
$twig->addGlobal('currentUser', $currentUser);

// --- DEBUGGING SESSION ---
echo "<pre>DEBUG: SESSION: ";
print_r($_SESSION);
echo "</pre>";
echo "<pre>DEBUG: CURRENT USER: ";
print_r($currentUser);
echo "</pre>";
// --- END DEBUGGING SESSION ---

// Basic Router
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Remove base path if running in a subdirectory (e.g., /ticket-twig/public)
$basePath = str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
if (strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
}

// Normalize request URI: ensure it starts with / and is not empty for root
if (empty($requestUri)) {
    $requestUri = '/';
} elseif (strpos($requestUri, '/') !== 0) { // If it doesn't start with '/', add it
    $requestUri = '/' . $requestUri;
}

// --- Route Handling ---

// Handle POST requests first (login, signup, ticket CRUD)
if ($requestMethod === 'POST') {
    switch ($requestUri) {
        case '/auth/login':
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            if ($authManager->login($username, $password)) {
                // --- DEBUGGING: Instead of redirecting, display session state immediately ---
                echo "<h1>Login Successful (DEBUG MODE)</h1>";
                echo "<pre>DEBUG: SESSION after login: ";
                print_r($_SESSION);
                echo "</pre>";
                echo "<pre>DEBUG: CURRENT USER after login: ";
                print_r($authManager->getCurrentUser()); // Re-fetch current user
                echo "</pre>";
                exit(); // Stop execution here to see the debug info
                // --- END DEBUGGING ---
            } else {
                echo $twig->render('auth_login.html.twig', ['error' => 'Invalid credentials', 'username' => $username]);
                exit();
            }
        case '/auth/signup':
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            if (strlen($username) < 1 || strlen($password) < 4) {
                echo $twig->render('auth_signup.html.twig', ['error' => 'Username required, password must be at least 4 characters', 'username' => $username]);
                exit();
            }
            if ($authManager->register($username, $password)) {
                header('Location: /auth/login?success=Account created, please login');
                exit();
            }
            // If registration fails (user exists), fall through to render signup page with error
            break;
        case '/tickets':
            if (!$currentUser) {
                header('Location: /auth/login');
                exit();
            }

            $method = $_POST['_method'] ?? 'POST';
            $data = [
                'title' => $_POST['title'] ?? '',
                'description' => $_POST['description'] ?? null,
                'status' => $_POST['status'] ?? '',
                'priority' => $_POST['priority'] ?? null,
            ];

            // Basic validation
            $errors = [];
            if (empty($data['title'])) $errors['title'] = 'Title is required';
            $validStatuses = ['open', 'in_progress', 'closed'];
            if (!in_array($data['status'], $validStatuses)) $errors['status'] = 'Invalid status';
            if (strlen($data['description']) > 1000) $errors['description'] = 'Description too long';

            if (!empty($errors)) {
                // Re-render tickets page with form and errors
                $tickets = $ticketManager->getTicketsByUserId($currentUser->id);
                echo $twig->render('tickets.html.twig', [
                    'tickets' => $tickets,
                    'formErrors' => $errors,
                    'formData' => $data, // Pass back submitted data
                    'editingTicketId' => ($method === 'PUT') ? ($_POST['id'] ?? null) : null,
                ]);
                exit();
            }

            if ($method === 'POST') {
                $ticketManager->createTicket($currentUser->id, $data);
            } elseif ($method === 'PUT') {
                $id = $_POST['id'] ?? '';
                $ticketManager->updateTicket($currentUser->id, $id, $data);
            } elseif ($method === 'DELETE') {
                $id = $_POST['id'] ?? '';
                $ticketManager->deleteTicket($id, $currentUser->id);
            }
            header('Location: /tickets');
            exit();
    }
}

// Handle GET requests
switch ($requestUri) {
    case '/auth/login':
        $successMessage = $_GET['success'] ?? null;
        $expired = $_GET['expired'] ?? null;
        $error = null;
        if ($expired) $error = 'Your session has expired — please log in again.';
        echo $twig->render('auth_login.html.twig', ['success' => $successMessage, 'error' => $error]);
        break;
    case '/auth/signup':
        $successMessage = $_GET['success'] ?? null;
        echo $twig->render('auth_signup.html.twig', ['success' => $successMessage]);
        break;
    case '/logout':
        $authManager->logout();
        header('Location: /');
        exit();

    // Protected Routes
    case '/dashboard':
        if (!$currentUser) {
            header('Location: /auth/login?from=/dashboard');
            exit();
        }
        $userTickets = $ticketManager->getTicketsByUserId($currentUser->id);
        $stats = [
            'total' => count($userTickets),
            'open' => count(array_filter($userTickets, fn($t) => $t->status === 'open')),
            'inProgress' => count(array_filter($userTickets, fn($t) => $t->status === 'in_progress')),
            'closed' => count(array_filter($userTickets, fn($t) => $t->status === 'closed')),
        ];
        echo $twig->render('dashboard.html.twig', ['stats' => $stats]);
        break;
    case '/tickets':
        if (!$currentUser) {
            header('Location: /auth/login?from=/tickets');
            exit();
        }
        $tickets = $ticketManager->getTicketsByUserId($currentUser->id);
        echo $twig->render('tickets.html.twig', ['tickets' => $tickets]);
        break;

    case '/landing':
    case '/': // Handle root path explicitly as just '/'
        echo $twig->render('landing.html.twig');
        break;
    default:
        // Only redirect to landing if the route is truly unknown
        header('Location: /'); // Redirect to root, which will then render landing
        exit();
}
