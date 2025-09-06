<?php
require 'config.php';

// تحقق من وجود المريض
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("<p style='color:red;'>Aucun patient sélectionné.</p>");
}
$patient_id = (int)$_GET['id'];

// جلب بيانات المريض
$res = $mysqli->query("SELECT * FROM patients WHERE id=$patient_id LIMIT 1");
$patient = $res->fetch_assoc();
if (!$patient) {
    die("<p style='color:red;'>Patient introuvable.</p>");
}

// إضافة أو تعديل الحصة
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_session'])) {
        $date = $mysqli->real_escape_string($_POST['date_session']);
        $prix = (float)$_POST['prix_seance'];

        $stmt = $mysqli->prepare("INSERT INTO sessions (patient_id, date_session, prix_seance) VALUES (?, ?, ?)");
        $stmt->bind_param("isd", $patient_id, $date, $prix);
        $stmt->execute();
    } elseif (isset($_POST['edit_session'])) {
        $session_id = (int)$_POST['session_id'];
        $date = $mysqli->real_escape_string($_POST['date_session']);
        $prix = (float)$_POST['prix_seance'];

        $stmt = $mysqli->prepare("UPDATE sessions SET date_session=?, prix_seance=? WHERE id=? AND patient_id=?");
        $stmt->bind_param("sdii", $date, $prix, $session_id, $patient_id);
        $stmt->execute();
    } elseif (isset($_POST['save_sessions'])) {
        // حفظ جميع الحصص (يمكن التوسع هنا لاحقًا)
        // في هذه الحالة نتركها كعملية تأكيد فقط
    }
    header("Location: sessions.php?id=$patient_id");
    exit;
}

// حذف الحصة
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $mysqli->query("DELETE FROM sessions WHERE id=$del_id AND patient_id=$patient_id");
    header("Location: sessions.php?id=$patient_id");
    exit;
}

// جلب الحصص
$sessions = $mysqli->query("SELECT * FROM sessions WHERE patient_id=$patient_id ORDER BY date_session DESC");

// تحديد الحصة المراد تعديلها
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit_session = null;
if ($edit_id > 0) {
    $res_edit = $mysqli->query("SELECT * FROM sessions WHERE id=$edit_id AND patient_id=$patient_id LIMIT 1");
    $edit_session = $res_edit->fetch_assoc();
}

// حساب عدد الحصص والمبلغ الإجمالي
$total_sessions = 0;
$total_amount = 0;
if ($sessions->num_rows > 0) {
    foreach ($sessions as $s) {
        $total_sessions++;
        $total_amount += $s['prix_seance'];
    }
    $sessions->data_seek(0); // إعادة مؤشر النتائج للعرض في الجدول
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gestion des Séances</title>
<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2 { text-align: center; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
table, th, td { border: 1px solid black; }
th, td { padding: 8px; text-align: center; }
form { margin-top: 20px; }
input, button { padding: 6px; margin: 4px; }
.btn { padding: 6px 12px; text-decoration: none; border-radius: 5px; }
.btn-danger { background: #e74c3c; color: white; }
.btn-success { background: #2ecc71; color: white; }
.btn-warning { background: #f39c12; color: white; }
.btn-primary { background: #3498db; color: white; }
.info { margin-top: 10px; font-weight: bold; }
</style>
</head>
<body>

<h2>📋 Séances de <?= htmlspecialchars($patient['first_name']." ".$patient['last_name']) ?></h2>

<!-- زر رجوع -->
<p>
  <a href="patients.php" class="btn btn-primary">⬅️ Retour à la liste des patients</a>
  <a href="invoice.php?id=<?= $patient_id ?>" class="btn btn-warning">🧾 Générer Facture</a>
</p>

<!-- عرض عدد الحصص والمبلغ الإجمالي -->
<p class="info">
  Nombre de séances : <?= $total_sessions ?> | Montant total : <?= number_format($total_amount,2) ?> DA
</p>

<!-- جدول الحصص -->
<table>
<tr>
<th>ID</th>
<th>Date séance</th>
<th>Prix</th>
<th>Actions</th>
</tr>
<?php while ($s = $sessions->fetch_assoc()): ?>
<tr>
<td><?= $s['id'] ?></td>
<td><?= $s['date_session'] ?></td>
<td><?= $s['prix_seance'] ?> DA</td>
<td>
<a href="sessions.php?id=<?= $patient_id ?>&edit=<?= $s['id'] ?>" class="btn btn-primary">Modifier</a>
<a href="sessions.php?id=<?= $patient_id ?>&delete=<?= $s['id'] ?>" class="btn btn-danger" onclick="return confirm('Supprimer cette séance ?')">Supprimer</a>
</td>
</tr>
<?php endwhile; ?>
</table>

<!-- إضافة أو تعديل حصة -->
<?php if ($edit_session): ?>
<h3>✏️ Modifier la séance</h3>
<form method="post">
<input type="hidden" name="session_id" value="<?= $edit_session['id'] ?>">
<label>Date :</label>
<input type="date" name="date_session" value="<?= $edit_session['date_session'] ?>" required>
<label>Prix :</label>
<input type="number" step="0.01" name="prix_seance" value="<?= $edit_session['prix_seance'] ?>" required>
<button type="submit" name="edit_session" class="btn btn-success">Enregistrer</button>
<a href="sessions.php?id=<?= $patient_id ?>" class="btn btn-danger">Annuler</a>
</form>
<?php else: ?>
<h3>➕ Ajouter une séance</h3>
<form method="post">
<label>Date :</label>
<input type="date" name="date_session" required>
<label>Prix :</label>
<input type="number" step="0.01" name="prix_seance" required>
<button type="submit" name="add_session" class="btn btn-success">Ajouter</button>
<button type="submit" name="save_sessions" class="btn btn-success">💾 Enregistrer</button>
</form>
<?php endif; ?>

</body>
</html>
