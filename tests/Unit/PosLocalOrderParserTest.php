<?php

namespace Tests\Unit;

use App\Services\PosLocalOrderParser;
use PHPUnit\Framework\TestCase;

class PosLocalOrderParserTest extends TestCase
{
    public function test_extracts_spanish_quantities_fractions_and_packs_cleanly(): void
    {
        $parser = new PosLocalOrderParser();

        $this->assertSame(
            ['cantidad' => 0.5, 'termino' => 'azucar rubia'],
            $parser->extraerCantidadYProducto('dame medio kilo de azucar rubia')
        );

        $this->assertSame(
            ['cantidad' => 0.25, 'termino' => 'queso fresco'],
            $parser->extraerCantidadYProducto('quiero un cuarto de queso fresco')
        );

        $this->assertSame(
            ['cantidad' => 6.0, 'termino' => 'cerveza pilsen'],
            $parser->extraerCantidadYProducto('ponme un six pack de cerveza pilsen')
        );

        $this->assertSame(
            ['cantidad' => 12.0, 'termino' => 'huevos'],
            $parser->extraerCantidadYProducto('una docena de huevos')
        );

        $this->assertSame(
            ['cantidad' => 2.0, 'termino' => 'arroz extra costeno'],
            $parser->extraerCantidadYProducto('agrega dos bolsas de arroz extra costeno')
        );
    }
}
