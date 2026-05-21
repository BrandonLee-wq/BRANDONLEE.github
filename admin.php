<?php
session_start();
include("config.php");

if(!isset($_SESSION['usuario_id'])){
  $totalUsuarios = $conn->query("SELECT COUNT(*) as total FROM usuarios")->fetch_assoc()['total'];

$stmtStats = $conn->prepare("
    SELECT COUNT(*) as total
    FROM trabajos
    WHERE usuario_id=?
");
$stmtStats->bind_param("i", $adminId);
$stmtStats->execute();
$totalTrabajos = $stmtStats->get_result()->fetch_assoc()['total'];

$totalAceptados = $conn->query("SELECT COUNT(*) as total FROM aceptados")->fetch_assoc()['total'];

$totalGuardados = $conn->query("SELECT COUNT(*) as total FROM guardados")->fetch_assoc()['total'];
}



if($_SESSION['usuario_tipo'] != "admin"){
    header("Location: trabajos.php");
    exit();
}

$adminId = $_SESSION['usuario_id'];

if(isset($_GET['eliminar'])){

    $idEliminar = $_GET['eliminar'];

    $stmt = $conn->prepare("
        DELETE FROM trabajos
        WHERE id=? AND usuario_id=?
    ");

    $stmt->bind_param("ii", $idEliminar, $adminId);
    $stmt->execute();

    header("Location: admin.php");
    exit();
}

$stmt = $conn->prepare("
   SELECT 
    t.*,
    a.usuario_id as trabajador_id,
    u.nombre as trabajador_nombre
FROM trabajos t
LEFT JOIN aceptados a ON a.trabajo_id = t.id
LEFT JOIN usuarios u ON u.id = a.usuario_id
WHERE t.usuario_id=?
ORDER BY t.id DESC
");

if(isset($_POST['guardar_resena_admin'])){

    $trabajoId = $_POST['trabajo_id'];
    $trabajadorId = $_POST['trabajador_id'];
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
            WHERE trabajo_id=? AND cliente_id=? AND autor_tipo='cliente'
        ");
        $check->bind_param("ii", $trabajoId, $clienteId);
        $check->execute();

        if($check->get_result()->num_rows == 0){

            $stmt = $conn->prepare("
                INSERT INTO resenas
                (trabajo_id, cliente_id, trabajador_id, autor_tipo, calificacion, comentario)
                VALUES (?, ?, ?, 'cliente', ?, ?)
            ");

            $stmt->bind_param(
                "iiiis",
                $trabajoId,
                $clienteId,
                $trabajadorId,
                $calificacion,
                $comentario
            );

            $stmt->execute();
        }
    }

    header("Location: admin.php");
    exit();
}

$stmt->bind_param("i", $adminId);
$stmt->execute();
$resultado = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel Administrador - CHAMBITAS</title>

<link rel="stylesheet" href="css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">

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

.admin-header{
padding:20px 40px;
display:flex;
justify-content:space-between;
align-items:center;
background:white;
box-shadow:0 2px 10px rgba(0,0,0,0.08);
}

.admin-title{
font-size:34px;
font-weight:900;
color:#2563eb;
}

.admin-actions{
display:flex;
gap:15px;
}

.admin-btn{
padding:14px 22px;
border:none;
border-radius:12px;
background:#2563eb;
color:white;
font-weight:800;
text-decoration:none;
cursor:pointer;
}

.admin-container{
max-width:1400px;
margin:40px auto;
padding:0 40px;
}

.admin-subtitle{
font-size:42px;
font-weight:900;
margin-bottom:30px;
}

.stats-grid{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
gap:20px;
margin-bottom:40px;
}

.stat-card{
background:white;
padding:25px;
border-radius:20px;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.stat-card h3{
font-size:18px;
color:#6b7280;
margin-bottom:10px;
}

.stat-card .number{
font-size:42px;
font-weight:900;
color:#2563eb;
}

.admin-grid{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(300px,1fr));
gap:25px;
}

.admin-card{
background:white;
border-radius:20px;
overflow:hidden;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.admin-card img{
width:100%;
height:220px;
object-fit:cover;
}

.admin-content{
padding:20px;
}

.admin-content h3{
font-size:24px;
margin-bottom:10px;
}

.admin-content p{
color:#6b7280;
margin-bottom:12px;
}

.admin-price{
font-size:28px;
font-weight:900;
color:#2563eb;
margin-bottom:15px;
}

.card-actions{
display:flex;
gap:10px;
}

.edit-btn,
.delete-btn{
flex:1;
padding:12px;
border-radius:12px;
text-decoration:none;
text-align:center;
font-weight:800;
color:white;
}

.edit-btn{
background:#2563eb;
}

.delete-btn{
background:#dc2626;
}

.empty{
background:white;
padding:30px;
border-radius:20px;
text-align:center;
font-size:20px;
font-weight:700;
}

</style>
</head>



<script>
function openReviewModal(trabajoId, trabajadorId){
document.getElementById("reviewTrabajoId").value = trabajoId;
document.getElementById("reviewTrabajadorId").value = trabajadorId;
document.getElementById("reviewModal").style.display = "flex";
}

function closeReviewModal(){
document.getElementById("reviewModal").style.display = "none";
}
</script>

<body>

<div class="admin-header">

<div>
<div class="admin-title">CHAMBITAS ADMIN</div>
<p>Hola, <?php echo $_SESSION['usuario_nombre']; ?> </p>
</div>

<div class="admin-actions">
<a href="publicar-trabajo.php" class="admin-btn">
+ Publicar trabajo
</a>

<a href="logout.php" class="admin-btn">
Cerrar sesión
</a>
</div>

</div>

<div class="admin-container">

<h1 class="admin-subtitle">
Mis trabajos publicados
</h1>

<div class="stats-grid">

<div class="stat-card">
<h3>👥 Usuarios registrados</h3>
<div class="number"><?php echo $totalUsuarios; ?></div>
</div>

<div class="stat-card">
<h3>📦 Mis trabajos publicados</h3>
<div class="number"><?php echo $totalTrabajos; ?></div>
</div>

<div class="stat-card">
<h3>✅ Trabajos aceptados</h3>
<div class="number"><?php echo $totalAceptados; ?></div>
</div>

<div class="stat-card">
<h3>⭐ Trabajos guardados</h3>
<div class="number"><?php echo $totalGuardados; ?></div>
</div>

</div>

<?php if($resultado->num_rows > 0){ ?>

<div class="admin-grid">

<?php while($trabajo = $resultado->fetch_assoc()){ ?>

<div class="admin-card">

<img src="<?php echo $trabajo['imagen']; ?>">

<div class="admin-content">

<h3>
<?php echo $trabajo['titulo']; ?>
</h3>

<p>
📍 <?php echo $trabajo['ubicacion']; ?>
</p>

<div class="admin-price">
<?php echo $trabajo['pago']; ?>
</div>

<?php if(!empty($trabajo['trabajador_id'])){ ?>

<div style="
margin-top:15px;
padding:14px;
background:#f8fafc;
border-radius:14px;
">

<strong>👷 Aceptado por:</strong><br>

<a
href="perfil-publico.php?id=<?php echo $trabajo['trabajador_id']; ?>"
style="
text-decoration:none;
color:#2563eb;
font-weight:900;
"
>
<?php echo htmlspecialchars($trabajo['trabajador_nombre']); ?>
</a>

<br><br>

<span style="
background:#dcfce7;
color:#166534;
padding:8px 12px;
border-radius:12px;
font-weight:800;
">
En progreso
</span>

</div>

<?php } else { ?>

<div style="
margin-top:15px;
padding:14px;
background:#f8fafc;
border-radius:14px;
">

<span style="
background:#dbeafe;
color:#1d4ed8;
padding:8px 12px;
border-radius:12px;
font-weight:800;
">
Publicado
</span>

</div>

<?php } ?>

<div class="card-actions">

<a
href="editar-trabajo.php?id=<?php echo $trabajo['id']; ?>"
class="edit-btn"
>
✏️ Editar
</a>

<a
href="admin.php?eliminar=<?php echo $trabajo['id']; ?>"
class="delete-btn"
onclick="return confirm('¿Seguro que quieres eliminar este trabajo?');"
>
🗑️ Eliminar
</a>

<?php
$resTrabajador = $conn->prepare("
    SELECT usuario_id
    FROM aceptados
    WHERE trabajo_id=?
    LIMIT 1
");

$resTrabajador->bind_param("i", $trabajo['id']);
$resTrabajador->execute();
$trabajador = $resTrabajador->get_result()->fetch_assoc();

if($trabajador){
?>

<button
class="edit-btn"
type="button"
onclick="openReviewModal(
<?php echo $trabajo['id']; ?>,
<?php echo $trabajador['usuario_id']; ?>
)"
>
⭐ Calificar trabajador
</button>

<?php } ?>

</div>

</div>

</div>

<?php } ?>

</div>

<?php } else { ?>

<div class="empty">
Aún no has publicado trabajos.
</div>

<?php } ?>

</div>

</body>

<div class="modal" id="reviewModal">
<div class="modal-content">

<h2>Calificar trabajador ⭐</h2>

<form method="POST">

<input type="hidden" name="trabajo_id" id="reviewTrabajoId">
<input type="hidden" name="trabajador_id" id="reviewTrabajadorId">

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

<button type="submit" name="guardar_resena_admin">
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

</html>