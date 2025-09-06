<?php require 'config.php'; require 'auth.php'; ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f8f9fa;
      min-height: 100vh;
      position: relative;
      display: flex;
      flex-direction: column;
    }
    /* الخلفية باللوغو دائري */
    body::before {
      content: "";
      position: absolute;
      top: 50%;
      left: 50%;
      width: 70%;
      height: 70%;
      background: url('images/logo.png') no-repeat center center;
      background-size: contain;
      opacity: 0.15;
      transform: translate(-50%, -50%);
      border-radius: 50%;
      z-index: 0;
    }
    .overlay {
      position: relative;
      z-index: 1;
      flex: 1;
    }
    .clinic-title {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 15px;
      font-size: 2.2rem;
      font-weight: bold;
      color: #0d6efd;
      margin-bottom: 2rem;
      text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
    }
    .clinic-title img {
      width: 70px;
      height: 70px;
      object-fit: cover;
      border-radius: 50%;
      border: 2px solid #0d6efd;
      background: #fff;
      padding: 3px;
    }
    .card-hover {
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .card-hover:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }
    footer {
      background: #0d6efd;
      color: white;
      text-align: center;
      padding: 12px 0;
      font-size: 0.95rem;
      margin-top: auto;
      z-index: 2;
    }
  </style>
</head>
<body>
  <div class="overlay">
    <?php include 'topnav.php'; ?>
    <div class="container py-5">

      <!-- اسم العيادة + لوغو صغير -->
      <h1 class="clinic-title">
        <img src="images/logo.png" alt="Logo">
        Cabinet ELLE KINE
      </h1>

      <div class="row g-4 justify-content-center">
        <div class="col-md-4">
          <a class="card card-hover rounded-4 shadow-sm text-decoration-none" href="patients.php">
            <div class="card-body text-center">
              <h5 class="fw-bold">👩‍⚕️ Patients</h5>
              <div class="text-muted small">
                Ajouter, modifier, rechercher, facture,<br>
                ordonnances, certificat, rapports
              </div>
            </div>
          </a>
        </div>
        <div class="col-md-4">
          <a class="card card-hover rounded-4 shadow-sm text-decoration-none" href="users.php">
            <div class="card-body text-center">
              <h5 class="fw-bold">👨‍💼 Utilisateurs</h5>
              <div class="text-muted small">
                Assistants & secrétaires
              </div>
            </div>
          </a>
        </div>
      </div>

    </div>
  </div>

  <!-- الفوتر -->
  <footer>
    &copy; <?php echo date("Y"); ?> - Tous droits réservés | <strong>DR. Meskine. H</strong>
  </footer>

</body>
</html>
