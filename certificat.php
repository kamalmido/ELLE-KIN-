<?php
require 'config.php'; 
require 'auth.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("<p style='color:red'>Aucun patient sélectionné.</p>");
}

$pid = (int)$_GET['id'];
$stmt = $mysqli->prepare("SELECT * FROM patients WHERE id=? LIMIT 1");
$stmt->bind_param('i', $pid);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();
if (!$patient) die("Patient introuvable.");

function age($d){
  if(!$d) return '';
  $b = new DateTime($d);
  $n = new DateTime();
  return $n->diff($b)->y;
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Certificat médical</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
@page { size: A5; margin: 10mm }
body { background: #fff; font-family: "Times New Roman", serif; }
.print-area {
  position: relative;
  padding: 30px;
  min-height: 100%;
  background: #fff;
}
.print-area:before {
  content: '';
  position: absolute;
  inset: 0;
  background: url('images/logo.png') center/80% no-repeat;
  opacity: 0.15; /* وضوح أكثر من السابق */
  z-index: 0;
}
.print-content {
  position: relative;
  z-index: 1;
}
.header-logo {
  text-align: center;
  margin-bottom: 10px;
}
.header-logo img {
  width: 100px;
  height: 100px;
  border-radius: 50%; /* جعل اللوغو دائري */
}
.footer-info {
  position: absolute;
  bottom: 10px;
  left: 0;
  right: 0;
  font-size: 12px;
  text-align: center;
  color: #444;
}
.editable {
  border: 1px dashed #aaa;
  padding: 5px;
  min-height: 100px;
}
@media print {
  .no-print { display: none!important }
  .editable { border: none; }
  html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</head>
<body>
<div class="container py-3">
  <div class="no-print mb-2">
    <a href="patients.php" class="btn btn-secondary">&larr; Retour</a>
    <button class="btn btn-primary" onclick="window.print()">Imprimer</button>
  </div>

  <div class="print-area border rounded-4 shadow-sm">
    <div class="print-content">
      <!-- En-tête -->
      <div class="header-logo">
        <img src="images/logo.png" alt="Logo">
        <h5 class="mt-2 mb-0">  <h3>Cabinet ELLE KINE</h3>
        <p>Kinésithérapie et Rééducation Fonctionnelle</p></h5>
        <small><b>DR. Meskine. H</b></small>
        <hr>
      </div>

      <!-- Infos patient -->
      <p>Je soussigné(e) <b>DR. M. HAKIMA</b>, certifie avoir examiné :</p>
      <p><b><?= htmlspecialchars($patient['last_name'].' '.$patient['first_name']) ?></b></p>
      <p>Né(e) le <b><?= htmlspecialchars($patient['birthdate']) ?></b> (Âge: <?= age($patient['birthdate']) ?> ans)</p>

      <!-- Zone modifiable par le médecin -->
      <div class="editable" contenteditable="true">
        Écrire ici les constatations médicales, le traitement recommandé, etc...
      </div>

      <br><br>
      <p>Fait à........, le <?= date('Y-m-d') ?>.</p>
      <p>Signature et cachet :</p>
<br><br><br>
      <!-- Pied de page -->
      <div class="footer-info">
        📍 Adresse: Cabinet ELLE KINE | Adresse: Cité El-Saâda, Rue Amara Abdelkader, Sidi Lakhdar<br>
        📞 0665068218 / 0798129579 <br>
        📧 Email: ellekine@mail.com  | 🌐 Site: www.ellekine.com<br>
        Facebook: ELLEKINE
      </div>
    </div>
  </div>
</div>
</body>
</html>
