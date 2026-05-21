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

$mensaje = "";

if(isset($_POST['publicar'])){

    $titulo = trim($_POST['titulo']);
    $descripcion = trim($_POST['descripcion']);
    $ubicacion = trim($_POST['ubicacion']);
    $pago = trim($_POST['pago']);

    if(!empty($_FILES['imagen']['name'])){

        $nombreImagen = time() . "_" . basename($_FILES['imagen']['name']);
        $ruta = "img/" . $nombreImagen;

        move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta);

        $stmt = $conn->prepare("
            INSERT INTO trabajos 
            (titulo, descripcion, ubicacion, pago, imagen, usuario_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "sssssi",
            $titulo,
            $descripcion,
            $ubicacion,
            $pago,
            $ruta,
            $_SESSION['usuario_id']
        );

        if($stmt->execute()){

            $trabajoId = $conn->insert_id;

            if(!empty($_FILES['galeria']['name'][0])){

                foreach($_FILES['galeria']['name'] as $key => $nombreArchivo){

                    if(!empty($nombreArchivo)){

                        $nombreExtra = time() . "_" . $key . "_" . basename($nombreArchivo);
                        $rutaExtra = "img/" . $nombreExtra;

                        move_uploaded_file(
                            $_FILES['galeria']['tmp_name'][$key],
                            $rutaExtra
                        );

                        $stmtImg = $conn->prepare("
                            INSERT INTO trabajo_imagenes (trabajo_id, imagen)
                            VALUES (?, ?)
                        ");

                        $stmtImg->bind_param("is", $trabajoId, $rutaExtra);
                        $stmtImg->execute();
                    }
                }
            }

            header("Location: admin.php");
            exit();

        }else{
            $mensaje = "Error al publicar.";
        }

    }else{
        $mensaje = "Selecciona una imagen principal.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Publicar trabajo</title>

<link rel="stylesheet" href="css/style.css">

<style>
.publish-wrap{
max-width:850px;
margin:50px auto;
background:white;
padding:40px;
border-radius:20px;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.publish-wrap h1{
font-size:46px;
font-weight:900;
margin-bottom:25px;
}

.publish-wrap input,
.publish-wrap textarea{
width:100%;
padding:16px;
margin-bottom:18px;
border:none;
background:#eef2f7;
border-radius:14px;
outline:none;
font-size:16px;
}

.publish-wrap textarea{
min-height:180px;
resize:none;
}

.publish-wrap input[type="file"]{
background:white;
border:2px dashed #cbd5e1;
}

.publish-btn{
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
color:#1e3a8a;
padding:15px;
border-radius:12px;
margin-bottom:20px;
font-weight:700;
}

.top-actions{
display:flex;
justify-content:space-between;
margin-bottom:25px;
}

.top-actions a{
text-decoration:none;
background:#2563eb;
color:white;
padding:12px 18px;
border-radius:12px;
font-weight:800;
}

.label{
font-weight:800;
margin-bottom:10px;
display:block;
font-size:16px;
}
</style>
</head>

<body>

<div class="publish-wrap">

<div class="top-actions">
<a href="admin.php">← Volver al panel</a>
<a href="logout.php">Cerrar sesión</a>
</div>

<h1>Publicar nuevo trabajo</h1>

<?php if($mensaje != ""){ ?>
<div class="msg"><?php echo $mensaje; ?></div>
<?php } ?>

<form method="POST" enctype="multipart/form-data">

<input
type="text"
name="titulo"
placeholder="Título del trabajo"
required
>

<textarea
name="descripcion"
placeholder="Describe el trabajo..."
required
></textarea>

<input
type="text"
name="ubicacion"
placeholder="Ubicación"
required
>

<input
type="text"
name="pago"
placeholder="Pago (Ejemplo: $800 MXN)"
required
>

<label class="label">Imagen principal</label>
<input
type="file"
name="imagen"
required
>

<label class="label">Fotos adicionales (opcional)</label>
<input
type="file"
name="galeria[]"
multiple
>

<button
type="submit"
name="publicar"
class="publish-btn"
>
PUBLICAR TRABAJO
</button>

</form>

</div>

</body>
</html>