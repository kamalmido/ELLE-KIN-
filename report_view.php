<?php
require 'config.php'; 
require 'auth.php';

$id = (int)($_GET['id'] ?? 0);
$st = $mysqli->prepare("
    SELECT r.*, p.first_name, p.last_name, p.birthdate 
    FROM reports r 
    JOIN patients p ON p.id=r.patient_id 
    WHERE r.id=? LIMIT 1
");
$st->bind_param('i', $id); 
$st->execute(); 
$res = $st->get_result();

if(!$res || !$res->num_rows){ 
    http_response_code(404); 
    echo "Rapport introuvable"; 
    exit; 
}
$rep = $res->fetch_assoc();

function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function calc_age($dob){ 
    if(!$dob) return ''; 
    $b=new DateTime($dob); 
    $n=new DateTime(); 
    return $n->diff($b)->y; 
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($rep['title']) ?> - Impression</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="js/html2pdf.bundle.min.js"></script>
<style>
@page {
  size: A4;
  margin: 0; /* بلا هوامش من الطابعة */
}

body {
  margin: 0;
  padding: 0;
  background: #fff;
}

.print-area {
  position: relative;
  width: 210mm;
  
  background: #fff;

}

/* خلفية الشعار تغطي كامل الصفحة */
.print-area:before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background: url('images/logo.png') center center no-repeat;
  background-size: cover; /* يغطي كامل الصفحة */
  opacity: 0.1; /* شفافية باش النص يبان */
  z-index: 0;
}

/* المحتوى */
.print-content {
  position: relative;
  z-index: 1;
  width: 100%;
  height: 100%;
  padding: 20mm;
  box-sizing: border-box;
}

/* الهيدر */
.header-logo {
  text-align: center;
  margin-bottom: 10px;
}
.header-logo img {
  width: 80px;
  height: 80px;
  border-radius: 50%;
}
.header-title {
  text-align: center;
  font-size: 22px;
  font-weight: bold;
  margin: 5px 0;
}
.header-subtitle {
  text-align: center;
  font-size: 14px;
  margin-bottom: 20px;
  color: #555;
}

/* للطباعة */
@media print {
  .no-print, .navbar, .btn {display: none !important;}
  html, body {
    margin: 0 !important;
    padding: 0 !important;
    height: 100%;
  }
  .print-area {
    page-break-after: avoid;
    page-break-before: avoid;
  }
}
</style>

</head>
<body>
<?php include 'topnav.php'; ?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center no-print mb-2">

    <div>
      <a class="btn btn-dark" href="rapports.php?patient_id=<?= (int)$rep['patient_id'] ?>">⬅ Retour aux rapports</a>
      <a class="btn btn-secondary" href="rapports.php?patient_id=<?= (int)$rep['patient_id'] ?>&edit_id=<?= (int)$rep['id'] ?>">Modifier</a>
      <button class="btn btn-outline-primary" onclick="downloadPDF('rapport_<?= (int)$rep['id'] ?>.pdf')">Télécharger PDF</button>
      <button class="btn btn-primary" onclick="window.print()">Imprimer</button>
    </div>
  </div>

  <div id="printArea" class="print-area border rounded-4">
    <div class="print-content">

      <!-- Header -->
      <div class="header-logo">
            <img src="images/logo.png" alt="Logo">
            <div class="header-title">Cabinet ELLE KINE</div>
            <div class="header-subtitle">Kinésithérapie et Rééducation Fonctionnelle</div>
            <small><b>DR. Meskine. H</b></small>
            <hr>
            <p><?= date('Y-m-d') ?></p>
        </div>

      <!-- Infos patient -->
      <h5 class="m-0"><?= h($rep['title']) ?></h5>      <hr>

      <!-- Rapport du médecin -->
      <div class="mt-3">
        <?= $rep['content'] ?>
      </div>

      <hr>

      <!-- Footer -->
      <div class="text-center mt-4 small">
        <p>
          Adresse: Cabinet ELLE KINE | Cité El-Saâda, Rue Amara Abdelkader, Sidi Lakhdar<br>
          📞 0665068218 / 0798129579 <br>
          📧 Email: ellekine@mail.com | 🌐 Site: www.ellekine.com <br>
          Facebook: ELLEKINE
        </p>
      </div>

    </div>
  </div>
</div>

<script>
function downloadPDF(name){
  var el=document.getElementById('printArea');
  if(window.html2pdf){window.html2pdf().from(el).save(name);}
  else{window.print();}
}
</script>
</body>
</html>
