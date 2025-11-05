<?php
require_once 'includes/bdd.php';
require_once 'includes/auth_functions.php';

// Vérifier la connexion
verifierConnexion();

// Récupérer les informations utilisateur
$user_id = $_SESSION['user_id'];
$user_nom = $_SESSION['user_nom'];
$user_prenom = $_SESSION['user_prenom'];
$user_status = $_SESSION['user_status'];
$user_mail = $_SESSION['user_mail'];

// Fonction pour obtenir le nom complet du statut
function getStatusName($status) {
    $statusNames = [
        'admin' => 'Administrateur',
        'enseignant' => 'Enseignant', 
        'etudiant' => 'Étudiant',
        'parent' => 'Parent'
    ];
    return $statusNames[$status] ?? $status;
}

// Récupérer les données selon le statut
function getAdminStats($bdd) {
    $stats = [];
    
    // Nombre d'étudiants
    $req = $bdd->query("SELECT COUNT(*) as count FROM etud");
    $stats['etudiants'] = $req->fetch()['count'];
    
    // Nombre d'enseignants
    $req = $bdd->query("SELECT COUNT(*) as count FROM enseignant");
    $stats['enseignants'] = $req->fetch()['count'];
    
    // Nombre de filières
    $req = $bdd->query("SELECT COUNT(*) as count FROM filiere");
    $stats['filieres'] = $req->fetch()['count'];
    
    // Nombre de matières
    $req = $bdd->query("SELECT COUNT(*) as count FROM matiere");
    $stats['matieres'] = $req->fetch()['count'];
    
    return $stats;
}

function getEnseignantStats($bdd, $user_id) {
    $stats = [];
    
    // Récupérer l'ID de l'enseignant
    $req = $bdd->prepare("SELECT Id_ens FROM enseignant WHERE Id_user = ?");
    $req->execute([$user_id]);
    $enseignant = $req->fetch();
    
    if ($enseignant) {
        $id_ens = $enseignant['Id_ens'];
        
        // Nombre de matières enseignées
        $req = $bdd->prepare("SELECT COUNT(*) as count FROM matiere WHERE Id_ens = ?");
        $req->execute([$id_ens]);
        $stats['matieres'] = $req->fetch()['count'];
        
        // Liste des matières enseignées
        $req = $bdd->prepare("SELECT nom FROM matiere WHERE Id_ens = ?");
        $req->execute([$id_ens]);
        $stats['liste_matieres'] = $req->fetchAll();
        
        // Prochain cours
        $req = $bdd->prepare("
            SELECT titre, salle, date_debut 
            FROM programme 
            WHERE Id_ens = ? AND date_debut >= CURDATE() 
            ORDER BY date_debut ASC 
            LIMIT 1
        ");
        $req->execute([$id_ens]);
        $stats['prochain_cours'] = $req->fetch();
    }
    
    return $stats;
}

function getEtudiantStats($bdd, $user_id) {
    $stats = [];
    
    // Récupérer l'ID de l'étudiant et sa filière
    $req = $bdd->prepare("SELECT Id_etud, Id_fil, matricule FROM etud WHERE Id_user = ?");
    $req->execute([$user_id]);
    $etudiant = $req->fetch();
    
    if ($etudiant) {
        $id_etud = $etudiant['Id_etud'];
        $id_fil = $etudiant['Id_fil'];
        $stats['matricule'] = $etudiant['matricule'];
        
        // Matières de la filière de l'étudiant
        $req = $bdd->prepare("
            SELECT m.nom, m.Id_mat 
            FROM matiere m 
            JOIN filliere_matiere fm ON m.Id_mat = fm.Id_mat 
            WHERE fm.Id_fil = ?
        ");
        $req->execute([$id_fil]);
        $stats['matieres_filiere'] = $req->fetchAll();
        
        // Nombre de matières
        $stats['nb_matieres'] = count($stats['matieres_filiere']);
        
        // Dernières notes
        $req = $bdd->prepare("
            SELECT m.nom as matiere, n.cc, n.exam, (n.cc + n.exam)/2 as moyenne 
            FROM note n 
            JOIN matiere m ON n.Id_mat = m.Id_mat 
            WHERE n.Id_etud = ? 
            ORDER BY n.Id_note DESC 
            LIMIT 3
        ");
        $req->execute([$id_etud]);
        $stats['dernieres_notes'] = $req->fetchAll();
    }
    
    return $stats;
}

function getParentStats($bdd, $user_id) {
    $stats = [];
    
    // Récupérer l'ID du parent
    $req = $bdd->prepare("SELECT Id_parent FROM parent WHERE Id_user = ?");
    $req->execute([$user_id]);
    $parent = $req->fetch();
    
    if ($parent) {
        $id_parent = $parent['Id_parent'];
        
        // Enfants
        $req = $bdd->prepare("
            SELECT e.Id_etud, e.nom, e.prenom, e.matricule, f.nom as filiere 
            FROM parent_enfant pe 
            JOIN etud e ON pe.Id_etud = e.Id_etud 
            LEFT JOIN filiere f ON e.Id_fil = f.Id_fil 
            WHERE pe.Id_parent = ?
        ");
        $req->execute([$id_parent]);
        $stats['enfants'] = $req->fetchAll();
        
        // Nombre d'enfants
        $stats['nb_enfants'] = count($stats['enfants']);
    }
    
    return $stats;
}

// Récupérer les statistiques selon le statut
$stats = [];
switch ($user_status) {
    case 'admin':
        $stats = getAdminStats($bdd);
        break;
    case 'enseignant':
        $stats = getEnseignantStats($bdd, $user_id);
        break;
    case 'etudiant':
        $stats = getEtudiantStats($bdd, $user_id);
        break;
    case 'parent':
        $stats = getParentStats($bdd, $user_id);
        break;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Plateforme Scolaire</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            min-height: 100vh;
            position: fixed;
            width: 250px;
            transition: all 0.3s;
        }
        .sidebar .nav-link {
            color: white;
            padding: 12px 20px;
            border-left: 3px solid transparent;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.1);
            border-left: 3px solid #fff;
        }
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            border-left: 3px solid #fff;
        }
        .main-content {
            margin-left: 250px;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .content-wrapper {
            flex: 1;
            padding: 20px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .border-left-primary { border-left: 4px solid #4e73df !important; }
        .border-left-success { border-left: 4px solid #1cc88a !important; }
        .border-left-info { border-left: 4px solid #36b9cc !important; }
        .border-left-warning { border-left: 4px solid #f6c23e !important; }
        .border-left-danger { border-left: 4px solid #e74a3b !important; }
        footer {
            margin-top: auto;
            background: #343a40;
            color: white;
        }
        .matiere-item {
            padding: 8px 12px;
            margin: 5px 0;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 3px solid #007bff;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                text-align: center;
            }
            .sidebar .nav-link span {
                display: none;
            }
            .sidebar .nav-link i {
                margin-right: 0;
            }
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header text-center py-4">
            <h4>Plateforme Scolaire</h4>
            <small>Système de gestion</small>
        </div>
        
        <nav class="nav flex-column">
            <a class="nav-link active" href="dashboard.php">
                <span>📊 Dashboard</span>
            </a>
            
            <?php if ($user_status === 'admin'): ?>
                <!-- Menu Admin -->
                <a class="nav-link" href="admin/filieres/index.php">
                    <span>🏫 Filières</span>
                </a>
                <a class="nav-link" href="admin/enseignants/index.php">
                    <span>👨‍🏫 Enseignants</span>
                </a>
                <a class="nav-link" href="admin/matieres/index.php">
                    <span>📚 Matières</span>
                </a>
                <a class="nav-link" href="admin/etudiants/index.php">
                    <span>👨‍🎓 Étudiants</span>
                </a>
                <a class="nav-link" href="admin/programmation/index.php">
                    <span>📅 Programmation</span>
                </a>
                
            <?php elseif ($user_status === 'enseignant'): ?>
                <!-- Menu Enseignant -->
                <a class="nav-link" href="professeur/mes_matieres.php">
                    <span>📚 Mes matières</span>
                </a>
                <a class="nav-link" href="professeur/saisie_notes.php">
                    <span>📝 Saisie des notes</span>
                </a>
                <a class="nav-link" href="professeur/mes_etudiants.php">
                    <span>👨‍🎓 Mes étudiants</span>
                </a>
                <a class="nav-link" href="professeur/emploi_du_temps.php">
                    <span>📅 Mon emploi du temps</span>
                </a>
                
            <?php elseif ($user_status === 'etudiant'): ?>
                <!-- Menu Étudiant -->
                <a class="nav-link" href="etudiant/mes_matieres.php">
                    <span>📚 Mes matières</span>
                </a>
                <a class="nav-link" href="etudiant/mes_notes.php">
                    <span>📊 Mes notes</span>
                </a>
                <a class="nav-link" href="etudiant/emploi_du_temps.php">
                    <span>📅 Emploi du temps</span>
                </a>
                <a class="nav-link" href="etudiant/mes_releves.php">
                    <span>📋 Mes relevés</span>
                </a>
                
            <?php elseif ($user_status === 'parent'): ?>
                <!-- Menu Parent -->
                <a class="nav-link" href="parent/mes_enfants.php">
                    <span>👶 Mes enfants</span>
                </a>
                <a class="nav-link" href="parent/suivi_scolaire.php">
                    <span>📊 Suivi scolaire</span>
                </a>
                <a class="nav-link" href="parent/resultats.php">
                    <span>📈 Résultats</span>
                </a>
            <?php endif; ?>
            
            <!-- Menu commun -->
            <a class="nav-link" href="profile.php">
                <span>👤 Mon profil</span>
            </a>
            <a class="nav-link" href="logout.php">
                <span>🚪 Déconnexion</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-light bg-white">
            <div class="container-fluid">
                <button class="btn btn-outline-primary" id="sidebarToggle">
                    ☰ Menu
                </button>
                
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <strong><?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?></strong>
                            <span class="badge bg-primary ms-1"><?= getStatusName($user_status) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">👤 Mon profil</a></li>
                            <li><a class="dropdown-item" href="modifier_profil.php">✏️ Modifier profil</a></li>
                            <li><a class="dropdown-item" href="modifier_motdepasse.php">🔑 Modifier MDP</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php">🚪 Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Content -->
        <div class="content-wrapper">
            <div class="container-fluid">
                <!-- En-tête -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h1 class="h3 mb-1">Tableau de bord</h1>
                                <p class="text-muted mb-0">
                                    Bienvenue, <?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?> 
                                    <span class="badge bg-primary"><?= getStatusName($user_status) ?></span>
                                </p>
                            </div>
                            <div class="text-end">
                                <small class="text-muted"><?= date('d/m/Y à H:i') ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contenu dynamique selon le statut -->
                <?php if ($user_status === 'admin'): ?>
                    <!-- Dashboard Administrateur -->
                    <div class="row">
                        <div class="col-xl-2 col-md-4 mb-4">
                            <div class="card border-left-primary h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-primary">Étudiants</div>
                                            <div class="h4 mb-0"><?= $stats['etudiants'] ?? 0 ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">👨‍🎓</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-2 col-md-4 mb-4">
                            <div class="card border-left-success h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-success">Enseignants</div>
                                            <div class="h4 mb-0"><?= $stats['enseignants'] ?? 0 ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">👨‍🏫</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-2 col-md-4 mb-4">
                            <div class="card border-left-info h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-info">Filières</div>
                                            <div class="h4 mb-0"><?= $stats['filieres'] ?? 0 ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">🏫</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-2 col-md-4 mb-4">
                            <div class="card border-left-warning h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-warning">Matières</div>
                                            <div class="h4 mb-0"><?= $stats['matieres'] ?? 0 ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">📚</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions rapides admin -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="m-0">⚡ Actions rapides</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-2 mb-3">
                                            <a href="admin/filieres/ajouter.php" class="btn btn-outline-primary w-100">
                                                <span>🏫</span> Nouvelle filière
                                            </a>
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <a href="admin/enseignants/ajouter.php" class="btn btn-outline-success w-100">
                                                <span>👨‍🏫</span> Ajouter enseignant
                                            </a>
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <a href="admin/matieres/ajouter.php" class="btn btn-outline-info w-100">
                                                <span>📚</span> Nouvelle matière
                                            </a>
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <a href="admin/etudiants/ajouter.php" class="btn btn-outline-warning w-100">
                                                <span>👨‍🎓</span> Ajouter étudiant
                                            </a>
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <a href="admin/programmation/ajouter.php" class="btn btn-outline-danger w-100">
                                                <span>📅</span> Programmer cours
                                            </a>
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <a href="admin/parametres.php" class="btn btn-outline-secondary w-100">
                                                <span>⚙️</span> Paramètres
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($user_status === 'enseignant'): ?>
                    <!-- Dashboard Enseignant -->
                    <div class="row">
                        <div class="col-xl-4 col-md-6 mb-4">
                            <div class="card border-left-primary h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-primary">Matières enseignées</div>
                                            <div class="h4 mb-0"><?= $stats['matieres'] ?? 0 ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">📚</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if (isset($stats['prochain_cours']) && $stats['prochain_cours']): ?>
                        <div class="col-xl-4 col-md-6 mb-4">
                            <div class="card border-left-success h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-success">Prochain cours</div>
                                            <div class="h6 mb-0"><?= htmlspecialchars($stats['prochain_cours']['titre']) ?></div>
                                            <div class="text-xs text-muted">
                                                <?= htmlspecialchars($stats['prochain_cours']['salle'] ?? 'Salle non définie') ?>
                                            </div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">📅</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Matières enseignées -->
                    <?php if (isset($stats['liste_matieres']) && !empty($stats['liste_matieres'])): ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h6 class="m-0">📚 Mes matières</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($stats['liste_matieres'] as $matiere): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="matiere-item">
                                                <strong><?= htmlspecialchars($matiere['nom']) ?></strong>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                <?php elseif ($user_status === 'etudiant'): ?>
                    <!-- Dashboard Étudiant -->
                    <div class="row">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-primary">Matricule</div>
                                            <div class="h5 mb-0"><?= $stats['matricule'] ?? 'N/A' ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">🎓</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="text-success">Matières</div>
                                            <div class="h4 mb-0"><?= $stats['nb_matieres'] ?? 0 ?></div>
                                        </div>
                                        <div class="align-self-center">
                                            <span style="font-size: 2rem;">📚</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Matières de la filière -->
                    <?php if (isset($stats['matieres_filiere']) && !empty($stats['matieres_filiere'])): ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="m-0">📚 Mes matières</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($stats['matieres_filiere'] as $matiere): ?>
                                        <div class="col-md-3 mb-3">
                                            <div class="matiere-item">
                                                <strong><?= htmlspecialchars($matiere['nom']) ?></strong>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Dernières notes -->
                    <?php if (isset($stats['dernieres_notes']) && !empty($stats['dernieres_notes'])): ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h6 class="m-0">📊 Dernières notes</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Matière</th>
                                                    <th>CC</th>
                                                    <th>Examen</th>
                                                    <th>Moyenne</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($stats['dernieres_notes'] as $note): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($note['matiere']) ?></td>
                                                    <td><?= number_format($note['cc'], 1) ?></td>
                                                    <td><?= number_format($note['exam'], 1) ?></td>
                                                    <td class="fw-bold"><?= number_format($note['moyenne'], 2) ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                <?php elseif ($user_status === 'parent'): ?>
                    <!-- Dashboard Parent -->
                    <div class="row">
                        <div class="col-12 mb-4">
                            <div class="card border-left-primary shadow">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Enfants suivis
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?= $stats['nb_enfants'] ?? 0 ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-child fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des enfants -->
                    <?php if (isset($stats['enfants']) && !empty($stats['enfants'])): ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card shadow">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="m-0 font-weight-bold">👶 Mes enfants</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php foreach ($stats['enfants'] as $enfant): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card border-success">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title"><?= htmlspecialchars($enfant['prenom'] . ' ' . $enfant['nom']) ?></h5>
                                                    <p class="card-text">
                                                        <small class="text-muted">Matricule: <?= $enfant['matricule'] ?></small><br>
                                                        <span class="badge bg-info"><?= htmlspecialchars($enfant['filiere'] ?? 'Non assigné') ?></span>
                                                    </p>
                                                    <a href="#" class="btn btn-outline-primary btn-sm">Voir les notes</a>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <footer class="mt-auto">
            <div class="container-fluid py-3">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Plateforme Scolaire</strong>
                        <small class="d-block">Système de gestion scolaire - Bénin</small>
                    </div>
                    <div class="col-md-6 text-end">
                        <small>&copy; <?= date('Y') ?> Tous droits réservés</small>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar sur mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (sidebar.style.width === '70px' || window.innerWidth <= 768) {
                if (sidebar.style.width === '250px') {
                    sidebar.style.width = '70px';
                    mainContent.style.marginLeft = '70px';
                } else {
                    sidebar.style.width = '250px';
                    mainContent.style.marginLeft = '250px';
                }
            }
        });
    </script>
</body>
</html>