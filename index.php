<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (currentUserId() !== null) {
    header('Location: /chat.php');
    exit;
}

$errors = [];
$success = null;
$formMode = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formMode = $_POST['mode'] ?? 'login';

    if ($formMode === 'register') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($name === '' || strlen($name) < 3) {
            $errors[] = 'Le nom complet doit contenir au moins 3 caractères.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        }
        if ($password !== $confirm) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }

        if (!$errors) {
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $checkStmt->execute(['email' => $email]);

            if ($checkStmt->fetch()) {
                $errors[] = 'Cet e-mail est déjà utilisé.';
            } else {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password_hash) VALUES (:full_name, :email, :password_hash)'
                );
                $insertStmt->execute([
                    'full_name' => $name,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $success = 'Compte créé avec succès. Vous pouvez vous connecter.';
                $formMode = 'login';
            }
        }
    }

    if ($formMode === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $errors[] = 'Veuillez renseigner vos identifiants.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'Identifiants invalides.';
            } else {
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['full_name'] = $user['full_name'];

                header('Location: /chat.php');
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat Unilo - Connexion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/style.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="card auth-card shadow-lg border-0 overflow-hidden">
                <div class="row g-0">
                    <div class="col-md-5 auth-intro p-4 p-md-5 text-white d-flex flex-column justify-content-between">
                        <div>
                            <h1 class="h3 fw-bold">Chat Unilo</h1>
                            <p class="mb-0">Messagerie instantanée moderne pour vos travaux pratiques de programmation web.</p>
                        </div>
                        <p class="small opacity-75 mb-0">PHP · MySQL · Bootstrap</p>
                    </div>
                    <div class="col-md-7 p-4 p-md-5 bg-white">
                        <ul class="nav nav-pills mb-4" id="authTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= $formMode === 'login' ? 'active' : '' ?>" id="login-tab"
                                        data-bs-toggle="pill" data-bs-target="#login-pane" type="button" role="tab">Connexion</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= $formMode === 'register' ? 'active' : '' ?>" id="register-tab"
                                        data-bs-toggle="pill" data-bs-target="#register-pane" type="button" role="tab">Inscription</button>
                            </li>
                        </ul>

                        <?php if ($errors): ?>
                            <div class="alert alert-danger py-2">
                                <ul class="mb-0 small">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= sanitize($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success py-2"><?= sanitize($success) ?></div>
                        <?php endif; ?>

                        <div class="tab-content">
                            <div class="tab-pane fade <?= $formMode === 'login' ? 'show active' : '' ?>" id="login-pane" role="tabpanel">
                                <form method="post" novalidate>
                                    <input type="hidden" name="mode" value="login">
                                    <div class="mb-3">
                                        <label class="form-label">E-mail</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label">Mot de passe</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>
                                    <button class="btn btn-primary w-100" type="submit">Se connecter</button>
                                </form>
                            </div>

                            <div class="tab-pane fade <?= $formMode === 'register' ? 'show active' : '' ?>" id="register-pane" role="tabpanel">
                                <form method="post" novalidate>
                                    <input type="hidden" name="mode" value="register">
                                    <div class="mb-3">
                                        <label class="form-label">Nom complet</label>
                                        <input type="text" name="full_name" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">E-mail</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Mot de passe</label>
                                            <input type="password" name="password" class="form-control" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Confirmer</label>
                                            <input type="password" name="confirm_password" class="form-control" required>
                                        </div>
                                    </div>
                                    <button class="btn btn-outline-primary w-100 mt-4" type="submit">Créer un compte</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
