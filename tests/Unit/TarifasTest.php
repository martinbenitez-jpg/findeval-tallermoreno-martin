<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Pruebas unitarias de tarifas.php (funciones puras: sin BD, sin sesion, sin HTTP).
 * Los valores esperados estan calculados a mano a partir de la regla documentada
 * en el propio fichero: base + minutos x 28 / 60, 10 % de descuento desde 3 anios.
 */
final class TarifasTest extends TestCase
{
    public static function tarifasBase(): array
    {
        return [
            'revision'    => ['revision', 45.00],
            'frenos'      => ['frenos', 90.00],
            'emision'     => ['emision', 35.00],
            'diagnostico' => ['diagnostico', 55.00],
            'desconocido' => ['pintura', 0.00],
            'vacio'       => ['', 0.00],
            'mayusculas'  => ['Revision', 0.00],
            'null'        => [null, 0.00],
            'entero cero' => [0, 0.00],
        ];
    }

    #[DataProvider('tarifasBase')]
    public function testTarifaPorTipo($tipo, float $esperado): void
    {
        $this->assertSame($esperado, tarifa_por_tipo($tipo));
    }

    /** Caracterizacion: switch usa comparacion laxa, asi que true coincide con el primer caso. */
    public function testTipoBooleanoTrueCoincideConElPrimerCaso(): void
    {
        $this->assertSame(45.00, tarifa_por_tipo(true));
    }

    public static function precios(): array
    {
        return [
            // tipo, minutos, fidelidad, esperado
            'sin mano de obra'               => ['revision', 0, 0, 45.00],
            'una hora de mano de obra'       => ['revision', 60, 0, 73.00],
            'media hora, frenos'             => ['frenos', 30, 0, 104.00],
            '45 min, diagnostico'            => ['diagnostico', 45, 0, 76.00],
            'tipo desconocido solo mano obra' => ['pintura', 60, 0, 28.00],
            'redondeo hacia arriba'          => ['emision', 10, 0, 39.67],
            'redondeo un minuto'             => ['emision', 1, 0, 35.47],
            'minutos negativos valen cero'   => ['revision', -30, 0, 45.00],
            'fidelidad 2: sin descuento'     => ['revision', 60, 2, 73.00],
            'fidelidad 3: con descuento'     => ['revision', 60, 3, 65.70],
            'fidelidad 5: con descuento'     => ['frenos', 60, 5, 106.20],
            'descuento y redondeo'           => ['emision', 10, 3, 35.70],
            'minutos como texto'             => ['revision', '60', 0, 73.00],
            'fidelidad como texto'           => ['revision', 60, '3', 65.70],
            'minutos decimales se truncan'   => ['revision', 30.9, 0, 59.00],
        ];
    }

    #[DataProvider('precios')]
    public function testCalcularPrecio($tipo, $minutos, $fidelidad, float $esperado): void
    {
        $this->assertEqualsWithDelta($esperado, calcular_precio($tipo, $minutos, $fidelidad), 0.001);
    }

    public function testFidelidadPorDefectoEsCero(): void
    {
        $this->assertEqualsWithDelta(73.00, calcular_precio('revision', 60), 0.001);
    }

    public function testElResultadoTieneComoMaximoDosDecimales(): void
    {
        $r = calcular_precio('emision', 10);
        $this->assertSame(round($r, 2), $r);
    }
}
