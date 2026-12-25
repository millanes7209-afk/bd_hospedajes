let montoOriginal = 0;
let pagosOriginalesJSON = "";
let siguienteIndicePago = 0;

document.addEventListener("DOMContentLoaded", function () {
    cargarDatosHospedaje();

    // Validar envío del formulario e interceptar para auditoría
    const form = document.getElementById('formModificarHospedaje');
    form.addEventListener('submit', function (e) {
        // 1. Validar Saldo 0
        const saldo = parseFloat(document.getElementById('saldoValor').innerText);
        if (Math.abs(saldo) > 0.01) {
            e.preventDefault();
            alert("Error: El Saldo debe ser 0.00 para poder guardar los cambios.");
            return;
        }

        // 2. Validar Auditoría de Precio o Formas de Pago
        const montoActual = parseFloat(document.getElementById('monto_total').value) || 0;
        const pagosActualesJSON = obtenerJSONPagos();
        const motivoOculto = document.getElementById('motivo_auditoria').value;

        const cambioMonto = Math.abs(montoActual - montoOriginal) > 0.01;
        const cambioDistribucion = pagosActualesJSON !== pagosOriginalesJSON;

        // Si algo financiero cambió y aún no se ha capturado el motivo
        if ((cambioMonto || cambioDistribucion) && motivoOculto.trim() === "") {
            e.preventDefault();
            
            // Personalizar el mensaje del modal segun el tipo de cambio
            const msgBody = document.querySelector('#modalMotivoPrecio .modal-body p');
            if (cambioMonto) {
                msgBody.innerHTML = "Se ha detectado una modificación en el <b>monto total</b> del hospedaje.";
            } else {
                msgBody.innerHTML = "Se ha detectado una modificación en la <b>distribución de las formas de pago</b>.";
            }

            const modalAudit = new bootstrap.Modal(document.getElementById('modalMotivoPrecio'));
            modalAudit.show();
        }
    });

    // Manejar confirmación del modal de auditoría
    document.getElementById('btnConfirmarAudit').addEventListener('click', function() {
        const motivo = document.getElementById('txtMotivoPrecio').value;
        const errorDiv = document.getElementById('errorAudit');

        if (motivo.trim().length < 5) {
            errorDiv.style.display = 'block';
            return;
        }

        errorDiv.style.display = 'none';
        document.getElementById('motivo_auditoria').value = motivo;
        // Re-enviar el formulario
        document.getElementById('formModificarHospedaje').submit();
    });
});

function obtenerJSONPagos() {
    const pagos = [];
    document.querySelectorAll('.select-pago').forEach((select, index) => {
        const montoInput = document.querySelectorAll('.monto-pago')[index];
        const fila = select.closest('.fila-pago');
        const movimientoID = fila?.querySelector('input[name$="[movimientoID]"]')?.value || '';
        pagos.push({
            id: select.name.match(/\[(\d+)\]/)[1],
            movimientoID,
            forma: select.value,
            monto: (parseFloat(montoInput?.value) || 0).toFixed(2)
        });
    });
    return JSON.stringify(pagos);
}

function cargarDatosHospedaje() {
    if (!window.hospedajeID) {
        console.error("No se encontró hospedajeID.");
        return;
    }

        fetch(`api_obtener_hospedaje.php?hospedajeID=${window.hospedajeID}`)
        .then(response => response.json())
        .then(data => {
            console.log("=== DEPURADOR JS: DATOS DEL SERVIDOR ===");
            console.log(data);

            if (data.error) {
                alert("Error al cargar datos: " + data.error);
                return;
            }
            montoOriginal = parseFloat(data.total_pagado); 
            montoOriginal = parseFloat(data.total_pagado); 
            window.esPropietario = data.es_propietario;
            
            if (!window.esPropietario) {
                document.getElementById('displayHabitacion').insertAdjacentHTML('beforebegin', '<div class="alert alert-danger py-3 fs-5 fw-bold text-center mt-2 border-5"><i class="fas fa-exclamation-circle"></i> ESTE HOSPEDAJE PERTENECE A OTRO TURNO. MONTOS Y FORMAS DE PAGO NO PUEDEN SER MODIFICADOS.</div>');
            }

            renderizarFormulario(data);
            
            // Capturar estado inicial de los pagos DESPUÉS de renderizar
            setTimeout(() => {
                pagosOriginalesJSON = obtenerJSONPagos();
            }, 100);
        })
        .catch(error => {
            console.error("Error en peticion AJAX:", error);
        });
}

function renderizarFormulario(data) {
    const h = data.hospedaje;

    if (document.getElementById('displayHabitacion')) {
        document.getElementById('displayHabitacion').innerHTML = `HABITACIÓN: <strong>${h.habitacion_numero}</strong>`;
    }

    document.getElementById('estado').value = h.estado;
    if (h.checkout) {
        document.getElementById('checkout').value = h.checkout.replace(" ", "T").substring(0, 16);
    }
    
    // Activar bloqueo solo en finanzas si no es propietario
    const inputMonto = document.getElementById('monto_total');
    inputMonto.value = parseFloat(data.total_pagado).toFixed(2);
    
    if (!window.esPropietario) {
        inputMonto.readOnly = true;
        inputMonto.classList.add('bg-light');
    } else {
        inputMonto.readOnly = false;
        inputMonto.classList.remove('bg-light');
    }

    const contenedorClientes = document.getElementById('contenedorClientes');
    if (data.clientes && data.clientes.length > 0) {
        let htmlClientes = '<ul class="list-unstyled mb-0">';
        data.clientes.forEach(nombre => {
            htmlClientes += `<li class="py-1 border-bottom text-uppercase"><i class="fas fa-user-circle me-2"></i>${nombre}</li>`;
        });
        htmlClientes += '</ul>';
        contenedorClientes.innerHTML = htmlClientes;
    } else {
        contenedorClientes.innerHTML = '<p class="text-muted">Sin huéspedes registrados.</p>';
    }

    renderizarPagosEditables(data.movimientos);
    document.getElementById('descripcion').value = h.observaciones || '';
    recalcularTotal();
}

function renderizarPagosEditables(movimientos) {
    const contenedorPagos = document.getElementById('contenedorPagos');
    contenedorPagos.innerHTML = '';
    siguienteIndicePago = 0;

    (movimientos || []).forEach(mov => agregarFilaPago(mov));
    if (!movimientos || movimientos.length === 0) {
        agregarFilaPago();
    }
    const botonAgregar = document.getElementById('btnAgregarPago');
    if (botonAgregar) botonAgregar.style.display = window.esPropietario ? '' : 'none';
}

function agregarFilaPago(mov = null) {
    if (window.esPropietario === false && mov === null) return;
    const contenedor = document.getElementById('contenedorPagos');
    const template = document.getElementById('templateFormaPago').innerHTML;
    const index = siguienteIndicePago++;
    const row = document.createElement('div');
    row.className = 'row g-2 mb-2 align-items-center border-bottom pb-2 fila-pago';
    const bloqueado = !window.esPropietario;
    row.innerHTML = `
        <div class="col-md-6">
            <select class="form-control form-control-sm select-pago" name="pagos[${index}][formaPagoID]" required ${bloqueado ? 'tabindex="-1" style="pointer-events:none;background-color:#e9ecef"' : ''}>${template}</select>
        </div>
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text">Bs</span>
                <input type="number" class="form-control monto-pago" name="pagos[${index}][monto]" min="0.01" step="0.01" value="${mov ? parseFloat(mov.monto).toFixed(2) : ''}" required oninput="recalcularTotal()" ${bloqueado ? 'readonly' : ''}>
            </div>
        </div>
        <div class="col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-outline-danger quitar-pago" title="Quitar forma de pago" ${bloqueado ? 'style="display:none"' : ''} onclick="quitarFilaPago(this)"><i class="fas fa-times"></i></button>
        </div>
        <input type="hidden" name="pagos[${index}][movimientoID]" value="${mov ? mov.movimientoID : ''}">
    `;
    contenedor.appendChild(row);
    if (mov) row.querySelector('.select-pago').value = mov.formapagoID;
    recalcularTotal();
}

function quitarFilaPago(boton) {
    if (!window.esPropietario) return;
    boton.closest('.fila-pago')?.remove();
    recalcularTotal();
}

function recalcularTotal() {
    const montoTotal = parseFloat(document.getElementById('monto_total').value) || 0;
    let sumaPagos = 0;

    document.querySelectorAll('.monto-pago').forEach(input => {
        sumaPagos += parseFloat(input.value) || 0;
    });

    const saldo = montoTotal - sumaPagos;
    const saldoDisplay = document.getElementById('saldoValor');
    const saldoContenedor = document.getElementById('contenedorSaldo');
    const alertaSaldo = document.getElementById('alertaSaldo');

    saldoDisplay.innerText = saldo.toFixed(2);

    if (Math.abs(saldo) < 0.01) {
        saldoContenedor.style.backgroundColor = '#d4edda'; 
        saldoContenedor.style.color = '#000';
        if (alertaSaldo) alertaSaldo.style.display = 'none';
        document.getElementById('btnGuardar').disabled = false;
    } else {
        saldoContenedor.style.backgroundColor = '#f8d7da'; 
        saldoContenedor.style.color = '#000';
        if (alertaSaldo) {
            alertaSaldo.innerHTML = "<i class='fas fa-exclamation-triangle'></i> El saldo debe ser exactamente 0.00";
            alertaSaldo.style.display = 'block';
        }
        document.getElementById('btnGuardar').disabled = true;
    }
}
