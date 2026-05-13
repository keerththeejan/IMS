<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>🔍 Deep Scan: index.php</h2><pre>";

$code = file_get_contents(__DIR__ . '/index.php');

// 1. Show all require/include statements
echo "📦 Includes & Requires:\n";
preg_match_all('/(require|include)(_once)?\s*[\(\s][\'"](.+?)[\'"]/i', $code, $matches);
if (!empty($matches[3])) {
    foreach ($matches[3] as $file) {
        $full = __DIR__ . '/' . $file;
        echo (file_exists($full) ? "✅" : "❌ MISSING") . " → $file\n";
    }
} else {
    echo "➖ None found\n";
}

// 2. Check for DB connection
echo "\n🗄️ Database Connection Strings Found:\n";
preg_match_all('/(mysqli_connect|new mysqli|new PDO)\s*\(([^\)]+)\)/i', $code, $dbMatches);
if (!empty($dbMatches[0])) {
    foreach ($dbMatches[0] as $db) {
        echo "➡️  " . htmlspecialchars($db) . "\n";
    }
} else {
    echo "➖ None found\n";
}

// 3. Test DB connection directly
echo "\n🔌 Testing MySQL Connection:\n";
$conn = @mysqli_connect("localhost", "root", "", "");
if ($conn) {
    echo "✅ MySQL is reachable (root / no password)\n";
    
    // List databases
    $dbs = mysqli_query($conn, "SHOW DATABASES");
    echo "📂 Available Databases:\n";
    while ($row = mysqli_fetch_row($dbs)) {
        echo "   - " . $row[0] . "\n";
    }
    mysqli_close($conn);
} else {
    echo "❌ MySQL connection failed: " . mysqli_connect_error() . "\n";
}

// 4. List all files in folder
echo "\n📁 All Files in /ict/:\n";
foreach (scandir(__DIR__) as $f) {
    if ($f === '.' || $f === '..') continue;
    echo "   - $f\n";
}

echo "</pre>";
?>