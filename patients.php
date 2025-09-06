<?php
require 'config.php';

// إضافة / تعديل مريض
if(isset($_POST['save_patient'])){
    $first_name = $mysqli->real_escape_string($_POST['first_name']);
    $last_name  = $mysqli->real_escape_string($_POST['last_name']);
    $phone      = $mysqli->real_escape_string($_POST['phone']);
    $birthdate  = $_POST['birthdate'] ?? null;
    $patient_id = $_POST['patient_id'] ?? 0;

    if($patient_id > 0){
        $stmt = $mysqli->prepare("UPDATE patients SET first_name=?, last_name=?, phone=?, birthdate=? WHERE id=?");
        $stmt->bind_param("ssssi", $first_name, $last_name, $phone, $birthdate, $patient_id);
        $stmt->execute();
    } else {
        $stmt = $mysqli->prepare("INSERT INTO patients (first_name,last_name,phone,birthdate) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $first_name, $last_name, $phone, $birthdate);
        $stmt->execute();
    }
    header("Location: patients.php");
    exit;
}

// حذف مريض
if(isset($_GET['delete']) && is_numeric($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $mysqli->query("DELETE FROM patients WHERE id=$id");
    header("Location: patients.php");
    exit;
}

// تعديل مريض
$edit_patient = null;
if(isset($_GET['edit']) && is_numeric($_GET['edit'])){
    $id = (int)$_GET['edit'];
    $res = $mysqli->query("SELECT * FROM patients WHERE id=$id LIMIT 1");
    $edit_patient = $res->fetch_assoc();
}

// البحث
$search = $mysqli->real_escape_string($_GET['search'] ?? "");
$query = "SELECT * FROM patients WHERE 1";
if($search != ""){
    $query .= " AND (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR phone LIKE '%$search%')";
}
$query .= " ORDER BY id DESC";
$res = $mysqli->query($query);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Gestion des Patients</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

  <!-- تصميم عصري + لوغو دائري كخلفية شفافة -->
  <style>
    :root{
      --brand:#0d6efd;
      --soft:#f6f9ff;
      --text:#212529;
    }

    /* خلفية عامة ناعمة */
    body{
      background: radial-gradient(1200px 800px at 80% -10%, #e8f0ff 0%, transparent 60%) fixed,
                  radial-gradient(900px 700px at -10% 110%, #f3f8ff 0%, transparent 55%) fixed,
                  #ffffff;
      color: var(--text);
    }

    /* علامة مائية: لوغو دائري وسط الصفحة (لا يؤثر على التفاعل) */
    body::before{
      content:"";
      position: fixed;
      left: 50%; top: 50%;
      transform: translate(-50%,-50%);
      width: min(70vmin, 70%);
      height: min(70vmin, 70%);
      background: url('images/logo.png') center/cover no-repeat;
      border-radius: 50%;
      opacity: .08;               /* شفافية جميلة */
      filter: saturate(1);
      pointer-events: none;
      z-index: -1;
    }

    /* عنوان الصفحة */
    h2.mb-4{
      display: flex; align-items: center; gap:.6rem;
      font-weight: 700; color:#0b3d91;
      letter-spacing:.3px;
    }
    h2.mb-4::before{
      content:"";
      width:36px; height:36px; border-radius:50%;
      background: url('images/logo.png') center/cover no-repeat;
      box-shadow: 0 0 0 3px #e9f2ff, 0 6px 14px rgba(13,110,253,.18);
      flex: 0 0 auto;
    }

    /* بطاقات/حقول أنيقة */
    .form-control, .form-select{
      border-radius: 14px;
      border:1px solid #dbe3f0;
      background:#fff;
      transition: box-shadow .2s ease, border-color .2s ease;
    }
    .form-control:focus, .form-select:focus{
      border-color: var(--brand);
      box-shadow: 0 0 0 .25rem rgba(13,110,253,.15);
    }

    /* أزرار مستديرة */
    .btn{ border-radius: 999px; }
    .btn-primary{ box-shadow: 0 6px 16px rgba(13,110,253,.25); }
    .btn-secondary{ background:#eef3ff; color:#234; border-color:#e1e8ff; }

    /* صندوق الجدول */
    .table-wrapper{
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 10px 26px rgba(14,32,76,.08);
      background:#fff;
      border:1px solid #e8eef9;
    }
    thead.table-dark{
      background: linear-gradient(90deg, #0d6efd, #6ea8fe) !important;
    }
    .table thead th{
      border: none;
    }
    .table tbody tr{
      transition: background-color .18s ease;
    }
    .table tbody tr:hover{
      background-color: #f4f8ff;
    }
    .table td, .table th{
      vertical-align: middle;
    }

    /* قسم النموذج في بطاقة لطيفة */
    .form-card{
      border:1px solid #e7eefc;
      border-radius: 18px;
      background:#fff;
      box-shadow: 0 8px 22px rgba(0,0,0,.06);
      padding: 1rem 1rem .75rem;
      margin-bottom: 1.25rem;
    }
    .form-card h4{
      font-weight:700; color:#0b3d91; margin-bottom:.25rem;
    }
    .subtext{
      color:#6b7a90; font-size:.9rem; margin-bottom:.75rem;
    }

    /* شارة الإجراءات */
    .actions .btn{
      margin: 0 .2rem .25rem 0;
    }
  </style>
</head>
<body class="container mt-4">

<h2 class="mb-4">📋 Liste des Patients</h2>

<!-- زر الرجوع للصفحة الرئيسية (بدون تغيير) -->
<div class="mb-3">
  <a href="index.php" class="btn btn-secondary">🏥 Retour à Clinique Kiné</a>
</div>

<!-- Recherche (نفس المنطق، تحسين شكلي فقط بالـCSS أعلاه) -->
<form method="get" class="row mb-3 g-2">
  <div class="col-md-6">
    <input type="text" name="search" class="form-control" placeholder="Rechercher un patient" value="<?= htmlspecialchars($search) ?>">
  </div>
  <div class="col-md-2 d-grid">
    <button type="submit" class="btn btn-primary">Rechercher</button>
  </div>
  <div class="col-md-2 d-grid">
    <a href="patients.php" class="btn btn-secondary">Réinitialiser</a>
  </div>
</form>

<!-- Ajouter / Modifier formulaire (نفس الحقول والمنطق) -->
<div class="form-card">
  <h4><?= $edit_patient ? "✏️ Modifier Patient" : "➕ Ajouter Patient" ?></h4>
  <div class="subtext">Veuillez remplir les informations du patient.</div>

  <form method="post" class="row mb-2 g-2">
    <input type="hidden" name="patient_id" value="<?= $edit_patient['id'] ?? 0 ?>">

    <div class="col-md-2">
      <input type="text" name="first_name" class="form-control" placeholder="Prénom" required value="<?= $edit_patient['first_name'] ?? "" ?>">
    </div>

    <div class="col-md-2">
      <input type="text" name="last_name" class="form-control" placeholder="Nom" required value="<?= $edit_patient['last_name'] ?? "" ?>">
    </div>

    <div class="col-md-2">
      <input type="text" name="phone" class="form-control" placeholder="Téléphone" required value="<?= $edit_patient['phone'] ?? "" ?>">
    </div>

    <div class="col-md-2">
      <input type="date" id="birthdate" name="birthdate" class="form-control" value="<?= $edit_patient['birthdate'] ?? '' ?>">
    </div>

    <!-- العمر يظهر هنا (كما هو) -->
    <div class="col-md-2">
      <input type="text" id="age_display" class="form-control" placeholder="Âge" readonly>
    </div>

    <div class="col-md-2 d-grid">
      <button type="submit" name="save_patient" class="btn btn-success"><?= $edit_patient ? "Enregistrer" : "Ajouter" ?></button>
      <?php if($edit_patient): ?>
        <a href="patients.php" class="btn btn-danger mt-2">Annuler</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Tableau patients (نفس الجدول، داخل غلاف تجميلي فقط) -->
<div class="table-wrapper">
  <table class="table table-bordered table-striped mb-0">
    <thead class="table-dark">
      <tr>
        <th>ID</th>
        <th>Nom</th>
        <th>Prénom</th>
        <th>Téléphone</th>
        <th>Date de naissance</th>
        <th>Âge</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if($res->num_rows > 0): ?>
        <?php while($row = $res->fetch_assoc()): 
          $age = $row['birthdate'] ? (new DateTime())->diff(new DateTime($row['birthdate']))->y : '';
        ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['first_name']) ?></td>
            <td><?= htmlspecialchars($row['last_name']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= $row['birthdate'] ?></td>
            <td><?= $age ?></td>
            <td class="actions">
              <a href="sessions.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">📋 Séances</a>
              <a href="invoice.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-success">🧾 Facture</a>
              <a href="ordonnances.php?patient_id=<?= $row['id'] ?>" class="btn btn-sm btn-info">💊 Ordonnance</a>
              <a href="certificat.php?id=<?= $row['id'] ?>" class="btn btn-outline-info btn-sm">Certificat</a>
              <a href="rapports.php?patient_id=<?= $row['id'] ?>" class="btn btn-outline-info btn-sm">📝 Rapport</a>
              <a href="diet.php?patient_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-success">🥗 Régime</a>
              <a href="patients.php?edit=<?= $row['id'] ?>" class="btn btn-sm btn-primary">✏️ Modifier</a>
              <a href="patients.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce patient ?')">🗑 Supprimer</a>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="7" class="text-center text-danger">Aucun patient trouvé</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

</body>
</html>

<script>
document.getElementById('birthdate').addEventListener('change', function() {
    let birthdate = new Date(this.value);
    if (!isNaN(birthdate)) {
        let today = new Date();
        let age = today.getFullYear() - birthdate.getFullYear();
        let m = today.getMonth() - birthdate.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birthdate.getDate())) {
            age--;
        }
        document.getElementById('age_display').value = age + " ans";
    } else {
        document.getElementById('age_display').value = "";
    }
});

// عند التعديل، إذا عند المريض تاريخ ميلاد قديم → نحسب عمره مباشرة
window.addEventListener('load', function() {
    let birthInput = document.getElementById('birthdate');
    if (birthInput && birthInput.value) {
        birthInput.dispatchEvent(new Event('change'));
    }
});
</script>
