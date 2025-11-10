<?php
if (!function_exists('connectDB')) {
    function connectDB() {
        $host = 'localhost';
        $db = 'ccsud_gestionale';
        $user = 'root';
        $pass = '';
        try {
            return new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
}

if (!function_exists('ensureCompanyColorsTable')) {
    /**
     * Ensure the helper table that stores the colour associated to each company exists.
     */
    function ensureCompanyColorsTable(PDO $db): void
    {
        $db->exec(<<<SQL
            CREATE TABLE IF NOT EXISTS company_colors (
                company_id INT PRIMARY KEY,
                color VARCHAR(7) NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_company_color_company
                    FOREIGN KEY (company_id) REFERENCES companies(id)
                    ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);
    }
}

if (!function_exists('getCompanyColorPalette')) {
    /**
     * Return the base palette used across the application.
     */
    function getCompanyColorPalette(): array
    {
        return [
            '#0B5ED7', // Primary blue
            '#DC3545', // Red
            '#198754', // Emerald green
            '#F39C12', // Orange
            '#6F42C1', // Purple
            '#20C997', // Teal
            '#FD7E14', // Vibrant orange
            '#0DCAF0', // Cyan
            '#E83E8C', // Pink
            '#1ABC9C', // Sea green
        ];
    }
}

if (!function_exists('getPreferredColorForCompany')) {
    /**
     * Assign a deterministic colour to the well known companies so legacy branding stays intact.
     */
    function getPreferredColorForCompany(string $name): ?string
    {
        $map = [
            'CCSUD'          => '#0B5ED7',
            'CGM'            => '#DC3545',
            'CCNORD'         => '#198754',
            'SAN LUCA HOTEL' => '#F39C12',
        ];

        $key = strtoupper(trim($name));
        return $map[$key] ?? null;
    }
}

function addUser($username, $password, $role_id) {
    $db = connectDB();
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (username, password, role_id) VALUES (?, ?, ?)");
    return $stmt->execute([$username, $hash, $role_id]);
}

function getUserByUsername($username) {
    $db = connectDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    return $stmt->fetch();
}

function verifyUser($username, $password) {
    $db = connectDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return false;
}

function getProductsBySubcategory($subcategoryId) {
    $db = connectDB();
    $stmt = $db->prepare("SELECT id, name, description, price, quantity FROM products WHERE subcategory_id = ?");
    $stmt->execute([$subcategoryId]);
    return $stmt->fetchAll();
}

function logActivity($userId, $action, $description, $ipAddress, $userAgent)
{
    $db = connectDB();
    try {
        $stmt = $db->prepare("
            INSERT INTO logs (user_id, action, description, ip_address, user_agent, created_at) 
            VALUES (:user_id, :action, :description, :ip_address, :user_agent, NOW())
        ");
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':description' => $description,
            ':ip_address' => $ipAddress,
            ':user_agent' => $userAgent,
        ]);
    } catch (PDOException $e) {
        error_log("Errore nel logActivity: " . $e->getMessage());
        // Puoi decidere come gestire ulteriormente l'errore
    }
}

function executeAndLog(PDO $db, $query, $params, $userId, $action)
{
    try {
        $stmt = $db->prepare($query);
        $stmt->execute($params);

        // Registra l'attività nei log
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        logActivity($userId, $action, $query, $ipAddress, $userAgent);

        return $stmt;
    } catch (PDOException $e) {
        die('Errore durante l\'esecuzione della query: ' . $e->getMessage());
    }
}

/**
 * Nuove Funzioni Aggiunte
 */

// Recupera tutte le categorie
function getCategories(PDO $db) {
    $stmt = $db->prepare("SELECT id, name FROM categories ORDER BY name");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Recupera tutti i fornitori
function getSuppliers(PDO $db) {
    $stmt = $db->prepare("SELECT id, name FROM suppliers ORDER BY name");
    $stmt->execute();
    return $stmt->fetchAll();
}

if (!function_exists('getAssignedCompanyColors')) {
    /**
     * Return an associative array of company_id => colour stored in the database.
     */
    function getAssignedCompanyColors(PDO $db): array
    {
        ensureCompanyColorsTable($db);

        $stmt = $db->query('SELECT company_id, color FROM company_colors');
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        return array_map('strtoupper', $rows);
    }
}

if (!function_exists('getNextAvailableCompanyColor')) {
    /**
     * Pick the first colour from the palette that is not currently in use.
     */
    function getNextAvailableCompanyColor(PDO $db, ?string $preferred = null): string
    {
        $assigned = getAssignedCompanyColors($db);
        $used = array_map('strtoupper', array_values($assigned));

        if ($preferred) {
            $preferred = strtoupper($preferred);
            if (!in_array($preferred, $used, true)) {
                return $preferred;
            }
        }

        foreach (getCompanyColorPalette() as $color) {
            if (!in_array(strtoupper($color), $used, true)) {
                return $color;
            }
        }

        // If all palette colours are in use generate a new one algorithmically.
        $randomColor = '#';
        for ($i = 0; $i < 6; $i++) {
            $randomColor .= dechex(random_int(0, 15));
        }

        return strtoupper($randomColor);
    }
}

if (!function_exists('ensureCompanyColor')) {
    /**
     * Ensure a company has a colour assigned and return it.
     */
    function ensureCompanyColor(PDO $db, int $companyId, string $companyName, ?string $existing = null): string
    {
        ensureCompanyColorsTable($db);

        if (!empty($existing)) {
            return strtoupper($existing);
        }

        $stmt = $db->prepare('SELECT color FROM company_colors WHERE company_id = ?');
        $stmt->execute([$companyId]);
        $color = $stmt->fetchColumn();
        if ($color) {
            return strtoupper($color);
        }

        $preferred = getPreferredColorForCompany($companyName);
        $colorToAssign = getNextAvailableCompanyColor($db, $preferred);

        $insert = $db->prepare('INSERT INTO company_colors (company_id, color) VALUES (?, ?)');
        $insert->execute([$companyId, strtoupper($colorToAssign)]);

        return strtoupper($colorToAssign);
    }
}

if (!function_exists('getCompanyColorsMap')) {
    /**
     * Retrieve every company along with its colour.
     */
    function getCompanyColorsMap(PDO $db): array
    {
        ensureCompanyColorsTable($db);

        $stmt = $db->query('SELECT c.id, c.name, cc.color FROM companies c LEFT JOIN company_colors cc ON c.id = cc.company_id ORDER BY c.name');
        $companies = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $company) {
            $companies[$company['id']] = [
                'name'  => $company['name'],
                'color' => ensureCompanyColor($db, (int)$company['id'], $company['name'], $company['color'] ?? null),
            ];
        }

        return $companies;
    }
}

if (!function_exists('getCompanyColorById')) {
    function getCompanyColorById(PDO $db, $companyId): string
    {
        if ($companyId === 'all' || !$companyId) {
            return '#0B5ED7';
        }

        $map = getCompanyColorsMap($db);

        return $map[$companyId]['color'] ?? '#0B5ED7';
    }
}
?>
