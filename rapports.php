<?php
require 'config.php'; require 'auth.php';

function calc_age($dob){
  if(!$dob) return '';
  try{
    $b=new DateTime($dob); $n=new DateTime();
    return $n->diff($b)->y;
  }catch(Exception $e){ return ''; }
}
function h($s){return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');}

$patient_id=(int)($_GET['patient_id']??0);
$edit_id   =(int)($_GET['edit_id']??0);

// قائمة المرضى للاختيار
$patients=$mysqli->query("SELECT * FROM patients ORDER BY last_name,first_name");

// بيانات المريض المحدد
$patient=null;
if($patient_id){
  $st=$mysqli->prepare("SELECT * FROM patients WHERE id=?");
  $st->bind_param('i',$patient_id); $st->execute();
  $patient=$st->get_result()->fetch_assoc();
}

$msg='';

// حفظ/تعديل التقرير
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_report'])){
  $pid=(int)$_POST['patient_id'];
  $type=trim($_POST['type']);
  $title=trim($_POST['title']);
  $content=$_POST['content_html'] ?? '';

  if($edit_id){
    $st=$mysqli->prepare("UPDATE reports SET type=?, title=?, content=? WHERE id=?");
    $st->bind_param('sssi',$type,$title,$content,$edit_id); $st->execute(); $msg='Rapport modifié.';
  } else {
    $st=$mysqli->prepare("INSERT INTO reports (patient_id,type,title,content) VALUES (?,?,?,?)");
    $st->bind_param('isss',$pid,$type,$title,$content); $st->execute();
    $edit_id = $mysqli->insert_id; $msg='Rapport enregistré.';
  }
  header("Location: report_view.php?id=".$edit_id);
  exit;
}

// تحميل تقرير للتعديل
$loaded = null;
if($edit_id){
  $st=$mysqli->prepare("SELECT * FROM reports WHERE id=? LIMIT 1");
  $st->bind_param('i',$edit_id); $st->execute(); $res=$st->get_result();
  if($res && $res->num_rows){ $loaded=$res->fetch_assoc(); $patient_id = (int)$loaded['patient_id']; }
  // إعادة تحميل بيانات المريض بعد ضبط patient_id من التقرير
  if($patient_id && !$patient){
    $st=$mysqli->prepare("SELECT * FROM patients WHERE id=?");
    $st->bind_param('i',$patient_id); $st->execute();
    $patient=$st->get_result()->fetch_assoc();
  }
}

// قائمة تقارير المريض
$list = null;
if($patient_id){
  $st=$mysqli->prepare("SELECT id, type, title, created_at FROM reports WHERE patient_id=? ORDER BY id DESC");
  $st->bind_param('i',$patient_id); $st->execute(); $list=$st->get_result();
}
?>
<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rapports</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<script src="js/html2pdf.bundle.min.js"></script>
<style>
:root{ --brand:#0d6efd; }
@page{ size:A4; margin:14mm; }
.print-area{position:relative;background:#fff}
.print-area:before{
  content:'';position:absolute;inset:0;
  background:url('images/bg_print.png') center/contain no-repeat;
  opacity:.12;z-index:0;
}
.print-content{position:relative;z-index:1}
.content-editable{min-height:700px;border:1px dashed #cbd3e1;border-radius:.75rem;padding:1rem;background:#fff}
.content-editable:focus{outline:2px solid #86b7fe;}
.header-logo{border-radius:50%;box-shadow:0 0 6px rgba(0,0,0,.2)}
.clinic-title{margin:6px 0 0 0}
.clinic-sub{color:#6c757d}
.page-footer{color:#6c757d}
@media print{
  .no-print,.navbar,.btn{display:none!important}
  body{background:#fff}
  html{-webkit-print-color-adjust:exact;print-color-adjust:exact}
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

</style>
</head>
<body>
<?php include 'topnav.php'; ?>
<div class="container py-4">
  <div class="row g-3">
    <!-- العمود الأيسر -->
    <div class="col-md-4 no-print">
      <div class="card rounded-4 shadow-sm"><div class="card-body">
        <h6 class="mb-3">Patient</h6>
        <form method="get" class="vstack gap-2">
          <select class="form-select" name="patient_id" onchange="this.form.submit()">
            <option value="">-- Sélectionner --</option>
            <?php while($p=$patients->fetch_assoc()): ?>
              <option value="<?= (int)$p['id'] ?>" <?= $patient_id==$p['id']?'selected':'' ?>>
                <?= h($p['last_name'].' '.$p['first_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
          <?php if($patient_id && $patient): ?>
          <div class="alert alert-info small">
            Âge: <?= calc_age($patient['birthdate']??'') ?> — Téléphone: <?= h($patient['phone']??'') ?>
          </div>
          <?php endif; ?>
        </form>
        <hr>
        <h6 class="mb-2">Modèles</h6>
        <div class="vstack gap-2">
          <button class="btn btn-outline-primary" onclick="loadTpl('orientation_kine')">Lettre d’orientation kinésithérapeutes</button>
          <button class="btn btn-outline-primary" onclick="loadTpl('orientation_med1')">Lettre d’orientation médicale (1)</button>
          <button class="btn btn-outline-primary" onclick="loadTpl('orientation_med2')">Lettre d’orientation médicale (2)</button>
          <button class="btn btn-outline-primary" onclick="loadTpl('rapport_kine')">Rapport kinésithérapie</button>
          <button class="btn btn-outline-primary" onclick="loadTpl('rapport_med')">Rapport médical</button>
          <button class="btn btn-outline-primary" onclick="loadTpl('rapport_AVC')">rapport_AVC</button>
          <button class="btn btn-outline-primary" onclick="loadTpl('rapport_Spécialiste')">Rapport Spécialiste en gynécologie-obstétrique</button>
  </div>
        <hr>
        <h6 class="mb-2">Rapports enregistrés</h6>
        <div class="list-group small">
          <?php if($list && $list->num_rows): while($r=$list->fetch_assoc()): ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="report_view.php?id=<?= (int)$r['id'] ?>">
              <span><?= h($r['title']) ?></span>
              <span class="text-muted"><?= date('Y-m-d', strtotime($r['created_at'])) ?></span>
            </a>
          <?php endwhile; else: ?>
            <div class="text-muted">Aucun rapport.</div>
          <?php endif; ?>
        </div>
      </div></div>
    </div>

    <!-- العمود الأيمن -->
    <div class="col-md-8">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center no-print mb-3">
            <h5 class="m-0">Éditeur de rapport</h5>
            <div>
            <a href="patients.php" class="btn btn-secondary">&larr; Retour</a>
              <button class="btn btn-outline-secondary" onclick="document.execCommand('undo')">Annuler</button>
              <button class="btn btn-outline-secondary" onclick="document.execCommand('redo')">Rétablir</button>
              <button class="btn btn-outline-primary" onclick="downloadPDF('rapport_temp.pdf')">Télécharger PDF</button>
              <button class="btn btn-primary" onclick="window.print()">Imprimer</button>
            </div>
          </div>

          <form method="post" onsubmit="return pushHTML()" class="no-print">
            <input type="hidden" name="patient_id" value="<?= (int)$patient_id ?>">
            <input type="hidden" name="type" id="type">
            <div class="mb-2">
              <label class="form-label">Titre</label>
              <input class="form-control" name="title" id="title"
                     value="<?= $loaded? h($loaded['title']): '' ?>" placeholder="Titre du rapport" required>
            </div>
            <div id="editable" class="content-editable" contenteditable="true">
              <?= $loaded ? $loaded['content'] : '<p class="text-muted">Choisissez un modèle à gauche pour commencer, ou collez votre contenu ici...</p>' ?>
            </div>
            <textarea name="content_html" id="content_html" class="d-none"></textarea>
            <div class="mt-3">
              <button class="btn btn-success" name="save_report" <?= $patient_id? '':'disabled' ?>>Enregistrer</button>
              <?php if($loaded): ?><a class="btn btn-secondary" href="report_view.php?id=<?= (int)$loaded['id'] ?>">Aperçu</a><?php endif; ?>
            </div>
          </form>

          <!-- منطقة الطباعة/المعاينة -->
          <div id="printArea" class="print-area p-4 border rounded-4 mt-3">
            <div class="print-content" id="preview">
              <!-- رأس التقرير مع العيادة واللوغو الدائري -->
              <div class="header-logo">
            <img src="images/logo.png" alt="Logo">
            <div class="header-title">Cabinet ELLE KINE</div>
            <div class="header-subtitle">Kinésithérapie et Rééducation Fonctionnelle</div>
            <small><b>DR. Meskine. H</b></small>
            <hr>
            <p><?= date('Y-m-d') ?></p>
        </div>
                <h4 class="mb-0" id="preview_title">Aperçu</h4>
                <div class="mt-5 text-end">
                </div>
                <hr>
              </div>

              <!-- محتوى التقرير -->
              <div id="preview_body"></div>
                        <!-- تذييل الصفحة -->
              <div class="text-center mt-5 small page-footer">
                <hr>
                <p>
                  <b>Adresse:</b> Cabinet ELLE KINE | Adresse: Cité El-Saâda, Rue Amara Abdelkader, Sidi Lakhdar<br>
                  📞 0665068218 / 0798129579 <br>
                  📧 Email: ellekine@mail.com  | 🌐 Site: www.ellekine.com<br>
                  Facebook: ELLEKINE
                </p>
              </div>
            </div>
          </div>
          <!-- /المعاينة -->
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// أدوات عامة
function downloadPDF(name){
  var el=document.getElementById('printArea');
  if(window.html2pdf){ window.html2pdf().from(el).save(name); } else { window.print(); }
}
function pushHTML(){
  document.getElementById('content_html').value = document.getElementById('editable').innerHTML;
  return true;
}
function updatePreview(){
  document.getElementById('preview_title').innerText = document.getElementById('title').value || 'Aperçu';
  document.getElementById('preview_body').innerHTML = document.getElementById('editable').innerHTML;
}
document.getElementById('editable').addEventListener('input', updatePreview);
document.getElementById('title').addEventListener('input', updatePreview);
updatePreview();

// قيم المريض من PHP لاستخدامها داخل القوالب
const PN   = <?= json_encode($patient ? ($patient['last_name'].' '.$patient['first_name']) : '________') ?>;
const AGE  = <?= json_encode($patient ? (string)calc_age($patient['birthdate']??'') : '') ?>;
const TODAY= <?= json_encode(date('Y-m-d')) ?>;

// تحميل القوالب مع الحفاظ على الفقرات الأصلية وإدراج بيانات المريض بدل الفراغات
function loadTpl(t){
  const set = (title, html) => {
    document.getElementById('title').value = title;
    document.getElementById('editable').innerHTML = html;
    document.getElementById('type').value = t;
    updatePreview(); window.scrollTo({top:0,behavior:'smooth'});
  };

  if(t==='orientation_kine'){
    set('Lettre d’orientation kinésithérapeutes', `
<p><b>Nom et prénom du patient:</b> ${PN}<br><b>Âge:</b> ${AGE?AGE+' ans':'____'}<br><b>Date:</b> ${TODAY}</p>
<p>Cher(e) collègue,</p>
<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>
<ol>
<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>
<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>
<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>
<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>
</ol>
<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>
<p>Bien cordialement,</p>

<p><b>Signature:<br><br><br></b> </p>`);

  }

  if(t==='orientation_med1'){
    set('Lettre d’orientation médicale', `
<p><b>Nom et prénom du patient:</b> ${PN}<br><b>Âge:</b> ${AGE?AGE+' ans':'____'}<br><b>Date:</b> ${TODAY}</p>
<p>Docteur,</p>
<p>Je vous adresse ce jour mon patient, ..........<br> âgé(e) de ........ ans, présentant une pathologie(........)<br> relevant de votre spécialité, nécessitant un bilan/expertise complémentaire.</p>
<p>Ce patient suit actuellement un protocole de kinésithérapie pour .......<br>Malgré un suivi régulier, une prise en charge spécialisée est indispensable pour optimiser son traitement et adapter la rééducation.</p>
<p>Je reste à votre disposition pour tout échange complémentaire et vous remercie par avance pour l’attention portée à ce dossier.</p>
<p>Cordialement,</p>
<br><br><br>
<p><b>Signature:<br><br><br></b> </p>`);
  }

  if(t==='orientation_med2'){
    set('Lettre d’orientation médicale', `
<p><b>Nom du patient:</b> ${PN}<br><b>Âge:</b> ${AGE?AGE+' ans':'____'}<br><b>Date:</b> ${TODAY}</p>
<p>Docteur,</p>
<p>Je vous adresse ce jour ..............................<br>pour une consultation spécialisée/prise en charge spécifique relative à......<br>. Le patient présente *<br><br> nécessitant une expertise approfondie afin d’adapter le traitement ou poursuivre les investigations.</p>
<p>Je vous remercie de bien vouloir prendre en charge ce dossier et reste à votre disposition pour tout complément d’information.</p>
<p>Cordialement,</p>
<br><br><br>
<p><b>Signature:<br><br><br></b> </p>`);
  }

  if(t==='rapport_kine'){
    set('Rapport kinésithérapie', `
<p><b>Nom et prénom:</b> ${PN}<br><b>Âge:</b> ${AGE?AGE+' ans':'____'}<br><b>Date:</b> ${TODAY}</p>
<p><b>Diagnostic médical:</b><br>Le patient présente ___________________________ (nom de la maladie) depuis ___________________________ (durée). L’état actuel est caractérisé par ___________________________ (description).</p>
<p><b>Antécédents médicaux:</b><br>Date d’apparition des symptômes: ___________________________<br>Traitements antérieurs: ___________________________</p>
<p><b>Examen clinique:</b></p>
<ul><li>-</li><li>-</li><li>-</li></ul>
<p>Examen général: ___________________________</p>
<p><b>Recommandations:</b><br>- Suivi du traitement: ___________________________<br>- Examens complémentaires: ___________________________</p>
<p><b>Traitement kinésithérapie :</b><br>Il s'agit d'un patient ...........   .....âgé(e) de  ......* ans, présentant une pathologie.......... nécessitant une prise en charge en kinésithérapie, notamment pour des troubles musculaires, articulaires ou neurologiques. La kinésithérapie vise à améliorer la mobilité, soulager la douleur, renforcer les muscles et rétablir les fonctions motrices altérées,  Un suivi régulier avec des exercices adaptés est indispensable pour optimiser la rééducation et la qualité de vie du patient.</p>
<p>___________________________<br>Les séances incluent ___________________________ (exercices/techniques spécifiques).<br>Objectifs thérapeutiques: ___________________________.<br><br>Fréquence des séances: ___________________________.<br>Durée prévue du traitement: ___________________________.<br><br> ___________________________ &nbsp;&nbsp; ___________________________  &nbsp;&nbsp; ___________________________</p>
<p>-conclusion : </p>
<br><br><br>
<p><b>Signature:<br><br><br></b> </p>`);
  }

  if(t==='rapport_med'){
    set('Rapport médical', `
<p><b>Nom et prénom:</b> ${PN}<br><b>Âge:</b> ${AGE?AGE+' ans':'____'}<br><b>Date:</b> ${TODAY}</p>
<p><b>Diagnostic médical:</b><br>Le patient présente ___________________________ (nom de la maladie) depuis ___________________________ (durée). L’état actuel est caractérisé par <br><br><br>___________________________ (description).</p>
<p><b>Antécédents médicaux:</b><br>Date d’apparition des symptômes: ___________________________<br>Traitements antérieurs: ___________________________</p>
<p><b>Examen clinique:</b><br>Signes vitaux:<br>- Température: __________<br>- Tension artérielle: __________<br>- Pouls: __________<br>Examen général: ___________________________</p>
<p><b>Recommandations:</b><br>- Suivi du traitement: ___________________________<br>- Examens complémentaires: ___________________________<br>- Conseils au patient: ___________________________</p>
<p> ___________________________ </p>
<p><b>Conclusion :</b></p>

<p><b>Signature:</b> </p>`);
  }
  if(t==='rapport_AVC'){
    set('Rapport AVC', `
<p><b>Nom et prénom:</b> ${PN}<br><b>Âge:</b> ${AGE?AGE+' ans':'____'}<br><b>Date:</b> ${TODAY}</p>
    <p>Cher confrère,</p>
    <p>Je vous adresse Monsieur <u>........................................</u>, âgé de <u>...... ans</u>, admis pour un accident vasculaire cérébral (AVC) avec séquelles d’hémiplégie droite/gauche. Par ailleurs, il présente une capsulite rétractile évolutive de l’épaule, apparue post-AVC.</p><p>
        Dans le cadre de sa prise en charge, nous sollicitons votre avis sur la possibilité et la sécurité d’une infiltration intra-articulaire ou intra-osseuse pour cette capsulite, compte tenu de son état cardiovasculaire post-AVC. Par ailleurs, nous souhaitons discuter des alternatives thérapeutiques médicamenteuses efficaces face à cette pathologie complexe.</p><p>
        Merci de bien vouloir évaluer l’état cardiaque actuel du patient et nous orienter vers la meilleure prise en charge.</p>
    <p>Restant à votre disposition pour tout complément d’information.</p>
    <p>Cordialement,</p>
    <p><b>Dr. Meskine H.</b></p>

<p><b>Signature:</b> </p>`);
  }
  if(t==='rapport_Spécialiste'){
    set('Rapport Spécialiste en gynécologie-obstétrique  ', `
<p><b>Nom et prénom:</b> ${PN}<br><b>Âge:</b> ${AGE?AGE+' ans':''}<br><b>Date:</b> ${TODAY}</p>
    <p><b>À l’attention du Dr :</b> ........................................</p>
    <p><b>Spécialiste en :</b> Gynécologie-Obstétrique</p>
    <p>Chère consœur / Cher confrère,</p>
    <p>Je vous adresse Madame <u>........................................</u>, âgée de <u>...... ans</u> pour un suivi spécialisé concernant un prolapsus génital associé à une incontinence urinaire.
        </p><p>La patiente a bénéficié d’un programme de rééducation périnéale selon un plan musculaire rigoureux, effectué sur <u>.......... séances</u>. Les bilans post-rééducation montrent des améliorations significatives:
    </p><ol><li>Amélioration de la tonicité et de l’endurance des muscles du plancher pelvien évaluée à <u>[exemple: 4/5]</u> sur l’échelle de contraction musculaire.</li>
        <li>Diminution notable des épisodes d’incontinence urinaire, passant de <u>[x]</u> à <u>[y]</u> par jour/semaine.</li>
        <li>Réduction du degré du prolapsus selon la classification POP-Q avec un meilleur soutien périnéal.</li>
        <li>Meilleure qualité de vie rapportée par la patiente, notamment dans les activités quotidiennes et les efforts.</li>
    </ol><p>Malgré ces progrès encourageants, la persistance de symptômes justifie une évaluation et prise en charge gynécologique approfondie, y compris un éventuel examen anatomique complémentaire et la discussion des options thérapeutiques adaptées</p>
    <p>Je reste à votre disposition pour tout renseignement complémentaire.</p>
    <p>Cordialement,</p>
  
<p><b>Signature:</b> </p>`);
  }  
}
</script>
</body>
</html>
