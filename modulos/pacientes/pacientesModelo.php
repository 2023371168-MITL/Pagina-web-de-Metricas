<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once($_SERVER['DOCUMENT_ROOT'].'/mi_proyecto/tools/mypathdb.php');

$option = $_GET["option"] ?? "";

switch ($option) {

    case "consultar":

        $idPaciente = intval($_GET["id"] ?? 0);

        if ($idPaciente <= 0) {

            echo json_encode([
                "exito"=>0,
                "mensaje"=>"Paciente inválido."
            ]);

            exit;

        }

        $sql = "

            SELECT

                id,
                nombre,
                direccion,
                email,
                telefono

            FROM usuarios

            WHERE id=$idPaciente

            LIMIT 1

        ";

        $resultado = mysqli_query($conn,$sql);

        if(!$resultado){

            echo json_encode([
                "exito"=>0,
                "mensaje"=>mysqli_error($conn)
            ]);

            exit;

        }

        if(mysqli_num_rows($resultado)==0){

            echo json_encode([
                "exito"=>0,
                "mensaje"=>"Paciente no encontrado."
            ]);

            exit;

        }

        $row=mysqli_fetch_assoc($resultado);

        echo json_encode([

            "exito"=>1,

            "id"=>$row["id"],

            "nombre"=>$row["nombre"],

            "email"=>$row["email"],

            "telefono"=>$row["telefono"],

            "direccion"=>$row["direccion"]

        ]);

    break;

    default:

        echo json_encode([
            "exito"=>0,
            "mensaje"=>"Opción inválida."
        ]);

    break;

}

mysqli_close($conn);

?>