<?php
// ##################################################################
// # START OF IN-PAGE ERROR HANDLING AND DEBUG SETUP                #
// ##################################################################
function custom_fatal_error_handler_spider() {
    $last_error = error_get_last();
    if ($last_error && in_array($last_error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR])) {
        $headers_list_str = implode('', headers_list());
        if (php_sapi_name() !== 'cli' && stripos($headers_list_str, 'Content-type: text/html') === false) {
            if (!headers_sent()) {
                echo "<html><head><title>Crawler Fatal Error</title></head><body>";
                echo "<h1>Crawler Execution Halted - Fatal Error</h1>";
            }
        }
        echo "<div style='border: 3px dashed red; padding: 15px; margin: 10px; background-color: #ffeeee; font-family: monospace; z-index: 9999; position: relative;'>";
        echo "<h2 style='color: red;'>SCRIPT EXECUTION HALTED DUE TO FATAL ERROR:</h2>";
        echo "<pre style='white-space: pre-wrap; word-wrap: break-word;'>";
        echo "<strong>Type:</strong> " . htmlspecialchars($last_error['type']) . "\n";
        echo "<strong>Message:</strong> " . htmlspecialchars($last_error['message']) . "\n";
        echo "<strong>File:</strong> " . htmlspecialchars($last_error['file']) . "\n";
        echo "<strong>Line:</strong> " . htmlspecialchars($last_error['line']) . "\n";
        echo "</pre>";
        echo "</div>";
        if (php_sapi_name() !== 'cli' && stripos($headers_list_str, 'Content-type: text/html') === false && !headers_sent()) {
            echo "</body></html>";
        }
    }
}
register_shutdown_function('custom_fatal_error_handler_spider');

function custom_php_error_handler_spider($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    $errortype = [
        E_ERROR=>'Fatal Error', E_WARNING=>'Warning', E_PARSE=>'Parse Error', E_NOTICE=>'Notice',
        E_CORE_ERROR=>'Core Error', E_CORE_WARNING=>'Core Warning', E_COMPILE_ERROR=>'Compile Error',
        E_COMPILE_WARNING=>'Compile Warning', E_USER_ERROR=>'User Error', E_USER_WARNING=>'User Warning',
        E_USER_NOTICE=>'User Notice', E_STRICT=>'Strict Standards', E_RECOVERABLE_ERROR=>'Recoverable Error',
        E_DEPRECATED=>'Deprecated', E_USER_DEPRECATED=>'User Deprecated'
    ];
    $err_type_str = isset($errortype[$errno]) ? $errortype[$errno] : "Unknown error type ($errno)";
    echo "<div style='border: 1px solid orange; padding: 10px; margin: 10px; background-color: #fff5e7; font-family: monospace;'>";
    echo "<strong>PHP " . htmlspecialchars($err_type_str) . ":</strong> " . htmlspecialchars($errstr) . "<br />\n";
    echo "<strong>In File:</strong> " . htmlspecialchars($errfile) . " on line <strong>" . htmlspecialchars($errline) . "</strong><br />\n";
    echo "</div>";
    @ob_flush();@flush();
    return false;
}
set_error_handler("custom_php_error_handler_spider");

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('html_errors', 1);
// ##################################################################
// # END OF IN-PAGE ERROR HANDLING                                  #
// ##################################################################

set_time_limit(300);

if ($argc < 3) {
    echo "Usage: php Spider.php <SeedURL> <MaxPages> [SearchKeyword (optional)]\n";
    exit(1);
}

$seed_url      = $argv[1];
$max_pages     = (int)$argv[2];

// --- Database Configuration ---
$host     = "undcemmysql.mysql.database.azure.com";
$username = "ismail_gargouri";
$database = "ismail_gargouri";
$db_password = "ismail6287";

// --- Stopwords List (CRITICAL: REVIEW THIS LIST) ---
$stopwords = [
    'a', 'an', 'the', 'is', 'are', 'was', 'were', 'be', 'been', 'being', 'have', 'has', 'had',
    'do', 'does', 'did', 'will', 'would', 'should', 'can', 'could', 'may', 'might', 'must',
    'and', 'but', 'or', 'nor', 'for', 'so', 'yet', 'in', 'on', 'at', 'by', 'from', 'to', 'with',
    'about', 'above', 'after', 'again', 'against', 'all', 'am', 'as', 'because', 'before',
    'below', 'between', 'both', 'com', 'de', 'en', 'es', 'fr', 'http', 'https', 'if', 'into',
    'it', 'its', 'itself', 'just', 'me', 'more', 'most', 'my', 'myself', 'no', 'not', 'now',
    'of', 'off', 'once', 'only', 'other', 'our', 'ours', 'ourselves', 'out', 'over', 'own',
    'same', 'she', 'he', 'him', 'her', 'hers', 'his', 'how', 'however', 'i', 'll', 'm', 'o',
    's', 't', 'than', 'that', 'their', 'theirs', 'them', 'themselves', 'then', 'there', 'these',
    'they', 'this', 'those', 'through', 'too', 'under', 'until', 'up', 'very', 'we', 'what',
    'when', 'where', 'which', 'while', 'who', 'whom', 'why', 'www', // 'xml', // Example: Ensure 'xml', 'node', 'types', 'dom' are NOT here
    'you', 'your', 'yours', 'yourself', 'yourselves'
];
$stopwords_map = array_flip(array_map('strtolower', $stopwords));

// --- Helper Functions ---
function normalize_url($base, $relative_url) {
    $base_parts = parse_url($base);
    if (!$base_parts) return false;
    if (parse_url($relative_url, PHP_URL_SCHEME) != '') return $relative_url;
    $scheme = isset($base_parts['scheme']) ? $base_parts['scheme'] : 'http';
    $host   = isset($base_parts['host']) ? $base_parts['host'] : '';
    $port   = isset($base_parts['port']) ? ':' . $base_parts['port'] : '';
    if (strpos($relative_url, '//') === 0) return $scheme . ':' . $relative_url;
    if ($relative_url[0] == '/') return $scheme . '://' . $host . $port . $relative_url;
    $path = isset($base_parts['path']) ? $base_parts['path'] : '/';
    if (substr($path, -1) != '/') $path = dirname($path) . '/';
    if ($path === "//") $path = "/";
    $abs_path_parts = [];
    $base_path_segments = explode('/', trim($path, '/'));
    $relative_path_segments = explode('/', $relative_url);
    $combined_segments = array_filter(array_merge($base_path_segments, $relative_path_segments), function($segment) {
        return $segment !== '' && $segment !== '.';
    });
    $final_segments = [];
    foreach ($combined_segments as $segment) {
        if ($segment === '..') array_pop($final_segments);
        else $final_segments[] = $segment;
    }
    return $scheme . '://' . $host . $port . '/' . implode('/', $final_segments);
}

// --- Main Crawling Logic ---
echo "<html><head><title>Crawling Progress</title></head><body>";
echo "<h1>Crawling Progress</h1>";
echo "<p>Seed URL: " . htmlspecialchars($seed_url) . "</p>";
echo "<p>Max Pages: " . htmlspecialchars($max_pages) . "</p>";
echo "<p>Stopword list check: 'xml' is ".(isset($stopwords_map['xml'])?"a stopword":"NOT a stopword").".</p>"; // Simplified output
echo "<p>Stopword list check: 'node' is ".(isset($stopwords_map['node'])?"a stopword":"NOT a stopword").".</p>";
echo "<p>Stopword list check: 'types' is ".(isset($stopwords_map['types'])?"a stopword":"NOT a stopword").".</p>";
echo "<p>Stopword list check: 'dom' is ".(isset($stopwords_map['dom'])?"a stopword":"NOT a stopword").".</p><hr/>";
@ob_flush();@flush();

$conn = mysqli_init();
if (!$conn) die_html_spider("mysqli_init failed");
if (!mysqli_ssl_set($conn, NULL, NULL, "DigiCertGlobalRootCA.crt.pem", NULL, NULL)) die_html_spider("mysqli_ssl_set failed: " . mysqli_error($conn));
if (!mysqli_real_connect($conn, $host, $username, $db_password, $database, 3306)) die_html_spider('Failed to connect to MySQL: (' . mysqli_connect_errno() . ') ' . mysqli_connect_error());
mysqli_set_charset($conn, "utf8mb4");
echo "<p>Database connection established.</p>";
@ob_flush();@flush();

$queue = [$seed_url];
$visited = [];
$crawled_count = 0;
$seed_url_path_prefix = $seed_url;

while (!empty($queue) && $crawled_count < $max_pages) {
    $current_url = array_shift($queue);
    if (isset($visited[$current_url])) continue;
    $visited[$current_url] = true;

    echo "<p><b>[" . ($crawled_count + 1) . "] Crawling:</b> " . htmlspecialchars($current_url) . "</p>";
    @ob_flush();@flush();

    $escaped_url = escapeshellarg($current_url);
    $html_content = shell_exec("lynx -dump -source " . $escaped_url);

    if (!$html_content) {
        echo "<p style='color:orange;'>Failed to fetch content or empty page for " . htmlspecialchars($current_url) . ".</p>";
        @ob_flush();@flush();
        continue;
    }
    $crawled_count++;

    $page_title = '';
    if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html_content, $matches_title)) {
        $page_title = trim(strip_tags($matches_title[1]));
        $page_title = mb_convert_encoding($page_title, 'UTF-8', mb_detect_encoding($page_title, 'UTF-8, ISO-8859-1', true));
    }
    echo "<p>Title: \"" . htmlspecialchars($page_title) . "\"</p>";

    $meta_keywords = '';
    if (preg_match('/<meta\s+name=["\']keywords["\']\s+content=["\']([^"\']+)["\']/is', $html_content, $matches_keywords)) {
        $meta_keywords = trim($matches_keywords[1]);
    }
    $meta_description = '';
    if (preg_match('/<meta\s+name=["\']description["\']\s+content=["\']([^"\']+)["\']/is', $html_content, $matches_desc)) {
        $meta_description = trim($matches_desc[1]);
    }
    @ob_flush();@flush();

    $stmt_url = $conn->prepare("INSERT INTO url_title (url, title, meta_keywords, meta_description) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), meta_keywords=VALUES(meta_keywords), me\
ta_description=VALUES(meta_description), last_crawled=NOW()");
    if(!$stmt_url) die_html_spider("Prepare failed (url_title insert): (" . $conn->errno . ") " . $conn->error);
    $stmt_url->bind_param("ssss", $current_url, $page_title, $meta_keywords, $meta_description);
    if (!$stmt_url->execute()) {
        echo "<p style='color:red;'>Error inserting/updating url_title for ".htmlspecialchars($current_url).": " . $stmt_url->error . "</p>";
        $stmt_url->close(); @ob_flush();@flush(); continue;
    }
    $urlID = $conn->insert_id;
    if ($urlID == 0) {
        $id_stmt = $conn->prepare("SELECT urlID FROM url_title WHERE url = ?");
        if(!$id_stmt) die_html_spider("Prepare failed (url_title select ID): (" . $conn->errno . ") " . $conn->error);
        $id_stmt->bind_param("s", $current_url); $id_stmt->execute();
        $id_result = $id_stmt->get_result();
        if ($id_row = $id_result->fetch_assoc()) $urlID = $id_row['urlID'];
        $id_stmt->close();
    }
    $stmt_url->close();

    if (!$urlID) {
        echo "<p style='color:red;'>Failed to get urlID for " . htmlspecialchars($current_url) . "</p>";
        @ob_flush();@flush(); continue;
    }
    // echo "<p>DEBUG_MARKER_A: Before title indexing div for urlID: $urlID, Title: \"".htmlspecialchars($page_title)."\"</p>"; // Commented out

    $title_for_indexing = strtolower($page_title);
    $title_for_indexing = preg_replace('/[^a-z0-9\s-]/', '', $title_for_indexing);
    $words_from_title = preg_split('/\s+/', $title_for_indexing);

    // echo "<p>DEBUG_MARKER_B: Entering foreach loop for words_from_title. Word count: ".count($words_from_title)."</p>"; // Commented out
    $indexed_words_summary = [];

    foreach ($words_from_title as $word_token) {
        // echo "<p>DEBUG_MARKER_C: Top of foreach loop for token: [".htmlspecialchars($word_token)."]</p>"; // Commented out
        $current_word_to_index = trim($word_token, " \t\n\r\0\x0B-");
        if (empty($current_word_to_index) || isset($stopwords_map[$current_word_to_index]) || strlen($current_word_to_index) < 2) {
            continue;
        }
        $indexed_words_summary[] = $current_word_to_index; // Collect for summary
        $kwID = null;

        $kw_stmt_select = $conn->prepare("SELECT kwID FROM keywords WHERE keyword = ?");
        if(!$kw_stmt_select) { /* echo "FATAL_PREPARE_KW_SELECT..."; */ continue; } // Silenced for cleaner output
        $kw_stmt_select->bind_param("s", $current_word_to_index);
        if(!$kw_stmt_select->execute()) { /* echo "ERROR_EXEC_KW_SELECT..."; */ $kw_stmt_select->close(); continue; } // Silenced
        $kw_result = $kw_stmt_select->get_result();

        if ($kw_row = $kw_result->fetch_assoc()) {
            $kwID = $kw_row['kwID'];
            $kw_stmt_select->close();
        } else {
            $kw_stmt_select->close();
            $kw_stmt_insert = $conn->prepare("INSERT INTO keywords (keyword) VALUES (?)");
            if(!$kw_stmt_insert) { /* echo "FATAL_PREPARE_KW_INSERT..."; */ continue; } // Silenced
            $kw_stmt_insert->bind_param("s", $current_word_to_index);
            if ($kw_stmt_insert->execute()) {
                $kwID = $conn->insert_id;
            } else {
                 // Silenced: echo "<p style='color:red; margin-left:30px;'>ERROR_EXEC_KW_INSERT...";
            }
            if(isset($kw_stmt_insert) && is_object($kw_stmt_insert) && property_exists($kw_stmt_insert, 'errno')) $kw_stmt_insert->close();
        }

        if ($kwID && $urlID) {
            $index_stmt = $conn->prepare("INSERT IGNORE INTO www_index (kwID, urlID) VALUES (?, ?)");
            if(!$index_stmt) { /* echo "FATAL_PREPARE_WWW_INSERT..."; */ continue; } // Silenced
            $index_stmt->bind_param("ii", $kwID, $urlID);
            if(!$index_stmt->execute()){
                // Silenced: echo "<p style='color:red; margin-left:30px;'>ERROR_EXEC_WWW_INSERT...";
            }
            $index_stmt->close();
        }
        // echo "<p>DEBUG_MARKER_D: Bottom of foreach loop for token: [".htmlspecialchars($word_token)."]</p>"; // Commented out
    } // End foreach word_token

    // echo "<p>DEBUG_MARKER_E: Exited foreach loop for words_from_title.</p>"; // Commented out
    if (!empty($indexed_words_summary)) {
         echo "<p>Indexed words from title: [" . htmlspecialchars(implode('], [', array_unique($indexed_words_summary))) . "]</p>";
    } else {
         echo "<p>No words from title were indexed (all were stopwords, too short, or empty).</p>";
    }
    // echo "<p>DEBUG_MARKER_F: After title indexing div, before link extraction.</p>"; // Commented out
    @ob_flush();@flush();

    if (preg_match_all('/<a\s+(?:[^>]*?\s+)?href=["\']([^"\']+)["\']/is', $html_content, $link_matches)) {
        foreach ($link_matches[1] as $link_href) {
            $link_href = trim($link_href);
            if (empty($link_href) || $link_href[0] == '#' || stripos($link_href, 'javascript:') === 0 || stripos($link_href, 'mailto:') === 0) continue;
            $absolute_link = normalize_url($current_url, $link_href);
            if (!$absolute_link) continue;
            $path_parts = pathinfo($absolute_link);
            $extension = isset($path_parts['extension']) ? strtolower($path_parts['extension']) : '';
            $multimedia_extensions = ['jpg', 'jpeg', 'png', 'gif', 'mp3', 'wav', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'exe'];
            if (in_array($extension, $multimedia_extensions)) continue;
            if (strpos($absolute_link, $seed_url_path_prefix) === 0) {
                if (!isset($visited[$absolute_link]) && !in_array($absolute_link, $queue)) {
                    if (count($queue) < ($max_pages * 5) + 10) array_push($queue, $absolute_link);
                }
            }
        }
    }
    echo "<hr/>";
    @ob_flush();@flush();
}

$conn->close();
echo "<h2>Crawling complete. Processed " . htmlspecialchars($crawled_count) . " pages.</h2>";
echo "</body></html>";
@ob_flush();@flush();

function die_html_spider($message) {
    $html_started = false;
    if (php_sapi_name() !== 'cli') {
        $headers_list_str = implode('', headers_list());
        if (stripos($headers_list_str, 'Content-type: text/html') === false && !headers_sent()) {
             echo "<html><head><title>Crawler Fatal Error</title></head><body>";
             $html_started = true;
        }
    }
    echo "<div style='border: 3px solid red; padding: 10px; margin: 10px; background-color: #ffeeee; font-family: monospace;'>";
    echo "<h2 style='color:red;'>SCRIPT HALTED (die_html_spider):</h2>";
    echo "<pre style='white-space: pre-wrap; word-wrap: break-word;'>" . htmlspecialchars($message) . "</pre>";
    echo "</div>";
    if ($html_started) echo "</body></html>";
    @ob_flush();@flush();
    exit;
}
?>
