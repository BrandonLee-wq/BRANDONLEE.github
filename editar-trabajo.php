<?php
session_start();
include("config.php");

if(!isset($_SESSION['usuario_id'])){
    header("Location: index.php");
    exit();
}

if($_SESSION['usuario_tipo'] != "admin"){
        header("Location: trabajos.php");
    exit();
}

$adminId = $_SESSION['usuario_id'];

if(!isset($_GET['id'])){
    header("Location: admin.php");
    exit();
}

$id = $_GET['id'];

$stmt = $conn->prepare("
    SELECT * FROM trabajos
    WHERE id=? AND usuario_id=?
");

$stmt->bind_param("ii", $id, $adminId);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows == 0){
    header("Location: admin.php");
    exit();
}

$trabajo = $res->fetch_assoc();
$mensaje = "";

if(isset($_POST['guardar'])){

    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $ubicacion = trim($_POST['ubicacion']);
    $pago = trim($_POST['pago']);

    $imagenRuta = $trabajo['imagen'];

    if(!empty($_FILES['imagen']['name'])){

        $nombreImagen = time() . "_" . basename($_FILES['imagen']['name']);
        $imagenRuta = "img/" . $nombreImagen;

        move_uploaded_file($_FILES['imagen']['tmp_name'], $imagenRuta);
    }

    $stmt = $conn->prepare("
        UPDATE trabajos
        SET titulo=?, descripcion=?, ubicacion=?, pago=?, imagen=?
        WHERE id=? AND usuario_id=?
    ");

    $stmt->bind_param(
        "sssssii",
        $titulo,
        $descripcion,
        $ubicacion,
        $pago,
        $imagenRuta,
        $id,
        $adminId
    );

    if($stmt->execute()){
        $mensaje = "Trabajo actualizado correctamente ✅";

        $stmt = $conn->prepare("
            SELECT * FROM trabajos
            WHERE id=? AND usuario_id=?
        ");

        $stmt->bind_param("ii", $id, $adminId);
        $stmt->execute();
        $trabajo = $stmt->get_result()->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Editar trabajo</title>

<link rel="stylesheet" href="css/style.css">

<style>

.edit-wrap{
max-width:900px;
margin:50px auto;
background:white;
padding:40px;
border-radius:20px;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.edit-wrap h1{
font-size:42px;
font-weight:900;
margin-bottom:25px;
}

.edit-wrap input,
.edit-wrap textarea{
width:100%;
padding:16px;
margin-bottom:18px;
border:none;
background:#eef2f7;
border-radius:14px;
outline:none;
font-size:16px;
}

.edit-wrap textarea{
min-height:180px;
resize:none;
}

.edit-wrap img{
width:220px;
height:160px;
object-fit:cover;
border-radius:14px;
margin-bottom:20px;
}

.btn-save{
width:100%;
padding:18px;
background:#2563eb;
color:white;
border:none;
border-radius:14px;
font-size:18px;
font-weight:900;
cursor:pointer;
}

.msg{
background:#dbeafe;
padding:15px;
border-radius:12px;
margin-bottom:20px;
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

<div class="edit-wrap">

<div class="top-links">
<a href="admin.php">← Volver</a>
<a href="logout.php">Cerrar sesión</a>
</div>

<?php if($mensaje != ""){ ?>
<div class="msg">
<?php echo $mensaje; ?>
</div>
<?php } ?>

<h1>Editar trabajo</h1>

<form method="POST" enctype="multipart/form-data">

<img src="<?php echo $trabajo['imagen']; ?>">

<input
type="text"
name="titulo"
value="<?php echo $trabajo['titulo']; ?>"
required
>

<textarea
name="descripcion"
required
><?php echo $trabajo['descripcion']; ?></textarea>

<input
type="text"
name="ubicacion"
value="<?php echo $trabajo['ubicacion']; ?>"
required
>

<input
type="text"
name="pago"
value="<?php echo $trabajo['pago']; ?>"
required
>

<input type="file" name="imagen">

<button
type="submit"
name="guardar"
class="btn-save"
>
Guardar cambios
</button>

</form>

</div>

</body>
</html>