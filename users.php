<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté et est administrateur
if (!isset($_SESSION['user']) || empty($_SESSION['user']) || $_SESSION['user']['role_id'] != 3) {
    // Rediriger vers la page de connexion
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/config.php';

// Récupérer la liste des utilisateurs avec leurs rôles
try {
    $query = "SELECT u.id, u.name, u.email, r.name as role_name, r.id as role_id, u.is_active, u.created_at 
              FROM users u
              JOIN roles r ON u.role_id = r.id
              ORDER BY u.created_at DESC";
    $stmt = $pdo->query($query);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer la liste des rôles disponibles
    $rolesQuery = "SELECT id, name, description FROM roles ORDER BY id";
    $rolesStmt = $pdo->query($rolesQuery);
    $roles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
<?php
$pageTitle = 'Gestion des Utilisateurs - DYM';
$extraCss = [
    'https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css',
];
$extraHeadContent = <<<HTML
<!-- CSS Bootstrap -->
    <!-- CSS DataTables -->
    <!-- Font Awesome -->
    <!-- SweetAlert2 CSS -->
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <style>
    :root {
        --primary: #000000;           /* Noir principal */
        --secondary: #333333;         /* Gris foncé */
        --accent: #666666;            /* Gris moyen */
        --light: #f5f5f5;             /* Blanc cassé */
        --dark: #121212;              /* Noir profond */
        --success: #28a745;           /* Vert */
        --danger: #dc3545;            /* Rouge */
        --warning: #ffc107;           /* Jaune */
        --info: #17a2b8;              /* Bleu */
        --card-bg: #ffffff;           /* Fond de carte */
    }
    
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f8f9fa;
        color: var(--dark);
        overflow-x: hidden;
        min-height: 100vh;
    }
    
    /* Navbar styling */
    .navbar {
        background: linear-gradient(to right, var(--primary), var(--secondary));
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        padding: 0.8rem 1.5rem;
    }
    
    .navbar-brand {
        font-weight: 600;
        font-size: 1.4rem;
        color: white !important;
        display: flex;
        align-items: center;
    }
    
    .logo-site {
        max-width: 40px;
        margin-right: 12px;
    }
    
    .container {
        max-width: 1300px;
        padding: 1.5rem;
    }
    
    /* Main title */
    h1.display-4 {
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 1.5rem;
        text-align: center;
        position: relative;
        padding-bottom: 15px;
        font-size: 2rem;
    }
    
    h1.display-4:after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 80px;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
        border-radius: 2px;
    }
    
    /* Card styling */
    .card {
        background: var(--card-bg);
        border: none;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
    }
    
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    }
    
    .card-header {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        font-size: 1.2rem;
        font-weight: 600;
        padding: 1rem 1.5rem;
        border: none;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    /* Button styling */
    .btn {
        border-radius: 8px;
        padding: 0.6rem 1.2rem;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }
    
    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
    }
    
    .btn-info {
        background: linear-gradient(135deg, var(--info), #5bc0de);
    }
    
    .btn-warning {
        background: linear-gradient(135deg, var(--warning), #ffdb6d);
    }
    
    .btn-danger {
        background: linear-gradient(135deg, var(--danger), #f56c6c);
    }
    
    .btn-success {
        background: linear-gradient(135deg, var(--success), #34ce57);
    }
    
    /* Table styling - Responsive */
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 8px;
        min-width: 600px; /* Minimum width for small screens */
    }
    
    .table thead th {
        border: none;
        background-color: var(--light);
        color: var(--dark);
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        padding: 12px 15px;
        white-space: nowrap;
    }
    
    .table tbody tr {
        background-color: white;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .table tbody tr:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .table tbody td {
        border: none;
        padding: 12px 15px;
        vertical-align: middle;
        white-space: nowrap;
    }
    
    /* Role badges */
    .role-badge {
        font-size: 0.75rem;
        padding: 5px 10px;
        border-radius: 50px;
        font-weight: 500;
        display: inline-block;
    }
    
    .badge-admin {
        background-color: rgba(220, 53, 69, 0.1);
        color: var(--danger);
    }
    
    .badge-bureau {
        background-color: rgba(23, 162, 184, 0.1);
        color: var(--info);
    }
    
    .badge-facturation {
        background-color: rgba(40, 167, 69, 0.1);
        color: var(--success);
    }
    
    /* Status badges */
    .badge {
        padding: 5px 10px;
        font-weight: 500;
        border-radius: 50px;
        font-size: 0.75rem;
    }
    
    /* Action buttons group - Responsive */
    .btn-group-actions {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }
    
    .btn-sm {
        padding: 0.4rem 0.8rem;
        font-size: 0.75rem;
    }
    
    /* Modal styling */
    .modal-content {
        border: none;
        border-radius: 12px;
        overflow: hidden;
    }
    
    .modal-header {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        border: none;
        padding: 1rem 1.5rem;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    /* Form controls */
    .form-control, .form-select {
        border-radius: 6px;
        padding: 0.6rem 1rem;
    }
    
    /* Responsive adjustments */
    @media (max-width: 992px) {
        .container {
            padding: 1.2rem;
        }
        
        h1.display-4 {
            font-size: 1.8rem;
        }
        
        .card-body {
            padding: 1.2rem;
        }
    }
    
    @media (max-width: 768px) {
        .container {
            padding: 1rem;
        }
        
        h1.display-4 {
            font-size: 1.6rem;
            padding-bottom: 10px;
        }
        
        h1.display-4:after {
            width: 60px;
            height: 3px;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }
        
        .card-header {
            font-size: 1.1rem;
            padding: 0.8rem 1rem;
        }
        
        .card-body {
            padding: 1rem;
        }
        
        .table thead th {
            padding: 10px 12px;
            font-size: 0.7rem;
        }
        
        .table tbody td {
            padding: 10px 12px;
            font-size: 0.85rem;
        }
        
        .btn-group-actions {
            gap: 4px;
        }
        
        .btn-sm {
            padding: 0.3rem 0.6rem;
            font-size: 0.7rem;
        }
    }
    
    @media (max-width: 576px) {
        .navbar-brand {
            font-size: 1.2rem;
        }
        
        .logo-site {
            max-width: 30px;
        }
        
        .container {
            padding: 0.8rem;
        }
        
        h1.display-4 {
            font-size: 1.4rem;
            margin-bottom: 1rem;
        }
        
        /* Stack buttons vertically on very small screens */
        .btn-group-actions {
            flex-direction: column;
            gap: 4px;
        }
        
        .btn-group-actions .btn {
            width: 100%;
        }
        
        /* Adjust modal padding */
        .modal-body {
            padding: 1rem;
        }
    }
</style>
HTML;
include 'includes/header.php';
?>

<div class="container">
        <h1 class="display-4 mb-4">Gestion des utilisateurs</h1>
        
        <!-- Bouton pour ajouter un utilisateur -->
        <div class="text-center my-4">
            <button type="button" class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus me-2"></i> Ajouter un utilisateur
            </button>
        </div>
        
        <!-- Liste des utilisateurs -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-users me-2"></i> Liste des utilisateurs
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="usersTable" class="table table-borderless table-hover">
                        <thead>
                            <tr>
                                <th><i class="fas fa-user me-2"></i>Nom</th>
                                <th><i class="fas fa-envelope me-2"></i>Email</th>
                                <th><i class="fas fa-user-tag me-2"></i>Rôle</th>
                                <th><i class="fas fa-toggle-on me-2"></i>Statut</th>
                                <th><i class="fas fa-calendar-alt me-2"></i>Date de création</th>
                                <th><i class="fas fa-cogs me-2"></i>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <?php 
                                        $badgeClass = '';
                                        if ($user['role_name'] == 'admin') {
                                            $badgeClass = 'badge-admin';
                                            $roleName = 'Administrateur';
                                        } elseif ($user['role_name'] == 'bureau_etude') {
                                            $badgeClass = 'badge-bureau';
                                            $roleName = 'Bureau d\'étude';
                                        } elseif ($user['role_name'] == 'facturation') {
                                            $badgeClass = 'badge-facturation';
                                            $roleName = 'Facturation';
                                        } else {
                                            $roleName = htmlspecialchars($user['role_name']);
                                        }
                                        ?>
                                        <span class="role-badge <?php echo $badgeClass; ?>">
                                            <?php echo $roleName; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['is_active']): ?>
                                            <span class="badge bg-success">Actif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group-actions">
                                            <button type="button" class="btn btn-warning btn-sm edit-user" 
                                                data-id="<?php echo $user['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($user['name']); ?>"
                                                data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                data-role="<?php echo $user['role_id']; ?>"
                                                data-status="<?php echo $user['is_active']; ?>">
                                                <i class="fas fa-edit me-1"></i> Modifier
                                            </button>
                                            
                                            <!-- N'affiche pas le bouton supprimer pour l'utilisateur connecté -->
                                            <?php if ($user['id'] != $_SESSION['user']['id']): ?>
                                                <button type="button" class="btn btn-danger btn-sm delete-user" data-id="<?php echo $user['id']; ?>" data-name="<?php echo htmlspecialchars($user['name']); ?>">
                                                    <i class="fas fa-trash-alt me-1"></i> Supprimer
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal pour ajouter un utilisateur -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Ajouter un utilisateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nom complet</label>
                            <input type="text" class="form-control" id="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" id="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="role" class="form-label">Rôle</label>
                            <select class="form-select" id="role" required>
                                <option value="" selected disabled>Sélectionnez un rôle</option>
                                <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['name']; ?>">
                                    <?php
                                    if ($role['name'] == 'admin') {
                                        echo 'Administrateur';
                                    } elseif ($role['name'] == 'bureau_etude') {
                                        echo 'Bureau d\'étude';
                                    } elseif ($role['name'] == 'facturation') {
                                        echo 'Facturation';
                                    } else {
                                        echo htmlspecialchars($role['name']);
                                    }
                                    ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="saveUserBtn">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal pour modifier un utilisateur -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Modifier un utilisateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm">
                        <input type="hidden" id="edit_user_id">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Nom complet</label>
                            <input type="text" class="form-control" id="edit_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_password" class="form-label">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                            <input type="password" class="form-control" id="edit_password">
                        </div>
                        <div class="mb-3">
                            <label for="edit_role" class="form-label">Rôle</label>
                            <select class="form-select" id="edit_role" required>
                                <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>">
                                    <?php
                                    if ($role['name'] == 'admin') {
                                        echo 'Administrateur';
                                    } elseif ($role['name'] == 'bureau_etude') {
                                        echo 'Bureau d\'étude';
                                    } elseif ($role['name'] == 'facturation') {
                                        echo 'Facturation';
                                    } else {
                                        echo htmlspecialchars($role['name']);
                                    }
                                    ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Statut</label>
                            <select class="form-select" id="edit_status" required>
                                <option value="1">Actif</option>
                                <option value="0">Inactif</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-warning" id="updateUserBtn">Mettre à jour</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts JS -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        $(document).ready(function() {
            // Initialisation de DataTables
            $('#usersTable').DataTable({
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/fr-FR.json"
                },
                responsive: true,
                order: [[4, 'desc']]
            });
            
            // Ajouter un utilisateur
            $('#saveUserBtn').click(function() {
                var name = $('#name').val();
                var email = $('#email').val();
                var password = $('#password').val();
                var role = $('#role').val();
                
                // Validation
                if (!name || !email || !password || !role) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Tous les champs sont requis'
                    });
                    return;
                }
                
                // Afficher l'indicateur de chargement
                Swal.fire({
                    title: 'Enregistrement en cours',
                    text: 'Veuillez patienter...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Envoyer la requête AJAX
                $.ajax({
                    url: 'controller/register.php',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        name: name,
                        email: email,
                        password: password,
                        role: role
                    }),
                    success: function(response) {
                        var result = JSON.parse(response);
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Succès',
                                text: 'Utilisateur ajouté avec succès',
                                confirmButtonColor: 'var(--primary)'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erreur',
                                text: result.message,
                                confirmButtonColor: 'var(--danger)'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: 'Une erreur s\'est produite lors de la communication avec le serveur',
                            confirmButtonColor: 'var(--danger)'
                        });
                    }
                });
            });
            
            // Ouvrir le modal de modification
            $('.edit-user').click(function() {
                var id = $(this).data('id');
                var name = $(this).data('name');
                var email = $(this).data('email');
                var role = $(this).data('role');
                var status = $(this).data('status');
                
                $('#edit_user_id').val(id);
                $('#edit_name').val(name);
                $('#edit_email').val(email);
                $('#edit_role').val(role);
                $('#edit_status').val(status);
                $('#edit_password').val(''); // Vider le champ de mot de passe
                
                $('#editUserModal').modal('show');
            });
            
            // Mettre à jour un utilisateur
            $('#updateUserBtn').click(function() {
                var id = $('#edit_user_id').val();
                var name = $('#edit_name').val();
                var email = $('#edit_email').val();
                var password = $('#edit_password').val();
                var role_id = $('#edit_role').val();
                var is_active = $('#edit_status').val();
                
                // Validation
                if (!name || !email || !role_id) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Les champs nom, email et rôle sont requis'
                    });
                    return;
                }
                
                // Afficher l'indicateur de chargement
                Swal.fire({
                    title: 'Mise à jour en cours',
                    text: 'Veuillez patienter...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Envoyer la requête AJAX
                $.ajax({
                    url: 'controller/update_user.php',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        id: id,
                        name: name,
                        email: email,
                        password: password,
                        role_id: role_id,
                        is_active: is_active
                    }),
                    success: function(response) {
                        var result = JSON.parse(response);
                        if (result.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Succès',
                                text: 'Utilisateur mis à jour avec succès',
                                confirmButtonColor: 'var(--primary)'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erreur',
                                text: result.message,
                                confirmButtonColor: 'var(--danger)'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur',
                            text: 'Une erreur s\'est produite lors de la communication avec le serveur',
                            confirmButtonColor: 'var(--danger)'
                        });
                    }
                });
            });
            
            // Supprimer un utilisateur
            $('.delete-user').click(function() {
                var id = $(this).data('id');
                var name = $(this).data('name');
                
                Swal.fire({
                    title: 'Êtes-vous sûr?',
                    html: 'Vous êtes sur le point de supprimer l\'utilisateur <strong>' + name + '</strong>.<br>Cette action est irréversible!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: 'var(--danger)',
                    cancelButtonColor: 'var(--secondary)',
                    confirmButtonText: 'Oui, supprimer',
                    cancelButtonText: 'Annuler'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Afficher l'indicateur de chargement
                        Swal.fire({
                            title: 'Suppression en cours',
                            text: 'Veuillez patienter...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        
                        // Envoyer la requête AJAX
                        $.ajax({
                            url: 'controller/delete_user.php',
                            type: 'POST',
                            contentType: 'application/json',
                            data: JSON.stringify({
                                id: id
                            }),
                            success: function(response) {
                                var result = JSON.parse(response);
                                if (result.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Succès',
                                        text: 'Utilisateur supprimé avec succès',
                                        confirmButtonColor: 'var(--primary)'
                                    }).then(() => {
                                        window.location.reload();
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Erreur',
                                        text: result.message,
                                        confirmButtonColor: 'var(--danger)'
                                    });
                                }
                            },
                            error: function() {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Erreur',
                                    text: 'Une erreur s\'est produite lors de la communication avec le serveur',
                                    confirmButtonColor: 'var(--danger)'
                                });
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>