<?php
session_start();

/* ===================== CONNEXION BD ===================== */
class Database {
    public function connect() {
        return new PDO(
            "mysql:host=localhost;dbname=universite",
            "root",
            "",
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
}

class Etudiant {
    private $conn;
    public function __construct($db){ $this->conn = $db; }

    public function ajouter($nom,$prenom,$email,$filiere,$photo){
        return $this->conn->prepare(
            "INSERT INTO etudiant(nom,prenom,email,filiere,photo) VALUES (?,?,?,?,?)"
        )->execute([$nom,$prenom,$email,$filiere,$photo]);
    }

    public function afficher(){
        return $this->conn->query("SELECT * FROM etudiant")->fetchAll();
    }

    public function modifier($id,$nom,$prenom,$email,$filiere){
        return $this->conn->prepare(
            "UPDATE etudiant SET nom=?,prenom=?,email=?,filiere=? WHERE id=?"
        )->execute([$nom,$prenom,$email,$filiere,$id]);
    }

    public function supprimer($id){
        return $this->conn->prepare("DELETE FROM etudiant WHERE id=?")->execute([$id]);
    }

    public function rechercher($mot){
        $stmt = $this->conn->prepare("SELECT * FROM etudiant WHERE nom LIKE ?");
        $stmt->execute(["%$mot%"]);
        return $stmt->fetchAll();
    }

    public function total(){
        return $this->conn->query("SELECT COUNT(*) FROM etudiant")->fetchColumn();
    }
}

/* ===================== AUTH ===================== */
if(isset($_POST['login'])){
    if($_POST['user']=="admin" && $_POST['pass']=="1234"){
        $_SESSION['user']="admin";
    }
}

if(!isset($_SESSION['user'])):
?>
<!DOCTYPE html>
<html>
<head>
<title>Connexion</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="center-card">
<h2>🔐 Connexion</h2>
<form method="post">
<input name="user" placeholder="Utilisateur" required>
<input name="pass" type="password" placeholder="Mot de passe" required>
<button name="login">Se connecter</button>
</form>
</div>
</body>
</html>
<?php exit; endif;

/* ===================== TRAITEMENTS ===================== */
$db = (new Database())->connect();
$etudiant = new Etudiant($db);

/* ===== AJOUT (CORRIGÉ) ===== */
if(isset($_POST['ajouter'])){

    $photo = null;

    if(!empty($_FILES['photo']['name'])){
        // Générer un nom unique sécurisé
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = uniqid("img_").".".$ext;

        // Créer le dossier s’il n’existe pas
        if(!is_dir("photos")){
            mkdir("photos");
        }

        move_uploaded_file(
            $_FILES['photo']['tmp_name'],
            "photos/".$photo
        );
    }

    $etudiant->ajouter(
        $_POST['nom'],
        $_POST['prenom'],
        $_POST['email'],
        $_POST['filiere'],
        $photo
    );
}

if(isset($_POST['modifier']))
    {
    $etudiant->modifier(
        $_POST['id'],
        $_POST['nom'],
        $_POST['prenom'],
        $_POST['email'],
        $_POST['filiere']
    );
}

if(isset($_GET['supprimer'])){
    $etudiant->supprimer($_GET['supprimer']);
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Gestion Université</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<header>
<h1>🎓 Gestion des Étudiants</h1>
<a href="logout.php">Déconnexion</a>
</header>

<div class="container">

<form method="post" enctype="multipart/form-data" class="card">
<h3>Ajouter un étudiant</h3>
<input name="nom" placeholder="Nom" required>
<input name="prenom" placeholder="Prénom" required>
<input name="email" placeholder="Email">
<input name="filiere" placeholder="Filière">
<input type="file" name="photo" accept="image/*">
<button name="ajouter">Ajouter</button>
</form>

<form method="get" class="search">
<input name="search" placeholder="Rechercher par nom">
<button name="search🔍">search🔍</button>
</form>

<div class="grid">
<?php
$liste = isset($_GET['search'])
    ? $etudiant->rechercher($_GET['search'])
    : $etudiant->afficher();

foreach($liste as $e):
?>
<div class="student">

<?php if(!empty($e['photo']) && file_exists("photos/".$e['photo'])): ?>
    <img src="photos/<?= htmlspecialchars($e['photo']) ?>" alt="photo">
<?php else: ?>
    <img src="photos/default.png" alt="photo">
<?php endif; ?>

<form method="post">
<input type="hidden" name="id" value="<?= $e['id'] ?>">
<input name="nom" value="<?= htmlspecialchars($e['nom']) ?>">
<input name="prenom" value="<?= htmlspecialchars($e['prenom']) ?>">
<input name="email" value="<?= htmlspecialchars($e['email']) ?>">
<input name="filiere" value="<?= htmlspecialchars($e['filiere']) ?>">

<div class="actions">
<button name="modifier" >Edite✏️</button> 
<onclick 
-?><input name="nom" placeholder="Nom" required>
<input name="prenom" placeholder="Prénom" required>
<input name="email" placeholder="Email">
<input name="filiere" placeholder="Filière">
<input type="file" name="photo" accept="image/*">
<a href="?supprimer=<?= $e['id'] ?>" onclick="return confirm('Supprimer ?')">supprimer l'étudiant🗑️</a>
</div>
</form>
</div>
<?php endforeach; ?>
</div>

<p class="stat">📊 Total étudiants : <?= $etudiant->total(); ?></p>
<div class="card">
    <h3>📊 Statistiques & Liste des étudiants</h3>

    <p><strong>Total :</strong> <?= $etudiant->total(); ?> étudiants</p>
    
    
</div>

</body>
</html