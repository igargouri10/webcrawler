<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

if (php_sapi_name() !== 'cli') {
    echo "This script is intended to be run from the command line via Index.php.";
    exit;
}

$search_query_input = isset($argv[1]) ? trim($argv[1]) : '';

// --- Database Configuration ---
$host     = "undcemmysql.mysql.database.azure.com";
$username = "ismail_gargouri";
$database = "ismail_gargouri";
$db_password = "ismail6287";

$conn = mysqli_init();
if (!$conn) die("mysqli_init failed");
if (!mysqli_ssl_set($conn, NULL, NULL, "DigiCertGlobalRootCA.crt.pem", NULL, NULL)) die("mysqli_ssl_set failed: " . mysqli_error($conn));
if (!mysqli_real_connect($conn, $host, $username, $db_password, $database, 3306)) die('Failed to connect to MySQL: (' . mysqli_connect_errno() . ') ' . mysqli_connect_error());
mysqli_set_charset($conn, "utf8mb4");

echo "<!DOCTYPE html><html><head><title>Search Results</title>";
echo "<link rel='stylesheet' type='text/css' href='http://undcemcs01.und.edu/~wen.chen.hu/css/1.css' />";
echo "</head><body><center>";
echo "<h1>Search Results</h1>";

if (empty($search_query_input)) {
    echo "<p>Displaying all indexed pages (no search term provided).</p>";
    $sql = "SELECT ut.urlID, ut.url, ut.title, ut.meta_keywords, ut.meta_description, 0 AS keywords_matched
            FROM url_title ut
            ORDER BY ut.title ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) die("Prepare failed (list all): " . $conn->error);
} else {
    echo "<p>Search results for: <strong>" . htmlspecialchars($search_query_input) . "</strong></p>";
    $search_terms_raw = preg_split('/\s+/', strtolower($search_query_input));
    $search_terms = [];
    $placeholders = [];
    $bind_types = "";

    // Basic stopword list for search terms (can be more comprehensive or use DB)
    $search_stopwords = ['a', 'an', 'the', 'is', 'of', 'to', 'in', 'and', 'or'];
    $search_stopwords_map = array_flip($search_stopwords);

    foreach ($search_terms_raw as $term) {
        $term = trim(preg_replace('/[^a-z0-9-]/', '', $term)); // Clean term
        if (!empty($term) && strlen($term) > 1 && !isset($search_stopwords_map[$term])) {
            $search_terms[] = $term;
            $placeholders[] = '?';
            $bind_types .= 's';
        }
    }
    if (empty($search_terms)) {
        echo "<p>No valid search terms after filtering. Displaying all pages.</p>";
        $sql = "SELECT ut.urlID, ut.url, ut.title, ut.meta_keywords, ut.meta_description, 0 AS keywords_matched
                FROM url_title ut
                ORDER BY ut.title ASC";
        $stmt = $conn->prepare($sql);
        if (!$stmt) die("Prepare failed (list all after filter): " . $conn->error);
    } else {
        $placeholders_str = implode(',', $placeholders);
        // This query counts distinct matched keywords from the title for ranking.
        $sql = "SELECT ut.urlID, ut.url, ut.title, ut.meta_keywords, ut.meta_description, COUNT(DISTINCT k.kwID) AS keywords_matched
                FROM url_title ut
                JOIN www_index wi ON ut.urlID = wi.urlID
                JOIN keywords k ON wi.kwID = k.kwID
                WHERE k.keyword IN (" . $placeholders_str . ")
                GROUP BY ut.urlID, ut.url, ut.title, ut.meta_keywords, ut.meta_description
                ORDER BY keywords_matched DESC, ut.title ASC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) die("Prepare failed (search): " . $conn->error . " SQL: " . $sql);
        $stmt->bind_param($bind_types, ...$search_terms);
    }
}
$stmt->execute();
$result = $stmt->get_result();

echo "<table id='table3' width='96%' border='1' cellspacing='1' cellpadding='3' class='shadow'>";
echo "<thead><tr>";
echo "<th width='05%'>No.</th>";
echo "<th width='10%'>Matches</th>"; // Number of keywords matched
echo "<th width='25%'>URL</th>";
echo "<th width='20%'>Page Title</th>";
echo "<th width='20%'>Indexed Keywords (from Meta)</th>"; // What was `meta_keywords`
echo "<th width='20%'>Page Description (from Meta)</th>";
echo "</tr></thead><tbody>";

$no = 1;
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $no++ . "</td>";
        echo "<td>" . htmlspecialchars($row['keywords_matched']) . "</td>";
        echo "<td><a target='_blank' href='" . htmlspecialchars($row['url']) . "'>" . htmlspecialchars($row['url']) . "</a></td>";
        echo "<td>" . htmlspecialchars($row['title'] ?: 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['meta_keywords'] ?: 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['meta_description'] ?: 'N/A') . "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6'>No results found.</td></tr>";
}

echo "</tbody></table>";
echo "</center></body></html>";

$stmt->close();
$conn->close();
?>

