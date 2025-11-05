<?php
// Vérifier la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: ../connexion.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_nom = $_SESSION['user_nom'];
$user_prenom = $_SESSION['user_prenom'];
$user_status = $_SESSION['user_status'];

function getStatusName($status) {
    $statusNames = [
        'admin' => 'Administrateur',
        'enseignant' => 'Enseignant', 
        'etudiant' => 'Étudiant',
        'parent' => 'Parent'
    ];
    return $statusNames[$status] ?? $status;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plateforme Scolaire</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                text-align: center;
            }
            .sidebar .nav-link span {
                display: none;
            }
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body class="bg-light">
    <!-- Sidebar -->
    <div class="sidebar position-fixed text-white" style="width: 250px;">
        <div class="sidebar-header text-center py-4 border-bottom border-white border-opacity-25">
            <h4 class="mb-1">🏫 Plateforme Scolaire</h4>
            <small class="opacity-75">Système de gestion</small>
        </div>
        
        <nav class="nav flex-column p-3">
            <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>" href="dashboard.php">
                <span>📊 Dashboard</span>
            </a>
            <a class="nav-link text-white <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'bg-white bg-opacity-25 rounded' : '' ?>" href="profile.php">
                <span>👤 Mon Profil</span>
            </a>
            
            <?php if ($user_status === 'admin'): ?>
                <a class="nav-link text-white" href="#">
                    <span>🏫 Filières</span>
                </a>
                <a class="nav-link text-white" href="#">
                    <span>👨‍🏫 Enseignants</span>
                </a>
                <a class="nav-link text-white" href="#">
                    <span>👨‍🎓 Étudiants</span>
                </a>
            <?php elseif ($user_status === 'enseignant'): ?>
                <a class="nav-link text-white" href="#">
                    <span>📚 Mes matières</span>
                </a>
                <a class="nav-link text-white" href="#">
                    <span>📝 Saisie notes</span>
                </a>
            <?php elseif ($user_status === 'etudiant'): ?>
                <a class="nav-link text-white" href="#">
                    <span>📋 Mes relevés</span>
                </a>
                <a class="nav-link text-white" href="#">
                    <span>📊 Mes notes</span>
                </a>
            <?php elseif ($user_status === 'parent'): ?>
                <a class="nav-link text-white" href="#">
                    <span>👶 Mes enfants</span>
                </a>
                <a class="nav-link text-white" href="#">
                    <span>📊 Suivi scolaire</span>
                </a>
            <?php endif; ?>
            
            <a class="nav-link text-white mt-4" href="../logout.php">
                <span>🚪 Déconnexion</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content" style="margin-left: 250px; min-height: 100vh; display: flex; flex-direction: column;">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-white bg-white shadow-sm">
            <div class="container-fluid">
                <button class="btn btn-outline-primary me-3 d-md-none" id="sidebarToggle">
                    ☰
                </button>
                
                <span class="navbar-brand fw-bold text-primary fs-4">
                    <?php 
                    $titles = [
                        'dashboard.php' => 'Tableau de Bord',
                        'profile.php' => 'Mon Profil',
                        'modifier_profil.php' => 'Modifier le Profil',
                        'modifier_motdepasse.php' => 'Modifier le Mot de Passe'
                    ];
                    echo $titles[basename($_SERVER['PHP_SELF'])] ?? 'Plateforme Scolaire';
                    ?>
                </span>
                
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                            <strong class="me-2"><?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?></strong>
                            <span class="badge bg-primary"><?= getStatusName($user_status) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">👤 Mon profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../logout.php">🚪 Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Content Wrapper -->
        <div class="content-wrapper flex-grow-1 p-4">