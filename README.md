# TicketApp - Twig Implementation

This is the Twig implementation of the Ticket Management Web Application, part of the HNGi13 Frontend Stage 2 task. This version demonstrates the core features and design consistency required across multiple frontend frameworks.

## Core Features Delivered

*   **Landing Page:** Welcoming page with app name, description, Call-to-Action buttons, wavy background, decorative circles, and box-shaped sections.
*   **Authentication:** Secure Login and Signup pages with form validation, inline error messages, and toast notifications.
*   **Dashboard:** Displays summary statistics for tickets, navigation to Ticket Management, and a Logout button.
*   **Ticket Management (CRUD):** Full functionality to Create, Read, Update, and Delete tickets, with validation and feedback.

## Technologies Used

*   **Backend/Templating:** PHP 8.x, Twig (templating engine)
*   **Dependency Management:** Composer (for PHP), npm (for Tailwind CSS build)
*   **Styling:** Tailwind CSS (v4.x) with PostCSS
*   **Session Management:** PHP Sessions (`$_SESSION`)
*   **Client-side Storage Simulation:** JavaScript `localStorage`

## Setup and Execution Steps

To get this Twig application up and running locally, follow these steps:

1.  **Navigate to the project directory:**
    ```bash
    cd C:/Users/ifead/Desktop/HNGi13/frontend/stage2/ticketing/ticket-twig
    ```

2.  **Install PHP Dependencies (Composer):**
    If you don't have Composer installed, please refer to the [Composer documentation](https://getcomposer.org/doc/00-intro.md) for installation instructions.
    ```bash
    composer install
    ```

3.  **Install Node.js Dependencies (npm):**
    This is required for building Tailwind CSS.
    ```bash
    npm install
    ```

4.  **Build Tailwind CSS:**
    Generate the `out.tailwind.css` file. This command should be run once or whenever you modify `tailwind.config.js` or `src/styles/tailwind.css`.
    ```bash
    npm run build:css
    ```
    For continuous development, you can use:
    ```bash
    npm run watch:css
    ```

5.  **Start the PHP Development Server:**
    You can use PHP's built-in web server. Ensure you run it from the project root.
    ```bash
    php -S localhost:8000 -t src
    ```

6.  **Access the Application:**
    Open your web browser and navigate to `http://localhost:8000`.

## Instructions for Switching Between Implementations

This `README.md` is specific to the Twig implementation. To switch to the React or Vue.js versions, navigate to their respective directories (`ticket-react/ticket-reactapp` or `ticket-vue/ticket-vue-app`) and follow their `README.md` instructions.

## UI Components and State Structure (Twig)

*   **UI Components:** The application is structured using Twig templates (`.twig` files) which extend a `base.twig` layout. Common elements like `navbar.twig` and `footer.twig` are included.
*   **State Management:** Application state (user session, tickets data) is primarily managed server-side using PHP's `$_SESSION`. Client-side state for authentication simulation uses `localStorage`.
*   **Flash Messages:** A global flash message system (PHP `$_SESSION` and JavaScript in `base.twig`) is used for displaying success and error notifications via toasts.
*   **Form Validation:** Inline error messages are displayed for client-side form validation (e.g., username/password length), while server-side validation errors are shown via toasts.

## Notes on Accessibility and Known Issues

*   **Accessibility:** Efforts have been made to use semantic HTML5 elements, `alt` attributes for images, and basic keyboard navigation. Further auditing with accessibility tools is recommended for full compliance.
*   **Known Issues:**
    *   **Data Persistence:** Ticket data and user sessions are stored in PHP `$_SESSION` and client-side `localStorage`, meaning data will be lost upon server restart or clearing browser data. This is a simulation as per task requirements.
    *   **Real-time Validation:** Client-side real-time form validation (e.g., as-you-type) is not fully implemented; validation occurs on form submission.
    *   **Toast Notifications:** Currently uses `alert()` for some messages (e.g., signup success) and a custom toast for others. The custom toast is basic and could be enhanced with more features (e.g., different icons for error/success, more animation).

## Example Test User Credentials

To log in and test the application:

*   **Username:** `testuser`
*   **Password:** `password123`

(You can also sign up for a new account using any username and a password of at least 4 characters.)