<?php
/**
 * Front Controller & Router
 * Sistem HVAC RESINDA PARK XXI Karawang
 */

// Load Configuration and Database Connection
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Get the URL path from parameter (provided by .htaccess rewrite)
$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';

// Default route
if ($url === '') {
    redirect('dashboard');
}

// Router Mapping
$routes = [
    // Dashboard Routes
    'dashboard' => ['controller' => 'DashboardController', 'action' => 'index', 'file' => 'DashboardController.php'],
    'dashboard/data' => ['controller' => 'DashboardController', 'action' => 'getDataHarian', 'file' => 'DashboardController.php'],
    
    // Auth Routes
    'auth/login' => ['controller' => 'AuthController', 'action' => 'login', 'file' => 'AuthController.php'],
    'auth/register' => ['controller' => 'AuthController', 'action' => 'register', 'file' => 'AuthController.php'],
    'auth/logout' => ['controller' => 'AuthController', 'action' => 'logout', 'file' => 'AuthController.php'],
    
    // Data HVAC Routes
    'data-hvac' => ['controller' => 'DataHvacController', 'action' => 'index', 'file' => 'DataHvacController.php'],
    'data-hvac/save' => ['controller' => 'DataHvacController', 'action' => 'save', 'file' => 'DataHvacController.php'],
    'data-hvac/update' => ['controller' => 'DataHvacController', 'action' => 'update', 'file' => 'DataHvacController.php'],
    'data-hvac/delete' => ['controller' => 'DataHvacController', 'action' => 'delete', 'file' => 'DataHvacController.php'],
    
    // Report & History Routes
    'report' => ['controller' => 'ReportController', 'action' => 'index', 'file' => 'ReportController.php'],
    'report/export-pdf' => ['controller' => 'ReportController', 'action' => 'exportPDF', 'file' => 'ReportController.php'],
    'report/export-csv' => ['controller' => 'ReportController', 'action' => 'exportCSV', 'file' => 'ReportController.php'],
    'report/print' => ['controller' => 'ReportController', 'action' => 'printReport', 'file' => 'ReportController.php'],
    
    // Studio Config Routes
    'studio' => ['controller' => 'StudioController', 'action' => 'index', 'file' => 'StudioController.php'],
    'studio/add' => ['controller' => 'StudioController', 'action' => 'add', 'file' => 'StudioController.php'],
    'studio/update' => ['controller' => 'StudioController', 'action' => 'update', 'file' => 'StudioController.php'],
    'studio/delete' => ['controller' => 'StudioController', 'action' => 'delete', 'file' => 'StudioController.php'],
    'studio/reset' => ['controller' => 'StudioController', 'action' => 'resetDefault', 'file' => 'StudioController.php'],
    'studio/bulk-update' => ['controller' => 'StudioController', 'action' => 'bulkUpdate', 'file' => 'StudioController.php'],
    
    // User Profile Routes
    'profile' => ['controller' => 'ProfileController', 'action' => 'index', 'file' => 'ProfileController.php'],
    'profile/update' => ['controller' => 'ProfileController', 'action' => 'updateProfile', 'file' => 'ProfileController.php'],
    'profile/change-password' => ['controller' => 'ProfileController', 'action' => 'changePassword', 'file' => 'ProfileController.php'],
];

// Dispatch Request
if (array_key_exists($url, $routes)) {
    $route = $routes[$url];
    $controllerFile = __DIR__ . '/app/controllers/' . $route['file'];
    
    if (file_exists($controllerFile)) {
        require_once $controllerFile;
        $controllerClass = $route['controller'];
        $actionMethod = $route['action'];
        
        if (class_exists($controllerClass)) {
            $controller = new $controllerClass();
            if (method_exists($controller, $actionMethod)) {
                // Execute action and echo output
                $output = $controller->$actionMethod();
                if ($output !== null) {
                    echo $output;
                }
            } else {
                show404("Action '{$actionMethod}' not found in controller '{$controllerClass}'.");
            }
        } else {
            show404("Controller class '{$controllerClass}' not found.");
        }
    } else {
        show404("Controller file '{$route['file']}' not found.");
    }
} else {
    show404("Route '{$url}' not registered.");
}

// 404 Error Helper
function show404($message = '') {
    header("HTTP/1.0 404 Not Found");
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>404 - Halaman Tidak Ditemukan</title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
        <style>
            body { background-color: #f8f9fa; height: 100vh; display: flex; align-items: center; justify-content: center; }
            .error-card { text-align: center; max-width: 500px; padding: 40px; background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        </style>
    </head>
    <body>
        <div class="error-card">
            <h1 class="display-1 text-danger fw-bold"><i class="fas fa-exclamation-triangle"></i> 404</h1>
            <h3 class="mb-3">Halaman Tidak Ditemukan</h3>
            <p class="text-muted mb-4">Maaf, halaman yang Anda cari tidak dapat ditemukan atau tidak terdaftar di sistem.</p>
            <?php if (!empty($message) && error_reporting() !== 0) { ?>
                <div class="alert alert-warning text-start"><small><strong>Debug:</strong> <?php echo htmlspecialchars($message); ?></small></div>
            <?php } ?>
            <a href="<?php echo APP_URL; ?>/dashboard" class="btn btn-primary"><i class="fas fa-home"></i> Kembali ke Dashboard</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}
