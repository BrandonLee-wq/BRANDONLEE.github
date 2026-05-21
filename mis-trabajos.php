<?php
session_start();
include("config.php");

if(!isset($_SESSION['usuario_id'])){
    header("Location: index.php");
    exit();
}

if($_SESSION['usuario_tipo'] == "admin"){
    header("Location: admin.php");
    exit();
}

$usuarioId = $_SESSION['usuario_id'];

if(isset($_GET['eliminar_guardado'])){
    $idEliminar = $_GET['eliminar_guardado'];

    $stmt = $conn->prepare("
        DELETE FROM guardados
        WHERE usuario_id=? AND trabajo_id=?
    ");
    $stmt->bind_param("ii", $usuarioId, $idEliminar);
    $stmt->execute();

    header("Location: mis-trabajos.php");
    exit();
}

if(isset($_POST['guardar_resena'])){

    $trabajoId = $_POST['trabajo_id'];
    $calificacion = $_POST['calificacion'];
    $comentario = trim($_POST['comentario']);

    $stmtTrabajo = $conn->prepare("
        SELECT usuario_id
        FROM trabajos
        WHERE id=?
    ");
    $stmtTrabajo->bind_param("i", $trabajoId);
    $stmtTrabajo->execute();
    $trabajoData = $stmtTrabajo->get_result()->fetch_assoc();

    if($trabajoData){

        $clienteId = $trabajoData['usuario_id'];

        $check = $conn->prepare("
            SELECT id FROM resenas
            WHERE trabajo_id=? AND trabajador_id=? AND autor_tipo='trabajador'
        ");
        $check->bind_param("ii", $trabajoId, $usuarioId);
        $check->execute();

        if($check->get_result()->num_rows == 0){

            $stmt = $conn->prepare("
                INSERT INTO resenas
                (trabajo_id, cliente_id, trabajador_id, autor_tipo, calificacion, comentario)
                VALUES (?, ?, ?, 'trabajador', ?, ?)
            ");

            $stmt->bind_param(
                "iiiis",
                $trabajoId,
                $clienteId,
                $usuarioId,
                $calificacion,
                $comentario
            );

            $stmt->execute();
        }

        $delete = $conn->prepare("
            DELETE FROM aceptados
            WHERE usuario_id=? AND trabajo_id=?
        ");

        $delete->bind_param("ii", $usuarioId, $trabajoId);
        $delete->execute();

        header("Location: mis-trabajos.php");
        exit();
    }
}

$stmtUser = $conn->prepare("
    SELECT nombre, correo, foto
    FROM usuarios
    WHERE id=?
");

$stmtUser->bind_param("i", $usuarioId);
$stmtUser->execute();
$userData = $stmtUser->get_result()->fetch_assoc();

$trabajosDemo = [

1 => [
"titulo"=>"Reparación de fugas",
"ubicacion"=>"Veracruz, Boca del Río",
"precio"=>"$500 MXN",
"img"=>"img/plomero.jpg"
],

2 => [
"titulo"=>"Pasear perros",
"ubicacion"=>"Veracruz, Boca del Río",
"precio"=>"$500 MXN",
"img"=>"img/perros.jpg"
],

3 => [
"titulo"=>"Cuidador de plantas",
"ubicacion"=>"Veracruz, Boca del Río",
"precio"=>"$300 MXN",
"img"=>"img/plantas.jpg"
],

4 => [
"titulo"=>"Pintar una reja",
"ubicacion"=>"Veracruz, Boca del Río",
"precio"=>"$1000 MXN",
"img"=>"img/pintor.jpg"
]

];

$guardados = $conn->prepare("
    SELECT * FROM guardados
    WHERE usuario_id=?
");
$guardados->bind_param("i", $usuarioId);
$guardados->execute();
$resGuardados = $guardados->get_result();

$aceptados = $conn->prepare("
    SELECT * FROM aceptados
    WHERE usuario_id=?
");
$aceptados->bind_param("i", $usuarioId);
$aceptados->execute();
$resAceptados = $aceptados->get_result();

function obtenerTrabajo($conn, $trabajosDemo, $trabajoId){

    if(isset($trabajosDemo[$trabajoId])){
        return [
            "titulo"=>$trabajosDemo[$trabajoId]['titulo'],
            "ubicacion"=>$trabajosDemo[$trabajoId]['ubicacion'],
            "precio"=>$trabajosDemo[$trabajoId]['precio'],
            "img"=>$trabajosDemo[$trabajoId]['img'],
            "url"=>"trabajo.php?id=".$trabajoId,
            "demo"=>true
        ];
    }

    $stmt = $conn->prepare("SELECT * FROM trabajos WHERE id=?");
    $stmt->bind_param("i", $trabajoId);
    $stmt->execute();
    $db = $stmt->get_result()->fetch_assoc();

    return [
        "titulo"=>$db['titulo'],
        "ubicacion"=>$db['ubicacion'],
        "precio"=>$db['pago'],
        "img"=>$db['imagen'],
        "url"=>"trabajo.php?id=db_".$trabajoId,
        "demo"=>false
    ];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mis trabajos</title>
<link rel="stylesheet" href="css/style.css">

<style>
.modal{
display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.65);
z-index:99999;
justify-content:center;
align-items:center;
}

.modal-content{
background:white;
padding:30px;
border-radius:20px;
width:500px;
max-width:90%;
}

.modal textarea,
.modal select{
width:100%;
padding:14px;
margin-top:15px;
border:none;
background:#eef2f7;
border-radius:14px;
outline:none;
}

.modal button{
margin-top:18px;
width:100%;
padding:14px;
border:none;
background:#2563eb;
color:white;
font-weight:900;
border-radius:14px;
cursor:pointer;
}

.menu-toggle{
display:flex;
align-items:center;
justify-content:center;
height:100%;
font-size:34px;
cursor:pointer;
font-weight:900;
color:#2563eb;
padding:0 10px;
line-height:1;
}

.side-menu{
position:fixed;
top:0;
right:-320px;
width:300px;
height:100vh;
background:white;
box-shadow:-10px 0 30px rgba(0,0,0,0.15);
z-index:9999;
padding:30px;
transition:0.35s;
display:flex;
flex-direction:column;
gap:20px;
}

.side-menu.active{
right:0;
}

.close-menu{
font-size:30px;
cursor:pointer;
align-self:flex-end;
font-weight:900;
}

.side-menu a{
text-decoration:none;
padding:15px;
background:#eef2f7;
border-radius:14px;
font-weight:800;
color:#111827;
}

.profile-mini{
display:flex;
flex-direction:column;
align-items:center;
text-align:center;
padding-bottom:20px;
border-bottom:1px solid #e5e7eb;
margin-bottom:10px;
}

.profile-mini img{
width:90px;
height:90px;
border-radius:50%;
object-fit:cover;
border:4px solid #2563eb;
margin-bottom:12px;
}

.profile-placeholder{
width:90px;
height:90px;
border-radius:50%;
background:#dbeafe;
display:flex;
align-items:center;
justify-content:center;
font-size:34px;
font-weight:900;
color:#2563eb;
margin-bottom:12px;
}

.jobs-section{
max-width:1400px;
margin:40px auto;
padding:0 30px;
}

.jobs-section h1{
font-size:48px;
margin-bottom:30px;
font-weight:900;
}

.jobs-grid{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(320px,1fr));
gap:25px;
margin-bottom:60px;
}

.card-link{
text-decoration:none;
color:inherit;
}

.job-card{
background:white;
border-radius:20px;
overflow:hidden;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.job-card img{
width:100%;
height:220px;
object-fit:cover;
}

.job-content{
padding:20px;
}

.job-price{
font-size:30px;
font-weight:900;
color:#2563eb;
margin-top:12px;
}

.action-btn{
display:block;
margin-top:15px;
padding:14px;
border-radius:14px;
text-align:center;
text-decoration:none;
font-weight:900;
color:white;
cursor:pointer;
border:none;
width:100%;
}

.delete-btn{
background:#dc2626;
}

.complete-btn{
background:#16a34a;
}

.empty{
background:white;
padding:30px;
border-radius:20px;
font-size:20px;
font-weight:700;
margin-bottom:40px;
}
</style>
</head>

<body>

<div class="modal" id="reviewModal">
<div class="modal-content">

<h2>Calificar cliente ⭐</h2>

<form method="POST">
<input type="hidden" name="trabajo_id" id="reviewTrabajoId">

<select name="calificacion" required>
<option value="">Selecciona calificación</option>
<option value="5">⭐⭐⭐⭐⭐</option>
<option value="4">⭐⭐⭐⭐</option>
<option value="3">⭐⭐⭐</option>
<option value="2">⭐⭐</option>
<option value="1">⭐</option>
</select>

<textarea
name="comentario"
placeholder="Escribe tu comentario..."
required
></textarea>

<button type="submit" name="guardar_resena">
Enviar reseña
</button>

<button
type="button"
onclick="closeReviewModal()"
style="background:#6b7280;"
>
Cancelar
</button>

</form>

</div>
</div>

<header>
<a href="trabajos.php" class="logo">CHAMBITAS</a>

<div class="search">
<input type="text" placeholder="Buscar chambas...">
</div>

<nav>
<a href="trabajos.php">Inicio</a>
<a href="mis-trabajos.php">Mis trabajos</a>
<div class="menu-toggle" onclick="openMenu()">☰</div>
</nav>
</header>

<div class="side-menu" id="sideMenu">

<div class="close-menu" onclick="closeMenu()">✕</div>

<div class="profile-mini">

<?php if(!empty($userData['foto'])){ ?>
<img src="<?php echo $userData['foto']; ?>">
<?php } else { ?>
<div class="profile-placeholder">
<?php echo strtoupper(substr($userData['nombre'],0,1)); ?>
</div>
<?php } ?>

<h3><?php echo $userData['nombre']; ?></h3>
<p><?php echo $userData['correo']; ?></p>

</div>

<a href="perfil.php">👤 Mi perfil</a>
<a href="mis-trabajos.php">⭐ Mis trabajos</a>
<a href="logout.php">🚪 Cerrar sesión</a>

</div>

<div class="jobs-section">

<h1>Trabajos guardados ⭐</h1>

<?php if($resGuardados->num_rows > 0){ ?>
<div class="jobs-grid">

<?php while($g = $resGuardados->fetch_assoc()){
$trabajo = obtenerTrabajo($conn, $trabajosDemo, $g['trabajo_id']);
?>

<div class="job-card">
<a href="<?php echo $trabajo['url']; ?>" class="card-link">
<img src="<?php echo $trabajo['img']; ?>">
<div class="job-content">
<h3><?php echo $trabajo['titulo']; ?></h3>
<p>📍 <?php echo $trabajo['ubicacion']; ?></p>
<div class="job-price"><?php echo $trabajo['precio']; ?></div>
</div>
</a>

<a
href="mis-trabajos.php?eliminar_guardado=<?php echo $g['trabajo_id']; ?>"
class="action-btn delete-btn"
onclick="return confirm('¿Quitar trabajo guardado?');"
>
Quitar de guardados 🗑️
</a>

</div>

<?php } ?>

</div>
<?php } else { ?>
<div class="empty">No tienes trabajos guardados.</div>
<?php } ?>

<h1>Trabajos aceptados ✅</h1>

<?php if($resAceptados->num_rows > 0){ ?>
<div class="jobs-grid">

<?php while($a = $resAceptados->fetch_assoc()){
$trabajo = obtenerTrabajo($conn, $trabajosDemo, $a['trabajo_id']);
?>

<div class="job-card">
<a href="<?php echo $trabajo['url']; ?>" class="card-link">
<img src="<?php echo $trabajo['img']; ?>">
<div class="job-content">
<h3><?php echo $trabajo['titulo']; ?></h3>
<p>📍 <?php echo $trabajo['ubicacion']; ?></p>
<div class="job-price"><?php echo $trabajo['precio']; ?></div>
</div>
</a>

<button
class="action-btn complete-btn"
onclick="openReviewModal(<?php echo $a['trabajo_id']; ?>)"
>
Trabajo completado ✅
</button>

</div>

<?php } ?>

</div>
<?php } else { ?>
<div class="empty">No has aceptado trabajos aún.</div>
<?php } ?>

</div>

<script>
function openMenu(){
document.getElementById("sideMenu").classList.add("active");
}

function closeMenu(){
document.getElementById("sideMenu").classList.remove("active");
}

function openReviewModal(trabajoId){
document.getElementById("reviewTrabajoId").value = trabajoId;
document.getElementById("reviewModal").style.display = "flex";
}

function closeReviewModal(){
document.getElementById("reviewModal").style.display = "none";
}
</script>

</body>
</html>