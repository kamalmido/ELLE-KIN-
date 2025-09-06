<?php
require 'config.php'; 
require 'auth.php';
if(($user['role']??'')!=='docteur'){ 
  http_response_code(403); echo 'Accès refusé'; exit; 
}
function h($s){return htmlspecialchars($s??'',ENT_QUOTES,'UTF-8');}
$action=$_GET['action']??'';

if($_SERVER['REQUEST_METHOD']==='POST'){
  if($_POST['id']==''){
    $hash=password_hash($_POST['password'], PASSWORD_BCRYPT);
    $st=$mysqli->prepare("INSERT INTO users (username,password,role,full_name,salaire) VALUES (?,?,?,?,?)");
    $st->bind_param('ssssd',$_POST['username'],$hash,$_POST['role'],$_POST['full_name'],$_POST['salaire']); 
    $st->execute();
  } else {
    if($_POST['password']!==''){
      $hash=password_hash($_POST['password'], PASSWORD_BCRYPT);
      $st=$mysqli->prepare("UPDATE users SET username=?, password=?, role=?, full_name=?, salaire=? WHERE id=?");
      $st->bind_param('ssssdi',$_POST['username'],$hash,$_POST['role'],$_POST['full_name'],$_POST['salaire'],$_POST['id']); 
      $st->execute();
    } else {
      $st=$mysqli->prepare("UPDATE users SET username=?, role=?, full_name=?, salaire=? WHERE id=?");
      $st->bind_param('sssdi',$_POST['username'],$_POST['role'],$_POST['full_name'],$_POST['salaire'],$_POST['id']); 
      $st->execute();
    }
  }
  header('Location: users.php'); exit;
}

if($action==='delete'){ 
  $id=(int)$_GET['id']; 
  $mysqli->query("DELETE FROM users WHERE id=".$id); 
  header('Location: users.php'); exit; 
}

$list=$mysqli->query("SELECT * FROM users ORDER BY id DESC");
$edit=null; 
if($action==='edit'){ 
  $id=(int)$_GET['id']; 
  $edit=$mysqli->query("SELECT * FROM users WHERE id=".$id)->fetch_assoc(); 
}
?>
<!doctype html><html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Utilisateurs</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head><body>
<?php include 'topnav.php'; ?>
<div class="container py-4">
  <div class="row g-3">
    <div class="col-md-5">
    <a href="index.php" class="btn btn-secondary mb-3">⬅ Retour</a>

      <div class="card rounded-4 shadow-sm"><div class="card-body">
        <h5><?= $edit?'Modifier':'Nouvel' ?> utilisateur</h5><hr>
        <form method="post" class="vstack gap-2">
          <input type="hidden" name="id" value="<?= h($edit['id']??'') ?>">
          <div><label class="form-label">Nom d’utilisateur</label>
            <input class="form-control" name="username" value="<?= h($edit['username']??'') ?>" required></div>
          <div><label class="form-label">Mot de passe <?= $edit? '(laisser vide pour ne pas changer)':'' ?></label>
            <input class="form-control" name="password" type="text" <?= $edit?'':'required' ?>></div>
          <div><label class="form-label">Nom complet</label>
            <input class="form-control" name="full_name" value="<?= h($edit['full_name']??'') ?>"></div>
          <div><label class="form-label">Salaire</label>
            <input class="form-control" name="salaire" type="number" step="0.01" value="<?= h($edit['salaire']??'') ?>"></div>
          <div><label class="form-label">Rôle</label>
            <select class="form-select" name="role">
              <?php $r=$edit['role']??'assistant'; foreach(['docteur','assistant','secretaire','gardien'] as $opt): ?>
                <option value="<?= $opt ?>" <?= $opt===$r?'selected':'' ?>><?= ucfirst($opt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-primary mt-2"><?= $edit?'Enregistrer':'Ajouter' ?></button>
        </form>
      </div></div>
    </div>

    <div class="col-md-7">
      <div class="card rounded-4 shadow-sm"><div class="card-body">
        <h5>Liste</h5><hr>
        <table class="table align-middle">
          <thead><tr><th>ID</th><th>Utilisateur</th><th>Nom</th><th>Rôle</th><th>Salaire</th><th></th></tr></thead>
          <tbody>
          <?php while($u=$list->fetch_assoc()): ?>
            <tr>
              <td><?= $u['id'] ?></td>
              <td><?= h($u['username']) ?></td>
              <td><?= h($u['full_name']) ?></td>
              <td><?= h($u['role']) ?></td>
              <td><?= h($u['salaire']) ?> DA</td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-secondary" href="users.php?action=edit&id=<?= $u['id'] ?>">Modifier</a>
                <a class="btn btn-sm btn-outline-danger" href="users.php?action=delete&id=<?= $u['id'] ?>" onclick="return confirm('Supprimer?')">Supprimer</a>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div></div>
    </div>
  </div>
</div>
</body></html>
