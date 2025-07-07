<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

$correct_password = "1234"; // <<< IMPORTANT: SET YOUR STRONG PASSWORD HERE

if (!isset($_POST['password']) || empty($_POST['password'])) {
    header("Content-type: text/html");
    echo "<html><body><h3>Password is required.</h3></body></html>";
    exit;
}

if ($_POST['password'] !== $correct_password) {
    header("Content-type: text/html");
    echo "<html><body><h3>Incorrect password.</h3></body></html>";
    exit;
}

$action = isset($_POST['act']) ? $_POST['act'] : '';
$file_to_display = '';
$is_php_file = false;
$is_html_file = false;

switch ($action) {
    case 'HTML source':
        $file_to_display = 'index.html';
        $is_html_file = true; // Display as plain text
        break;
    case 'Index.php':
        $file_to_display = 'Index.php';
        $is_php_file = true;
        break;
    case 'Spider.php':
        $file_to_display = 'Spider.php';
        $is_php_file = true;
        break;
    case 'List.php':
        $file_to_display = 'List.php';
        $is_php_file = true;
        break;
    case 'Clear.php':
        $file_to_display = 'Clear.php';
        $is_php_file = true;
        break;
    case 'SQL Schema': // Changed from 'SQL' to be more descriptive
        $file_to_display = 'db_schema.sql';
        break;
    case 'Check.php': // Display itself
        $file_to_display = 'Check.php';
        $is_php_file = true;
        break;
    case 'DigiCertGlobalRootCA.crt.pem':
        $file_to_display = 'DigiCertGlobalRootCA.crt.pem';
        break;
    case 'Help File': // For Help.html
        $file_to_display = 'Help.html';
        $is_html_file = true; // Display as plain text
        break;
    default:
        header("Content-type: text/html");
        echo "<html><body><h3>Invalid action specified for source display.</h3></body></html>";
        exit;
}

if (!empty($file_to_display)) {
    if (file_exists($file_to_display)) {
        // As per instruction screenshot, display PHP files as plain text (like 'more' or 'cat')
        // Use highlight_file for better readability if allowed, but spec implies raw text.
        header("Content-type: text/plain; charset=utf-8");
        // The professor's example screenshot (for `check.php`) for the plagiarism-proof part
        // shows the PHP source code directly, not highlighted.
        // So, file_get_contents() is probably closer to the requirement for PHP files too.
        // If highlight_file() is acceptable and preferred:
        // if ($is_php_file) {
        //    highlight_file($file_to_display);
        // } else {
        //    echo htmlspecialchars(file_get_contents($file_to_display));
        // }
        // Adhering to 'plain text' output for all as per template.
        echo file_get_contents($file_to_display);

            } else {
        header("Content-type: text/html");
        echo "<html><body><h3>File not found: " . htmlspecialchars($file_to_display) . ". Ensure it is in the correct path (public_html/515/1/).</h3></body></html>";
    }
} else {
    // This case should not be reached if switch statement is exhaustive for button values
    header("Content-type: text/html");
    echo "<html><body><h3>No file specified for display.</h3></body></html>";
}
?>
