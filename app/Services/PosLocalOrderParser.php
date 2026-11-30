<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Intérprete determinístico local de pedidos POS (jerga peruana, fracciones y pagos)
 * usado como respaldo rápido cuando el servicio Ollama no está disponible.
 */
class PosLocalOrderParser
{
    /**
     * @param  Collection<int, Product>  $productos
     * @return array<string, mixed>
     */
    public function parse(string $mensaje, Collection $productos, PosAiService $catalogResolver): array
    {
        $metodoPago = $catalogResolver->detectarMetodoPago(null, $mensaje);
        $textoSinPago = $this->removerFrasesPagoYCortesia($mensaje);
        $segmentos = $this->dividirSegmentos($textoSinPago, $productos, $catalogResolver);

        $items = [];
        $noEncontrados = [];

        foreach ($segmentos as $segmento) {
            $extraido = $this->extraerCantidadYProducto($segmento);
            if ($extraido['termino'] === '') {
                continue;
            }

            $product = $catalogResolver->buscarProductoEnCatalogo($extraido['termino'], $productos);
            if ($product === null) {
                $noEncontrados[] = $extraido['termino'];

                continue;
            }

            $items[] = [
                'productoId' => (int) $product->id,
                'nombre' => $extraido['termino'],
                'cantidad' => $extraido['cantidad'],
            ];
        }

        return [
            'items' => $items,
            'noEncontrados' => $noEncontrados,
            'metodoPago' => $metodoPago,
            'advertencias' => [],
            'mensaje' => '',
        ];
    }

    /**
     * @return array{cantidad: float, termino: string}
     */
    public function extraerCantidadYProducto(string $segmento): array
    {
        $limpio = trim($segmento, " \t\n\r\0\x0B.,;:");

        do {
            $anterior = $limpio;
            $limpio = preg_replace(
                '/^(?:me\s+das|me\s+pones|me\s+llevo|quiero|necesito|agrega|agregar|anade|ponme|pon|dame|deme|traeme|vende|vendeme|lleva|llevo|mandame|buscame|por\s+favor|y|e)\b\s*/u',
                '',
                $limpio
            ) ?? $limpio;
        } while ($limpio !== $anterior && $limpio !== '');

        $cantidad = 1.0;
        $termino = $limpio;

        $fracciones = [
            '/^(?:2\s+1\/2|dos\s+(?:kilos?\s+)?y\s+medi[oa])\s*(?:kilos?|kgs?|litros?|lt?s?)?\s*(?:de\b\s*)?(.+)$/u' => 2.5,
            '/^(?:1\s+1\/2|un\s+kilo\s+y\s+medio|kilo\s+y\s+medio|uno\s+y\s+medio)\s*(?:kilos?|kgs?|litros?|lt?s?)?\s*(?:de\b\s*)?(.+)$/u' => 1.5,
            '/^(?:media\s+docena)\s*(?:de\b\s*)?(.+)$/u' => 6.0,
            '/^(?:(?:un\s+)?six\s*pack)\s*(?:de\b\s*)?(.+)$/u' => 6.0,
            '/^(?:(?:una\s+)?docena)\s*(?:de\b\s*)?(.+)$/u' => 12.0,
            '/^(?:(?:un\s+)?par)\s+(?:de\b\s*)?(.+)$/u' => 2.0,
            '/^(?:tres\s+cuartos|3\/4)\s*(?:kilos?|kgs?|litros?|lt?s?)?\s*(?:de\b\s*)?(.+)$/u' => 0.75,
            '/^(?:un\s+cuarto|cuarto\s+kilo|1\/4)\s*(?:kilos?|kgs?|litros?|lt?s?)?\s*(?:de\b\s*)?(.+)$/u' => 0.25,
            '/^(?:medi[oa]\s+(?:kilo|kg|litro|bolsa|botella)|1\/2(?:\s+(?:kilo|kg|litro))?|medi[oa])\s*(?:de\b\s*)?(.+)$/u' => 0.5,
        ];

        $matched = false;
        foreach ($fracciones as $patron => $valor) {
            if (preg_match($patron, $limpio, $m) === 1) {
                $cantidad = $valor;
                $termino = $m[1];
                $matched = true;
                break;
            }
        }

        if (! $matched && preg_match('/^(\d+(?:[.,]\d+)?)\s*(?:(?:kilos?|kgs?|gramos?|grs?|litros?|lt?s?|ml|botellas?|latas?|bolsas?|paquetes?|cajas?|sobres?|unidades?|unds?|unid)\b\s*)?(?:de\b\s*)?(.+)$/u', $limpio, $m) === 1) {
            $qty = (float) str_replace(',', '.', $m[1]);
            if ($qty > 0) {
                $cantidad = round($qty, 3);
                $termino = $m[2];
                $matched = true;
            }
        }

        if (! $matched) {
            $palabrasNumero = [
                'un' => 1.0, 'uno' => 1.0, 'una' => 1.0,
                'dos' => 2.0, 'tres' => 3.0, 'cuatro' => 4.0, 'cinco' => 5.0,
                'seis' => 6.0, 'siete' => 7.0, 'ocho' => 8.0, 'nueve' => 9.0,
                'diez' => 10.0, 'once' => 11.0, 'doce' => 12.0, 'quince' => 15.0, 'veinte' => 20.0,
            ];

            if (preg_match('/^(un|uno|una|dos|tres|cuatro|cinco|seis|siete|ocho|nueve|diez|once|doce|quince|veinte)\s+(?:(?:kilos?|kgs?|gramos?|grs?|litros?|lt?s?|botellas?|latas?|bolsas?|paquetes?|cajas?|sobres?|unidades?|unds?)\b\s*)?(?:de\b\s*)?(.+)$/u', $limpio, $m) === 1) {
                $cantidad = $palabrasNumero[$m[1]] ?? 1.0;
                $termino = $m[2];
            }
        }

        $termino = preg_replace('/^(?:de|del|la|el|los|las)\b\s+/u', '', trim($termino)) ?? trim($termino);
        $termino = trim($termino, " \t\n\r\0\x0B.,;:");

        if (in_array($termino, ['sol', 'soles', 'si', 'no', 'ok'], true)) {
            $termino = '';
        }

        return [
            'cantidad' => $cantidad,
            'termino' => $termino,
        ];
    }

    private function normalizarTextoConservandoSignos(string $texto): string
    {
        $lower = mb_strtolower(trim($texto), 'UTF-8');
        $sinTildes = strtr($lower, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n',
        ]);

        return trim((string) preg_replace('/\s+/', ' ', $sinTildes));
    }

    private function removerFrasesPagoYCortesia(string $mensaje): string
    {
        $limpio = $this->normalizarTextoConservandoSignos($mensaje);
        $patrones = [
            '/\b(?:y\s+)?(?:para\s+)?(?:pagar|pago|abonar|abono|cobrar|cobro)?\s*(?:con|en|por|al)\s+(?:yape|plin|efectivo|cash|contado|fiado|credito|tarjeta|visa|mastercard|pos|transferencia)\b/u',
            '/\b(?:pago|paga)\s+(?:yape|plin|efectivo|fiado|credito|tarjeta|transferencia)\b/u',
            '/\b(?:yape|plin|efectivo|fiado)\s*$/u',
            '/\b(?:hola|buenos dias|buenas tardes|buenas noches|por favor|porfa|muchas gracias|gracias|disculpa|casera|casero)\b/u',
        ];

        foreach ($patrones as $patron) {
            $limpio = preg_replace($patron, ' ', $limpio) ?? $limpio;
        }

        return trim((string) preg_replace('/\s+/', ' ', $limpio));
    }

    /**
     * @param  Collection<int, Product>  $productos
     * @return array<int, string>
     */
    private function dividirSegmentos(string $texto, Collection $productos, PosAiService $catalogResolver): array
    {
        if ($texto === '') {
            return [];
        }

        $partes = preg_split('/\s*[,;+]+\s*/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $patronConCantidad = '/\s+(?:y|tambien|mas|aparte)\s+(?=\d+(?:[.,]\d+)?\b|medio\b|media\b|cuarto\b|un\s+cuarto\b|tres\s+cuartos\b|kilo\s+y\s+medio\b|docena\b|una\s+docena\b|six\s*pack\b|par\b|(?:uno|una|un|dos|tres|cuatro|cinco|seis|siete|ocho|nueve|diez|once|doce|quince|veinte)\b)/u';

        $segmentos = [];
        foreach ($partes as $parte) {
            $subPartes = preg_split($patronConCantidad, $parte, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($subPartes as $sub) {
                $sub = trim($sub);
                if ($sub === '') {
                    continue;
                }

                if (preg_match('/\s+(?:y|tambien|mas)\s+/u', $sub) === 1) {
                    $piezas = preg_split('/\s+(y|tambien|mas)\s+/u', $sub, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE) ?: [];

                    if (count($piezas) >= 3) {
                        $acumulado = trim($piezas[0]);
                        $idx = 1;

                        while ($idx + 1 < count($piezas)) {
                            $conector = trim($piezas[$idx]);
                            $siguiente = trim($piezas[$idx + 1]);

                            if ($conector === 'y' && $this->debeUnirseConConectorY($acumulado, $siguiente, $productos, $catalogResolver)) {
                                $acumulado .= ' y '.$siguiente;
                            } else {
                                if ($acumulado !== '') {
                                    $segmentos[] = $acumulado;
                                }
                                $acumulado = $siguiente;
                            }

                            $idx += 2;
                        }

                        if ($acumulado !== '') {
                            $segmentos[] = $acumulado;
                        }

                        continue;
                    }
                }

                $segmentos[] = $sub;
            }
        }

        return $segmentos;
    }

    /**
     * @param  Collection<int, Product>  $productos
     */
    private function debeUnirseConConectorY(
        string $izquierda,
        string $derecha,
        Collection $productos,
        PosAiService $catalogResolver
    ): bool {
        $termIzq = $catalogResolver->normalizarTexto($this->extraerCantidadYProducto($izquierda)['termino']);
        $termDer = $catalogResolver->normalizarTexto($derecha);

        if ($termIzq === '' || $termDer === '') {
            return false;
        }

        $palabrasIzq = array_values(array_filter(explode(' ', $termIzq)));
        $palabrasDer = array_values(array_filter(explode(' ', $termDer)));
        if ($palabrasIzq === [] || $palabrasDer === []) {
            return false;
        }

        $enlace = end($palabrasIzq).' y '.$palabrasDer[0];
        $patron = '/\b'.preg_quote($enlace, '/').'\b/u';

        foreach ($productos as $product) {
            if (preg_match($patron, $catalogResolver->normalizarTexto($product->name)) === 1) {
                return true;
            }
        }

        return false;
    }
}
