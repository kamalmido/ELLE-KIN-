<?php
require 'config.php';
$patient_id = (int)($_GET['patient_id'] ?? 0);
$edit_id = (int)($_GET['edit_id'] ?? 0);

// بيانات العيادة والطبيب
$clinic_name = "Cabinet ELLE KINE";
$doctor_name = "DR. Meskine. H";
$clinic_address = "Cité El-Saâda, Rue Amara Abdelkader, Sidi Lakhdar";
$phone = "0665068218 / 0798129579";
$email = "ellekine@mail.com";
$website = "www.ellekine.com";
$facebook = "ELLEKINE";
$logo = "images/logo.png";

// جلب بيانات المريض
$res = $mysqli->query("SELECT * FROM patients WHERE id=$patient_id LIMIT 1");
$patient = $res->fetch_assoc();
if(!$patient) die("⚠️ المريض غير موجود");

function age($birth){
    if(!$birth) return '';
    $b = new DateTime($birth);
    $n = new DateTime();
    return $n->diff($b)->y;
}

// جلب بيانات للسجل إذا كان التعديل
$edit_data = null;
if($edit_id){
    $res_edit = $mysqli->query("SELECT * FROM diet WHERE id=$edit_id AND patient_id=$patient_id LIMIT 1");
    $edit_data = $res_edit->fetch_assoc();
}

// عند الحفظ
if(isset($_POST['save_diet'])){
    $poids = (float)$_POST['poids'];
    $taille_cm = (float)$_POST['taille'];
    $taille = $taille_cm / 100; 
    $bmi = $poids / ($taille*$taille);

    $regime = 'normal';
    if($bmi < 18.5) $regime = 'minceur';
    elseif($bmi >= 25) $regime = 'obesite';

    $note = $mysqli->real_escape_string($_POST['note']);

    if($edit_id){
        $stmt = $mysqli->prepare("UPDATE diet SET poids=?, taille=?, bmi=?, regime=?, note=? WHERE id=? AND patient_id=?");
        $stmt->bind_param("dddsdii",$poids,$taille_cm,$bmi,$regime,$note,$edit_id,$patient_id);
        $stmt->execute();
    } else {
        $stmt = $mysqli->prepare("INSERT INTO diet (patient_id,poids,taille,bmi,regime,note,date_enreg) VALUES (?,?,?,?,?,?,NOW())");
        $stmt->bind_param("idddss",$patient_id,$poids,$taille_cm,$bmi,$regime,$note);
        $stmt->execute();
    }
    header("Location: diet.php?patient_id=$patient_id");
    exit;
}

// حذف سجل
if(isset($_GET['delete_id'])){
    $delete_id = (int)$_GET['delete_id'];
    $mysqli->query("DELETE FROM diet WHERE id=$delete_id AND patient_id=$patient_id");
    header("Location: diet.php?patient_id=$patient_id");
    exit;
}

// جلب كل النظام الغذائي لتاريخ حسب النوع
$diets_all = $mysqli->query("SELECT * FROM diet WHERE patient_id=$patient_id ORDER BY date_enreg DESC");
$types = ['minceur'=>'Minçeur','obesite'=>'Obésité','normal'=>'Normal'];
$diets_by_type = ['minceur'=>[],'obesite'=>[],'normal'=>[]];
while($d=$diets_all->fetch_assoc()){
    $diets_by_type[$d['regime']][] = $d;
}

// جلب النظام الغذائي الأخير فقط للطباعة
$last = $mysqli->query("SELECT * FROM diet WHERE patient_id=$patient_id ORDER BY date_enreg DESC LIMIT 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Régime - <?= htmlspecialchars($patient['first_name'].' '.$patient['last_name']) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
.print-area {
    background:#fff; 
    padding:20px; 
    margin-top:20px; 
    position:relative;
    overflow:hidden;
}
.print-area:before {
    content:'';
    position:absolute;
    inset:0;
    background: url('<?= $logo ?>') center/cover no-repeat;
    border-radius:50%;
    opacity:0.1;
    z-index:0;
}
.print-area * { position:relative; z-index:1; }
@media print {
  .no-print { display:none; }
  body { background:#fff; }
}
body { background:#f8f9fa; }
.table td, .table th { vertical-align:middle; }
.type-minceur { background:#d4edda; }
.type-obesite { background:#f8d7da; }
.type-normal { background:#fff3cd; }
</style>
</head>
<body class="container mt-4">

<!-- Formulaire -->
<form method="post" class="row g-2 mb-4 no-print">
  <div class="col-md-3">
    <label><b>Poids (kg)</b></label>
    <input type="number" step="0.1" min="1" max="300" name="poids" id="poids" class="form-control" value="<?= $edit_data['poids'] ?? '' ?>" required>
  </div>
  <div class="col-md-3">
    <label><b>Taille (cm)</b></label>
    <input type="number" step="0.1" min="50" max="200" name="taille" id="taille" class="form-control" value="<?= $edit_data['taille'] ?? '' ?>" required>
  </div>
  <div class="col-md-3">
    <label><b>BMI</b></label>
    <input type="text" id="bmi" class="form-control" readonly value="<?= isset($edit_data['bmi']) ? round($edit_data['bmi'],1) : '' ?>">
  </div>
  <div class="col-md-3">
    <label><b>Type régime</b></label>
    <input type="text" id="regime_type" class="form-control" readonly value="<?= $edit_data['regime'] ?? '' ?>">
  </div>
  <div class="col-md-12">
    <textarea name="note" class="form-control" placeholder="Notes ou recommandations"><?= $edit_data['note'] ?? '' ?></textarea>
  </div>
  <div class="col-md-12 mt-2">
    <button type="submit" name="save_diet" class="btn btn-success"><?= $edit_data ? '✏️ Modifier' : '💾 Enregistrer' ?></button>
    <a href="patients.php" class="btn btn-secondary">↩ Retour</a>
  </div>
</form>

<!-- Historique par type (non imprimable) -->
<?php foreach($types as $key=>$label): 
    if(count($diets_by_type[$key])==0) continue;
?>
<h4 class="no-print">📊 Historique du régime - <?= $label ?></h4>
<table class="table table-bordered no-print">
<tr><th>Date</th><th>Poids</th><th>Taille</th><th>BMI</th><th>Notes</th><th>Action</th></tr>
<?php foreach($diets_by_type[$key] as $d): ?>
<tr class="type-<?= $key ?>">
<td><?= $d['date_enreg'] ?></td>
<td><?= $d['poids'] ?> kg</td>
<td><?= $d['taille'] ?> cm</td>
<td><?= round($d['bmi'],1) ?></td>
<td><?= htmlspecialchars($d['note']) ?></td>
<td>
<a href="diet.php?patient_id=<?= $patient_id ?>&edit_id=<?= $d['id'] ?>" class="btn btn-sm btn-warning">✏️ Modifier</a>
<a href="diet.php?patient_id=<?= $patient_id ?>&delete_id=<?= $d['id'] ?>" 
class="btn btn-sm btn-danger" onclick="return confirm('⚠️ Êtes-vous sûr de vouloir supprimer cet enregistrement ?');">🗑️ حذف</a>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php endforeach; ?>

<!-- Impression -->
<?php if($last): 
    $meals = [];
    if($last['regime']=='minceur'):
        $meals = [
            '08:00' => 'بيض + خبز كامل + فاكهة',
            '12:00' => '150غ دجاج/لحم + خضار + أرز',
            '18:00' => 'شوربة + بيضة أو جبنة'
        ];
    elseif($last['regime']=='obesite'):
        $meals = [
            '08:00' => 'بيض مسلوق + خبز كامل + فاكهة',
            '12:00' => '100-150غ دجاج/لحم أبيض + خضار مطبوخة',
            '18:00' => 'شوربة + بيضة مسلوقة أو جبنة قليلة الدسم'
        ];
    else:
        $meals = [
            '08:00' => 'بيض أو أومليت + خبز كامل + فاكهة',
            '12:00' => 'صدر دجاج أو لحم أبيض + خضار + أرز',
            '18:00' => 'شوربة + بيضة أو جبنة'
        ];
    endif;
?>
<div class="print-area border rounded-3 p-3 mt-4">
    <div style="position:relative;">
        <!-- اللوغو في الخلفية -->
        <img src="<?= $logo ?>" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:200px;height:200px;border-radius:50%;opacity:0.05;z-index:0;">
        <!-- محتوى الصفحة -->
        <div style="position:relative; z-index:1;">
            <div class="d-flex justify-content-between">
                <div>
                    <h4><?= $clinic_name ?></h4>
                    <strong><?= $doctor_name ?></strong><br>
                    <p>المريض: <?= htmlspecialchars($patient['last_name'].' '.$patient['first_name']) ?> (<?= age($patient['birthdate']) ?> سنة)</p>
                </div>
                <div>
                    <p>تاريخ: <?= date('Y-m-d') ?></p>
                </div>
            </div>

            <p>BMI : <?= round($last['bmi'],1) ?> (<?= $last['regime'] ?>)</p>

            <h6>🍽️ النظام الغذائي:</h6>
            <table class="table table-bordered">
                <thead><tr><th>الساعة</th><th>الوجبة الموصى بها</th></tr></thead>
                <tbody>
                    <?php foreach($meals as $time => $desc): ?>
                        <tr><td><?= $time ?></td><td><?= $desc ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h6>📝 نصائح عامة:</h6>
            <ul>
                <?php if($last['regime']=='minceur'): ?>
                    <li>زيادة السعرات تدريجياً</li>
                    <li>التركيز على البروتين</li>
                    <li>وجبات خفيفة بين الوجبات</li>
                <?php elseif($last['regime']=='obesite'): ?>
                    <li>تقليل الدهون والسكريات</li>
                    <li>الاعتماد على الخضار والفواكه</li>
                    <li>ممارسة نشاط بدني منتظم</li>
                <?php else: ?>
                    <li>نظام غذائي متوازن</li>
                    <li>شرب الماء بانتظام</li>
                    <li>متابعة الوزن بشكل دوري</li>
                <?php endif; ?>
            </ul>

            <!-- أسفل الصفحة -->
            <div class="d-flex justify-content-between mt-4">
                <div>
                    <p>Signature et cachet :</p>
                </div>
                <div style="text-align:right;">
                    <strong>📍 Adresse :</strong> <?= $clinic_address ?><br>
                    <strong>📞 Téléphone :</strong> <?= $phone ?><br>
                    <strong>📧 Email :</strong> <?= $email ?><br>
                    <strong>🌐 Site :</strong> <?= $website ?><br>
                    <strong>Facebook:</strong> <?= $facebook ?>
                </div>
            </div>
        </div>
    </div>
</div>
<button onclick="window.print()" class="btn btn-primary no-print mt-2">🖨️ Imprimer la recommandation</button>
<?php endif; ?>

<script>
let poids = document.getElementById('poids');
let taille = document.getElementById('taille');
let regime = document.getElementById('regime_type');

function calcBMI(){
    let p = parseFloat(poids.value) || 0;
    let t_cm = parseFloat(taille.value) || 0;
    if(t_cm > 0){
        if(t_cm > 200) t_cm = 200;
        let t_m = t_cm / 100;
        let bmi = p / (t_m * t_m);
        document.getElementById('bmi').value = bmi.toFixed(1);
        if(bmi < 18.5){
            regime.value = 'minceur';
        } else if(bmi >= 25){
            regime.value = 'obesite';
        } else {
            regime.value = 'normal';
        }
    } else {
        document.getElementById('bmi').value = '';
        regime.value = '';
    }
}

poids.addEventListener('input', calcBMI);
taille.addEventListener('input', calcBMI);
window.addEventListener('load', calcBMI);
</script>
</body>
</html>
