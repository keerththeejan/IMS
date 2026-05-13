<?php
Session::start();
$user = Session::getUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Dashboard</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #27ae60;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --info-color: #1abc9c;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #2c3e50;
        }

        .wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-brand {
            padding: 0 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-brand img {
            width: 40px;
            height: 40px;
        }

        .sidebar-brand h4 {
            font-size: 18px;
            font-weight: bold;
            transition: opacity 0.3s;
        }

        .sidebar.collapsed .sidebar-brand h4 {
            opacity: 0;
            width: 0;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin: 5px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding-left: 25px;
        }

        .sidebar-menu i {
            width: 25px;
            text-align: center;
            font-size: 18px;
        }

        .sidebar-menu span {
            white-space: nowrap;
            overflow: hidden;
            transition: opacity 0.3s;
        }

        .sidebar.collapsed .sidebar-menu span {
            opacity: 0;
            width: 0;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        .main-content.full-width {
            margin-left: 0;
        }

        /* Top Navbar */
        .topnav {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topnav-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .topnav-toggle {
            background: none;
            border: none;
            font-size: 20px;
            color: var(--secondary-color);
            cursor: pointer;
        }

        .topnav-search {
            position: relative;
            width: 300px;
        }

        .topnav-search input {
            width: 100%;
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .topnav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .topnav-user {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .topnav-user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }

        /* Content Area */
        .content {
            flex: 1;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 28px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 10px;
        }

        .page-header p {
            color: #7f8c8d;
            font-size: 14px;
        }

        /* Cards */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            background: white;
        }

        .card:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px 10px 0 0 !important;
        }

        /* Dashboard Stats */
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .stat-card .stat-value {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }

        .stat-card .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }

        /* Buttons */
        .btn-primary {
            background: var(--primary-color);
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        /* Tables */
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            color: var(--secondary-color);
            padding: 15px;
        }

        .table tbody td {
            padding: 12px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #dee2e6;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        /* Status Badges */
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-damaged {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-missing {
            background: #fff3cd;
            color: #856404;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .content {
                padding: 15px;
            }

            .topnav {
                padding: 15px;
            }

            .stat-card .stat-value {
                font-size: 24px;
            }
        }

        /* Dark Mode */
        body.dark-mode {
            background: #1a1a1a;
            color: #e0e0e0;
        }

        body.dark-mode .card {
            background: #2a2a2a;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        body.dark-mode .table {
            background: #2a2a2a;
            color: #e0e0e0;
        }

        body.dark-mode .table thead th {
            background: #1a1a1a;
            color: #e0e0e0;
            border-bottom-color: #444;
        }

        body.dark-mode .topnav {
            background: #2a2a2a;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <i class="fas fa-cubes" style="font-size: 24px;"></i>
                <h4>SLGTI IMS</h4>
            </div>

            <ul class="sidebar-menu">
                <li><a href="<?php echo BASE_URL; ?>dashboard" class="<?php echo ($module === 'dashboard') ? 'active' : ''; ?>"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>assets" class="<?php echo ($module === 'assets') ? 'active' : ''; ?>"><i class="fas fa-box"></i> <span>Assets</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>categories" class="<?php echo ($module === 'categories') ? 'active' : ''; ?>"><i class="fas fa-tags"></i> <span>Categories</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>locations" class="<?php echo ($module === 'locations') ? 'active' : ''; ?>"><i class="fas fa-map-marker-alt"></i> <span>Locations</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>qrcode" class="<?php echo ($module === 'qrcode') ? 'active' : ''; ?>"><i class="fas fa-qrcode"></i> <span>QR Codes</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>scanner" class="<?php echo ($module === 'scanner') ? 'active' : ''; ?>"><i class="fas fa-camera"></i> <span>Scanner</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>movements" class="<?php echo ($module === 'movements') ? 'active' : ''; ?>"><i class="fas fa-exchange-alt"></i> <span>Movements</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>survey" class="<?php echo ($module === 'survey') ? 'active' : ''; ?>"><i class="fas fa-clipboard-list"></i> <span>Survey (F.R.858)</span></a></li>
                
                <li><a href="<?php echo BASE_URL; ?>reports" class="<?php echo ($module === 'reports') ? 'active' : ''; ?>"><i class="fas fa-file-pdf"></i> <span>Reports</span></a></li>
                
                <?php if ($user && ($user['role'] === 'super_admin' || $user['role'] === 'admin')): ?>
                <li style="margin-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.2); padding-top: 20px;">
                    <a href="<?php echo BASE_URL; ?>users" class="<?php echo ($module === 'users') ? 'active' : ''; ?>"><i class="fas fa-users"></i> <span>Users</span></a>
                </li>
                <li><a href="<?php echo BASE_URL; ?>settings"><i class="fas fa-cog"></i> <span>Settings</span></a></li>
                <?php endif; ?>
                
                <li style="margin-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.2); padding-top: 20px;">
                    <a href="<?php echo BASE_URL; ?>auth/logout"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Navigation -->
            <div class="topnav">
                <div class="topnav-left">
                    <button class="topnav-toggle" id="sidebarToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="topnav-search">
                        <input type="text" placeholder="Search assets...">
                        <div id="searchResults"></div>
                    </div>
                </div>

                <div class="topnav-right">
                    <button class="btn btn-sm" id="themeToggle" style="background: none; border: none; font-size: 18px;">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="topnav-user" onclick="toggleUserMenu()">
                        <div class="topnav-user-avatar">
                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <div style="font-size: 14px; font-weight: 500;"><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></div>
                            <div style="font-size: 12px; color: #7f8c8d;"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <?php include $viewFile; ?>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>

    <script>
        // Sidebar Toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('collapsed');
        });

        // Theme Toggle
        document.getElementById('themeToggle').addEventListener('click', function() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
        });

        // Load saved theme
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }

        function toggleUserMenu() {
            // TODO: Implement user menu
        }
    </script>
</body>
</html>
