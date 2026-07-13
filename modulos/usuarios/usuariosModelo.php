<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once($_SERVER['DOCUMENT_ROOT'].'/mi_proyecto/tools/mypathdb.php');

$option = $_GET['option'] ?? '';


function esRolMedico($conn, $rolid){

    $sql = "SELECT nombre
            FROM roles
            WHERE id = $rolid
            LIMIT 1";

    $q = mysqli_query($conn,$sql);

    if($q && mysqli_num_rows($q)>0){

        $row = mysqli_fetch_assoc($q);

        $rol = mb_strtolower(trim($row["nombre"]),"UTF-8");

        return ($rol=="medico" || $rol=="médico");

    }

    return false;

}



if ($option == "incluir") {

    $nombre          = trim($_POST['nombre'] ?? '');
    $direccion       = trim($_POST['direccion'] ?? '');
    $telefono        = trim($_POST['telefono'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $password        = trim($_POST['password'] ?? '');
    $rolid           = intval($_POST['rolid'] ?? 0);
    $id_especialidad = intval($_POST['id_especialidad'] ?? 0);
    $status          = intval($_POST['status'] ?? 1);

    if (!preg_match('/^[a-zA-ZñÑáéíóúü ]+$/', $nombre)) {

        echo json_encode([
            "error"=>"3"
        ]);

        exit;

    }

    if(
        $nombre=="" ||
        $direccion=="" ||
        $telefono=="" ||
        $email=="" ||
        $password=="" ||
        $rolid==0
    ){

        echo json_encode([
            "error"=>"3"
        ]);

        exit;

    }

    if(!filter_var($email,FILTER_VALIDATE_EMAIL)){

        echo json_encode([
            "error"=>"3"
        ]);

        exit;

    }

    $verificar = mysqli_query(
        $conn,
        "SELECT id
         FROM usuarios
         WHERE email='$email'
         LIMIT 1"
    );

    if(mysqli_num_rows($verificar)>0){

        echo json_encode([
            "error"=>"1"
        ]);

        exit;

    }

    $esMedico = esRolMedico($conn,$rolid);

    if($esMedico){

        if($id_especialidad<=0){

            echo json_encode([
                "error"=>"5"
            ]);

            exit;

        }

        $valorEspecialidad = $id_especialidad;

    }else{

        $valorEspecialidad = "NULL";

    }

    $password_encriptado = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $nombre    = mysqli_real_escape_string($conn,$nombre);
    $direccion = mysqli_real_escape_string($conn,$direccion);
    $telefono  = mysqli_real_escape_string($conn,$telefono);
    $email     = mysqli_real_escape_string($conn,$email);

    $sql = "INSERT INTO usuarios
            (
                nombre,
                direccion,
                telefono,
                email,
                password,
                rolid,
                id_especialidad,
                fecha,
                status
            )
            VALUES
            (
                '$nombre',
                '$direccion',
                '$telefono',
                '$email',
                '$password_encriptado',
                '$rolid',
                $valorEspecialidad,
                NOW(),
                '$status'
            )";

    if(mysqli_query($conn,$sql)){

        echo json_encode([
            "exito"=>"1"
        ]);

    }else{

        echo json_encode([
            "error"=>"4",
            "mensaje"=>mysqli_error($conn)
        ]);

    }

    exit;

}

if ($option == "consultar") {

    $clave = intval($_GET['id'] ?? 0);

    $sql = "SELECT *
            FROM usuarios
            WHERE id = $clave";

    $resultado = mysqli_query($conn,$sql);

    if(mysqli_num_rows($resultado)==0){

        echo json_encode([
            "error"=>"2"
        ]);

        exit;

    }

    $data = mysqli_fetch_assoc($resultado);

    if($data["status"]==2){

        echo json_encode([
            "error"=>"1"
        ]);

        exit;

    }

    echo json_encode([

        "exito"=>"1",

        "id"=>$data["id"],

        "nombre"=>$data["nombre"],

        "direccion"=>$data["direccion"],

        "telefono"=>$data["telefono"],

        "email"=>$data["email"],

        "rolid"=>$data["rolid"],

        "id_especialidad"=>$data["id_especialidad"],

        "fecha"=>$data["fecha"],

        "status"=>$data["status"]

    ]);

    exit;

}




if ($option == "modificarConsultar") {

    $clave = intval($_GET['id'] ?? 0);

    $sql = "SELECT *
            FROM usuarios
            WHERE id = $clave";

    $resultado = mysqli_query($conn,$sql);

    if(mysqli_num_rows($resultado)==0){

        echo json_encode([
            "error"=>"2"
        ]);

        exit;

    }

    $data = mysqli_fetch_assoc($resultado);

    echo json_encode([

        "exito"=>"1",

        "id"=>$data["id"],

        "nombre"=>$data["nombre"],

        "direccion"=>$data["direccion"],

        "telefono"=>$data["telefono"],

        "email"=>$data["email"],

        "rolid"=>$data["rolid"],

        "id_especialidad"=>$data["id_especialidad"],

        "fecha"=>$data["fecha"],

        "status"=>$data["status"]

    ]);

    exit;

}

if ($option == "modificar") {

    $clave           = intval($_POST['id'] ?? 0);
    $nombre          = trim($_POST['nombre'] ?? '');
    $direccion       = trim($_POST['direccion'] ?? '');
    $telefono        = trim($_POST['telefono'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $rolid           = intval($_POST['rolid'] ?? 0);
    $id_especialidad = intval($_POST['id_especialidad'] ?? 0);
    $status          = intval($_POST['status'] ?? 1);

    /* VALIDAR NOMBRE */
    if (!preg_match('/^[a-zA-ZñÑáéíóúü ]+$/', $nombre)) {

        echo json_encode([
            "error" => "3"
        ]);

        exit;

    }

    /* VALIDAR CAMPOS */
    if (
        $clave <= 0 ||
        $nombre == "" ||
        $direccion == "" ||
        $telefono == "" ||
        $email == "" ||
        $rolid == 0
    ) {

        echo json_encode([
            "error" => "3"
        ]);

        exit;

    }

    /* VALIDAR EMAIL */
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        echo json_encode([
            "error" => "3"
        ]);

        exit;

    }

    /* VERIFICAR USUARIO */
    $verificar = mysqli_query(
        $conn,
        "SELECT id
         FROM usuarios
         WHERE id = $clave"
    );

    if (mysqli_num_rows($verificar) == 0) {

        echo json_encode([
            "error" => "2"
        ]);

        exit;

    }

    /* VERIFICAR CORREO DUPLICADO */
    $correo = mysqli_query(
        $conn,
        "SELECT id
         FROM usuarios
         WHERE email = '$email'
         AND id <> $clave"
    );

    if (mysqli_num_rows($correo) > 0) {

        echo json_encode([
            "error" => "1"
        ]);

        exit;

    }

    /* VALIDAR ESPECIALIDAD SI ES MÉDICO */
    $esMedico = esRolMedico($conn, $rolid);

    if ($esMedico) {

        if ($id_especialidad <= 0) {

            echo json_encode([
                "error" => "5"
            ]);

            exit;

        }

        $valorEspecialidad = $id_especialidad;

    } else {

        $valorEspecialidad = "NULL";

    }

    /* ESCAPAR DATOS */
    $nombre    = mysqli_real_escape_string($conn, $nombre);
    $direccion = mysqli_real_escape_string($conn, $direccion);
    $telefono  = mysqli_real_escape_string($conn, $telefono);
    $email     = mysqli_real_escape_string($conn, $email);

    /* UPDATE */
    $sql = "UPDATE usuarios SET

                nombre='$nombre',

                direccion='$direccion',

                telefono='$telefono',

                email='$email',

                rolid='$rolid',

                id_especialidad=$valorEspecialidad,

                status='$status'

            WHERE id=$clave";

    if (mysqli_query($conn, $sql)) {

    

        if ($clave == ($_SESSION['id'] ?? 0)) {

            session_unset();

            session_destroy();

            echo json_encode([

                "exito" => 1,

                "cerrarSesion" => 1,

                "mensaje" =>
                    "Tu rol fue actualizado correctamente. Algunos permisos cambiaron, por lo que es necesario iniciar sesión nuevamente para continuar."

            ]);

        } else {

            echo json_encode([

                "exito" => 1

            ]);

        }

    } else {

        echo json_encode([

            "error" => 4,

            "mensaje" => mysqli_error($conn)

        ]);

    }

    exit;

}

if ($option == "eliminar") {

    $clave = intval($_GET['id'] ?? 0);

    $verificar = mysqli_query(
        $conn,
        "SELECT id
         FROM usuarios
         WHERE id = $clave"
    );

    if (mysqli_num_rows($verificar) == 0) {

        echo json_encode([
            "error" => "1"
        ]);

        exit;

    }

    $sql = "UPDATE usuarios
            SET status = 2
            WHERE id = $clave";

    if (mysqli_query($conn, $sql)) {

        echo json_encode([
            "exito" => "1"
        ]);

    } else {

        echo json_encode([
            "error" => "4",
            "mensaje" => mysqli_error($conn)
        ]);

    }

    exit;

}



echo json_encode([
    "error" => "0",
    "mensaje" => "Opción no válida."
]);

mysqli_close($conn);

?>