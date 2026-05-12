<?php
/**
 * Optimized Jodhpur Cafe Guide - Common functions and configurations
 */

// Start session for CSRF protection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Configuration
define('CAFES_FILE', 'cafes.txt');
define('ALLOWED_VIBES', ['historic', 'cozy', 'modern']);
define('LOG_FILE', 'error.log');

/**
 * Enhanced error logging function
 */
function logError($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    
    if (!empty($context)) {
        $logMessage .= " Context: " . json_encode($context);
    }
    
    error_log($logMessage, 3, LOG_FILE);
}

/**
 * Handle PHP errors gracefully
 */
function handleError($errno, $errstr, $errfile, $errline) {
    $errorTypes = [
        E_ERROR => 'ERROR',
        E_WARNING => 'WARNING',
        E_PARSE => 'PARSE',
        E_NOTICE => 'NOTICE',
        E_CORE_ERROR => 'CORE_ERROR',
        E_CORE_WARNING => 'CORE_WARNING',
        E_COMPILE_ERROR => 'COMPILE_ERROR',
        E_COMPILE_WARNING => 'COMPILE_WARNING',
        E_USER_ERROR => 'USER_ERROR',
        E_USER_WARNING => 'USER_WARNING',
        E_USER_NOTICE => 'USER_NOTICE',
        E_STRICT => 'STRICT',
        E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
        E_DEPRECATED => 'DEPRECATED',
        E_USER_DEPRECATED => 'USER_DEPRECATED'
    ];
    
    $errorType = $errorTypes[$errno] ?? 'UNKNOWN';
    logError("PHP $errorType: $errstr in $errfile on line $errline");
    
    // Don't execute PHP internal error handler
    return true;
}

// Set custom error handler
set_error_handler('handleError');

/**
 * Cache variable for cafes data
 */
$cafesCache = null;

/**
 * Clear the cafes cache
 */
function clearCafesCache() {
    global $cafesCache;
    $cafesCache = null;
}

/**
 * Load cafes from file with enhanced error handling and caching
 * 
 * @return array Array of cafe data
 */
function loadCafes() {
    global $cafesCache;
    
    // Return cached data if available
    if ($cafesCache !== null) {
        return $cafesCache;
    }
    
    $cafes = [];
    
    if (!file_exists(CAFES_FILE)) {
        logError("Cafes file not found", ['file' => CAFES_FILE]);
        return $cafes;
    }
    
    $lines = @file(CAFES_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    if ($lines === false) {
        logError("Failed to read cafes file", ['file' => CAFES_FILE]);
        return $cafes;
    }
    
    $fieldNames = [
        'name', 'vibe', 'short_description', 'detailed_description', 
        'address', 'rating', 'phone', 'hours', 'google_map_link', 'photo_link'
    ];
    
    foreach ($lines as $lineNumber => $line) {
        $line = trim($line);
        if (empty($line)) continue;
        
        $parts = explode('|', $line);
        if (count($parts) >= 10) {
            // Unescape pipe characters in each field
            $cafe = [];
            foreach ($fieldNames as $index => $fieldName) {
                // For photo_link (last field), join any trailing parts
                if ($fieldName === 'photo_link' && count($parts) > 10) {
                    $cafe[$fieldName] = str_replace('|||', '|', trim(implode('|', array_slice($parts, 9))));
                } else {
                    $cafe[$fieldName] = str_replace('|||', '|', trim($parts[$index]));
                }
            }
            
            // Enhanced validation
            if (validateCafeDataStructure($cafe)) {
                $cafes[] = $cafe;
            } else {
                logError("Invalid cafe data", ['line' => $lineNumber + 1, 'data' => substr($line, 0, 100)]);
            }
        } else {
            logError("Insufficient data fields", ['line' => $lineNumber + 1, 'data' => substr($line, 0, 100)]);
        }
    }
    
    // Cache the result
    global $cafesCache;
    $cafesCache = $cafes;
    return $cafes;
}

/**
 * Validate cafe data structure
 * 
 * @param array $cafe The cafe data to validate
 * @return bool True if valid, false otherwise
 */
function validateCafeDataStructure($cafe) {
    return !empty($cafe['name']) && 
           !empty($cafe['vibe']) && 
           !empty($cafe['short_description']) &&
           !empty($cafe['detailed_description']) &&
           !empty($cafe['address']) &&
           !empty($cafe['rating']) &&
           !empty($cafe['phone']) &&
           !empty($cafe['hours']) &&
           !empty($cafe['google_map_link']) &&
           !empty($cafe['photo_link']) &&
           in_array($cafe['vibe'], ALLOWED_VIBES) &&
           is_numeric($cafe['rating']) &&
           $cafe['rating'] >= 0 &&
           $cafe['rating'] <= 5;
}

/**
 * Handle messages and determine body class
 * 
 * @return array Application state with cafes, messages, and selected cafe
 */
function getAppState() {
    $cafes = loadCafes();
    $messageData = getMessage();
    
    // Handle cafe selection
    $selectedCafe = null;
    $currentVibe = '';
    if (isset($_GET['cafe'])) {
        $selectedCafe = findCafeByName($cafes, $_GET['cafe']);
        if ($selectedCafe) {
            $currentVibe = $selectedCafe['vibe'];
        }
    }
    
    // Determine body class
    $bodyClass = 'homepage';
    if ($selectedCafe && !empty($currentVibe) && in_array($currentVibe, ALLOWED_VIBES)) {
        $bodyClass = $currentVibe;
    }
    
    return [
        'cafes' => $cafes,
        'message' => $messageData['message'],
        'messageType' => $messageData['type'],
        'selectedCafe' => $selectedCafe,
        'currentVibe' => $currentVibe,
        'bodyClass' => $bodyClass
    ];
}

/**
 * Handle success/error messages from GET parameters
 * 
 * @return array Message text and type
 */
function getMessage() {
    $messages = [
        'success' => ['cafe_added' => 'Cafe added successfully!'],
        'error' => [
            'missing_fields' => 'Please fill in all required fields.',
            'invalid_vibe' => 'Please select a valid vibe.',
            'invalid_data' => 'Please check your data format (rating should be 0-5, URLs should be valid).',
            'save_failed' => 'Failed to save cafe. Please try again.'
        ]
    ];
    
    if (isset($_GET['success']) && isset($messages['success'][$_GET['success']])) {
        return ['message' => $messages['success'][$_GET['success']], 'type' => 'success'];
    }
    
    if (isset($_GET['error']) && isset($messages['error'][$_GET['error']])) {
        return ['message' => $messages['error'][$_GET['error']], 'type' => 'error'];
    }
    
    return ['message' => '', 'type' => ''];
}

/**
 * Find cafe by name
 * 
 * @param array $cafes Array of cafes to search
 * @param string $cafeName Name of the cafe to find
 * @return array|null Found cafe or null if not found
 */
function findCafeByName($cafes, $cafeName) {
    $searchName = strtolower(str_replace(' ', '', $cafeName));
    foreach ($cafes as $cafe) {
        if (strtolower(str_replace(' ', '', $cafe['name'])) === $searchName) {
            return $cafe;
        }
    }
    return null;
}

/**
 * Enhanced validation and sanitization of cafe data with security measures
 * 
 * @param array $postData POST data from form submission
 * @return array|false Sanitized cafe data or false on validation failure
 */
function validateCafeData($postData) {
    // CSRF protection check
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        error_log("CSRF token validation failed");
        return false;
    }
    
    // Check if required fields exist
    $requiredFields = ['cafe_name', 'vibe', 'short_description', 'detailed_description', 'address', 'rating', 'phone', 'hours', 'google_map_link', 'photo_link'];
    
    foreach ($requiredFields as $field) {
        if (!isset($postData[$field]) || !is_string($postData[$field])) {
            error_log("Missing or invalid field: $field");
            return false;
        }
    }
    
    // Sanitize and validate input data
    $cafeName = sanitizeInput($postData['cafe_name']);
    $vibe = sanitizeInput($postData['vibe']);
    $shortDescription = sanitizeInput($postData['short_description']);
    $detailedDescription = sanitizeInput($postData['detailed_description']);
    $address = sanitizeInput($postData['address']);
    $rating = sanitizeInput($postData['rating']);
    $phone = sanitizeInput($postData['phone']);
    $hours = sanitizeInput($postData['hours']);
    $googleMapLink = sanitizeInput($postData['google_map_link']);
    $photoLink = sanitizeInput($postData['photo_link']);
    
    // Validate required fields
    if (empty($cafeName) || empty($vibe) || empty($shortDescription) || empty($detailedDescription) || empty($address) || empty($rating) || empty($phone) || empty($hours) || empty($googleMapLink) || empty($photoLink)) {
        error_log("Empty required fields detected");
        return false;
    }
    
    // Enhanced field length validation
    $fieldLimits = [
        'cafe_name' => ['value' => $cafeName, 'limit' => 100],
        'short_description' => ['value' => $shortDescription, 'limit' => 200],
        'detailed_description' => ['value' => $detailedDescription, 'limit' => 1000],
        'address' => ['value' => $address, 'limit' => 200],
        'phone' => ['value' => $phone, 'limit' => 20],
        'hours' => ['value' => $hours, 'limit' => 50]
    ];
    
    foreach ($fieldLimits as $field => $data) {
        if (strlen($data['value']) > $data['limit']) {
            error_log("Field '$field' exceeds maximum length of {$data['limit']} characters");
            return false;
        }
    }
    
    // Validate vibe selection
    if (!in_array($vibe, ALLOWED_VIBES)) {
        error_log("Invalid vibe selection: $vibe");
        return false;
    }
    
    // Enhanced rating validation
    if (!is_numeric($rating) || $rating < 0 || $rating > 5 || !preg_match('/^\d+(\.\d{1,2})?$/', $rating)) {
        error_log("Invalid rating format: $rating");
        return false;
    }
    
    // Enhanced URL validation
    if (!filter_var($googleMapLink, FILTER_VALIDATE_URL) || !filter_var($photoLink, FILTER_VALIDATE_URL)) {
        error_log("Invalid URL format detected");
        return false;
    }
    
    // Additional security checks
    if (containsMaliciousContent($cafeName) || containsMaliciousContent($shortDescription) || containsMaliciousContent($detailedDescription)) {
        error_log("Potentially malicious content detected");
        return false;
    }
    
    // Return sanitized data
    return [
        'name' => htmlspecialchars($cafeName, ENT_QUOTES, 'UTF-8'),
        'vibe' => $vibe,
        'short_description' => htmlspecialchars($shortDescription, ENT_QUOTES, 'UTF-8'),
        'detailed_description' => htmlspecialchars($detailedDescription, ENT_QUOTES, 'UTF-8'),
        'address' => htmlspecialchars($address, ENT_QUOTES, 'UTF-8'),
        'rating' => $rating,
        'phone' => htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'),
        'hours' => htmlspecialchars($hours, ENT_QUOTES, 'UTF-8'),
        'google_map_link' => htmlspecialchars($googleMapLink, ENT_QUOTES, 'UTF-8'),
        'photo_link' => htmlspecialchars($photoLink, ENT_QUOTES, 'UTF-8')
    ];
}

/**
 * Sanitize input data
 * 
 * @param string $input The input to sanitize
 * @return string Sanitized input
 */
function sanitizeInput($input) {
    return trim(strip_tags($input));
}

/**
 * Check for potentially malicious content
 * 
 * @param string $input The input to check
 * @return bool True if malicious content found, false otherwise
 */
function containsMaliciousContent($input) {
    $maliciousPatterns = [
        '/<script/i',
        '/javascript:/i',
        '/on\w+\s*=/i',
        '/eval\s*\(/i',
        '/expression\s*\(/i'
    ];
    
    foreach ($maliciousPatterns as $pattern) {
        if (preg_match($pattern, $input)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Download an image from a URL and save it locally in images/cafes/
 * Returns the local relative path on success, or false on failure.
 */
function downloadAndSaveImage($url, $cafeName) {
    $imagesDir = __DIR__ . '/images/cafes/';

    // Create directory if it doesn't exist
    if (!is_dir($imagesDir)) {
        if (!mkdir($imagesDir, 0755, true)) {
            logError("Failed to create images directory", ['dir' => $imagesDir]);
            return false;
        }
    }

    // Detect extension from URL or Content-Type; default to .jpg
    $urlPath = parse_url($url, PHP_URL_PATH);
    $ext = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowedExts)) {
        $ext = 'jpg';
    }

    // Build a safe filename from cafe name + timestamp
    $safeName = preg_replace('/[^a-z0-9_-]/i', '_', $cafeName);
    $safeName = strtolower(trim($safeName, '_'));
    $filename  = $safeName . '_' . time() . '.' . $ext;
    $localPath = $imagesDir . $filename;

    // Download using cURL so we can set a proper User-Agent and timeout
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36',
        CURLOPT_HTTPHEADER     => ['Referer: ' . $url],
    ]);
    $imageData = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $mimeType  = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($imageData === false || $httpCode !== 200) {
        logError("Failed to download image", ['url' => $url, 'http_code' => $httpCode]);
        return false;
    }

    // Verify it is actually an image via MIME type
    if (!str_starts_with($mimeType, 'image/')) {
        logError("Downloaded content is not an image", ['mime' => $mimeType, 'url' => $url]);
        return false;
    }

    // Fix extension based on actual MIME if needed
    $mimeToExt = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mimeBase = explode(';', $mimeType)[0];
    if (isset($mimeToExt[$mimeBase])) {
        $realExt = $mimeToExt[$mimeBase];
        if ($realExt !== $ext) {
            $filename  = $safeName . '_' . time() . '.' . $realExt;
            $localPath = $imagesDir . $filename;
        }
    }

    if (file_put_contents($localPath, $imageData) === false) {
        logError("Failed to write image to disk", ['path' => $localPath]);
        return false;
    }

    // Return the web-accessible relative path
    return 'images/cafes/' . $filename;
}

/**
 * Save cafe to file with error handling
 * 
 * @param array $cafeData The cafe data to save
 * @return bool True on success, false on failure
 */
function saveCafe($cafeData) {
    // Validate input data
    $requiredFields = ['name', 'vibe', 'short_description', 'detailed_description', 'address', 'rating', 'phone', 'hours', 'google_map_link', 'photo_link'];
    
    if (!is_array($cafeData)) {
        error_log("Invalid cafe data provided to saveCafe function");
        return false;
    }
    
    foreach ($requiredFields as $field) {
        if (!isset($cafeData[$field])) {
            error_log("Missing required field '$field' in cafe data");
            return false;
        }
    }
    
    // Escape pipe characters in data to prevent corruption
    // Use a placeholder that will be converted back when reading
    $fields = [
        str_replace('|', '|||', $cafeData['name']),
        str_replace('|', '|||', $cafeData['vibe']),
        str_replace('|', '|||', $cafeData['short_description']),
        str_replace('|', '|||', $cafeData['detailed_description']),
        str_replace('|', '|||', $cafeData['address']),
        str_replace('|', '|||', $cafeData['rating']),
        str_replace('|', '|||', $cafeData['phone']),
        str_replace('|', '|||', $cafeData['hours']),
        str_replace('|', '|||', $cafeData['google_map_link']),
        str_replace('|', '|||', $cafeData['photo_link'])
    ];
    
    $cafeLine = implode('|', $fields) . PHP_EOL;
    
    $result = @file_put_contents(CAFES_FILE, $cafeLine, FILE_APPEND | LOCK_EX);
    
    if ($result === false) {
        error_log("Failed to save cafe to file: " . CAFES_FILE);
        return false;
    }
    
    return true;
}

/**
 * Process form submission
 */
function processFormSubmission() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php');
        exit;
    }
    
    $cafeData = validateCafeData($_POST);
    
    // Determine error type based on validation
    if ($cafeData === false) {
        $requiredFields = ['cafe_name', 'vibe', 'short_description', 'detailed_description', 
                          'address', 'rating', 'phone', 'hours', 'google_map_link', 'photo_link'];
        $missingFields = false;
        
        foreach ($requiredFields as $field) {
            if (empty(trim($_POST[$field] ?? ''))) {
                $missingFields = true;
                break;
            }
        }
        
        $error = $missingFields ? 'missing_fields' : 'invalid_data';
        header('Location: submit_form.php?error=' . $error);
        exit;
    }
    
    // Try to download and store the image locally
    $localImage = downloadAndSaveImage($cafeData['photo_link'], $cafeData['name']);
    if ($localImage !== false) {
        $cafeData['photo_link'] = $localImage;
    }
    // If download fails we keep the original URL as fallback

    if (saveCafe($cafeData)) {
        // Clear cache after successful save
        clearCafesCache();
        header('Location: index.php?success=cafe_added&cafe=' . urlencode($cafeData['name']));
    } else {
        header('Location: submit_form.php?error=save_failed');
    }
    exit;
}

/**
 * Render HTML head section with improved accessibility and performance
 * 
 * @param string $title The page title
 */
function renderHead($title = 'Jodhpur Cafe Vibe Explorer') {
    // Set cache and security headers
    if (!headers_sent()) {
        header('Cache-Control: public, max-age=3600'); // 1 hour cache
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
        // Security headers
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
    }
    
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Discover the unique atmosphere of Jodhpur\'s finest cafes. Explore historic, cozy, and modern cafe vibes in the Blue City.">
    <meta name="keywords" content="Jodhpur, cafes, coffee, restaurants, historic, cozy, modern, Rajasthan">
    <meta name="author" content="Jodhpur Cafe Guide">
    <meta name="robots" content="index, follow">
    <title>' . htmlspecialchars($title) . '</title>
    <link rel="stylesheet" href="style.css?v=' . filemtime('style.css') . '">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;600&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="dns-prefetch" href="//images.unsplash.com">
    <meta name="theme-color" content="#764ba2">
</head>';
}

/**
 * Render header section with improved accessibility
 * 
 * @param string $title The site title
 * @param string $subtitle The site subtitle
 * @param string $bodyClass CSS class for the body element
 */
function renderHeader($title, $subtitle, $bodyClass = '') {
    echo '<body class="' . htmlspecialchars($bodyClass) . '">
    <div class="container">
        <header class="header glass-card" role="banner">
            <h1 class="site-title">' . htmlspecialchars($title) . '</h1>
            <p class="site-subtitle">' . htmlspecialchars($subtitle) . '</p>
        </header>';
}

/**
 * Render footer
 */
function renderFooter() {
    echo '    </div>
</body>
</html>';
}
?>