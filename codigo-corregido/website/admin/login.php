<?php

require_once("../include/admins.php");
require_once("../include/html_functions.php");
require_once("../include/functions.php");

// BLOQUE PARA BLOQUEO POR INTENTOS FALLIDOS
$MAX_INTENTOS = 5; // Intentos máximos
$BLOQUEO_SEG  = 15 * 60;   // Ventana de 15 minutos (bloqueo y entre intentos)
$ip = mysql_real_escape_string($_SERVER['REMOTE_ADDR']); // IP que intenta login

// ¿Se han enviado usuario y contraseña?
$bad_login = !(isset($_POST['adminname']) && isset($_POST['password']));
$bloqueado = False; // Booleano para bloqueo
$mensaje   = '';    // Mensaje de bloqueo

// 1. Consulta intentos y hora del último intento para la IP actual
$res = mysql_query("SELECT attempts, UNIX_TIMESTAMP(last_attempt) AS t
   FROM login_attempts WHERE ip = '$ip' LIMIT 1;");

// 2. Comprueba la consulta
if ($res && $row = mysql_fetch_assoc($res)){
   // 3. Comprobación de bloqueo
   // 3. ¿Hora actual - hora último intento < 15 mins?
   // 3. ¿Intentos >= max intentos? 
   if ((time() - $row['t']) < $BLOQUEO_SEG && $row['attempts'] >= $MAX_INTENTOS){
      // Bloqueado, bad_login, calcula tiempo restante de bloqueo, especifica mensaje
      $bloqueado = True;
      $bad_login = True;
      $restante  = (int) ceil(($BLOQUEO_SEG - (time() - $row['t'])) / 60);
      $mensaje   = "Demasiados intentos fallidos. Espera unos $restante minutos.";
   }
}

// 4. Si no está bloqueado y las credenciales se han introducido
if (!$bloqueado && isset($_POST['adminname']) && isset($_POST['password'])){
   // Se comprueba si las credenciales correctas
   if ($user = Admins::check_login($_POST['adminname'], $_POST['password'])){
      mysql_query("DELETE FROM login_attempts WHERE ip = '$ip';");   // Acierto: borra contador
      Admins::login_admin($user['id']);
      http_redirect(Admins::$HOME_URL);
   }
   // No son correctas, nuevo contador o suma 1 si ya existía para esa IP
   else{
      mysql_query("INSERT INTO login_attempts (ip, attempts, last_attempt) VALUES ('$ip', 1, NOW())
         ON DUPLICATE KEY UPDATE
            attempts = IF(last_attempt < NOW() - INTERVAL $BLOQUEO_SEG SECOND, 1, attempts + 1),
            last_attempt = NOW();");
      $bad_login = True;
   }
}
// FIN BLOQUE PARA BLOQUEO POR INTENTOS FALLIDOS

// Si bad_login, reenvía formulario y muestra mensaje si se ha declarado
if ($bad_login){
   if ($mensaje) {
      echo '<p style="color:red">' . h($mensaje) . '</p>';
   }
?>

   <h2>Admin Area</h2>
  <form action="<?= Admins::$LOGIN_URL ?>" method="POST">
       Username : <input type="text" name="adminname" /><br>
       Password : <input type="password" name="password" /><br>
       <input type="submit" value="submit" />
   </form>
<?php
}
?>