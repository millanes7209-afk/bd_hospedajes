<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Insumo;
use App\Models\InsumoPrecioHistorial;
use App\Models\InsumoUnidad;
use Illuminate\Support\Facades\DB;

class CompraService
{
    protected $bovedaService;

    public function __construct(BovedaService $bovedaService)
    {
        $this->bovedaService = $bovedaService;
    }

    public function registrarCompra(array $data)
    {
        SchemaSyncService::ensureUpdatedColumns();

        return DB::transaction(function () use ($data) {
            $montoTotal = 0;
            $itemsValidos = [];

            // Primera pasada: resolver insumos y calcular total exacto
            foreach ($data['items'] as $item) {
                $insumoId = $item['insumo_id'] ?? null;
                $nombre = trim($item['nombre'] ?? '');

                $insumo = null;
                if (!empty($insumoId) && is_numeric($insumoId) && (int)$insumoId > 0) {
                    $insumo = Insumo::find($insumoId);
                }

                if (!$insumo && !empty($nombre)) {
                    // Evitar doble ingreso: buscar si ya existe insumo con este nombre (case-insensitive)
                    $insumo = Insumo::whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->first();
                    if (!$insumo) {
                        $unidad = !empty($item['unidad_medida'])
                            ? InsumoUnidad::normalizarNombre((string)$item['unidad_medida'])
                            : 'unidad';
                        $insumo = Insumo::create([
                            'nombre' => $nombre,
                            'unidad_medida' => $unidad !== '' ? $unidad : 'unidad',
                            'stock_actual' => 0,
                            'stock_minimo' => 0,
                            'rendimiento_porcentaje' => 100,
                        ]);
                    }
                }

                if (!$insumo) {
                    continue;
                }

                $insumo->loadMissing('unidades');

                $cantidadRaw = (float)str_replace(',', '.', (string)($item['cantidad'] ?? 0));
                $precioUnitarioRaw = (float)str_replace(',', '.', (string)($item['precio_unitario'] ?? 0));
                $unidadEnviada = !empty($item['unidad_medida'])
                    ? InsumoUnidad::normalizarNombre((string)$item['unidad_medida'])
                    : InsumoUnidad::normalizarNombre((string)$insumo->unidad_medida);
                $unidadBase = InsumoUnidad::normalizarNombre((string)$insumo->unidad_medida);

                if ($cantidadRaw <= 0) {
                    continue;
                }

                // Blindaje backend: siempre convertir la cantidad a la unidad base real del insumo
                $cantidad = $unidadEnviada !== $unidadBase
                    ? $insumo->convertirAUnidadBase($cantidadRaw, $unidadEnviada)
                    : $cantidadRaw;

                if ($cantidad <= 0) {
                    continue;
                }

                $subtotalEnviado = isset($item['subtotal']) ? round((float)str_replace(',', '.', (string)$item['subtotal']), 2) : 0;
                $subtotalCalculadoRaw = round($cantidadRaw * $precioUnitarioRaw, 2);

                // Determinar el subtotal exacto pagado y derivar el precio unitario en unidad base
                if ($subtotalEnviado > 0 && ($precioUnitarioRaw <= 0 || abs($subtotalEnviado - $subtotalCalculadoRaw) <= 0.15 || $unidadEnviada !== $unidadBase)) {
                    $subtotal = $subtotalEnviado;
                    $precioUnitario = round($subtotal / $cantidad, 4);
                } else {
                    if ($precioUnitarioRaw <= 0) {
                        continue;
                    }
                    $subtotal = $subtotalCalculadoRaw;
                    $precioUnitario = round($subtotal / $cantidad, 4);
                }

                if ($precioUnitario <= 0 || $subtotal <= 0) {
                    continue;
                }

                $montoTotal += $subtotal;

                $itemsValidos[] = [
                    'insumo' => $insumo,
                    'cantidad' => round($cantidad, 6),
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $subtotal,
                ];
            }

            if (empty($itemsValidos)) {
                throw new \Exception("Debes registrar al menos un insumo válido con cantidad y precio mayores a 0.");
            }

            $compra = Compra::create([
                'fecha' => $data['fecha'],
                'monto_total' => $montoTotal,
                'metodo_pago' => $data['metodo_pago'] ?? 'efectivo',
                'proveedor' => !empty($data['proveedor']) ? trim($data['proveedor']) : null,
                'comprobante_nro' => !empty($data['comprobante_nro']) ? trim($data['comprobante_nro']) : null,
                'observaciones' => !empty($data['observaciones']) ? trim($data['observaciones']) : null,
            ]);

            foreach ($itemsValidos as $it) {
                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'insumo_id' => $it['insumo']->id,
                    'cantidad' => $it['cantidad'],
                    'precio_unitario' => $it['precio_unitario'],
                    'subtotal' => $it['subtotal'],
                ]);

                // Actualizar automáticamente el historial de precios del insumo con el último precio
                InsumoPrecioHistorial::create([
                    'insumo_id' => $it['insumo']->id,
                    'precio' => $it['precio_unitario'],
                    'vigente_desde' => $data['fecha'],
                ]);

                // Incrementar el stock actual del insumo en el almacén central
                $it['insumo']->increment('stock_actual', $it['cantidad']);
            }

            // Descontar automáticamente de Bóveda Central (efectivo o QR)
            $this->bovedaService->registrarEgresoPorCompra($compra);

            return $compra;
        });
    }
}
