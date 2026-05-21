<?php
session_start();
include("config.php");

if(isset($_GET['reset'])){
    unset($_SESSION['registro_tipo']);
}

if(isset($_GET['tipo'])){
    $_SESSION['registro_tipo'] = $_GET['tipo'];
}

$mostrarSelector = !isset($_SESSION['registro_tipo']);
$mensaje = "";

/* REGISTRO */
if(isset($_POST['register'])){

    $nombre = trim($_POST['nombre']);
    $correo = trim($_POST['correo']);
    $password = trim($_POST['password']);

    if(!empty($nombre) && !empty($correo) && !empty($password)){

        $check = $conn->prepare("SELECT id FROM usuarios WHERE correo=?");
        $check->bind_param("s", $correo);
        $check->execute();
        $resultado = $check->get_result();

        if($resultado->num_rows > 0){

            $mensaje = "Ese correo ya está registrado.";

        }else{

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $tipo = $_SESSION['registro_tipo'];

            $stmt = $conn->prepare("
                INSERT INTO usuarios (nombre, correo, password, tipo)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param("ssss", $nombre, $correo, $hash, $tipo);

            if($stmt->execute()){
                $mensaje = "Registro exitoso ✅ Ahora inicia sesión.";
            }else{
                $mensaje = "Error al registrar.";
            }
        }

    }else{
        $mensaje = "Completa todos los campos.";
    }
}

/* LOGIN */
if(isset($_POST['login'])){

    $correo = trim($_POST['correo']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("
        SELECT id, nombre, password, tipo
        FROM usuarios
        WHERE correo=?
    ");

    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if($resultado->num_rows > 0){

        $usuario = $resultado->fetch_assoc();

        if(password_verify($password, $usuario['password'])){

            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_tipo'] = $usuario['tipo'];

            if($usuario['tipo'] == "admin"){
                header("Location: admin.php");
            }else{
                header("Location: trabajos.php");
            }

            exit();

        }else{
            $mensaje = "Contraseña incorrecta.";
        }

    }else{
        $mensaje = "Usuario no encontrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>CHAMBITAS</title>

<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">
<style>
*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Montserrat',sans-serif;
}

body{
height:100vh;
display:flex;
}

.left{
width:50%;
height:100vh;
background:url('img/fondo1.jpg') no-repeat center center;
background-size:contain;
background-color:#0f172a;
}

.right{
width:50%;
height:100vh;
background:#eef2f7;
display:flex;
justify-content:center;
align-items:center;
}

.container{
text-align:center;
width:100%;
max-width:520px;
}

.logo{
width:320px;
margin-bottom:20px;
}

.switch-container{
display:flex;
align-items:center;
justify-content:center;
gap:20px;
margin-bottom:20px;
}

.switch-container span{
font-size:32px;
font-weight:900;
color:#2563eb;
}

.checkbox{
display:none;
}

.switch-btn{
width:90px;
height:40px;
background:#2563eb;
border-radius:30px;
position:relative;
cursor:pointer;
}

.switch-btn::before{
content:"";
width:38px;
height:38px;
background:white;
border-radius:50%;
position:absolute;
top:1px;
left:2px;
transition:0.4s;
}

.checkbox:checked ~ .switch-container .switch-btn::before{
transform:translateX(48px);
}

.card-3d-wrap{
width:100%;
height:420px;
perspective:800px;
}

.card-3d-wrapper{
width:100%;
height:100%;
position:relative;
transform-style:preserve-3d;
transition:0.6s;
}

.checkbox:checked ~ .card-3d-wrap .card-3d-wrapper{
transform:rotateY(180deg);
}

.card-front,
.card-back{
position:absolute;
width:100%;
height:100%;
background:white;
border-radius:15px;
padding:30px;
backface-visibility:hidden;
box-shadow:0 20px 40px rgba(0,0,0,0.2);
display:flex;
flex-direction:column;
justify-content:center;
}

.card-back{
transform:rotateY(180deg);
}

.form-group{
margin-bottom:15px;
}

.form-style{
width:100%;
padding:14px;
border-radius:10px;
border:none;
background:#e2e8f0;
outline:none;
}

.btn{
width:100%;
padding:14px;
background:linear-gradient(135deg,#2563eb,#1d4ed8);
color:white;
border:none;
border-radius:10px;
font-weight:900;
cursor:pointer;
}

.mensaje{
background:#dbeafe;
color:#1e3a8a;
padding:12px;
border-radius:10px;
margin-bottom:20px;
font-weight:700;
}

.selector-full{
height:100vh;
width:100%;
display:flex;
flex-direction:column;
justify-content:center;
align-items:center;
gap:30px;
background:#eef2f7;
}

.selector-logo{
width:280px;
}

.selector-full h1{
font-size:42px;
font-weight:900;
}

.rol-btn{
width:550px;
padding:22px;
text-align:center;
text-decoration:none;
font-size:22px;
font-weight:900;
border-radius:20px;
color:white;
transition:.3s;
box-shadow:0 12px 25px rgba(0,0,0,0.12);
}

.rol-btn:hover{
transform:translateY(-5px);
}

.cliente-btn{
background:#2563eb;
}

.trabajador-btn{
background:#10b981;
}

.cambiar-rol{
display:block;
margin-top:15px;
text-decoration:none;
font-weight:900;
color:#2563eb;
}
</style>
</head>

<body>

<?php if($mostrarSelector){ ?>

<div class="selector-full">

<img src="img/logo.png" class="selector-logo">

<h1>¿Qué deseas hacer?</h1>

<a href="index.php?tipo=admin" class="rol-btn cliente-btn">
🛠 Necesito ayuda para realizar una Chambita
</a>

<a href="index.php?tipo=usuario" class="rol-btn trabajador-btn">
🔎 Busco una Chambita
</a>

</div>

<?php } else { ?>

<div class="left"></div>

<div class="right">
<div class="container">

<img src="img/logo.png" class="logo">

<?php if($mensaje != ""){ ?>
<div class="mensaje"><?php echo $mensaje; ?></div>
<?php } ?>

<input class="checkbox" type="checkbox" id="reg-log">

<div class="switch-container">
<span>Login</span>
<label for="reg-log" class="switch-btn"></label>
<span>Registro</span>
</div>

<div class="card-3d-wrap">
<div class="card-3d-wrapper">

<div class="card-front">
<form method="POST">
<div class="form-group">
<input type="email" name="correo" class="form-style" placeholder="Correo" required>
</div>
<div class="form-group">
<input type="password" name="password" class="form-style" placeholder="Contraseña" required>
</div>
<button type="submit" name="login" class="btn">Iniciar sesión</button>
</form>
</div>

<div class="card-back">
<form method="POST">
<div class="form-group">
<input type="text" name="nombre" class="form-style" placeholder="Nombre completo" required>
</div>
<div class="form-group">
<input type="email" name="correo" class="form-style" placeholder="Correo" required>
</div>
<div class="form-group">
<input type="password" name="password" class="form-style" placeholder="Contraseña" required>
</div>
<button type="submit" name="register" class="btn">Registrarse</button>
</form>
</div>

</div>
</div>

<a href="index.php?reset=1" class="cambiar-rol">
← Elegir otro tipo de cuenta
</a>

</div>
</div>

<?php } ?>

</body>
</html>