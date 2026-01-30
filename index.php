<?php
// --- CONFIGURACIÓN DE ERRORES ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// 1. FUNCIÓN OPENAI
function llamarOpenAI($historial, $apiKey) {
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $data = [
        'model' => 'gpt-4o', 
        'messages' => $historial,
        'temperature' => 0.7
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: ' . 'Bearer ' . $apiKey
    ]);
    
    // Desactivar SSL para local (XAMPP)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $resultado = curl_exec($ch);
    $errorCurl = curl_error($ch);
    curl_close($ch);
    
    if ($errorCurl) throw new Exception('Error cURL: ' . $errorCurl);
    
    $respuestaJson = json_decode($resultado, true);
    
    if (isset($respuestaJson['error'])) {
        throw new Exception('API Error: ' . $respuestaJson['error']['message']);
    }

    return $respuestaJson['choices'][0]['message']['content'] ?? "Ez dut ezer ulertu.";
}

// 2. LÓGICA
if (isset($_POST['modu_ajax']) && !empty($_POST['testua'])) {
    $testua = $_POST['testua'];
    $htmlErantzuna = "";

    try {
        // --- AQUÍ LEE LA VARIABLE DE WINDOWS ---
        $apiKey = getenv('OPENAI_API_KEY');

        // Si getenv falla, buscamos en $_SERVER (a veces pasa en Windows)
        if (!$apiKey) {
            $apiKey = $_SERVER['OPENAI_API_KEY'] ?? $_ENV['OPENAI_API_KEY'] ?? null;
        }
        
        if (empty($apiKey)) {
            throw new Exception("No se encontró la variable OPENAI_API_KEY en Windows. ¿Reiniciaste Apache?");
        }

        if (!isset($_SESSION['historial'])) {
            $_SESSION['historial'] = [['role' => 'system', 'content' => 'Zara laguntzaile erabilgarria.']];
        }

        $_SESSION['historial'][] = ['role' => 'user', 'content' => $testua];
        $htmlErantzuna .= '<div class="mezua erabiltzailea"><div class="burbuila">' . nl2br(htmlspecialchars($testua)) . '</div></div>';

        $emaitzaBot = llamarOpenAI($_SESSION['historial'], $apiKey);
        $_SESSION['historial'][] = ['role' => 'assistant', 'content' => $emaitzaBot];
        $htmlErantzuna .= '<div class="mezua bota"><div class="burbuila">' . nl2br(htmlspecialchars($emaitzaBot)) . '</div></div>';

    } catch (Exception $e) {
        $htmlErantzuna .= '<div class="mezua bota"><div class="burbuila" style="background:#ffcccc; color:red;">Error: ' . $e->getMessage() . '</div></div>';
    }

    echo $htmlErantzuna;
    exit;
}

// 3. LIMPIEZA
if (isset($_POST['garbitu'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}
if (!isset($_SESSION['historial'])) {
    $_SESSION['historial'] = [['role' => 'system', 'content' => 'Zara laguntzaile erabilgarria.']];
}
?>

<!DOCTYPE html>
<html lang="eu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Txatbota Windows Env</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .main-container { width: 100%; max-width: 500px; background: #fff; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); overflow: hidden; display: flex; flex-direction: column; height: 85vh; }
        .header { background: #fff; padding: 15px; text-align: center; border-bottom: 1px solid #eee; display: flex; justify-content: center; gap: 10px; color: #007bff; font-size: 20px; font-weight: bold; }
        #txat-edukia { flex: 1; background-color: #37474F; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px; }
        .mezua { display: flex; width: 100%; }
        .burbuila { max-width: 75%; padding: 10px 15px; border-radius: 15px; font-size: 15px; word-wrap: break-word; }
        .bota { justify-content: flex-start; }
        .bota .burbuila { background: #f1f1f1; color: #333; border-top-left-radius: 2px; }
        .erabiltzailea { justify-content: flex-end; }
        .erabiltzailea .burbuila { background: #007bff; color: white; border-top-right-radius: 2px; }
        .input-area { background: #fff; padding: 15px; border-top: 1px solid #ddd; display: flex; gap: 10px; }
        input[type="text"] { flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 25px; outline: none; background: #f9f9f9; }
        button.bidali-btn { background: #007bff; color: white; border: none; width: 45px; height: 45px; border-radius: 50%; cursor: pointer; }
        .footer-tools { text-align: center; background: #fff; padding-bottom: 8px; }
        .garbitu-btn { background: none; border: none; color: #888; cursor: pointer; text-decoration: underline; font-size: 11px; }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="header"><i class="fas fa-robot"></i> <span>Txatbota</span></div>
        <div id="txat-edukia">
            <?php if (isset($_SESSION['historial'])): ?>
                <?php foreach ($_SESSION['historial'] as $mezua): ?>
                    <?php if ($mezua['role'] === 'system') continue; ?>
                    <div class="mezua <?php echo ($mezua['role'] === 'user') ? 'erabiltzailea' : 'bota'; ?>">
                        <div class="burbuila"><?php echo nl2br(htmlspecialchars($mezua['content'])); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <form class="input-area" onsubmit="event.preventDefault(); bidaliMezua();">
            <input type="text" id="mezu-testua" placeholder="Idatzi hemen..." autocomplete="off" required>
            <button type="button" class="bidali-btn" onclick="bidaliMezua()"><i class="fas fa-paper-plane"></i></button>
        </form>
        <form method="POST" class="footer-tools"><button type="submit" name="garbitu" class="garbitu-btn">Garbitu Txata</button></form>
    </div>
    <script>
    function bidaliMezua() {
        var input = document.getElementById("mezu-testua");
        var texto = input.value.trim();
        if (!texto) return;
        input.disabled = true;
        var chat = document.getElementById("txat-edukia");
        var xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
            if (this.readyState == 4) {
                input.disabled = false;
                input.focus();
                if (this.status == 200) {
                    chat.innerHTML += this.responseText;
                    input.value = "";
                    chat.scrollTop = chat.scrollHeight;
                } else { alert("Errorea konexioan."); }
            }
        };
        xhttp.open("POST", "index.php", true);
        xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        xhttp.send("testua=" + encodeURIComponent(texto) + "&modu_ajax=1");
    }
    window.onload = function() { document.getElementById("txat-edukia").scrollTop = document.getElementById("txat-edukia").scrollHeight; };
    </script>
</body>
</html>