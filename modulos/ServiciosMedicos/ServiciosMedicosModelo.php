<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once($_SERVER['DOCUMENT_ROOT'].'/mi_proyecto/tools/mypathdb.php');

header('Content-Type: application/json; charset=utf-8');

$option = $_GET['option'] ?? '';

/*INCLUIR SERVICIO MÉDICO*/

if($option=="incluir"){

    $nombre         = trim($_POST['nombre'] ?? '');
    $marca          = trim($_POST['marca'] ?? '');
    $descripcion    = trim($_POST['descripcion'] ?? '');
    $stock          = intval($_POST['stock'] ?? 0);
    $idEspecialidad = intval($_POST['id_especialidad'] ?? 0);
    $status         = intval($_POST['status'] ?? 1);

    if(
        $nombre=="" ||
        $marca=="" ||
        $descripcion=="" ||
        $stock<0 ||
        $idEspecialidad<=0
    ){

        echo json_encode([
            "error"=>3,
            "mensaje"=>"Debe completar todos los campos."
        ]);

        exit;

    }

    $nombre      = mysqli_real_escape_string($conn,$nombre);
    $marca       = mysqli_real_escape_string($conn,$marca);
    $descripcion = mysqli_real_escape_string($conn,$descripcion);

    $sql="INSERT INTO servicios_medicos
    (
        nombre,
        marca,
        descripcion,
        stock,
        id_especialidad,
        fecha,
        status
    )
    VALUES
    (
        '$nombre',
        '$marca',
        '$descripcion',
        '$stock',
        '$idEspecialidad',
        CURDATE(),
        '$status'
    )";

    if(mysqli_query($conn,$sql)){

        echo json_encode([
            "exito"=>1,
            "mensaje"=>"Servicio médico registrado correctamente."
        ]);

    }else{

        echo json_encode([
            "error"=>4,
            "mensaje"=>mysqli_error($conn)
        ]);

    }

    exit;

}
/*CONSULTAR SERVICIO PARA MODIFICAR*/

if($option=="modificarConsultar"){

    $id = intval($_GET["id"] ?? 0);

    $q = mysqli_query(
        $conn,
        "SELECT *
         FROM servicios_medicos
         WHERE id = $id
         LIMIT 1"
    );

    if(!$q || mysqli_num_rows($q)==0){

        echo json_encode([
            "error" => 2,
            "mensaje" => "Servicio médico no encontrado."
        ]);

        exit;

    }

    $data = mysqli_fetch_assoc($q);

    echo json_encode([

        "exito" => 1,

        "id" => $data["id"],

        "nombre" => $data["nombre"],

        "marca" => $data["marca"],

        "descripcion" => $data["descripcion"],

        "stock" => $data["stock"],

        "id_especialidad" => $data["id_especialidad"],

        "status" => $data["status"]

    ]);

    exit;

}
/*MODIFICAR SERVICIO MÉDICO*/

if($option=="modificar"){

    $id               = intval($_POST["id"] ?? 0);
    $nombre           = trim($_POST["nombre"] ?? '');
    $marca            = trim($_POST["marca"] ?? '');
    $descripcion      = trim($_POST["descripcion"] ?? '');
    $stock            = intval($_POST["stock"] ?? 0);
    $idEspecialidad   = intval($_POST["id_especialidad"] ?? 0);
    $status           = intval($_POST["status"] ?? 1);

    if(
        $id <= 0 ||
        $nombre == "" ||
        $marca == "" ||
        $descripcion == "" ||
        $stock < 0 ||
        $idEspecialidad <= 0
    ){

        echo json_encode([
            "error" => 3,
            "mensaje" => "Debe completar todos los campos."
        ]);

        exit;

    }

    $q = mysqli_query(
        $conn,
        "SELECT id
         FROM servicios_medicos
         WHERE id = $id
         LIMIT 1"
    );

    if(!$q || mysqli_num_rows($q) == 0){

        echo json_encode([
            "error" => 2,
            "mensaje" => "El servicio médico no existe."
        ]);

        exit;

    }

    $nombre      = mysqli_real_escape_string($conn,$nombre);
    $marca       = mysqli_real_escape_string($conn,$marca);
    $descripcion = mysqli_real_escape_string($conn,$descripcion);

    $sql = "UPDATE servicios_medicos SET

                nombre='$nombre',

                marca='$marca',

                descripcion='$descripcion',

                stock='$stock',

                id_especialidad='$idEspecialidad',

                status='$status'

            WHERE id=$id";

    if(mysqli_query($conn,$sql)){

        echo json_encode([
            "exito" => 1,
            "mensaje" => "Servicio médico actualizado correctamente."
        ]);

    }else{

        echo json_encode([
            "error" => 4,
            "mensaje" => mysqli_error($conn)
        ]);

    }

    exit;

}
/*ELIMINAR SERVICIO MÉDICO*/

if($option=="eliminar"){

    $id = intval($_GET["id"] ?? 0);

    $q = mysqli_query(
        $conn,
        "SELECT id
         FROM servicios_medicos
         WHERE id = $id
         LIMIT 1"
    );

    if(!$q || mysqli_num_rows($q)==0){

        echo json_encode([
            "error" => 2,
            "mensaje" => "Servicio médico no encontrado."
        ]);

        exit;

    }

    $sql = "UPDATE servicios_medicos
            SET status = 2
            WHERE id = $id";

    if(mysqli_query($conn,$sql)){

        echo json_encode([
            "exito" => 1,
            "mensaje" => "Servicio médico eliminado correctamente."
        ]);

    }else{

        echo json_encode([
            "error" => 4,
            "mensaje" => mysqli_error($conn)
        ]);

    }

    exit;

}


echo json_encode([
    "error" => 1,
    "mensaje" => "Opción no válida."
]);


?>