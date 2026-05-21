<?php
session_start();
include("config.php");

if(!isset($_GET['id'])){
    die("Usuario no encontrado.");
}

$perfilId = (int) $_GET['id'];

$stmt = $conn->prepare("
    SELECT *
    FROM usuarios
    WHERE id=?
");
$stmt->bind_param("i", $perfilId);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows == 0){
    die("Usuario no encontrado.");
}

$usuario = $res->fetch_assoc();

$resenasPerfil = [];
$totalResenas = 0;
$promedio = 0;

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

$stmtResenas->bind_param("ii", $perfilId, $perfilId);
$stmtResenas->execute();
$resR = $stmtResenas->get_result();

$suma = 0;

while($r = $resR->fetch_assoc()){
    $resenasPerfil[] = $r;
    $suma += $r['calificacion'];
}

$totalResenas = count($resenasPerfil);

if($totalResenas > 0){
    $promedio = round($suma / $totalResenas, 1);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Perfil público</title>

<style>
*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Segoe UI',sans-serif;
}

body{
background:#eef2f7;
padding:40px;
}

.container{
max-width:950px;
margin:auto;
}

.card{
background:white;
border-radius:24px;
padding:35px;
box-shadow:0 10px 30px rgba(0,0,0,0.08);
}

.top{
display:flex;
gap:25px;
align-items:center;
margin-bottom:30px;
}

.avatar{
width:120px;
height:120px;
border-radius:50%;
object-fit:cover;
border:5px solid #2563eb;
}

.avatar-placeholder{
width:120px;
height:120px;
border-radius:50%;
background:#dbeafe;
display:flex;
align-items:center;
justify-content:center;
font-size:50px;
font-weight:900;
color:#2563eb;
}

.top h1{
font-size:42px;
font-weight:900;
}

.top p{
font-size:18px;
color:#6b7280;
margin-top:6px;
}

.rating{
margin-top:15px;
font-size:20px;
font-weight:900;
}

.bio{
margin-top:20px;
padding:20px;
background:#f8fafc;
border-radius:16px;
font-size:17px;
line-height:1.6;
}

.reviews{
margin-top:35px;
}

.reviews h2{
font-size:32px;
margin-bottom:20px;
}

.review{
display:flex;
gap:16px;
padding:18px;
background:#f8fafc;
border-radius:18px;
margin-bottom:15px;
align-items:center;
}

.review img{
width:60px;
height:60px;
border-radius:50%;
object-fit:cover;
}

.review-placeholder{
width:60px;
height:60px;
border-radius:50%;
background:#dbeafe;
display:flex;
align-items:center;
justify-content:center;
font-weight:900;
font-size:24px;
color:#2563eb;
}

.review h4{
font-size:18px;
margin-bottom:6px;
}

.review p{
color:#374151;
}

.back{
display:inline-block;
margin-bottom:20px;
padding:12px 20px;
background:#2563eb;
color:white;
text-decoration:none;
border-radius:14px;
font-weight:900;
}
</style>
</head>
<body>

<div class="container">

<a href="javascript:history.back()" class="back">← Volver</a>

<div class="card">

<div class="top">

<?php if(!empty($usuario['foto'])){ ?>
<img src="<?php echo $usuario['foto']; ?>" class="avatar">
<?php } else { ?>
<div class="avatar-placeholder">
<?php echo strtoupper(substr($usuario['nombre'],0,1)); ?>
</div>
<?php } ?>

<div>
<h1><?php echo htmlspecialchars($usuario['nombre']); ?></h1>

<p>
<?php echo htmlspecialchars($usuario['ciudad'] ?? 'Sin ciudad'); ?>
</p>

<div class="rating">
⭐ <?php echo $promedio; ?>/5
<br>
<?php echo $totalResenas; ?> reseñas
</div>
</div>

</div>

<div class="bio">
<?php
echo !empty($usuario['bio'])
? htmlspecialchars($usuario['bio'])
: "Este usuario aún no ha agregado descripción.";
?>
</div>

<div class="reviews">
<h2>Reseñas</h2>

<?php if($totalResenas > 0){ ?>

<?php foreach($resenasPerfil as $resena){ ?>

<div class="review">

<?php if(!empty($resena['foto'])){ ?>
<img src="<?php echo $resena['foto']; ?>">
<?php } else { ?>
<div class="review-placeholder">
<?php echo strtoupper(substr($resena['nombre'],0,1)); ?>
</div>
<?php } ?>

<div>
<h4>
<?php echo htmlspecialchars($resena['nombre']); ?>
—
<?php echo str_repeat("⭐", $resena['calificacion']); ?>
</h4>

<p><?php echo htmlspecialchars($resena['comentario']); ?></p>
</div>

</div>

<?php } ?>

<?php } else { ?>

<p>Aún no hay reseñas.</p>

<?php } ?>

</div>

</div>
</div>

</body>
</html>