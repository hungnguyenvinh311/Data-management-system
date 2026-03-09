<?php
// 1. Database Configuration
$host = "localhost";
$port = "5432"; 
$dbname = "mydb"; 
$user = "postgres";
$password = "thaibinh123"; 

header('Content-Type: application/json');

$gid = isset($_GET['gid']) ? intval($_GET['gid']) : 0;
$table = isset($_GET['table']) ? $_GET['table'] : '';

// 2. Security Whitelist for all 5 requested tables
$allowed_tables = ['bounds', 'building', 'garbadge', 'instruction-generated', 'road'];

if (!in_array($table, $allowed_tables)) {
    echo json_encode(['error' => 'Invalid layer selected']);
    exit;
}

if ($gid <= 0) {
    echo json_encode(['error' => 'GID must be a positive integer']);
    exit;
}

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    
    // 3. Transformation Query
    // We use ST_SetSRID(geom, 3405) for the Hung Yen coordinate system
    // Double quotes around "$table" handle the hyphen in 'instruction-generated'
    // $sql = "SELECT gid, ST_AsGeoJSON(ST_Transform(ST_SetSRID(geom, 3405), 4326)) AS geojson 
    //         FROM public.\"$table\" 
    //         WHERE gid = :gid";

    $sql = "SELECT gid, 
        ST_AsGeoJSON(
            ST_Transform(
                ST_SetSRID(
                    ST_Translate(geom, -308000, 294000), 
                3405), 
            4326)
        ) AS geojson 
        FROM public.\"$table\" 
        WHERE gid = :gid";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['gid' => $gid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $feature = [
            'type' => 'Feature',
            'geometry' => json_decode($row['geojson']),
            'properties' => [
                'gid' => $row['gid'],
                'layer' => $table
            ]
        ];
        echo json_encode($feature);
    } else {
        echo json_encode(['error' => "Object not found in $table"]);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>