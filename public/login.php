<?php
require_once 'private/db_connection.php';

if (isset($_SESSION['user_id'])) {
    $r = $_SESSION['user_role'];
    header('Location: ' . ($r==='parent'?'parent/dashboard.php':($r==='teacher'?'teacher/dashboard.php':($r==='admin'?'admin/index.php':'student/dashboard.php'))));
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['role']==='teacher') {
            try {
                $tp = $pdo->prepare("SELECT is_verified FROM teacher_profiles WHERE user_id=?");
                $tp->execute([$user['id']]);
                $tpRow = $tp->fetch();
                if (!$tpRow || $tpRow['is_verified'] == 0) {
                    $error = "⏳ Votre compte enseignant est en cours de validation.";
                    $user = null;
                }
            } catch(Exception $e) { }
        }
        
        if ($user && !$user['is_active']) {
            $error = "Votre compte est désactivé. Contactez l'administrateur.";
            $user = null;
        }

        if ($user && password_verify($password, $user['password'])) {
            try {
                $pdo->prepare("UPDATE user_sessions SET is_active=0 WHERE user_id=?")->execute([$user['id']]);
            } catch(Exception $e) { }

            $token = bin2hex(random_bytes(32));
            try {
                $pdo->prepare("INSERT INTO user_sessions (user_id,session_token,device_info,ip_address) VALUES (?,?,?,?)")
                    ->execute([$user['id'], $token, substr($_SERVER['HTTP_USER_AGENT']??'unknown', 0, 255), $_SERVER['REMOTE_ADDR']??'0.0.0.0']);
            } catch(Exception $e) { }

            $_SESSION['user_id']      = $user['id'];
            $_SESSION['user_name']    = trim(($user['first_name']??'') . ' ' . ($user['last_name']??''));
            $_SESSION['user_role']    = $user['role'] ?? 'student';
            $_SESSION['session_token']= $token;

            try {
                $today = date('Y-m-d');
                $last  = $pdo->prepare("SELECT DATE(MAX(created_at)) FROM coin_transactions WHERE user_id=? AND reason='daily_login'");
                $last->execute([$user['id']]);
                $lastDate = $last->fetchColumn();
                if ($lastDate !== $today) {
                    $pdo->prepare("UPDATE users SET coins=coins+2, coins_total_earned=coins_total_earned+2 WHERE id=?")->execute([$user['id']]);
                    $pdo->prepare("INSERT INTO coin_transactions (user_id,amount,reason,description) VALUES (?,2,'daily_login','Bonus connexion quotidienne')")->execute([$user['id']]);
                }
            } catch(Exception $e) { }

            $role = $user['role'] ?? 'student';
            header('Location: ' . ($role==='parent'?'parent/dashboard.php':($role==='teacher'?'teacher/dashboard.php':($role==='admin'?'admin/index.php':'student/dashboard.php'))));
            exit();
        } else {
            $error = "Email ou mot de passe incorrect.";
        }
    } catch (Exception $e) {
        $error = "Erreur de connexion. Veuillez réessayer.";
    }
}

$page_title = 'Connexion — KLASKADO';
$active_page = '';
$depth = '';
include 'includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - KLASKADO</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #7C3AED;
            --primary-dark: #5B21B6;
            --primary-light: #A78BFA;
            --secondary: #F59E0B;
            --accent: #10B981;
            --dark: #1E1B2E;
            --dark-bg: #0F0D1A;
            --light: #FFFFFF;
            --gray-bg: #F8FAFC;
            --gray-100: #F1F5F9;
            --gray-200: #E2E8F0;
            --gray-300: #CBD5E1;
            --gray-400: #94A3B8;
            --gray-500: #64748B;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1E293B;
            --gray-900: #0F172A;
            --success: #10B981;
            --danger: #EF4444;
            --warning: #F59E0B;
            --info: #3B82F6;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1);
        }

        [data-theme="dark"] {
            --primary: #A78BFA;
            --primary-dark: #8B5CF6;
            --primary-light: #C4B5FD;
            --light: #1E1B2E;
            --gray-bg: #2D2A3E;
            --gray-100: #3D3A4E;
            --gray-200: #4D4A5E;
            --gray-300: #6D6A8E;
            --gray-400: #8D8A9E;
            --gray-500: #ADAABE;
            --gray-600: #CDCAFE;
            --gray-700: #E5E2FE;
            --gray-800: #F3F0FF;
            --gray-900: #FFFFFF;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, var(--gray-900) 0%, var(--primary-dark) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            position: relative;
        }

        /* Background animations */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }

        .bg-circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(124, 58, 237, 0.15);
            animation: float 20s ease-in-out infinite;
        }

        .bg-circle:nth-child(1) { width: 300px; height: 300px; top: -150px; left: -150px; animation-delay: 0s; }
        .bg-circle:nth-child(2) { width: 500px; height: 500px; bottom: -250px; right: -250px; animation-delay: 5s; }
        .bg-circle:nth-child(3) { width: 200px; height: 200px; top: 50%; left: 80%; animation-delay: 2s; }
        .bg-circle:nth-child(4) { width: 400px; height: 400px; bottom: 20%; left: -200px; animation-delay: 7s; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-50px) rotate(10deg); }
        }

        /* Main container */
        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 1200px;
            margin: 40px;
            display: flex;
            background: var(--light);
            border-radius: 40px;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            animation: slideUp 0.6s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Left side - Image avec background plus visible */
        .login-image {
            flex: 1;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .login-image::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotateSlow 30s linear infinite;
        }

        @keyframes rotateSlow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .login-image img {
            max-width: 80%;
            height: auto;
            position: relative;
            z-index: 1;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            animation: imageFloat 4s ease-in-out infinite;
            background: white;
            padding: 10px;
        }

        @keyframes imageFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }

        .image-caption {
            position: relative;
            z-index: 1;
            text-align: center;
            color: white;
            margin-top: 30px;
        }

        .image-caption h3 {
            font-size: 1.3rem;
            margin-bottom: 8px;
        }

        .image-caption p {
            opacity: 0.85;
            font-size: 0.9rem;
        }

        /* Right side - Form */
        .login-form {
            flex: 1;
            padding: 60px;
            background: var(--light);
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-header h1 {
            font-size: 2rem;
            color: var(--gray-800);
            margin-bottom: 8px;
        }

        .form-header p {
            color: var(--gray-500);
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.85rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            transition: var(--transition);
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid var(--gray-200);
            border-radius: 16px;
            font-size: 1rem;
            background: var(--light);
            color: var(--gray-800);
            transition: var(--transition);
            outline: none;
        }

        .input-wrapper input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }

        .input-wrapper input:focus + i {
            color: var(--primary);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .checkbox span {
            font-size: 0.85rem;
            color: var(--gray-600);
        }

        .forgot-link {
            font-size: 0.85rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .forgot-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124, 58, 237, 0.3);
        }

        .divider {
            text-align: center;
            margin: 28px 0;
            position: relative;
        }

        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: calc(50% - 50px);
            height: 1px;
            background: var(--gray-200);
        }

        .divider::before { left: 0; }
        .divider::after { right: 0; }

        .divider span {
            background: var(--light);
            padding: 0 16px;
            color: var(--gray-500);
            font-size: 0.85rem;
        }

        .btn-google {
            width: 100%;
            padding: 12px;
            background: var(--gray-100);
            border: 2px solid var(--gray-200);
            border-radius: 16px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--gray-700);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .btn-google:hover {
            background: var(--gray-200);
            transform: translateY(-2px);
        }

        .register-link {
            text-align: center;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid var(--gray-200);
        }

        .register-link p {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .register-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .register-link a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Alert */
        .alert {
            padding: 14px 18px;
            border-radius: 16px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--danger);
            color: var(--danger);
        }

        /* Theme toggle floating */
        .theme-toggle-floating {
            position: fixed;
            top: 20px;
            right: 20px;
            width: 45px;
            height: 45px;
            background: var(--light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow-md);
            z-index: 100;
            transition: var(--transition);
            border: 1px solid var(--gray-200);
        }

        .theme-toggle-floating:hover {
            transform: scale(1.1);
        }

        /* Responsive */
        @media (max-width: 900px) {
            .login-container {
                flex-direction: column;
                margin: 20px;
            }
            .login-image {
                padding: 40px;
                min-height: 300px;
            }
            .login-image img {
                max-width: 50%;
            }
            .login-form {
                padding: 40px;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                margin: 16px;
                border-radius: 24px;
            }
            .login-image, .login-form {
                padding: 30px 20px;
            }
            .form-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

<div class="bg-animation">
    <div class="bg-circle"></div>
    <div class="bg-circle"></div>
    <div class="bg-circle"></div>
    <div class="bg-circle"></div>
</div>

<div class="theme-toggle-floating" id="themeToggle">
    <i class="fas fa-moon"></i>
</div>

<div class="login-container">
    <!-- Left Side - Image avec une image fiable -->
    <div class="login-image">
        <img src="assets/image de login.jpg" 
             alt="Élève qui étudie">
        <div class="image-caption">
            <h3>Apprenez autrement</h3>
            <p>Rejoignez la révolution éducative au Bénin</p>
        </div>
    </div>

    <!-- Right Side - Form -->
    <div class="login-form">
        <div class="form-header">
            <h1>Bienvenue !</h1>
            <p>Connectez-vous pour accéder à votre espace</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Adresse email</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="votre@email.com" required>
                </div>
            </div>

            <div class="form-group">
                <label>Mot de passe</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
            </div>

            <div class="form-options">
                <label class="checkbox">
                    <input type="checkbox" name="remember">
                    <span>Se souvenir de moi</span>
                </label>
                <a href="forgot_password.php" class="forgot-link">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i>
                Se connecter
            </button>
        </form>

        <div class="divider">
            <span>ou</span>
        </div>

        <button class="btn-google" onclick="alert('Fonctionnalité à venir')">
            <i class="fab fa-google"></i>
            Continuer avec Google
        </button>

        <div class="register-link">
            <p>Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
        </div>
    </div>
    
</div>

<script>
// Theme toggle
const themeToggle = document.getElementById('themeToggle');
const savedTheme = localStorage.getItem('wt-theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
const icon = themeToggle.querySelector('i');
icon.className = savedTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';

themeToggle.addEventListener('click', () => {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('wt-theme', newTheme);
    const newIcon = themeToggle.querySelector('i');
    newIcon.className = newTheme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
});
</script>

</body>
</html>