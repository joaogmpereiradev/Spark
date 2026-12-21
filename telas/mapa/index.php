<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/csrf.php';
spark_iniciar_sessao();
$spark_usuario_id = isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : 0;
$spark_maps_configured = GOOGLE_MAPS_API_KEY !== '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <link rel="stylesheet" href="../../assets/css/tokens.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Spark</title>
  <link rel="stylesheet" href="src/styles/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body>

<div id="map"></div>

<?php if (!$spark_maps_configured): ?>
<div role="alert" style="position: fixed; top: 12px; left: 50%; transform: translateX(-50%); z-index: 200; background: #fff3cd; color: #664d03; border: 1px solid #ffecb5; padding: 10px 16px; border-radius: 8px; max-width: 90%; font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
  Google Maps não configurado. Defina <code>SPARK_GOOGLE_MAPS_KEY</code> no ambiente ou crie <code>config.local.php</code> a partir de <code>config.local.example.php</code>.
</div>
<?php endif; ?>

<div class="search-and-filter-container">
  <div class="w-full flex gap-2 items-center">
  <div class="flex-grow">
    <input id="pac-input" type="text" placeholder="Buscar parques..." aria-label="Buscar parques"
      class="w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring focus:ring-blue-300">
  </div>

  <button id="filter-menu-button"
      class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg shadow-sm hover:bg-gray-300 focus:outline-none focus:ring focus:ring-blue-300">
    Filtro
  </button>
  </div>

  <div id="filter-menu" class="filter-menu-hidden p-2">
    <label for="radiusInput">Distância (km): <span id="radiusValue">5</span></label>
    <input id="radiusInput" type="range" min="1" max="20" value="5"
        class="w-full accent-lime-600 bg-stone-100"
        oninput="document.getElementById('radiusValue').innerText = this.value">
    <button id="apply-filter-button" class="apply-button">Aplicar</button>
  </div>
</div>


<div id="park-details" class="fixed bottom-0 font-sans w-full z-50" style="display: none;"></div>

<nav class="bottombar">
  <button class="nav-btn" onclick="window.location.href='../perfil/perfil.php'" aria-label="Perfil e amigos">
  <i class="fa-solid fa-users"></i>
  </button>
  <button class="nav-btn" onclick="window.location.href='../atividades/atividades.php'" aria-label="Atividades">
  <i class="fa-solid fa-person-walking"></i>
  </button>
  <button class="nav-btn" onclick="window.location.href='../principal/telaprincipal.php'" aria-label="Início">
  <i class="fa-solid fa-house"></i>
  </button>
  <button class="nav-btn active" aria-label="Mapa" aria-current="page" onclick="window.location.href='index.php'">
  <svg version="1.0" xmlns="http://www.w3.org/2000/svg"
  width="28px" height="28px" viewBox="0 0 512.000000 512.000000"
  preserveAspectRatio="xMidYMid meet">

  <g transform="translate(0.000000,512.000000) scale(0.100000,-0.100000)"
  fill="#ffffff" stroke="none">
  <path d="M3880 5114 c-253 -46 -368 -91 -527 -203 -320 -226 -515 -647 -464
  -1002 50 -348 378 -896 903 -1510 135 -159 185 -185 274 -143 54 26 304 324
  523 624 372 510 549 910 528 1190 -40 510 -395 920 -892 1025 -77 17 -294 28
  -345 19z m221 -648 c94 -20 164 -59 236 -132 188 -187 187 -481 -1 -670 -189
  -189 -483 -189 -672 0 -188 189 -189 483 -1 670 121 122 271 167 438 132z"/>
  <path d="M836 3535 c-543 -218 -767 -312 -788 -332 -15 -15 -33 -44 -38 -64
  -7 -24 -9 -566 -8 -1535 l3 -1499 24 -34 c26 -36 90 -70 133 -71 15 0 345 127
  733 282 l705 282 0 1638 c0 901 -1 1638 -2 1638 -2 -1 -345 -138 -762 -305z"/>
  <path d="M1920 2202 l0 -1638 640 -256 640 -256 0 1285 0 1284 -69 98 c-185
  261 -346 534 -431 731 l-41 95 -337 134 c-185 74 -352 141 -369 148 l-33 13 0
  -1638z"/>
  <path d="M5076 3029 c-192 -313 -602 -845 -766 -993 -95 -86 -248 -129 -382
  -108 -122 18 -201 65 -312 185 l-96 102 0 -1107 0 -1108 48 19 c26 10 370 148
  764 306 791 316 770 305 783 397 3 24 4 567 3 1207 l-3 1164 -39 -64z"/>
  </g>
  </svg>
  </button>
  <button class="nav-btn" onclick="window.location.href='../usuario/teladeusuario.php'" aria-label="Minha conta">
  <i class="fa-solid fa-user"></i>
  </button>
</nav>

<script>
window.SPARK_CURRENT_USER_ID = <?php echo (int) $spark_usuario_id; ?>;
</script>
<script src="../../assets/js/csrf.js"></script>
<script src="../../assets/js/denuncias.js"></script>
<script type="module" src="src/javascript/script.js"></script>
<?php if ($spark_maps_configured): ?>
<script
  src="https://maps.googleapis.com/maps/api/js?key=<?php echo urlencode(GOOGLE_MAPS_API_KEY); ?>&libraries=places&callback=initMap"
  async
  defer>
</script>
<?php endif; ?>
</body>


</html>


