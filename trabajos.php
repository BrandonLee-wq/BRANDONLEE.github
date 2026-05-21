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

$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : "";
$categoria = isset($_GET['categoria']) ? trim($_GET['categoria']) : "";

if($busqueda != "" || $categoria != ""){

    $sql = "SELECT * FROM trabajos WHERE 1=1";
    $params = [];
    $types = "";

    if($busqueda != ""){
        $sql .= " AND (titulo LIKE ? OR descripcion LIKE ? OR ubicacion LIKE ?)";
        $search = "%".$busqueda."%";
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
        $types .= "sss";
    }

    if($categoria != ""){
        $sql .= " AND (titulo LIKE ? OR descripcion LIKE ?)";
        $cat = "%".$categoria."%";
        $params[] = $cat;
        $params[] = $cat;
        $types .= "ss";
    }

    $sql .= " ORDER BY fecha_publicacion DESC";

    $stmt = $conn->prepare($sql);

    if(!empty($params)){
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $resultado = $stmt->get_result();

}else{
    $resultado = $conn->query("SELECT * FROM trabajos ORDER BY fecha_publicacion DESC");
}

$stmtUser = $conn->prepare("SELECT nombre, correo, foto FROM usuarios WHERE id=?");
$stmtUser->bind_param("i", $_SESSION['usuario_id']);
$stmtUser->execute();
$userData = $stmtUser->get_result()->fetch_assoc();

$trabajosDemo = [

[
"id"=>1,
"titulo"=>"Reparación de fugas",
"ubicacion"=>"Veracruz, Boca del Río",
"categoria"=>"Plomería",
"precio"=>"$500 MXN",
"img"=>"img/plomero.jpg"
],

[
"id"=>2,
"titulo"=>"Pasear perros",
"ubicacion"=>"Veracruz, Boca del Río",
"categoria"=>"Perros",
"precio"=>"$500 MXN",
"img"=>"img/perros.jpg"
],

[
"id"=>3,
"titulo"=>"Cuidador de plantas",
"ubicacion"=>"Veracruz, Boca del Río",
"categoria"=>"Jardinería",
"precio"=>"$300 MXN",
"img"=>"img/plantas.jpg"
],

[
"id"=>4,
"titulo"=>"Pintar una reja",
"ubicacion"=>"Veracruz, Boca del Río",
"categoria"=>"Pintura",
"precio"=>"$1000 MXN",
"img"=>"img/pintor.jpg"
]

];
?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CHAMBITAS</title>

<link rel="stylesheet" href="css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&display=swap" rel="stylesheet">

<style>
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

.profile-mini h3{
font-size:22px;
margin-bottom:6px;
}

.profile-mini p{
font-size:14px;
color:#6b7280;
word-break:break-word;
}

.side-menu.active{
right:0;
}

.side-menu h2{
font-size:30px;
font-weight:900;
margin-bottom:20px;
}

.side-menu a{
text-decoration:none;
padding:15px;
background:#eef2f7;
border-radius:14px;
font-weight:800;
color:#111827;
}

.close-menu{
font-size:30px;
cursor:pointer;
align-self:flex-end;
font-weight:900;
}

.cat-link{
text-decoration:none;
color:inherit;
}
</style>

</head>

<body>

<header>

<a href="trabajos.php" class="logo">CHAMBITAS</a>

<div class="search">
<form method="GET">
<input
type="text"
name="buscar"
placeholder="Buscar chambas..."
value="<?php echo htmlspecialchars($busqueda); ?>"
>
</form>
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
<?php echo strtoupper(substr($userData['nombre'], 0, 1)); ?>
</div>

<?php } ?>

<h3><?php echo $userData['nombre']; ?></h3>
<p><?php echo $userData['correo']; ?></p>

</div>

<a href="perfil.php">👤 Mi perfil</a>
<a href="mis-trabajos.php">⭐ Mis trabajos</a>
<a href="logout.php">🚪 Cerrar sesión</a>

</div>

<div class="categories">
<a href="trabajos.php" class="cat-link"><div class="cat">Todos</div></a>
<a href="trabajos.php?categoria=Plomería" class="cat-link"><div class="cat">Plomería</div></a>
<a href="trabajos.php?categoria=Perros" class="cat-link"><div class="cat">Perros</div></a>
<a href="trabajos.php?categoria=Limpieza" class="cat-link"><div class="cat">Limpieza</div></a>
<a href="trabajos.php?categoria=Pintura" class="cat-link"><div class="cat">Pintura</div></a>
<a href="trabajos.php?categoria=Jardinería" class="cat-link"><div class="cat">Jardinería</div></a>
</div>

<div style="padding:20px;font-weight:800;font-size:24px;">
Hola, <?php echo $_SESSION['usuario_nombre']; ?> 👋
</div>

<div class="grid">

<?php
foreach($trabajosDemo as $demo){

$mostrar = true;

if($busqueda != ""){
    if(
        stripos($demo['titulo'], $busqueda) === false &&
        stripos($demo['ubicacion'], $busqueda) === false
    ){
        $mostrar = false;
    }
}

if($categoria != ""){
    if($demo['categoria'] != $categoria){
        $mostrar = false;
    }
}

if($mostrar){
?>

<a href="trabajo.php?id=<?php echo $demo['id']; ?>" class="card-link">
<div class="card">
<img src="<?php echo $demo['img']; ?>">
<div class="card-content">
<h3><?php echo $demo['titulo']; ?></h3>
<p>📍 <?php echo $demo['ubicacion']; ?></p>
<div class="price"><?php echo $demo['precio']; ?></div>
</div>
</div>
</a>

<?php }} ?>

<?php while($trabajo = $resultado->fetch_assoc()){ ?>

<a href="trabajo.php?id=db_<?php echo $trabajo['id']; ?>" class="card-link">
<div class="card">
<img src="<?php echo $trabajo['imagen']; ?>">
<div class="card-content">
<h3><?php echo $trabajo['titulo']; ?></h3>
<p>📍 <?php echo $trabajo['ubicacion']; ?></p>
<div class="price"><?php echo $trabajo['pago']; ?></div>
</div>
</div>
</a>

<?php } ?>

</div>

<script>
function openMenu(){
document.getElementById("sideMenu").classList.add("active");
}

function closeMenu(){
document.getElementById("sideMenu").classList.remove("active");
}
</script>

</body>
</html>