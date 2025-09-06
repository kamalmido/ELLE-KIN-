<?php
require 'config.php';
$patient_id = (int)($_GET['patient_id'] ?? 0);
$patient = null;
if($patient_id){
    $stmt = $mysqli->prepare("SELECT * FROM patients WHERE id=?");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $patient = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Ordonnance</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="js/html2pdf.bundle.min.js"></script>
<style>
/* ====== التصميم العام ====== */
body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    margin: 0;
    padding: 20px;
    color: #333;
}

.container-print {
    width: 210mm; /* عرض صفحة A4 */
    height: 297mm; /* ارتفاع صفحة A4 */
    margin: 0 auto;
    background: #fff;
    padding: 15mm;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    border-radius: 10px;
    position: relative;
    overflow: hidden;
}

/* ====== خلفية اللوغو ====== */
.container-print:before {
    content:'';
    position:absolute;
    inset:0;
    background:url('images/logo.png') center/contain no-repeat;
    opacity:.1;
    z-index:0;
}

/* ====== محتوى الطباعة ====== */
.print-content {
    position: relative;
    z-index:1;
}

/* ====== الهيدر ====== */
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
    margin-bottom: 15px;
    color: #555;
}

hr {
    border-top: 1px solid #333;
}

/* ====== معلومات المريض ====== */
.patient-info p {
    margin: 2px 0;
    font-size: 13px;
}

/* ====== المحتوى القابل للتحرير ====== */
.form-content {
    font-size: 13px;
    line-height: 1.4;
    margin: 10px 0;
}

/* ====== تذييل ====== */
.footer {
    position: absolute;
    bottom: 15mm;
    width: calc(100% - 30mm);
    text-align: center;
    font-size: 11px;
    color: #555;
}

/* ====== الطباعة ====== */
@media print {
    body, html {
        margin:0;
        padding:0;
        background:#fff;
        font-size:12pt;
    }

    .container-print {
        box-shadow: none;
        width: 100%;
        height: 100%;
        page-break-inside: avoid;
        overflow: hidden;
        border-radius: 0;
    }

    .form-content {
        min-height: auto !important;
    }

    .no-print, .btn {
        display: none !important;
    }

    table, tr, td {
        page-break-inside: avoid !important;
    }

    img {
        max-width: 80px;
        max-height: 80px;
    }
}
</style>
</head>
<body>

<div class="d-flex justify-content-between mb-3 no-print">
    <h4>Ordonnance</h4>
    <div>
        <a href="patients.php" class="btn btn-secondary">🔙 Retour</a>
        <button class="btn btn-primary" onclick="downloadPDF('ordonnance.pdf')">⬇️ Télécharger PDF</button>
        <button class="btn btn-success" onclick="window.print()">🖨️ Imprimer</button>
    </div>
</div>

<div class="container-print" id="printArea">
    <div class="print-content">

        <div class="header-logo">
            <img src="images/logo.png" alt="Logo">
            <div class="header-title">Cabinet ELLE KINE</div>
            <div class="header-subtitle">Kinésithérapie et Rééducation Fonctionnelle</div>
            <small><b>DR. Meskine. H</b></small>
            <hr>
            <p><?= date('Y-m-d') ?></p>
        </div>

        <div class="patient-info">
            <p><b>Patient :</b> <?= htmlspecialchars($patient['first_name'].' '.$patient['last_name'] ?? '') ?></p>
            <p><b>Âge :</b> <?= $patient && $patient['birthdate'] ? (new DateTime())->diff(new DateTime($patient['birthdate']))->y : '' ?> ans</p>
        </div>

        <div contenteditable="true" class="form-content border rounded p-2">
            <ul>
                <li>Médicament 1 — posologie …</li>
                <li>Médicament 2 — posologie …</li>
                <li>Médicament 3 — posologie …</li>
                <li>Médicament 4 — posologie …</li>
            </ul>
            <p>Conseils: …</p>
        </div>

        <div class="mt-4">
            <b>Signature et cachet:</b>
            <br><br><br><br><br><br>
            <br><br><br>
        </div>

        <div class="footer">
            <p>Cabinet ELLE KINE | Adresse: Cité El-Saâda, Rue Amara Abdelkader, Sidi Lakhdar</p>
            <p>Tél: 0665068218 / 0798129579 | Facebook: ELLEKINE | Email: ellekine@mail.com | Site: www.ellekine.com</p>
        </div>

    </div>
</div>

<script>
function downloadPDF(name){
    var el=document.getElementById('printArea');
    if(window.html2pdf){window.html2pdf().from(el).save(name);}
    else {window.print();}
}
</script>

</body>
</html>
