<?php
/**
 * TEST PETS DATABASE CONNECTION
 * Save this as test_pets.php in your root directory
 * Access it via: http://localhost/cutepets/test_pets.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
function getDB() {
    $host = "localhost";
    $db   = "cutepets_kenya";
    $user = "root";
    $pass = "";
    try {
        $pdo = new PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        die("Connection Error: " . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Pets Database</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .result-box {
            background: white;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success { border-left: 5px solid #28a745; }
        .error { border-left: 5px solid #dc3545; }
        .info { border-left: 5px solid #17a2b8; }
        h1 { color: #333; }
        h2 { color: #666; margin-top: 0; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f39c12;
            color: white;
            font-weight: bold;
        }
        tr:hover {
            background: #f9f9f9;
        }
        .badge {
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-available { background: #d4edda; color: #155724; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-adopted { background: #f8d7da; color: #721c24; }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <h1>🐾 CutePets Kenya - Database Test</h1>

    <?php
    try {
        // Test 1: Database Connection
        echo '<div class="result-box success">';
        echo '<h2>✓ Test 1: Database Connection</h2>';
        $pdo = getDB();
        echo '<p><strong>Status:</strong> Connected successfully!</p>';
        echo '</div>';

        // Test 2: Check if pets table exists
        echo '<div class="result-box info">';
        echo '<h2>Test 2: Pets Table Structure</h2>';
        $stmt = $pdo->query("DESCRIBE pets");
        $columns = $stmt->fetchAll();
        echo '<p><strong>Columns found:</strong> ' . count($columns) . '</p>';
        echo '<table>';
        echo '<tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th></tr>';
        foreach ($columns as $col) {
            echo '<tr>';
            echo '<td>' . $col['Field'] . '</td>';
            echo '<td>' . $col['Type'] . '</td>';
            echo '<td>' . $col['Null'] . '</td>';
            echo '<td>' . $col['Key'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '</div>';

        // Test 3: Count total pets
        echo '<div class="result-box info">';
        echo '<h2>Test 3: Total Pets Count</h2>';
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM pets");
        $result = $stmt->fetch();
        echo '<p><strong>Total pets in database:</strong> ' . $result['total'] . '</p>';
        echo '</div>';

        // Test 4: Count by status
        echo '<div class="result-box info">';
        echo '<h2>Test 4: Pets by Status</h2>';
        $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM pets GROUP BY status");
        $statuses = $stmt->fetchAll();
        echo '<table>';
        echo '<tr><th>Status</th><th>Count</th></tr>';
        foreach ($statuses as $status) {
            echo '<tr>';
            echo '<td>' . ucfirst($status['status']) . '</td>';
            echo '<td>' . $status['count'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '</div>';

        // Test 5: Fetch available pets (what index.php uses)
        echo '<div class="result-box success">';
        echo '<h2>✓ Test 5: Available Pets (Index.php Query)</h2>';
        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                p.name,
                p.breed,
                p.type,
                p.age_years,
                p.age_months,
                p.size,
                p.gender,
                p.color,
                p.description,
                p.image_url,
                p.images,
                p.status,
                pp.organization_name as provider_name
            FROM pets p
            LEFT JOIN pet_providers_profile pp ON pp.id = p.provider_id
            WHERE p.status = 'available'
            ORDER BY p.created_at DESC
            LIMIT 12
        ");
        $stmt->execute();
        $pets = $stmt->fetchAll();
        
        echo '<p><strong>Available pets found:</strong> ' . count($pets) . '</p>';
        
        if (count($pets) > 0) {
            echo '<table>';
            echo '<tr><th>ID</th><th>Name</th><th>Breed</th><th>Age</th><th>Size</th><th>Gender</th><th>Status</th><th>Provider</th></tr>';
            foreach ($pets as $pet) {
                echo '<tr>';
                echo '<td>' . $pet['id'] . '</td>';
                echo '<td><strong>' . htmlspecialchars($pet['name']) . '</strong></td>';
                echo '<td>' . htmlspecialchars($pet['breed']) . '</td>';
                echo '<td>' . $pet['age_years'] . ' years</td>';
                echo '<td>' . ucfirst($pet['size']) . '</td>';
                echo '<td>' . ucfirst($pet['gender']) . '</td>';
                echo '<td><span class="badge badge-available">' . $pet['status'] . '</span></td>';
                echo '<td>' . ($pet['provider_name'] ?? 'N/A') . '</td>';
                echo '</tr>';
            }
            echo '</table>';
            
            // Show first pet details
            echo '<h3 style="margin-top: 30px;">First Pet Full Details:</h3>';
            echo '<pre style="background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;">';
            print_r($pets[0]);
            echo '</pre>';
        } else {
            echo '<div class="result-box error">';
            echo '<p><strong>⚠ No available pets found!</strong></p>';
            echo '<p>This is why your index.php shows "No Pets Available"</p>';
            echo '</div>';
        }
        echo '</div>';

        // Test 6: Check pet_providers_profile table
        echo '<div class="result-box info">';
        echo '<h2>Test 6: Pet Providers</h2>';
        $stmt = $pdo->query("SELECT id, organization_name FROM pet_providers_profile LIMIT 5");
        $providers = $stmt->fetchAll();
        echo '<p><strong>Providers found:</strong> ' . count($providers) . '</p>';
        if (count($providers) > 0) {
            echo '<table>';
            echo '<tr><th>ID</th><th>Organization Name</th></tr>';
            foreach ($providers as $provider) {
                echo '<tr>';
                echo '<td>' . $provider['id'] . '</td>';
                echo '<td>' . htmlspecialchars($provider['organization_name']) . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        echo '</div>';

        // Test 7: Check for photos
        echo '<div class="result-box info">';
        echo '<h2>Test 7: Pet Photos</h2>';
        $stmt = $pdo->query("SELECT id, name, photo FROM pets WHERE status = 'available' LIMIT 5");
        $photos = $stmt->fetchAll();
        echo '<table>';
        echo '<tr><th>Pet ID</th><th>Name</th><th>Photo Path</th><th>File Exists?</th></tr>';
        foreach ($photos as $photo) {
            $photoPath = 'uploads/' . $photo['photo'];
            $exists = !empty($photo['photo']) && file_exists($photoPath);
            echo '<tr>';
            echo '<td>' . $photo['id'] . '</td>';
            echo '<td>' . htmlspecialchars($photo['name']) . '</td>';
            echo '<td>' . ($photo['photo'] ?? 'No photo') . '</td>';
            echo '<td>' . ($exists ? '✓ Yes' : '✗ No') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        echo '</div>';

        // Summary
        echo '<div class="result-box success">';
        echo '<h2>📊 Summary</h2>';
        echo '<ul>';
        echo '<li>✓ Database connection working</li>';
        echo '<li>✓ Total pets: ' . $result['total'] . '</li>';
        echo '<li>✓ Available pets: ' . count($pets) . '</li>';
        if (count($pets) > 0) {
            echo '<li><strong>✓ Your index.php SHOULD show ' . count($pets) . ' pets!</strong></li>';
            echo '<li>If not showing, check: <code>error_log</code> or browser console</li>';
        } else {
            echo '<li>⚠ No available pets - add pets via provider dashboard</li>';
        }
        echo '</ul>';
        echo '</div>';

    } catch (Exception $e) {
        echo '<div class="result-box error">';
        echo '<h2>✗ Error Occurred</h2>';
        echo '<p><strong>Error:</strong> ' . $e->getMessage() . '</p>';
        echo '<p><strong>File:</strong> ' . $e->getFile() . '</p>';
        echo '<p><strong>Line:</strong> ' . $e->getLine() . '</p>';
        echo '</div>';
    }
    ?>

    <div class="result-box info">
        <h2>💡 Next Steps</h2>
        <ol>
            <li>If pets are showing here but not on index.php, check PHP error logs</li>
            <li>Clear browser cache and refresh index.php</li>
            <li>Check that the PHP code at the top of index.php is correctly fetching pets</li>
            <li>Verify the pets table has <code>status = 'available'</code></li>
            <li>Check that provider_id matches a valid provider in pet_providers_profile</li>
        </ol>
    </div>

</body>
</html>