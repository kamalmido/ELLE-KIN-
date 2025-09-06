<?php
require 'config.php';

// ====== دالة تحويل الرقم إلى حروف بالفرنسية بدون intl ======
// ====== Conversion nombre en lettres FR (jusqu'au milliard) ======
function numberToWordsFrAlt($number) {
  $units = ["", "un", "deux", "trois", "quatre", "cinq", "six", "sept", "huit", "neuf"];
  $teens = ["dix", "onze", "douze", "treize", "quatorze", "quinze", "seize", "dix-sept", "dix-huit", "dix-neuf"];
  $tens = ["", "dix", "vingt", "trente", "quarante", "cinquante", "soixante"];

  if ($number == 0) return "zéro";

  // --------- 0 à 99 ---------
  if ($number < 10) return $units[$number];
  if ($number < 20) return $teens[$number - 10];
  if ($number < 70) {
      $ten = intdiv($number, 10);
      $unit = $number % 10;
      if ($unit == 1 && $ten != 8) {
          return $tens[$ten] . " et un";
      }
      return $tens[$ten] . ($unit > 0 ? "-" . $units[$unit] : "");
  }
  if ($number < 80) {
      if ($number == 71) return "soixante et onze";
      return "soixante-" . numberToWordsFrAlt($number - 60);
  }
  if ($number < 100) {
      if ($number == 80) return "quatre-vingts";
      if ($number == 81) return "quatre-vingt-un";
      return "quatre-vingt-" . numberToWordsFrAlt($number - 80);
  }

  // --------- 100 à 999 ---------
  if ($number < 1000) {
      $hundreds = intdiv($number, 100);
      $remainder = $number % 100;
      if ($hundreds == 1) {
          return "cent" . ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      } else {
          return $units[$hundreds] . " cent" . 
                 ($hundreds > 1 && $remainder == 0 ? "s" : "") . 
                 ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      }
  }

  // --------- 1 000 à 999 999 ---------
  if ($number < 1000000) {
      $thousands = intdiv($number, 1000);
      $remainder = $number % 1000;
      if ($thousands == 1) {
          return "mille" . ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      } else {
          return numberToWordsFrAlt($thousands) . " mille" . 
                 ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      }
  }

  // --------- 1 000 000 à 999 999 999 ---------
  if ($number < 1000000000) {
      $millions = intdiv($number, 1000000);
      $remainder = $number % 1000000;
      if ($millions == 1) {
          return "un million" . ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      } else {
          return numberToWordsFrAlt($millions) . " millions" . 
                 ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      }
  }

  // --------- 1 000 000 000 à 999 999 999 999 ---------
  if ($number < 1000000000000) {
      $milliards = intdiv($number, 1000000000);
      $remainder = $number % 1000000000;
      if ($milliards == 1) {
          return "un milliard" . ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      } else {
          return numberToWordsFrAlt($milliards) . " milliards" . 
                 ($remainder > 0 ? " " . numberToWordsFrAlt($remainder) : "");
      }
  }

  return (string)$number; // fallback
}

// ====== Conversion pour montants en Dinar Algérien ======
function montantEnLettresDZD($montant, $majuscule = false) {
  $dinars = floor($montant);
  $centimes = round(($montant - $dinars) * 100);

  // cas particuliers millions / milliards
  $texte = numberToWordsFrAlt($dinars);
  if ($dinars >= 1000000) {
      $texte .= " de dinars";
  } else {
      $texte .= " dinar" . ($dinars > 1 ? "s" : "");
  }
  
  if ($centimes > 0) {
      $texte .= " et " . numberToWordsFrAlt($centimes) . " centime" . ($centimes > 1 ? "s" : "");
  }

  return $majuscule ? mb_strtoupper($texte, "UTF-8") : $texte;
}

// ====== تحقق من المريض ======
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) die("<p style='color:red;'>Aucun patient sélectionné.</p>");
$patient_id = (int)$_GET['id'];
$res = $mysqli->query("SELECT * FROM patients WHERE id=$patient_id LIMIT 1");
$patient = $res->fetch_assoc();
if (!$patient) die("<p style='color:red;'>Patient introuvable.</p>");

// ====== معالجة POST لحفظ TVA و Numéro de sécurité sociale ======
$apply_tva9 = true;
$apply_tva19 = true;
$social_number = $patient['social_number'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $apply_tva9 = isset($_POST['tva9']);
    $apply_tva19 = isset($_POST['tva19']);
    $social_number = trim($_POST['social_number']);

    // حفظ الرقم في قاعدة البيانات
    $stmt = $mysqli->prepare("UPDATE patients SET social_number=? WHERE id=?");
    $stmt->bind_param("si", $social_number, $patient_id);
    $stmt->execute();
}

// ====== جلب عدد الحصص والمجموع ======
$res_count = $mysqli->query("SELECT COUNT(*) as nb_sessions, SUM(prix_seance) as total FROM sessions WHERE patient_id=$patient_id");
$count_data = $res_count->fetch_assoc();
$nb_sessions = $count_data['nb_sessions'];
$total_ht = $count_data['total'] ?? 0;
$prix_unitaire = $nb_sessions > 0 ? $total_ht / $nb_sessions : 0;

// ====== TVA ======
$tva9 = $apply_tva9 ? $total_ht * 0.09 : 0;
$tva19 = $apply_tva19 ? $total_ht * 0.19 : 0;
$ttc = $total_ht + $tva9 + $tva19;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Facture Kinésithérapie</title>
<script src="https://cdn.jsdelivr.net/npm/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js"></script>
<style>
body { font-family: 'Segoe UI', sans-serif; background-color: #f0f0f0; margin:0; padding:20px; }
.invoice { max-width:850px; background:white; margin:auto; padding:30px; border-radius:12px; box-shadow:0 0 15px rgba(0,0,0,0.1); position:relative; }
.invoice::before { content:""; position:absolute; top:0; left:0; right:0; bottom:0; background-image:url('IMG/img.jpg'); background-repeat:no-repeat; background-position:center; background-size:contain; opacity:0.08; z-index:0; }
.invoice > * { position:relative; z-index:1; }
.header { text-align:center; margin-bottom:25px; }
.header h2 { color:#00796b; margin:10px 0 5px; }
.header h4 { margin:5px; font-weight:normal; color:#666; }
table { width:100%; border-collapse:collapse; margin-top:20px; }
th, td { border:1px solid #bbb; padding:10px; text-align:center; }
th { background-color:#009688; color:white; }
.total { font-weight:bold; background-color:#f1f1f1; }
.note, .footer { margin-top:30px; font-size:15px; text-align:center; }
.signature, .patient-sign { margin-top:40px; text-align:right; }
.patient-sign { text-align:left; margin-top:10px; }
.buttons { text-align:center; margin-top:20px; }
button, .btn-back { background-color:#00796b; color:white; border:none; padding:10px 20px; margin:5px; border-radius:8px; font-size:15px; cursor:pointer; text-decoration:none; display:inline-block; }
button:hover, .btn-back:hover { background-color:#004d40; }
@media print { .buttons { display:none; } form { display:none; } }
</style>
</head>
<body>

<!-- خيارات TVA و رقم الضمان -->
<form method="post">
<a href="sessions.php?id=<?= $patient_id ?>" class="btn-back">🔙 Retour aux séances</a>

  <label><input type="checkbox" name="tva9" <?= $apply_tva9?"checked":"" ?>> TVA 9%</label>
  <label><input type="checkbox" name="tva19" <?= $apply_tva19?"checked":"" ?>> TVA 19%</label>
  <br><br>

  <label>Numéro de sécurité sociale :
    <input type="text" name="social_number" value="<?= htmlspecialchars($social_number) ?>">
  </label>
  <button type="submit">Appliquer</button>
</form>

<div class="header-logo">
        <img src="images/logo.png" alt="Logo">
        <h5 class="mt-2 mb-0">  <h3>Cabinet ELLE KINE</h3>
        <p>Kinésithérapie et Rééducation Fonctionnelle</p></h5>
        <small><b>DR. Meskine. H</b></small>
        <hr>
      </div>

  <h3 style="text-align:center;">Facture N° : DZ-<?= rand(1000,9999) ?></h3>
  <p><strong>Patient :</strong> <?= htmlspecialchars($patient['first_name']." ".$patient['last_name']) ?></p>
  <p><strong>Téléphone :</strong> <?= htmlspecialchars($patient['phone']) ?></p>
  <p><strong>Numéro de sécurité sociale :</strong> <?= htmlspecialchars($social_number) ?></p>

  <table>
    <tr>
      <th>Nombre de séances</th>
      <th>Description</th>
      <th>Prix unitaire</th>
      <th>Total</th>
    </tr>
    <tr>
      <td><?= $nb_sessions ?></td>
      <td>Séances de rééducation</td>
      <td><?= number_format($prix_unitaire,2) ?> DA</td>
      <td><?= number_format($total_ht,2) ?> DA</td>
    </tr>
    <tr class="total"><td colspan="3">Montant HT</td><td><?= number_format($total_ht,2) ?> DA</td></tr>
    <?php if($apply_tva9): ?><tr><td colspan="3">TVA 9%</td><td><?= number_format($tva9,2) ?> DA</td></tr><?php endif; ?>
    <?php if($apply_tva19): ?><tr><td colspan="3">TVA 19%</td><td><?= number_format($tva19,2) ?> DA</td></tr><?php endif; ?>
    <tr class="total"><td colspan="3">Total TTC</td><td><?= number_format($ttc,2) ?> DA</td></tr>
  </table>

  <div class="note">
    Je soussigné(e), certifie avoir reçu la somme de <b><?= number_format($ttc,2) ?> DA</b>
    (<?= numberToWordsFrAlt(floor($ttc)) ?> dinars algériens) de M./Mme <?= htmlspecialchars($patient['first_name']." ".$patient['last_name']) ?>.
  </div>

  <div class="signature"><p>Signature du médecin :</p></div>
  <br><br><br>

  <div class="footer">
    <p>Cabinet ELLE KINE - Kinésithérapie et Rééducation Fonctionnelle</p>
    <p>Adresse : Cité El-Saâda, Rue Amara Abdelkader, Sidi Lakhdar</p>
    <p>Téléphone : 0665068218 / 0798129579</p>
    <p>Facebook : ELLEKINE | Email : ellekine@mail.com | Site : www.ellekine.com</p>
  </div>
</div>

<div class="buttons">
  <button onclick="html2pdf().from(document.getElementById('invoice')).save('facture_kine.pdf')">⬇️ Télécharger PDF</button>
  <button onclick="window.print()">🖨️ Imprimer</button>
</div>

</body>
</html>
<style>
@page {
  size: A4;
  margin: 15mm 15mm 15mm 15mm; /* أعلى، يمين، أسفل، يسار */
}

body { 
  font-family: "Times New Roman", serif; 
  margin: 0; 
  padding: 0;
  background: transparent;
}

/* خلفية شعار كبير يغطي كامل الصفحة */
body::before {
  content: '';
  position: fixed;
  top: 0;
  left: 0;
  width: 210mm;    /* عرض A4 */
  height: 297mm;   /* طول A4 */
  background: url('images/logo.png') center center no-repeat;
  background-size: cover;  /* يغطي كامل الصفحة */
  opacity: 0.12;
  z-index: -1;
}

/* المحتوى */
.print-area {
  width: 170mm;      /* عرض مناسب (أصغر شوية من A4) */
  margin: 0 auto;    /* توسيط في الوسط */
  padding: 20mm;     /* مسافة من الداخل */
  position: relative;
  z-index: 1;
  background: transparent;
  text-align: left;
}

/* الهيدر */
.header-logo {
  text-align: center;
  margin-bottom: 15px;
}
.header-logo img {
  width: 90px;
  height: 90px;
  border-radius: 50%;
}

/* معلومات المريض على اليمين */
.patient-info {
  text-align: right;
  margin-bottom: 20px;
  font-size: 14px;
  line-height: 1.6;
}

/* الفوتر */
.footer-info {
  position: absolute;
  bottom: 15mm;
  left: 0;
  right: 0;
  text-align: center;
  font-size: 12px;
  color: #444;
}

@media print {
  .no-print { display: none!important }
  html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}

</style>