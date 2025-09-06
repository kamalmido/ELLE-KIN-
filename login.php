<?php
require 'config.php';

// ✅ تشغيل الجلسة فقط إذا لم تكن مفعلة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $mysqli->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
    $st->bind_param('s', $username);
    $st->execute();
    $res = $st->get_result();

    if ($res && $res->num_rows) {
        $u = $res->fetch_assoc();
        if ($password === $u['password'] || password_verify($password, $u['password'])) {
            $_SESSION['user'] = $u;
            header('Location: index.php');
            exit;
        }
    }
    $msg = 'Identifiants incorrects';
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion - Clinique Kiné</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">

<style>
/* ✅ خلفية الشعار تغطي كامل الصفحة */
body {
  background-color: #f8f9fa;
  position: relative;
  min-height: 100vh;
}
body::before {
  content: "";
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: url("images/logo.png") no-repeat center center;
  background-size: 600px; /* 🔹 حجم الشعار في الخلفية */
  opacity: 0.12;          /* 🔹 شفافية */
  z-index: -1;
  border-radius: 50%;     /* يخليه دائري حتى لو الصورة مربعة */
}
</style>
</head>
<body>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow-sm rounded-4">
        <div class="card-body p-4 text-center">
          
          <!-- 🔹 اسم العيادة مع اللوغو الدائري -->
          <div class="d-flex align-items-center justify-content-center mb-2">
            <h4 class="me-2 mb-0">Clinique Elle Kiné</h4>
            <img src="images/logo.png" alt="Logo" width="50" class="rounded-circle border shadow-sm">
          </div>
          <p>Kinésithérapie et Rééducation Fonctionnelle</p>
          <div class="text-muted mb-3"><h3>DR. Meskine. H</h3></div>

          <?php if($msg): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
          <?php endif; ?>

          <form method="post" class="vstack gap-3 text-start">
            <div>
              <label class="form-label">Nom d’utilisateur</label>
              <input class="form-control" name="username" required placeholder="docteur">
            </div>
            <div>
              <label class="form-label">Mot de passe</label>
              <input type="password" class="form-control" name="password" required placeholder="123456">
            </div>
            <button class="btn btn-primary w-100">Se connecter</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
