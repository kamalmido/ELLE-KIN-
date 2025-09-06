<?php $u = $_SESSION['user'] ?? null; ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Clinique Elle Kiné</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #f5f9ff, #e3f2fd);
      min-height: 100vh;
    }
    .navbar {
      backdrop-filter: blur(8px);
      background: rgba(255, 255, 255, 0.85) !important;
    }
    .navbar-brand img {
      border-radius: 50%;
      border: 2px solid #0d6efd;
      background: #fff;
      padding: 2px;
    }
    .user-info {
      font-weight: 600;
      color: #0d6efd;
    }
    .btn-custom {
      border-radius: 20px;
      padding: 4px 14px;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg border-bottom sticky-top shadow-sm">
    <div class="container">
      <!-- Logo + Nom -->
      <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
        <img src="images/logo.png" width="40" height="40" class="me-2"> 
        Clinique Elle Kiné
      </a>

      <!-- Bouton Responsive -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Liens -->
      <div class="collapse navbar-collapse" id="nav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="patients.php">Patients</a></li>
          <?php if($u && $u['role'] === 'docteur'): ?>
            <li class="nav-item"><a class="nav-link" href="users.php">Utilisateurs</a></li>
          <?php endif; ?>
        </ul>

        <!-- Utilisateur -->
        <div class="d-flex align-items-center gap-3">
          <span class="user-info">
            👩‍⚕️ Connecté: DR. Meskine. H
          </span>
          <a class="btn btn-sm btn-outline-danger btn-custom" href="logout.php">Déconnexion</a>
        </div>
      </div>
    </div>
  </nav>
</body>
</html>
