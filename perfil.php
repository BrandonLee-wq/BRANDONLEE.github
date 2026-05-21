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
$mensaje = "";

$totalResenas = 0;
$promedio = 0;
$resenasPerfil = [];

$stmtResenas = $conn->prepare("
    SELECT 
        r.calificacion,
        r.comentario,
        r.autor_tipo,
        u.nombre,
        u.foto
    FROM resenas r
    INNER JOIN usuarios u 
        ON (
            (r.autor_tipo='trabajador' AND u.id = r.trabajador_id)
            OR
            (r.autor_tipo='cliente' AND u.id = r.cliente_id)
        )
    WHERE
        (r.autor_tipo='trabajador' AND r.cliente_id=?)
        OR
        (r.autor_tipo='cliente' AND r.trabajador_id=?)
    ORDER BY r.fecha DESC
");

$stmtResenas->bind_param("ii", $usuarioId, $usuarioId);
$stmtResenas->execute();
$res = $stmtResenas->get_result();

$suma = 0;

while($r = $res->fetch_assoc()){
    $resenasPerfil[] = $r;
    $suma += $r['calificacion'];
}

$totalResenas = count($resenasPerfil);

if($totalResenas > 0){
    $promedio = round($suma / $totalResenas, 1);
}

$stmt = $conn->prepare("SELECT * FROM usuarios WHERE id=?");
$stmt->bind_param("i", $usuarioId);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

if(isset($_POST['guardar'])){

    $nombre = trim($_POST['nombre']);
    $correo = trim($_POST['correo']);
    $telefono = trim($_POST['telefono']);
    $ciudad = trim($_POST['ciudad']);
    $descripcion = trim($_POST['descripcion']);

    $fotoRuta = $usuario['foto'];

    if(!empty($_FILES['foto']['name'])){

        $nombreFoto = time() . "_" . basename($_FILES['foto']['name']);
        $fotoRuta = "img/" . $nombreFoto;

        move_uploaded_file($_FILES['foto']['tmp_name'], $fotoRuta);
    }

    $stmt = $conn->prepare("
        UPDATE usuarios
        SET nombre=?, correo=?, telefono=?, ciudad=?, descripcion=?, foto=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "ssssssi",
        $nombre,
        $correo,
        $telefono,
        $ciudad,
        $descripcion,
        $fotoRuta,
        $usuarioId
    );

    if($stmt->execute()){

        $_SESSION['usuario_nombre'] = $nombre;
        $mensaje = "Perfil actualizado correctamente ✅";

        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id=?");
        $stmt->bind_param("i", $usuarioId);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mi perfil</title>

<link rel="stylesheet" href="css/style.css">



<style>

.rating-box{
margin-top:15px;
padding:18px;
background:#f8fafc;
border-radius:16px;
font-weight:800;
font-size:18px;
}

.reviews-list{
margin-top:40px;
}

.review-card{
display:flex;
gap:16px;
background:#f8fafc;
padding:18px;
border-radius:16px;
margin-bottom:15px;
align-items:center;
}

.review-avatar{
width:60px;
height:60px;
border-radius:50%;
object-fit:cover;
border:3px solid #2563eb;
}

.review-avatar-placeholder{
width:60px;
height:60px;
border-radius:50%;
background:#dbeafe;
display:flex;
align-items:center;
justify-content:center;
font-weight:900;
font-size:22px;
color:#2563eb;
flex-shrink:0;
}

.review-content h4{
margin:0;
font-size:18px;
}

.review-content p{
margin-top:8px;
color:#374151;
}

.profile-wrap{
max-width:900px;
margin:40px auto;
background:white;
padding:40px;
border-radius:20px;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.profile-header{
display:flex;
align-items:center;
gap:30px;
margin-bottom:40px;
}

.profile-avatar{
width:140px;
height:140px;
border-radius:50%;
object-fit:cover;
border:4px solid #2563eb;
}

.profile-avatar-placeholder{
width:140px;
height:140px;
border-radius:50%;
background:#dbeafe;
display:flex;
align-items:center;
justify-content:center;
font-size:50px;
font-weight:900;
color:#2563eb;
}

.profile-info h1{
font-size:42px;
margin-bottom:10px;
}

.profile-info p{
font-size:18px;
color:#6b7280;
}

.form-grid{
display:grid;
grid-template-columns:1fr 1fr;
gap:20px;
}

.form-grid input,
.form-grid textarea{
width:100%;
padding:15px;
border:none;
background:#eef2f7;
border-radius:14px;
outline:none;
font-size:16px;
}

.form-grid textarea{
grid-column:span 2;
min-height:140px;
resize:none;
}

.full{
grid-column:span 2;
}

.btn-save{
width:100%;
padding:16px;
border:none;
border-radius:14px;
background:#2563eb;
color:white;
font-size:18px;
font-weight:900;
cursor:pointer;
}

.msg{
background:#dbeafe;
padding:15px;
border-radius:12px;
margin-bottom:25px;
font-weight:700;
color:#1e3a8a;
}

.top-links{
display:flex;
justify-content:space-between;
margin-bottom:25px;
}

.top-links a{
text-decoration:none;
background:#2563eb;
color:white;
padding:12px 18px;
border-radius:12px;
font-weight:800;
}



</style>
</head>

<body>

<div class="profile-wrap">

<div class="top-links">
<a href="trabajos.php">← Volver</a>
<a href="logout.php">Cerrar sesión</a>
</div>

<?php if($mensaje != ""){ ?>
<div class="msg">
<?php echo $mensaje; ?>
</div>
<?php } ?>

<div class="profile-header">

<?php if(!empty($usuario['foto'])){ ?>

<img src="<?php echo $usuario['foto']; ?>" class="profile-avatar">

<?php } else { ?>

<div class="profile-avatar-placeholder">
<?php echo strtoupper(substr($usuario['nombre'], 0, 1)); ?>
</div>

<?php } ?>

<div class="profile-info">
<h1><?php echo $usuario['nombre']; ?></h1>
<p><?php echo $usuario['correo']; ?></p>
<div class="rating-box">
⭐ <?php echo $promedio; ?> / 5
<br>
<?php echo $totalResenas; ?> reseñas recibidas
</div>

</div>

</div>

<form method="POST" enctype="multipart/form-data">

<div class="form-grid">

<input
type="text"
name="nombre"
value="<?php echo $usuario['nombre']; ?>"
placeholder="Nombre"
required
>

<input
type="email"
name="correo"
value="<?php echo $usuario['correo']; ?>"
placeholder="Correo"
required
>

<input
type="text"
name="telefono"
value="<?php echo $usuario['telefono']; ?>"
placeholder="Teléfono"
>

<input
type="text"
name="ciudad"
value="<?php echo $usuario['ciudad']; ?>"
placeholder="Ciudad"
>

<textarea
name="descripcion"
placeholder="Cuéntanos sobre ti..."
><?php echo $usuario['descripcion']; ?></textarea>

<input
type="file"
name="foto"
class="full"
>

<button
type="submit"
name="guardar"
class="btn-save full"
>
Guardar cambios
</button>

</div>

</form>

<div class="reviews-list">

<h2>Reseñas recibidas</h2>

<?php if($totalResenas > 0){ ?>

<?php foreach($resenasPerfil as $resena){ ?>

<div class="review-card">

<?php if(!empty($resena['foto'])){ ?>
<img src="<?php echo $resena['foto']; ?>" class="review-avatar">
<?php } else { ?>
<div class="review-avatar-placeholder">
<?php echo strtoupper(substr($resena['nombre'],0,1)); ?>
</div>
<?php } ?>

<div class="review-content">
<h4>
<a
href="perfil-publico.php?id=<?php echo $resena['autor_tipo']=='trabajador' ? $resena['trabajador_id'] : $resena['cliente_id']; ?>"
style="text-decoration:none;color:inherit;"
>
<?php echo htmlspecialchars($resena['nombre']); ?>
</a>
—
<?php echo str_repeat("⭐", $resena['calificacion']); ?>
</h4>

<p><?php echo $resena['comentario']; ?></p>
</div>

</div>

<?php } ?>

<?php } else { ?>

<p>Aún no tienes reseñas.</p>

<?php } ?>

</div>

</div>

</body>
</html>