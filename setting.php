<?php
session_start();

// ==================================================================
// BACKEND CONFIGURATION
// ==================================================================
// CSRF Protection
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Settings Management
$configFile = 'settings.json';
$defaultSettings = [
    'platformName' => 'FoodShare',
    'timezone' => 'UTC+8',
    'twoFactorAuth' => true,
    'passwordPolicy' => false,
    'sessionTimeout' => 30,
    'primaryColor' => '#4361ee',
    'themeMode' => 'system'
];

function loadSettings() {
    global $configFile, $defaultSettings;
    
    if (file_exists($configFile)) {
        $settings = json_decode(file_get_contents($configFile), true);
        return array_merge($defaultSettings, $settings);
    }
    return $defaultSettings;
}

// Handle Form Submission
$error = null;
$success = null;
$settings = loadSettings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        die('CSRF token validation failed');
    }
    
    $newSettings = [
        'platformName' => htmlspecialchars(trim($_POST['platformName'] ?? '')),
        'timezone' => in_array($_POST['timezone'] ?? '', ['UTC+0', 'UTC+8', 'UTC-5']) 
                     ? $_POST['timezone'] 
                     : $defaultSettings['timezone'],
        'twoFactorAuth' => isset($_POST['twoFactorAuth']),
        'passwordPolicy' => isset($_POST['passwordPolicy']),
        'sessionTimeout' => min(max((int)($_POST['sessionTimeout'] ?? 30), 15), 1440),
        'primaryColor' => preg_match('/^#[a-f0-9]{6}$/i', $_POST['primaryColor'] ?? '#0d6efd') 
                        ? $_POST['primaryColor'] 
                        : $defaultSettings['primaryColor'],
        'themeMode' => in_array($_POST['themeMode'] ?? '', ['system', 'light', 'dark']) 
                      ? $_POST['themeMode'] 
                      : 'system'
    ];

    if (empty($newSettings['platformName'])) {
        $error = 'Platform name cannot be empty';
    } else {
        if (file_put_contents($configFile, json_encode($newSettings, JSON_PRETTY_PRINT))) {
            $success = 'Settings updated successfully!';
            $settings = $newSettings;
            
            // Apply to session for immediate feedback
            $_SESSION['theme_mode'] = $settings['themeMode'];
            $_SESSION['primary_color'] = $settings['primaryColor'];
            
            // Apply to all pages by generating a CSS file
            generateThemeCSS($settings['primaryColor']);
        } else {
            $error = 'Failed to save settings. Check file permissions.';
        }
    }
}

// Generate CSS file with theme colors
function generateThemeCSS($primaryColor) {
    $css = ":root {
        --primary: $primaryColor;
        --primary-light: " . adjustBrightness($primaryColor, 30) . ";
        --primary-dark: " . adjustBrightness($primaryColor, -30) . ";
        --primary-transparent: " . hex2rgba($primaryColor, 0.1) . ";
    }";
    
    file_put_contents('theme.css', $css);
}

// Helper functions for color manipulation
function adjustBrightness($hex, $percent) {
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, min(255, $r + $r * $percent / 100));
    $g = max(0, min(255, $g + $g * $percent / 100));
    $b = max(0, min(255, $b + $b * $percent / 100));
    
    return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT) 
               . str_pad(dechex($g), 2, '0', STR_PAD_LEFT) 
               . str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
}

function hex2rgba($hex, $opacity) {
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return "rgba($r, $g, $b, $opacity)";
}

// Generate theme.css if it doesn't exist
if (!file_exists('theme.css')) {
    generateThemeCSS($settings['primaryColor']);
}

// Apply theme settings from session for immediate feedback
$currentTheme = $_SESSION['theme_mode'] ?? $settings['themeMode'];
$currentColor = $_SESSION['primary_color'] ?? $settings['primaryColor'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $currentTheme === 'system' ? 'auto' : $currentTheme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($settings['platformName']) ?> - Admin Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Theme CSS generated from settings -->
    <link rel="stylesheet" href="theme.css">
    
    <style>
        :root {
            --success: #06d6a0;
            --warning: #ffd166;
            --danger: #ef476f;
            --dark: #212529;
            --light: #f8f9fa;
            --sidebar-bg: #1e2a4a;
            --sidebar-header-bg: #0f1a35;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 20px;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--sidebar-bg), var(--sidebar-header-bg));
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 15px;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 10px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        
        .sidebar .nav-link.active {
            color: white;
            background-color: var(--primary);
        }
        
        .sidebar .nav-link i {
            width: 24px;
            text-align: center;
            margin-right: 10px;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
        
        .dashboard-header h1 {
            font-weight: 700;
        }
        
        .dashboard-header p {
            opacity: 0.9;
        }
        
        .settings-card {
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            background-color: var(--bs-body-bg);
            transition: all 0.3s ease;
        }
        
        .nav-tabs .nav-link {
            border: none;
            color: #666;
            font-weight: 500;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 0 5px;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary);
            background-color: var(--primary-transparent);
            border-bottom: 3px solid var(--primary);
        }
        
        .tab-content {
            padding: 20px 0;
        }
        
        .theme-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
            background-color: var(--bs-primary);
        }
        
        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 10px;
            border: 2px solid #dee2e6;
            vertical-align: middle;
            background-color: var(--primary);
        }
        
        .logo-preview {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 15px;
            display: block;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .text-primary {
            color: var(--primary) !important;
        }
        
        .badge-primary {
            background-color: var(--primary);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                z-index: 1000;
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .sidebar-toggler {
                display: block !important;
                position: fixed;
                top: 10px;
                left: 10px;
                z-index: 1100;
            }
            .main-content {
                padding-left: 15px;
            }
        }
    </style>
</head>
<body>
    <button class="btn btn-primary sidebar-toggler d-none" id="sidebarToggle">
        <i class="bi bi-list"></i>
    </button>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse mb-4">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4 pt-3">
                        <h4 class="text-white"><i class="bi bi-shop me-2"></i>Food Bridge Admin</h4>
                        <hr class="mt-3 bg-light">
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="admindashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                         </li>
                         <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-gear me-2"></i>User 
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark">
                                <li><a class="dropdown-item" href="addadmin.php"><i class="bi bi-shield-plus me-2"></i>Add User</a></li>
                                <li><a class="dropdown-item" href="adddresturent.php"><i class="bi bi-shop me-2"></i>Add Restaurant</a></li>
                                <li><a class="dropdown-item" href="adddngo.php"><i class="bi bi-people me-2"></i>Add NGO</a></li>
                            </ul>
                        </li>
                        <li class="nav-item"><a class="nav-link" href="addresturent.php"><i class="bi bi-shop me-2"></i>Restaurants</a></li>
                        <li class="nav-item"><a class="nav-link" href="addngo.php"><i class="bi bi-people-fill me-2"></i>NGOs</a></li>
                        <li class="nav-item"><a class="nav-link" href="adddonation.php"><i class="bi bi-basket me-2"></i>Donations</a></li>
                        <li class="nav-item"><a class="nav-link" href="manage_messages.php"><i class="bi bi-envelope me-2"></i>Messages</a></li>
                        <li class="nav-item"><a class="nav-link" href="report.php"><i class="bi bi-graph-up me-2"></i>Reports</a></li>
                        <li class="nav-item"><a class="nav-link active" href="setting.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li class="nav-item mt-3"><a class="nav-link text-warning" href="#"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Dashboard Header -->
                <div class="dashboard-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1><i class="bi bi-gear me-3"></i>System Settings</h1>
                            <p class="mb-0">Configure platform settings and preferences</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="d-inline-block bg-white text-dark p-2 rounded-pill">
                                <i class="bi bi-calendar-check me-2"></i>
                                <?php echo date('F j, Y'); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alerts -->
                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-2"></i> <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle me-2"></i> <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Settings Form -->
                <form method="post" id="settings-form">
                    <!-- Tabs Navigation -->
                    <nav>
                        <div class="nav nav-tabs mb-4" id="nav-tab" role="tablist">
                            <button class="nav-link active" id="nav-general-tab" data-bs-toggle="tab" 
                                    data-bs-target="#nav-general" type="button" role="tab" 
                                    aria-controls="nav-general" aria-selected="true">
                                <i class="bi bi-sliders me-2"></i>General
                            </button>
                            <button class="nav-link" id="nav-security-tab" data-bs-toggle="tab" 
                                    data-bs-target="#nav-security" type="button" role="tab" 
                                    aria-controls="nav-security" aria-selected="false">
                                <i class="bi bi-shield-lock me-2"></i>Security
                            </button>
                            <button class="nav-link" id="nav-appearance-tab" data-bs-toggle="tab" 
                                    data-bs-target="#nav-appearance" type="button" role="tab" 
                                    aria-controls="nav-appearance" aria-selected="false">
                                <i class="bi bi-palette me-2"></i>Appearance
                            </button>
                        </div>
                    </nav>

                    <!-- Tabs Content -->
                    <div class="tab-content" id="nav-tabContent">
                        <!-- General Settings -->
                        <div class="tab-pane fade show active" id="nav-general" role="tabpanel" 
                            aria-labelledby="nav-general-tab">
                            <div class="settings-card">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="platformName" class="form-label">Platform Name</label>
                                        <input type="text" class="form-control" id="platformName" 
                                            name="platformName" value="<?= htmlspecialchars($settings['platformName']) ?>" required>
                                        <div class="mt-2">
                                            <small class="text-muted">Preview:</small>
                                            <span class="logo-preview" id="platformNamePreview"><?= htmlspecialchars($settings['platformName']) ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="timezone" class="form-label">Timezone</label>
                                        <select class="form-select" id="timezone" name="timezone" required>
                                            <option value="UTC+0" <?= $settings['timezone'] === 'UTC+0' ? 'selected' : '' ?>>UTC+0 (London)</option>
                                            <option value="UTC+8" <?= $settings['timezone'] === 'UTC+8' ? 'selected' : '' ?>>UTC+8 (Singapore)</option>
                                            <option value="UTC-5" <?= $settings['timezone'] === 'UTC-5' ? 'selected' : '' ?>>UTC-5 (New York)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Security Settings -->
                        <div class="tab-pane fade" id="nav-security" role="tabpanel" 
                            aria-labelledby="nav-security-tab">
                            <div class="settings-card">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" 
                                                id="twoFactorAuth" name="twoFactorAuth" <?= $settings['twoFactorAuth'] ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="twoFactorAuth">
                                                2-Factor Authentication
                                            </label>
                                        </div>
                                        <div class="form-check form-switch mt-3">
                                            <input class="form-check-input" type="checkbox" 
                                                id="passwordPolicy" name="passwordPolicy" <?= $settings['passwordPolicy'] ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="passwordPolicy">
                                                Password Complexity Requirements
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="sessionTimeout" class="form-label">Session Timeout</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="sessionTimeout" 
                                                name="sessionTimeout" value="<?= $settings['sessionTimeout'] ?>" min="15" step="5" required>
                                            <span class="input-group-text">minutes</span>
                                        </div>
                                        <small class="text-muted">Minutes of inactivity before automatic logout (15-1440)</small>
                                        <div class="mt-2">
                                            <input type="range" class="form-range" min="15" max="1440" step="5" 
                                                value="<?= $settings['sessionTimeout'] ?>" id="sessionTimeoutRange">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Appearance Settings -->
                        <div class="tab-pane fade" id="nav-appearance" role="tabpanel" 
                            aria-labelledby="nav-appearance-tab">
                            <div class="settings-card">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="primaryColor" class="form-label">Primary Color</label>
                                        <div class="input-group">
                                            <span class="color-preview" id="colorPreview"></span>
                                            <input type="color" class="form-control form-control-color" 
                                                id="primaryColor" name="primaryColor" value="<?= $settings['primaryColor'] ?>">
                                        </div>
                                        <div class="mt-2">
                                            <small>Current color: <span id="colorHex"><?= $settings['primaryColor'] ?></span></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="themeMode" class="form-label">Theme Mode</label>
                                        <select class="form-select" id="themeMode" name="themeMode">
                                            <option value="system" <?= $settings['themeMode'] === 'system' ? 'selected' : '' ?>>System Default</option>
                                            <option value="light" <?= $settings['themeMode'] === 'light' ? 'selected' : '' ?>>Light Mode</option>
                                            <option value="dark" <?= $settings['themeMode'] === 'dark' ? 'selected' : '' ?>>Dark Mode</option>
                                        </select>
                                        <div class="mt-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="themePreview" 
                                                    id="themeSystem" value="system" <?= $currentTheme === 'system' ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="themeSystem">
                                                    System Default
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="themePreview" 
                                                    id="themeLight" value="light" <?= $currentTheme === 'light' ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="themeLight">
                                                    Light Mode
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="themePreview" 
                                                    id="themeDark" value="dark" <?= $currentTheme === 'dark' ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="themeDark">
                                                    Dark Mode
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CSRF Protection -->
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <!-- Form Actions -->
                    <div class="mt-4 border-top pt-3">
                        <div class="d-flex justify-content-end gap-2">
                            <button type="reset" class="btn btn-outline-secondary" id="resetBtn">Reset</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Bootstrap components
        document.querySelectorAll('[data-bs-toggle="dropdown"]').forEach(dropdown => {
            new bootstrap.Dropdown(dropdown);
        });

        document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                new bootstrap.Tab(tab).show();
            });
        });

        // Mobile sidebar toggler
        const sidebar = document.querySelector('.sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
            
            // Show toggler on mobile
            if (window.innerWidth < 768) {
                sidebarToggle.classList.remove('d-none');
            }
        }

        // Platform name preview
        const platformNameInput = document.getElementById('platformName');
        const platformNamePreview = document.getElementById('platformNamePreview');
        if (platformNameInput && platformNamePreview) {
            platformNameInput.addEventListener('input', function() {
                platformNamePreview.textContent = this.value;
            });
        }

        // Color picker with preview
        const colorPicker = document.getElementById('primaryColor');
        const colorHex = document.getElementById('colorHex');
        const colorPreview = document.getElementById('colorPreview');
        if (colorPicker) {
            colorPicker.addEventListener('input', function() {
                document.documentElement.style.setProperty('--primary', this.value);
                document.querySelectorAll('.btn-primary, .nav-link.active').forEach(el => {
                    el.style.backgroundColor = this.value;
                    el.style.borderColor = this.value;
                });
                document.querySelectorAll('.text-primary').forEach(el => {
                    el.style.color = this.value;
                });
                colorHex.textContent = this.value;
                colorPreview.style.backgroundColor = this.value;
                document.querySelector('.logo-preview').style.color = this.value;
                document.querySelector('.dashboard-header').style.background = 
                    `linear-gradient(135deg, ${this.value}, ${shadeColor(this.value, -30)})`;
            });
        }

        // Helper function to shade colors
        function shadeColor(color, percent) {
            let R = parseInt(color.substring(1,3),16);
            let G = parseInt(color.substring(3,5),16);
            let B = parseInt(color.substring(5,7),16);

            R = parseInt(R * (100 + percent) / 100);
            G = parseInt(G * (100 + percent) / 100);
            B = parseInt(B * (100 + percent) / 100);

            R = (R<255)?R:255;  
            G = (G<255)?G:255;  
            B = (B<255)?B:255;  

            R = Math.round(R);
            G = Math.round(G);
            B = Math.round(B);

            const RR = ((R.toString(16).length==1)?"0"+R.toString(16):R.toString(16));
            const GG = ((G.toString(16).length==1)?"0"+G.toString(16):G.toString(16));
            const BB = ((B.toString(16).length==1)?"0"+B.toString(16):B.toString(16));

            return "#"+RR+GG+BB;
        }

        // Theme mode preview
        const themeRadios = document.querySelectorAll('input[name="themePreview"]');
        themeRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    const theme = this.value === 'system' ? 'auto' : this.value;
                    document.documentElement.setAttribute('data-bs-theme', theme);
                }
            });
        });

        // Session timeout range sync
        const sessionTimeout = document.getElementById('sessionTimeout');
        const sessionTimeoutRange = document.getElementById('sessionTimeoutRange');
        if (sessionTimeout && sessionTimeoutRange) {
            sessionTimeoutRange.addEventListener('input', function() {
                sessionTimeout.value = this.value;
            });
            
            sessionTimeout.addEventListener('input', function() {
                sessionTimeoutRange.value = this.value;
            });
        }

        // Reset button functionality
        document.getElementById('resetBtn').addEventListener('click', function() {
            // Reset previews to current saved values
            platformNamePreview.textContent = '<?= addslashes($settings['platformName']) ?>';
            document.documentElement.style.setProperty('--primary', '<?= $settings['primaryColor'] ?>');
            document.documentElement.setAttribute('data-bs-theme', '<?= $currentTheme === 'system' ? 'auto' : $currentTheme ?>');
            colorHex.textContent = '<?= $settings['primaryColor'] ?>';
            colorPreview.style.backgroundColor = '<?= $settings['primaryColor'] ?>';
            document.querySelector('.logo-preview').style.color = '<?= $settings['primaryColor'] ?>';
            document.querySelector('.dashboard-header').style.background = 
                `linear-gradient(135deg, <?= $settings['primaryColor'] ?>, <?= adjustBrightness($settings['primaryColor'], -30) ?>)`;
            
            // Reset radio buttons
            document.querySelector(`input[name="themePreview"][value="<?= $currentTheme ?>"]`).checked = true;
        });

        // Initialize color preview
        if (colorPreview) {
            colorPreview.style.backgroundColor = '<?= $settings['primaryColor'] ?>';
        }
    </script>
</body>
</html>