<?php

session_start();

require_once($_SERVER['DOCUMENT_ROOT'].'/mi_proyecto/tools/mypathdb.php');

$option = $_GET['option'] ?? '';

function horarioValido($hora)
{
    return ($hora >= "06:00" && $hora <= "22:00");
}

function fechaValida($fecha)
{
    return ($fecha >= date("Y-m-d"));
}

function medicoDisponible($conn, $idMedico, $fecha, $hora, $idExcluir = 0)
{
    $sql = "SELECT id
            FROM citas
            WHERE id_medico = '$idMedico'
            AND fecha_cita = '$fecha'
            AND hora_cita = '$hora'
            AND status = 1";

    if ($idExcluir > 0) {
        $sql .= " AND id <> $idExcluir";
    }

    $q = mysqli_query($conn, $sql);

    return mysqli_num_rows($q) == 0;
}

if ($option == "obtenerMedicos") {

    $id_especialidad = intval($_GET['id_especialidad'] ?? 0);

    if ($id_especialidad <= 0) {
        echo json_encode([]);
        exit;
    }

    $sql = "SELECT
                u.id,
                u.nombre
            FROM usuarios u
            INNER JOIN roles r
                ON u.rolid = r.id
            WHERE u.status = 1
            AND (LOWER(r.nombre)='medico' OR LOWER(r.nombre)='médico')
            AND u.id_especialidad = '$id_especialidad'
            ORDER BY u.nombre";

    $resultado = mysqli_query($conn, $sql);

    $medicos = [];

    while ($row = mysqli_fetch_assoc($resultado)) {

        $medicos[] = [
            "id" => $row["id"],
            "nombre" => $row["nombre"]
        ];

    }

    echo json_encode($medicos);

    exit;

}

if ($option == "obtenerHorarios") {

    $id_medico = intval($_GET["id_medico"] ?? 0);

    $fecha = trim($_GET["fecha"] ?? "");

    if ($id_medico <= 0 || $fecha == "") {

        echo json_encode([]);

        exit;

    }

    $ocupadas = [];

    $sql = "SELECT hora_cita
            FROM citas
            WHERE id_medico = '$id_medico'
            AND fecha_cita = '$fecha'
            AND status = 1";

    $q = mysqli_query($conn, $sql);

    while ($row = mysqli_fetch_assoc($q)) {

        $ocupadas[] = substr($row["hora_cita"],0,5);

    }

    $horarios = [];

    for ($i = 6; $i <= 22; $i++) {

        $hora = sprintf("%02d:00",$i);

        if (!in_array($hora,$ocupadas)) {

            $horarios[] = $hora;

        }

    }

    echo json_encode($horarios);

    exit;

}
if ($option == "incluir") {

    $rolSesion = strtolower(trim($_SESSION['rol'] ?? ''));

    $idSesion = intval($_SESSION['id'] ?? 0);

    $id_paciente = intval($_POST['id_paciente'] ?? 0);

    $id_especialidad = intval($_POST['id_especialidad'] ?? 0);

    $id_medico = intval($_POST['id_medico'] ?? 0);

    $id_servicio = intval($_POST['id_servicio'] ?? 0);

    $fecha_cita = trim($_POST['fecha_cita'] ?? '');

    $hora_cita = trim($_POST['hora_cita'] ?? '');

    $estado = trim($_POST['estado'] ?? 'Pendiente');

    $observaciones = trim($_POST['observaciones'] ?? '');

    if ($rolSesion == "paciente") {

        $id_paciente = $idSesion;

    }

    if (
        $id_paciente <= 0 ||
        $id_especialidad <= 0 ||
        $id_medico <= 0 ||
        $id_servicio <= 0 ||
        $fecha_cita == "" ||
        $hora_cita == ""
    ) {

        echo json_encode([
            "error" => 3,
            "mensaje" => "Debe completar toda la información."
        ]);

        exit;

    }

    if (!fechaValida($fecha_cita)) {

        echo json_encode([
            "error" => 5,
            "mensaje" => "No es posible registrar citas en fechas pasadas."
        ]);

        exit;

    }

    $hora_cita = substr($hora_cita,0,5);

    if (!horarioValido($hora_cita)) {

        echo json_encode([
            "error" => 6,
            "mensaje" => "Las citas únicamente pueden agendarse entre las 06:00 y las 22:00 horas."
        ]);

        exit;

    }

    if (!medicoDisponible(
        $conn,
        $id_medico,
        $fecha_cita,
        $hora_cita
    )) {

        echo json_encode([
            "error" => 7,
            "mensaje" => "El médico ya tiene una cita programada para esa fecha y hora."
        ]);

        exit;

    }

    $estado = mysqli_real_escape_string($conn,$estado);

    $observaciones = mysqli_real_escape_string($conn,$observaciones);
        $sql = "INSERT INTO citas
            (
                id_paciente,
                id_especialidad,
                id_medico,
                id_servicio,
                fecha_cita,
                hora_cita,
                observaciones,
                estado,
                fecha_registro,
                status
            )
            VALUES
            (
                '$id_paciente',
                '$id_especialidad',
                '$id_medico',
                '$id_servicio',
                '$fecha_cita',
                '$hora_cita',
                '$observaciones',
                '$estado',
                NOW(),
                1
            )";

    if (mysqli_query($conn, $sql)) {

        echo json_encode([
            "exito" => 1,
            "mensaje" => "La cita fue registrada correctamente."
        ]);

    } else {

        echo json_encode([
            "error" => 4,
            "mensaje" => mysqli_error($conn)
        ]);

    }

    exit;

}
if ($option == "modificarConsultar") {

    $id = intval($_GET['id'] ?? 0);

    if ($id <= 0) {

        echo json_encode([
            "error" => 2
        ]);

        exit;

    }

    $rolSesion = strtolower(trim($_SESSION['rol'] ?? ''));

    $idSesion = intval($_SESSION['id'] ?? 0);

    $whereExtra = "";

    if ($rolSesion == "paciente") {

        $whereExtra = " AND id_paciente = $idSesion";

    }

    if ($rolSesion == "medico" || $rolSesion == "médico") {

        $whereExtra = " AND id_medico = $idSesion";

    }

    $sql = "SELECT *
            FROM citas
            WHERE id = $id
            $whereExtra
            LIMIT 1";

    $q = mysqli_query($conn, $sql);

    if (!$q || mysqli_num_rows($q) == 0) {

        echo json_encode([
            "error" => 2
        ]);

        exit;

    }

    $data = mysqli_fetch_assoc($q);

    echo json_encode([

        "exito" => 1,

        "id" => $data["id"],

        "id_paciente" => $data["id_paciente"],

        "id_especialidad" => $data["id_especialidad"],

        "id_medico" => $data["id_medico"],

        "id_servicio" => $data["id_servicio"],

        "fecha_cita" => $data["fecha_cita"],

        "hora_cita" => substr($data["hora_cita"],0,5),

        "observaciones" => $data["observaciones"],

        "estado" => $data["estado"]

    ]);

    exit;

}
if ($option == "modificar") {

    $rolSesion = strtolower(trim($_SESSION['rol'] ?? ''));

    $idSesion = intval($_SESSION['id'] ?? 0);

    $id = intval($_POST['id'] ?? 0);

    $id_paciente = intval($_POST['id_paciente'] ?? 0);

    $id_especialidad = intval($_POST['id_especialidad'] ?? 0);

    $id_medico = intval($_POST['id_medico'] ?? 0);

    $id_servicio = intval($_POST['id_servicio'] ?? 0);

    $fecha_cita = trim($_POST['fecha_cita'] ?? '');

    $hora_cita = trim($_POST['hora_cita'] ?? '');

    $estado = trim($_POST['estado'] ?? 'Pendiente');

    $observaciones = trim($_POST['observaciones'] ?? '');

    if (
        $id <= 0 ||
        $id_paciente <= 0 ||
        $id_especialidad <= 0 ||
        $id_medico <= 0 ||
        $id_servicio <= 0 ||
        $fecha_cita == "" ||
        $hora_cita == ""
    ) {

        echo json_encode([
            "error" => 3,
            "mensaje" => "Debe completar toda la información."
        ]);

        exit;

    }

    if ($rolSesion == "paciente") {

        $id_paciente = $idSesion;

    }

    $verificar = mysqli_query(
        $conn,
        "SELECT * FROM citas WHERE id=$id LIMIT 1"
    );

    if (!$verificar || mysqli_num_rows($verificar) == 0) {

        echo json_encode([
            "error" => 2,
            "mensaje" => "La cita no existe."
        ]);

        exit;

    }

    $cita = mysqli_fetch_assoc($verificar);

    if ($rolSesion == "paciente") {

        if (intval($cita["id_paciente"]) != $idSesion) {

            echo json_encode([
                "error" => 4,
                "mensaje" => "No puedes modificar esta cita."
            ]);

            exit;

        }

        $estadoActual = strtolower(trim($cita["estado"]));

        if (
            $estadoActual == "atendida" ||
            $estadoActual == "cancelada"
        ) {

            echo json_encode([
                "error" => 4,
                "mensaje" => "No es posible modificar una cita atendida o cancelada."
            ]);

            exit;

        }

        $estado = $cita["estado"];

    }

    if ($rolSesion == "medico" || $rolSesion == "médico") {

        if (intval($cita["id_medico"]) != $idSesion) {

            echo json_encode([
                "error" => 4,
                "mensaje" => "No puedes modificar esta cita."
            ]);

            exit;

        }

    }

    if (!fechaValida($fecha_cita)) {

        echo json_encode([
            "error" => 5,
            "mensaje" => "No puedes programar una cita en una fecha pasada."
        ]);

        exit;

    }

    $hora_cita = substr($hora_cita,0,5);

    if (!horarioValido($hora_cita)) {

        echo json_encode([
            "error" => 6,
            "mensaje" => "El horario permitido es de 06:00 a 22:00."
        ]);

        exit;

    }

    if (
        !medicoDisponible(
            $conn,
            $id_medico,
            $fecha_cita,
            $hora_cita,
            $id
        )
    ) {

        echo json_encode([
            "error" => 7,
            "mensaje" => "El médico ya tiene una cita registrada en ese horario."
        ]);

        exit;

    }

    $estado = mysqli_real_escape_string($conn,$estado);

    $observaciones = mysqli_real_escape_string($conn,$observaciones);
        $sql = "UPDATE citas SET

                id_paciente = '$id_paciente',

                id_especialidad = '$id_especialidad',

                id_medico = '$id_medico',

                id_servicio = '$id_servicio',

                fecha_cita = '$fecha_cita',

                hora_cita = '$hora_cita',

                observaciones = '$observaciones',

                estado = '$estado'

            WHERE id = $id";

    if (mysqli_query($conn, $sql)) {

        echo json_encode([

            "exito" => 1,

            "mensaje" => "La cita fue actualizada correctamente."

        ]);

    } else {

        echo json_encode([

            "error" => 4,

            "mensaje" => mysqli_error($conn)

        ]);

    }

    exit;

}
if ($option == "eliminar") {

    $id = intval($_GET["id"] ?? 0);

    if ($id <= 0) {

        echo json_encode([
            "error" => 1,
            "mensaje" => "La cita no existe."
        ]);

        exit;

    }

    $rolSesion = strtolower(trim($_SESSION["rol"] ?? ""));

    $idSesion = intval($_SESSION["id"] ?? 0);

    $sql = "SELECT *
            FROM citas
            WHERE id = $id
            LIMIT 1";

    $q = mysqli_query($conn, $sql);

    if (!$q || mysqli_num_rows($q) == 0) {

        echo json_encode([
            "error" => 1,
            "mensaje" => "La cita no fue encontrada."
        ]);

        exit;

    }

    $cita = mysqli_fetch_assoc($q);

    if ($rolSesion == "paciente") {

        if (intval($cita["id_paciente"]) != $idSesion) {

            echo json_encode([
                "error" => 1,
                "mensaje" => "No puedes cancelar esta cita."
            ]);

            exit;

        }

        if (
            strtolower($cita["estado"]) == "atendida" ||
            strtolower($cita["estado"]) == "cancelada"
        ) {

            echo json_encode([
                "error" => 1,
                "mensaje" => "La cita ya no puede cancelarse."
            ]);

            exit;

        }

    }

    if ($rolSesion == "medico" || $rolSesion == "médico") {

        echo json_encode([
            "error" => 1,
            "mensaje" => "El médico no puede cancelar citas."
        ]);

        exit;

    }

    $sql = "UPDATE citas
            SET

                estado='Cancelada',

                status=2

            WHERE id=$id";

    if (mysqli_query($conn, $sql)) {

        echo json_encode([

            "exito" => 1,

            "mensaje" => "La cita fue cancelada correctamente."

        ]);

    } else {

        echo json_encode([

            "error" => 1,

            "mensaje" => mysqli_error($conn)

        ]);

    }

    exit;

}
if ($option == "marcarAtendida") {

    $id = intval($_GET["id"] ?? 0);

    if ($id <= 0) {

        echo json_encode([
            "error" => 1,
            "mensaje" => "La cita no existe."
        ]);

        exit;

    }

    $rolSesion = strtolower(trim($_SESSION["rol"] ?? ""));

    $idSesion = intval($_SESSION["id"] ?? 0);

    if ($rolSesion != "administrador" && $rolSesion != "medico" && $rolSesion != "médico") {

        echo json_encode([
            "error" => 1,
            "mensaje" => "No tiene permisos para realizar esta acción."
        ]);
        exit;
    }
    $sql = "SELECT *
            FROM citas
            WHERE id = $id
            LIMIT 1";
    $q = mysqli_query($conn, $sql);
    if (!$q || mysqli_num_rows($q) == 0) {
        echo json_encode([
            "error" => 1,
            "mensaje" => "La cita no fue encontrada."
        ]);
        exit;
    }
    $cita = mysqli_fetch_assoc($q);
    if ($rolSesion == "medico" || $rolSesion == "médico") {
        if (intval($cita["id_medico"]) != $idSesion) {
            echo json_encode([
                "error" => 1,
                "mensaje" => "No puedes modificar una cita que no te pertenece."
            ]);
            exit;
        }
    }
    if (strtolower($cita["estado"]) == "cancelada") {

        echo json_encode([
            "error" => 1,
            "mensaje" => "La cita fue cancelada y no puede marcarse como atendida."
        ]);
        exit;
    }
    if (strtolower($cita["estado"]) == "atendida") {
        echo json_encode([
            "error" => 1,
            "mensaje" => "La cita ya fue atendida."
        ]);

        exit;
    }
    $sql = "UPDATE citas
            SET estado='Atendida'
            WHERE id=$id";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([

            "exito" => 1,

            "mensaje" => "La cita fue marcada como atendida."

        ]);
    } else {
        echo json_encode([

            "error" => 1,

            "mensaje" => mysqli_error($conn)
        ]);
    }
    exit;
}