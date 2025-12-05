<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';

$pageTitle = 'Connexion - DYM';
$extraCss = [];
$extraHeadContent = <<<HTML
<!-- Bootstrap CSS -->
    <!-- Font Awesome -->
    <style>
        /* Conserver tous les styles CSS existants */
        :root {
            --primary: #000000;           /* Noir principal */
            --secondary: #333333;         /* Gris foncé */
            --accent: #666666;            /* Gris moyen */
            --light: #f5f5f5;             /* Blanc cassé */
            --dark: #121212;              /* Noir profond */
        }
        
        body {
            background-color: #f4f4f4;
            font-family: 'Poppins', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logo {
            max-width: 150px;
            margin-bottom: 20px;
        }
        
        .auth-container {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 30px;
            width: 100%;
            max-width: 480px;
            transition: all 0.3s ease;
        }
        
        .auth-container:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
            transform: translateY(-5px);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .auth-title {
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .auth-subtitle {
            color: var(--accent);
            font-size: 16px;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            box-shadow: 0 0 0 0.2rem rgba(0, 0, 0, 0.1);
            border-color: var(--secondary);
        }
        
        .btn-auth {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 20px;
            font-weight: 600;
            width: 100%;
            margin-top: 10px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }
        
        .btn-auth:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            transform: translateY(-2px);
            background: linear-gradient(135deg, #333333, #000000);
            color: white;
        }
        
        .auth-footer {
            text-align: center;
            margin-top: 20px;
            color: var(--accent);
        }
        
        .auth-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
    </style>
HTML;
$includeNavbar = false;
include 'includes/header.php';
?>

<div class="auth-container">
        <div class="auth-header">
            <img src="assets/img/logo.png" alt="Logo DYM" class="logo">
            <h1 class="auth-title">Bienvenue chez DYM</h1>
            <p class="auth-subtitle">Connectez-vous à votre compte</p>
        </div>
        
        <div id="loginForm">
            <form id="formLogin">
                <div class="mb-3">
                    <input type="email" class="form-control" id="email" placeholder="Adresse email" required>
                </div>
                <div class="mb-3">
                    <input type="password" class="form-control" id="password" placeholder="Mot de passe" required>
                </div>
                <button type="submit" class="btn btn-auth">
                    <i class="fas fa-sign-in-alt me-2"></i> Connexion
                </button>
            </form>
            <div class="auth-footer">
                Pour créer un compte, veuillez contacter l'administrateur.
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        document.getElementById('formLogin').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            // Afficher indicateur de chargement
            Swal.fire({
                title: 'Connexion en cours',
                text: 'Veuillez patienter...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Exemple de requête AJAX pour la connexion
            fetch('controller/authenticate.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    email: email,
                    password: password
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Connexion réussie!',
                        text: 'Vous allez être redirigé...',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = 'index.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur de connexion',
                        text: data.message || 'Email ou mot de passe incorrect'
                    });
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur de connexion',
                    text: 'Une erreur est survenue. Veuillez réessayer plus tard.'
                });
            });
        });
    </script>
</body>
</html>