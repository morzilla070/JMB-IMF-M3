<?php

require_once("../include/users.php");
require_once("../include/pictures.php");
require_once("../include/html_functions.php");
require_once("../include/functions.php");

session_start();
require_login();

$user = Users::current_user();

$file_uploaded = False;
if (isset($_POST['tag']) && isset($_POST['name']) && isset($_FILES['pic']) && isset($_POST['price']) && isset($_POST['title']))
{
   if ($_POST['tag'] == "" || $_POST['name'] == "" || $_POST['price'] == "" || $_POST['title'] == "")
   {
      $flash['error'] = "Must include all fields";
   }
   else
   {
      // === CORRECCIÓN: SUBIDA DE FICHEROS SIN CONTROL ===
      // 1) Lista blanca de extensiones de imagen permitidas
      $permitidas = array('jpg', 'jpeg', 'png', 'gif');
      $ext = strtolower(pathinfo($_FILES['pic']['name'], PATHINFO_EXTENSION));

      if (!in_array($ext, $permitidas))
      {
         $flash['error'] = "Tipo de fichero no permitido. Solo se admiten imagenes (jpg, jpeg, png, gif).";
      }
      // 2) Comprobar que el contenido es realmente una imagen
      else if (getimagesize($_FILES['pic']['tmp_name']) === False)
      {
         $flash['error'] = "El fichero subido no es una imagen valida.";
      }
      else
      {
         // 3) Sanear el tag (solo alfanumerico, guion y guion bajo): evita el path traversal
         $tag = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['tag']);
         // 4) Nombre de fichero generado en el servidor, con la extension ya validada
         $name = uniqid('img_', true) . '.' . $ext;

         if (!file_exists("../upload/{$tag}/"))
         {
            mkdir("../upload/{$tag}", 0755, True);
         }
         $filename = "../upload/{$tag}/{$name}";
         $relfilename = "{$tag}/{$name}";
         if ($_POST['price'] < 0)
         {
            $_POST['price'] = abs($_POST['price']);
         }
         if (file_exists($filename))
         {
            $new_name = tempnam("../upload", $filename);
            move_uploaded_file($_FILES['pic']['tmp_name'], $new_name);
            $id = Pictures::add_conflict($filename, $new_name, $tag, $_POST['title'], $_POST['price'], $user['id']);
            http_redirect(Pictures::$CONFLICT_URL . "?conflictid={$id}");
         }
         else
         {
            if (move_uploaded_file($_FILES['pic']['tmp_name'], $filename))
            {
               if ($id = Pictures::create_picture($_POST['title'], 128, 128, $tag, $relfilename, $_POST['price'], $user['id']))
               {
                  $main = ".550.jpg";
                  $side = ".128.jpg";
                  $thumb= ".128_128.jpg";
                  Pictures::resize_image($filename, $filename . $main, 550, 10000000);
                  Pictures::resize_image($filename, $filename . $side, 128, 10000000);
                  Pictures::resize_image($filename, $filename . $thumb, 128, 128);

                  http_redirect(Pictures::$VIEW_PIC_URL . "?picid={$id}");
                  $file_uploaded = True;
               }
               else
               {
                  $flash['error'] = "Couldn't create your picture, something wrong with the database";
               }
            }
            else
            {
               $flash['error'] = "Couldn't move picture";
            }
         }
      }
   }
}


if (!$file_uploaded)
{

   our_header("upload");
?>
<div class="column prepend-1 span-24 first last" >

<h2> Upload a Picture! </h2>
<?php error_message(); ?>
<table style="width:320px">
  <form enctype="multipart/form-data" action="<?=h( $_SERVER['PHP_SELF'] )?>" method="POST">
  <input type="hidden" name="MAX_FILE_SIZE" value="10485760" />
       <tr><td>Tag :</td><td><input type="text" name="tag" style="" /></td></tr>
       <tr><td>File Name :</td><td>  <input type="text" name="name" /></td></tr>
       <tr><td>Title :</td><td> <input type="text" name="title" /></td></tr>
       <tr><td>Price :</td><td>  <input type="text" name="price" /></td></tr>
       <tr><td>File :</td><td>  <input type="file" name="pic" /></td></tr>
       <tr><td><input type="submit" value="Upload File" /></td><td></td></tr>       
</form>
</table>

</div>
<?php
    our_footer();
}
?>