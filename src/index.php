<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';

// Flash message helper functions
function setFlashMessage($type, $message) {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function getFlashMessages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/templates');
$twig = new \Twig\Environment($loader,[
    'cache' => __DIR__ . '/../cache/twig',
    'auto_reload' => true,
]);

// Pass flash messages to all Twig templates
$twig->addGlobal('flash_messages', getFlashMessages());

// Simple case based router: Add your routes here
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


// Add cases for different routes and pass variables to the templates as needed
switch($path){
    case '/':
    case '/home':
        // Eg: passing a 'title' variable to the landing.twig template
        echo $twig->render('landing.twig',[
            'title'=> "TicketApp - Your Ultimate Ticket Management Solution",
            
        ]);
        break;
    case '/auth/login':
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            if (empty($username)) {
                $errors['username'] = 'Username required';
            }
            if (empty($password) || strlen($password) < 4) {
                $errors['password'] = 'Password must be at least 4 characters';
            }

            if (empty($errors)) {
                // Simulate authentication
                if ($username === 'testuser' && $password === 'password123') {
                    $_SESSION['user_logged_in'] = true;
                    $_SESSION['user_username'] = $username;
                    setFlashMessage('success', 'Logged in successfully!');
                    header('Location: /dashboard');
                    exit();
                } else {
                    setFlashMessage('error', 'Invalid credentials'); // Use toast for invalid credentials
                    // No redirect here, will re-render with flash message
                }
            }
        }
        echo $twig->render('auth_login.twig',[
            'title'=> "Login - TicketApp",
            'errors' => $errors,
            'username_value' => $_POST['username'] ?? '',
        ]);
        break;
    case '/auth/signup':
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            if (empty($username)) {
                $errors['username'] = 'Username required';
            }
            if (empty($password) || strlen($password) < 4) {
                $errors['password'] = 'Password must be at least 4 characters';
            }

            if (empty($errors)) {
                // Simulate successful registration
                setFlashMessage('success', 'Account created successfully! Please log in.');
                header('Location: /auth/login');
                exit();
            }
        }
        echo $twig->render('auth_signup.twig',[
            'title'=> "Sign Up - TicketApp",
            'errors' => $errors,
            'username_value' => $_POST['username'] ?? '',
        ]);
        break;
    case '/dashboard':
        if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
            setFlashMessage('error', 'You must be logged in to access the dashboard.');
            header('Location: /auth/login');
            exit();
        }
        echo $twig->render('dashboard.twig',[
            'title'=> "Dashboard - TicketApp",
        ]);
        break;
    case '/tickets':
        if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
            setFlashMessage('error', 'You must be logged in to manage tickets.');
            header('Location: /auth/login');
            exit();
        }

        // Initialize tickets array if not set
        if (!isset($_SESSION['tickets'])) {
            $_SESSION['tickets'] = [];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = $_POST['title'] ?? '';
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? '';
            $priority = $_POST['priority'] ?? 'low';

            // Validation
            if (empty($title)) {
                setFlashMessage('error', 'Ticket title is mandatory.');
            } elseif (!in_array($status, ['open', 'in_progress', 'closed'])) {
                setFlashMessage('error', 'Invalid ticket status.');
            } else {
                // Create new ticket
                $new_ticket = [
                    'id' => uniqid(),
                    'title' => $title,
                    'description' => $description,
                    'status' => $status,
                    'priority' => $priority,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                $_SESSION['tickets'][] = $new_ticket;
                setFlashMessage('success', 'Ticket created successfully!');
            }
            header('Location: /tickets');
            exit();
        }

        echo $twig->render('tickets.twig',[
            'title'=> "Ticket Management - TicketApp",
            'tickets' => $_SESSION['tickets'],
        ]);
        break;
    case (strpos($path, '/tickets/delete/') === 0):
        if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
            setFlashMessage('error', 'You must be logged in to delete tickets.');
            header('Location: /auth/login');
            exit();
        }
        $ticketIdToDelete = substr($path, strlen('/tickets/delete/'));
        if (isset($_SESSION['tickets'])) {
            $_SESSION['tickets'] = array_filter($_SESSION['tickets'], function($ticket) use ($ticketIdToDelete) {
                return $ticket['id'] !== $ticketIdToDelete;
            });
            setFlashMessage('success', 'Ticket deleted successfully!');
        }
        header('Location: /tickets');
        exit();
    case (strpos($path, '/tickets/edit/') === 0):
        if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
            setFlashMessage('error', 'You must be logged in to edit tickets.');
            header('Location: /auth/login');
            exit();
        }
        $ticketIdToEdit = substr($path, strlen('/tickets/edit/'));
        $ticketToEdit = null;

        if (isset($_SESSION['tickets'])) {
            foreach ($_SESSION['tickets'] as $key => $ticket) {
                if ($ticket['id'] === $ticketIdToEdit) {
                    $ticketToEdit = $ticket;
                    break;
                }
            }
        }

        if (!$ticketToEdit) {
            setFlashMessage('error', 'Ticket not found.');
            header('Location: /tickets');
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = $_POST['title'] ?? '';
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? '';
            $priority = $_POST['priority'] ?? 'low';

            // Validation
            if (empty($title)) {
                setFlashMessage('error', 'Ticket title is mandatory.');
            } elseif (!in_array($status, ['open', 'in_progress', 'closed'])) {
                setFlashMessage('error', 'Invalid ticket status.');
            } else {
                // Update ticket
                foreach ($_SESSION['tickets'] as $key => $ticket) {
                    if ($ticket['id'] === $ticketIdToEdit) {
                        $_SESSION['tickets'][$key]['title'] = $title;
                        $_SESSION['tickets'][$key]['description'] = $description;
                        $_SESSION['tickets'][$key]['status'] = $status;
                        $_SESSION['tickets'][$key]['priority'] = $priority;
                        break;
                    }
                }
                setFlashMessage('success', 'Ticket updated successfully!');
            }
            header('Location: /tickets');
            exit();
        }

        echo $twig->render('tickets_edit.twig',[
            'title'=> "Edit Ticket - TicketApp",
            'ticket' => $ticketToEdit,
        ]);
        break;
    case '/auth/logout':
        session_unset();
        session_destroy();
        setFlashMessage('success', 'You have been logged out.');
        header('Location: /');
        exit();
    default:
    echo $twig->render('404.twig',[
        'title'=> "404 Not Found - Twig Starter Template",
    ]);
};
?>
?>