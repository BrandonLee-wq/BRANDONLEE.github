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

$id = $_GET['id'] ?? 1;

$stmtUser = $conn->prepare("SELECT nombre, correo, foto FROM usuarios WHERE id=?");
$stmtUser->bind_param("i", $_SESSION['usuario_id']);
$stmtUser->execute();
$userData = $stmtUser->get_result()->fetch_assoc();

$trabajosDemo = [

1 => [
"titulo"=>"Reparación de fugas",
"ubicacion"=>"Veracruz, Boca del Río",
"desc"=>"Se necesita reparar una fuga de agua en una casa particular. Se requiere experiencia básica en plomería.",
"precio"=>"$500 MXN",
"img"=>"img/plomero.jpg"
],

2 => [
"titulo"=>"Pasear perros",
"ubicacion"=>"Veracruz, Boca del Río",
"desc"=>"Se busca persona responsable para pasear dos perros por la tarde durante una hora.",
"precio"=>"$500 MXN",
"img"=>"img/perros.jpg"
],

3 => [
"titulo"=>"Cuidador de plantas",
"ubicacion"=>"Veracruz, Boca del Río",
"desc"=>"Se requiere apoyo para cuidar plantas y regarlas durante algunos días.",
"precio"=>"$300 MXN",
"img"=>"img/plantas.jpg"
],

4 => [
"titulo"=>"Pintar una reja",
"ubicacion"=>"Veracruz, Boca del Río",
"desc"=>"Se necesita pintar una reja exterior color negro. Materiales incluidos.",
"precio"=>"$1000 MXN",
"img"=>"img/pintor.jpg"
]

];

$esDB = false;
$galeria = [];
$comentarios = [];
$chatHabilitado = false;
$chatMensajes = [];
$receptorChat = 0;

if(strpos($id, "db_") === 0){

    $realId = (int) str_replace("db_", "", $id);

    $stmt = $conn->prepare("SELECT * FROM trabajos WHERE id=?");
    $stmt->bind_param("i", $realId);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res && $res->num_rows > 0){

        $trabajo = $res->fetch_assoc();
        $esDB = true;

        $galeria[] = $trabajo['imagen'];

        $stmtImgs = $conn->prepare("
            SELECT imagen
            FROM trabajo_imagenes
            WHERE trabajo_id=?
        ");
        $stmtImgs->bind_param("i", $realId);
        $stmtImgs->execute();
        $imgs = $stmtImgs->get_result();

        while($img = $imgs->fetch_assoc()){
            $galeria[] = $img['imagen'];
        }

        $stmtResenas = $conn->prepare("
    SELECT
    r.calificacion,
    r.comentario,
    autor.id as autor_id,
    autor.nombre,
    autor.foto
    FROM resenas r
    INNER JOIN usuarios autor ON autor.id = r.trabajador_id
    WHERE r.cliente_id=?
      AND r.autor_tipo='trabajador'
    ORDER BY r.fecha DESC
");

$stmtResenas->bind_param("i", $trabajo['usuario_id']);
$stmtResenas->execute();
$resenasDB = $stmtResenas->get_result();

while($r = $resenasDB->fetch_assoc()){
    $comentarios[] = $r;
}

    } else {

        die("Trabajo no encontrado.");

    }

}else{
    $trabajo = $trabajosDemo[$id];
    $galeria[] = $trabajo['img'];
}

if(isset($_POST['guardar'])){

    $trabajoId = $esDB ? $realId : $id;

    $check = $conn->prepare("
        SELECT id FROM guardados
        WHERE usuario_id=? AND trabajo_id=?
    ");
    $check->bind_param("ii", $_SESSION['usuario_id'], $trabajoId);
    $check->execute();

    if($check->get_result()->num_rows == 0){

        $stmt = $conn->prepare("
            INSERT INTO guardados (usuario_id, trabajo_id)
            VALUES (?,?)
        ");
        $stmt->bind_param("ii", $_SESSION['usuario_id'], $trabajoId);
        $stmt->execute();

        echo "<script>alert('Trabajo guardado ⭐');</script>";
    }
}

if(isset($_POST['aceptar'])){

    $trabajoId = $esDB ? $realId : $id;

    $check = $conn->prepare("
        SELECT id FROM aceptados
        WHERE usuario_id=? AND trabajo_id=?
    ");
    $check->bind_param("ii", $_SESSION['usuario_id'], $trabajoId);
    $check->execute();

    if($check->get_result()->num_rows == 0){

        $stmt = $conn->prepare("
            INSERT INTO aceptados (usuario_id, trabajo_id)
            VALUES (?,?)
        ");
        $stmt->bind_param("ii", $_SESSION['usuario_id'], $trabajoId);
        $stmt->execute();

        echo "<script>alert('Trabajo aceptado ✅');</script>";
    }

    if($esDB){

    $trabajoId = $realId;

    $stmtAceptado = $conn->prepare("
        SELECT usuario_id
        FROM aceptados
        WHERE trabajo_id=? AND usuario_id=?
    ");
    $stmtAceptado->bind_param("ii", $trabajoId, $_SESSION['usuario_id']);
    $stmtAceptado->execute();

    if($stmtAceptado->get_result()->num_rows > 0){

        $chatHabilitado = true;
        $receptorChat = $trabajo['usuario_id'];

        if(isset($_POST['enviar_mensaje'])){

            $mensaje = trim($_POST['mensaje_chat']);

            if($mensaje != ""){

                $stmtMsg = $conn->prepare("
                    INSERT INTO mensajes
                    (trabajo_id, emisor_id, receptor_id, mensaje)
                    VALUES (?, ?, ?, ?)
                ");

                $stmtMsg->bind_param(
                    "iiis",
                    $trabajoId,
                    $_SESSION['usuario_id'],
                    $receptorChat,
                    $mensaje
                );

                $stmtMsg->execute();

                header("Location: trabajo.php?id=db_".$trabajoId);
                exit();
            }
        }

        $stmtHistorial = $conn->prepare("
            SELECT m.*, u.nombre
            FROM mensajes m
            INNER JOIN usuarios u ON u.id = m.emisor_id
            WHERE trabajo_id=?
            ORDER BY fecha ASC
        ");

        $stmtHistorial->bind_param("i", $trabajoId);
        $stmtHistorial->execute();
        $chatMensajes = $stmtHistorial->get_result();
    }
}
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Detalle trabajo</title>
<link rel="stylesheet" href="css/style.css">

<style>

.menu-toggle{
font-size:34px;
cursor:pointer;
font-weight:900;
color:#2563eb;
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

.side-menu a{
text-decoration:none;
padding:15px;
background:#eef2f7;
border-radius:14px;
font-weight:800;
color:#111827;
}

.market-wrap{
max-width:1400px;
margin:40px auto;
padding:0 30px;
display:grid;
grid-template-columns:2fr 1fr;
gap:30px;
align-items:start;
}

.gallery-box,
.sidebar-box{
background:white;
border-radius:22px;
padding:25px;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.marketplace-gallery{
position:relative;
}

.gallery-main{
width:100%;
height:520px;
object-fit:cover;
border-radius:18px;
cursor:pointer;
}

.gallery-arrow{
position:absolute;
top:50%;
transform:translateY(-50%);
background:rgba(0,0,0,0.55);
color:white;
border:none;
width:54px;
height:54px;
border-radius:50%;
font-size:28px;
cursor:pointer;
}

.left{
left:20px;
}

.right{
right:20px;
}

.gallery-dots{
display:flex;
justify-content:center;
gap:10px;
margin-top:18px;
}

.dot{
width:14px;
height:14px;
border-radius:50%;
background:#cbd5e1;
cursor:pointer;
}

.active-dot{
background:#2563eb;
}

.job-title{
font-size:44px;
font-weight:900;
margin:20px 0 10px;
}

.job-location{
font-size:20px;
color:#6b7280;
margin-bottom:20px;
}

.job-desc{
font-size:18px;
line-height:1.7;
}

.zoom-modal{
display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.9);
z-index:99999;
justify-content:center;
align-items:center;
}

.zoom-modal img{
max-width:90%;
max-height:90%;
border-radius:20px;
}
.zoom-close{
position:absolute;
top:30px;
right:40px;
font-size:46px;
color:white;
cursor:pointer;
font-weight:900;
}

.price-box{
font-size:42px;
font-weight:900;
color:#2563eb;
margin-bottom:20px;
}

.action-btn{
width:100%;
padding:16px;
border:none;
border-radius:14px;
font-size:18px;
font-weight:900;
cursor:pointer;
margin-bottom:14px;
color:white;
}

.save-btn{
background:#2563eb;
}

.accept-btn{
background:#16a34a;
}

.chat-box{
margin-top:25px;
border-radius:18px;
overflow:hidden;
border:1px solid #e5e7eb;
display:flex;
flex-direction:column;
height:420px;
background:white;
}

.chat-header{
background:#2563eb;
color:white;
padding:15px;
font-weight:900;
flex-shrink:0;
}

.chat-messages{
flex:1;
padding:15px;
overflow-y:auto;
background:#f8fafc;
min-height:0;
}

.message{
margin-bottom:14px;
display:flex;
}

.message.me{
justify-content:flex-end;
}

.msg-text{
padding:12px 16px;
border-radius:16px;
max-width:75%;
}

.message.other .msg-text{
background:white;
}

.message.me .msg-text{
background:#2563eb;
color:white;
}

.chat-input{
display:flex;
border-top:1px solid #e5e7eb;
width:100%;
}

.chat-input input{
flex:1;
padding:14px;
border:none;
outline:none;
font-size:15px;
background:white;
}

.chat-input button{
background:#2563eb;
color:white;
border:none;
padding:14px 20px;
cursor:pointer;
font-weight:800;
flex-shrink:0;
}

.reviews-box{
margin-top:30px;
background:white;
padding:25px;
border-radius:22px;
box-shadow:0 10px 20px rgba(0,0,0,0.08);
}

.review{
display:flex;
align-items:center;
gap:16px;
}

.review img{
width:58px;
height:58px;
border-radius:50%;
object-fit:cover;
}

.review:last-child{
border-bottom:none;
}

@media(max-width:980px){
.market-wrap{
grid-template-columns:1fr;
}
.gallery-main{
height:360px;
}
}

</style>
</head>

<body>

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
<a href="perfil.php">👤 Mi perfil</a>
<a href="mis-trabajos.php">⭐ Mis trabajos</a>
<a href="logout.php">🚪 Cerrar sesión</a>
</div>

<div class="zoom-modal" id="zoomModal">
<div class="zoom-close" onclick="closeZoom()">✕</div>
<img id="zoomImg">
</div>

<div class="market-wrap">

<div>

<div class="gallery-box">

<div class="marketplace-gallery">

<button class="gallery-arrow left" onclick="prevImage()">❮</button>

<img
src="<?php echo $galeria[0]; ?>"
id="mainImage"
class="gallery-main"
onclick="openZoom()"
>

<button class="gallery-arrow right" onclick="nextImage()">❯</button>

<div class="gallery-dots">
<?php foreach($galeria as $index => $img){ ?>
<span
class="dot <?php echo $index == 0 ? 'active-dot' : ''; ?>"
onclick="goToImage(<?php echo $index; ?>)"
></span>
<?php } ?>
</div>

</div>

<h1 class="job-title"><?php echo $trabajo['titulo']; ?></h1>

<div class="job-location">
📍 <?php echo $trabajo['ubicacion']; ?>
</div>

<div class="job-desc">
<?php echo $esDB ? $trabajo['descripcion'] : $trabajo['desc']; ?>
</div>

</div>

<div class="reviews-box">

<h2>Comentarios</h2>

<?php if(count($comentarios) > 0){ ?>

<?php foreach($comentarios as $comentario){ ?>

<div class="review">

<?php if(!empty($comentario['foto'])){ ?>
<img src="<?php echo $comentario['foto']; ?>">
<?php } else { ?>
<div class="profile-placeholder">
<?php echo strtoupper(substr($comentario['nombre'],0,1)); ?>
</div>
<?php } ?>

<div>
<h4>
<a
href="perfil-publico.php?id=<?php echo $comentario['autor_id']; ?>"
style="text-decoration:none;color:inherit;"
>
<?php echo htmlspecialchars($comentario['nombre']); ?>
</a>
</h4>
<div><?php echo str_repeat("⭐", $comentario['calificacion']); ?></div>
<p><?php echo $comentario['comentario']; ?></p>
</div>

</div>

<?php } ?>

<?php } else { ?>

<p>Aún no hay reseñas para este trabajo.</p>

<?php } ?>

</div>

</div>

<div class="sidebar-box">

<div class="price-box">
<?php echo $esDB ? $trabajo['pago'] : $trabajo['precio']; ?>
</div>

<form method="POST">
<button class="action-btn save-btn" name="guardar">
Guardar ⭐
</button>

<button class="action-btn accept-btn" name="aceptar">
Aceptar trabajo ✅
</button>
</form>

<div class="chat-box">

<div class="chat-header">
<?php echo $chatHabilitado ? "Chat con cliente" : "Chat bloqueado"; ?>
</div>

<div class="chat-messages" id="chat">

<?php if($chatHabilitado){ ?>

<?php while($msg = $chatMensajes->fetch_assoc()){ ?>

<div class="message <?php echo$msg['usuario_id'] == $_SESSION['usuario_id'] ? 'me' : 'other'; ?>">
<div class="msg-text">
<strong>
<a
href="perfil-publico.php?id=<?php echo $msg['usuario_id']; ?>"
style="color:inherit;text-decoration:none;"
>
<?php echo htmlspecialchars($msg['nombre']); ?>
</a>:
</strong>><br>
<?php echo htmlspecialchars($msg['mensaje']); ?>
</div>
</div>

<?php } ?>

<?php } else { ?>

<div class="message other">
<div class="msg-text">
Acepta el trabajo para desbloquear el chat 💬
</div>
</div>

<?php } ?>

</div>

<?php if($chatHabilitado){ ?>
<form method="POST" class="chat-input">
<input
type="text"
name="mensaje_chat"
placeholder="Escribe tu mensaje..."
required
>
<button type="submit" name="enviar_mensaje">
Enviar
</button>
</form>

<?php } ?>

</div>

<div class="chat-input">
<input type="text" id="msg" placeholder="Escribe tu mensaje...">
<button onclick="sendMessage()" type="button">Enviar</button>
</div>

</div>

</div>

</div>

<script>

let galleryImages = <?php echo json_encode($galeria); ?>;
let currentImage = 0;

function updateGallery(){
document.getElementById("mainImage").src = galleryImages[currentImage];

document.querySelectorAll(".dot").forEach((dot,index)=>{
dot.classList.remove("active-dot");

if(index === currentImage){
dot.classList.add("active-dot");
}
});
}

function prevImage(){
currentImage--;
if(currentImage < 0){
currentImage = galleryImages.length - 1;
}
updateGallery();
}

function nextImage(){
currentImage++;
if(currentImage >= galleryImages.length){
currentImage = 0;
}
updateGallery();
}

function goToImage(index){
currentImage = index;
updateGallery();
}

function openZoom(){
document.getElementById("zoomImg").src = galleryImages[currentImage];
document.getElementById("zoomModal").style.display = "flex";
}

function closeZoom(){
document.getElementById("zoomModal").style.display = "none";
}

function openMenu(){
document.getElementById("sideMenu").classList.add("active");
}

function sendMessage(){

let input = document.getElementById("msg");
let originalText = input.value;
let text = originalText.toLowerCase().trim();

if(text == "") return;

let chat = document.getElementById("chat");

chat.innerHTML += `
<div class="message me">
<div class="msg-text">${originalText}</div>
</div>
`;

input.value = "";

let respuesta = "Perfecto 👍 te responderé pronto.";

if(
text.includes("precio") ||
text.includes("pago") ||
text.includes("cuanto") ||
text.includes("cuánto") ||
text.includes("coste") ||
text.includes("costo")
){
respuesta = "El pago es <?php echo $esDB ? $trabajo['pago'] : $trabajo['precio']; ?> 💰";
}

else if(
text.includes("ubicacion") ||
text.includes("ubicación") ||
text.includes("donde") ||
text.includes("dónde") ||
text.includes("direccion") ||
text.includes("dirección")
){
respuesta = "La ubicación es <?php echo $trabajo['ubicacion']; ?> 📍";
}

else if(
text.includes("descripcion") ||
text.includes("detalle") ||
text.includes("detalles") ||
text.includes("trabajo") ||
text.includes("explica")
){
respuesta = "<?php echo addslashes($esDB ? $trabajo['descripcion'] : $trabajo['desc']); ?>";
}

else if(
text.includes("material") ||
text.includes("materiales") ||
text.includes("herramienta") ||
text.includes("herramientas")
){
respuesta = "Consulta con el cliente si incluye materiales o herramientas 🛠️";
}

else if(
text.includes("horario") ||
text.includes("hora") ||
text.includes("cuando") ||
text.includes("cuándo") ||
text.includes("tiempo")
){
respuesta = "El horario se acuerda con el cliente ⏰";
}

else if(
text.includes("experiencia") ||
text.includes("requisito") ||
text.includes("requisitos")
){
respuesta = "Tener experiencia relacionada puede ayudarte a conseguir el trabajo 💼";
}

else if(
text.includes("contacto") ||
text.includes("telefono") ||
text.includes("teléfono") ||
text.includes("numero") ||
text.includes("número")
){
respuesta = "Acepta el trabajo para obtener contacto con el cliente 📞";
}

else if(
text.includes("aceptar")
){
respuesta = "Presiona el botón 'Aceptar trabajo ✅' para tomar esta chamba.";
}

else if(
text.includes("guardar")
){
respuesta = "Puedes guardar esta chamba con el botón 'Guardar ⭐'.";
}

else if(
text.includes("hola") ||
text.includes("hey") ||
text.includes("buenas")
){
respuesta = "Hola 👋 puedo ayudarte con dudas sobre esta chamba.";
}

else if(
text.includes("gracias")
){
respuesta = "¡De nada! 😎";
}

setTimeout(()=>{

chat.innerHTML += `
<div class="message other">
<div class="msg-text">${respuesta}</div>
</div>
`;

chat.scrollTop = chat.scrollHeight;

},700);
}

</script>

</body>
</html>