<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

# Get and sanitize inputs
$keyword    = isset($_POST["keyword"]) ? trim($_POST["keyword"]) : '';
$URL        = isset($_POST["URL"]) ? trim($_POST["URL"]) : '';
$page_limit = isset($_POST["page_limit"]) ? (int)$_POST["page_limit"] : 10; // Default to 10
$action     = isset($_POST["act"]) ? $_POST["act"] : '';

# Basic security: remove some potentially harmful characters if they weren't caught by input types
$meta_chars = array(";", ">", ">>", "<", "*", "?", "&", "|", "`", "$", "(", ")"); # Expanded list
$keyword    = str_replace($meta_chars, "", $keyword);
// URL validation should ideally be more robust, but type="url" in HTML helps.
// $URL        = filter_var($URL, FILTER_SANITIZE_URL); // Consider more robust sanitization/validation

// Path to PHP interpreter
$php_executable = "/usr/bin/php"; // Adjust if necessary

if ( $action == "Clear system" ) {
  header( "Content-type: text/plain" );
  system( $php_executable . " Clear.php" );
}
elseif ( $action == "Index web pages" ) {
  if (empty($URL)) {
    echo "Seed URL is required to index web pages.";
    exit;
  }
  if ($page_limit < 1 || $page_limit > 500) {
      echo "Page limit must be between 1 and 500.";
      exit;
  }
  header( "Content-type: text/html" ); // Spider.php will output HTML for progress
  // Pass keyword for potential future use by spider, though current req is title-based indexing
  system( $php_executable . " Spider.php " . escapeshellarg($URL) . " " . (int)$page_limit . " " . escapeshellarg($keyword) );
}
elseif ( $action == "List indexes" ) {
  header( "Content-type: text/html" );
  system( $php_executable . " List.php " . escapeshellarg($keyword) );
}
elseif ( $action == "Help" ) {
  header( "Content-type: text/html" );
  if (file_exists("Help.html")) {
    readfile( "Help.html" );
  } else {
    echo "Help file not found.";
  }
}
// "Display Crawler Source" is now handled by Check.php
// elseif($_POST["act"] == "Display Crawler Source"){
//   header( "Content-type: text/html" );
//   system( "more Spider.php" ); // Not secure, and should be via Check.php
// }
else {
  header( "Content-type: text/html" );
  echo( "<html><body>" );
  echo( "<h3>No such option or action not recognized: " . htmlspecialchars($action) . "</h3>" );
  echo( "</body></html>" );
}

?>
