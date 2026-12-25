<?php
session_start();
require_once("../../conexion.php");

$hospedajeID = $_POST['hospedajeID'] ?? null;
$estado = $_POST['estado'] ?? null;
$checkout = $_POST['checkout'] ?? null;
$monto_nuevo = (float)str_replace(',', '.', (string)($_POST['monto_total'] ?? 0));
$descripcion = $_POST['descripcion'] ?? '';
$pagos_form = $_POST['pagos'] ?? [];
$motivo_auditoria = trim((string)($_POST['motivo_auditoria'] ?? ''));
$usuarioID = $_SESSION['sesion_id_usuario'] ?? null;
$empresaID = $_SESSION['empresaID'] ?? null;
$cajaSesionID = $_SESSION['caja_abierta_id'] ?? null;
$ahora = date('Y-m-d H:i:s');

if (!$hospedajeID || !$usuarioID || !$empresaID) die('Error: Sesion expirada o datos incompletos.');
if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true) || !$checkout || $monto_nuevo < 0 || !is_array($pagos_form)) {
    die('Error: Los datos del hospedaje o los pagos no son validos.');
}

try {
    if (!$db->beginTransaction()) throw new Exception('No se pudo iniciar la transaccion.');

    $hospedaje = $db->obtenerFila(
        "SELECT monto, ingresoID, cajaID, _usuario FROM hospedajes WHERE hospedajeID = ? AND empresaID = ? AND _estado <> 'X'",
        [$hospedajeID, $empresaID]
    );
    if (!$hospedaje) throw new Exception('Hospedaje no encontrado.');
    $monto_anterior = (float)$hospedaje['monto'];
    $ingresoID = (int)$hospedaje['ingresoID'];
    $esPropietario = (string)$hospedaje['cajaID'] === (string)$cajaSesionID && (string)$hospedaje['_usuario'] === (string)$usuarioID;

    $pagos_originales = $db->obtenerTodo(
        "SELECT ip.ingresopagoID, ip.formapagoID, ip.monto, fp.tipo
         FROM ingreso_pagos ip
         INNER JOIN formas_pago fp ON fp.formapagoID = ip.formapagoID
         WHERE ip.ingresoID = ? AND ip._estado <> 'X' AND fp.empresaID = ?",
        [$ingresoID, $empresaID]
    );
    $originalesPorId = [];
    $detalleOriginal = [];
    foreach ($pagos_originales as $pago) {
        $originalesPorId[(string)$pago['ingresopagoID']] = $pago;
        $detalleOriginal[] = ['tipo' => $pago['tipo'], 'monto' => number_format((float)$pago['monto'], 2, '.', '')];
    }

    $formasActivas = $db->obtenerTodo(
        "SELECT formaPagoID, tipo FROM formas_pago WHERE _estado = 'A' AND empresaID = ?",
        [$empresaID]
    );
    $nombresFormas = [];
    foreach ($formasActivas as $forma) $nombresFormas[(string)$forma['formaPagoID']] = $forma['tipo'];

    $pagosNormalizados = [];
    $detalleNuevo = [];
    $sumaPagos = 0.0;
    $idsConservados = [];
    foreach ($pagos_form as $pago) {
        if (!is_array($pago)) throw new Exception('Hay una fila de pago invalida.');
        $formaPagoID = (string)($pago['formaPagoID'] ?? '');
        $montoTexto = str_replace(',', '.', (string)($pago['monto'] ?? ''));
        $movimientoID = trim((string)($pago['movimientoID'] ?? ''));
        if (!isset($nombresFormas[$formaPagoID])) throw new Exception('Selecciona una forma de pago activa de esta empresa.');
        if ($montoTexto === '' || !is_numeric($montoTexto) || (float)$montoTexto <= 0) throw new Exception('Cada forma de pago debe tener un monto mayor a cero.');
        $montoPago = round((float)$montoTexto, 2);
        if ($movimientoID !== '') {
            if (!isset($originalesPorId[$movimientoID])) throw new Exception('Uno de los pagos ya no pertenece a este hospedaje. Recarga la pantalla.');
            if (isset($idsConservados[$movimientoID])) throw new Exception('El mismo pago fue enviado mas de una vez.');
            $idsConservados[$movimientoID] = true;
        }
        $pagosNormalizados[] = ['id' => $movimientoID, 'formaPagoID' => (int)$formaPagoID, 'monto' => $montoPago];
        $detalleNuevo[] = ['tipo' => $nombresFormas[$formaPagoID], 'monto' => number_format($montoPago, 2, '.', '')];
        $sumaPagos += $montoPago;
    }

    if (abs($sumaPagos - $monto_nuevo) > 0.01) throw new Exception('La suma de los pagos debe coincidir con el monto total del hospedaje.');
    if ($monto_nuevo > 0 && count($pagosNormalizados) === 0) throw new Exception('Agrega al menos una forma de pago.');

    $ordenarDetalle = function (&$detalle) {
        usort($detalle, function ($a, $b) {
            $porTipo = strcmp($a['tipo'], $b['tipo']);
            return $porTipo !== 0 ? $porTipo : strcmp($a['monto'], $b['monto']);
        });
    };
    $ordenarDetalle($detalleOriginal);
    $ordenarDetalle($detalleNuevo);
    $jsonOriginal = json_encode($detalleOriginal, JSON_UNESCAPED_UNICODE);
    $jsonNuevo = json_encode($detalleNuevo, JSON_UNESCAPED_UNICODE);
    $cambioFinanciero = ($jsonOriginal !== $jsonNuevo || abs($monto_nuevo - $monto_anterior) > 0.01);

    if ($cambioFinanciero && !$esPropietario) throw new Exception('Este hospedaje pertenece a otro turno; no puedes modificar sus montos o formas de pago.');
    if ($cambioFinanciero && $motivo_auditoria === '') throw new Exception('Se detecto un cambio financiero sin motivo de auditoria.');

    if ($cambioFinanciero) {
        $sqlLog = "INSERT INTO auditorias
                   (hospedajeID, tipo_auditoria, monto_anterior, monto_nuevo, detalle_original, detalle_nuevo, motivo, usuarioID, fecha, empresaID)
                   VALUES (?, 'MODIFICACION', ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($db->ejecutar($sqlLog, [$hospedajeID, $monto_anterior, $monto_nuevo, $jsonOriginal, $jsonNuevo, $motivo_auditoria, $usuarioID, $ahora, $empresaID]) === false) {
            throw new Exception('No se pudo registrar la auditoria del cambio financiero.');
        }
    }

    $sqlH = "UPDATE hospedajes SET estado = ?, checkout = ?, monto = ?, observaciones = ?, _fec_modificacion = ?
             WHERE hospedajeID = ? AND empresaID = ? AND _estado <> 'X'";
    if ($db->ejecutar($sqlH, [$estado, $checkout, $monto_nuevo, $descripcion, $ahora, $hospedajeID, $empresaID]) === false) {
        throw new Exception('Error al actualizar datos del hospedaje.');
    }
    if ($db->ejecutar("UPDATE ingresos SET monto_total = ?, _fec_modificacion = ? WHERE ingresoID = ? AND empresaID = ?", [$monto_nuevo, $ahora, $ingresoID, $empresaID]) === false) {
        throw new Exception('Error al actualizar el monto del ingreso.');
    }

    // Los detalles que ya no llegaron desde el formulario se desactivan conservando su historial.
    foreach ($originalesPorId as $id => $original) {
        if (!isset($idsConservados[$id])) {
            $db->ejecutar("UPDATE ingreso_pagos SET _estado = 'X', _fec_modificacion = ?, _usuario = ? WHERE ingresopagoID = ? AND ingresoID = ?", [$ahora, $usuarioID, $id, $ingresoID]);
        }
    }

    foreach ($pagosNormalizados as $pago) {
        if ($pago['id'] !== '') {
            $ok = $db->ejecutar(
                "UPDATE ingreso_pagos SET monto = ?, formapagoID = ?, _fec_modificacion = ?, _usuario = ? WHERE ingresopagoID = ? AND ingresoID = ? AND _estado <> 'X'",
                [$pago['monto'], $pago['formaPagoID'], $ahora, $usuarioID, $pago['id'], $ingresoID]
            );
        } else {
            // La BD asigna ingresopagoID: este identificador se entrega como movimientoID al volver a cargar.
            $ok = $db->ejecutar(
                "INSERT INTO ingreso_pagos (ingresoID, formapagoID, monto, _fec_insercion, _fec_modificacion, _usuario, _estado)
                 VALUES (?, ?, ?, ?, ?, ?, 'A')",
                [$ingresoID, $pago['formaPagoID'], $pago['monto'], $ahora, $ahora, $usuarioID]
            );
        }
        if ($ok === false) throw new Exception('Error al guardar el desglose de pagos.');
    }

    $db->commit();
    $_SESSION['mensaje'] = 'Cambios guardados y fiscalizados correctamente.';
    header('Location: hospedajes.php');
    exit();
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    die('Error critico: ' . $e->getMessage());
}
?>
