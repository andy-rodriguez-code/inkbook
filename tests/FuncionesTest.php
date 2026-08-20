<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class FuncionesTest extends TestCase
{
    public function testSanitizarRemueveTags(): void
    {
        $result = sanitizar('<script>alert("xss")</script>');
        $this->assertStringNotContainsString('<script>', $result);
    }

    public function testSanitizarPreservaTexto(): void
    {
        $result = sanitizar('Juan Pérez');
        $this->assertStringContainsString('Juan', $result);
    }

    public function testValidarEmailCorrecto(): void
    {
        $this->assertTrue(validarEmail('cliente@ejemplo.com'));
    }

    public function testValidarEmailIncorrecto(): void
    {
        $this->assertFalse(validarEmail('no-es-email'));
    }

    public function testValidarTelefonoCorrecto(): void
    {
        $this->assertTrue(validarTelefono('+57 300 123 4567'));
    }

    public function testValidarTelefonoIncorrecto(): void
    {
        $this->assertFalse(validarTelefono('abc'));
    }

    public function testCalcularHoraFin(): void
    {
        $result = calcularHoraFin('14:00', 60);
        $this->assertEquals('15:00', $result);
    }

    public function testCalcularHoraFin30Min(): void
    {
        $result = calcularHoraFin('09:30', 30);
        $this->assertEquals('10:00', $result);
    }

    public function testEsFechaValidaReal(): void
    {
        $this->assertTrue(esFechaValida('2026-12-25'));
    }

    public function testEsFechaValidaFalsa(): void
    {
        $this->assertFalse(esFechaValida('2026-13-01'));
    }

    public function testEsHoraValida(): void
    {
        $this->assertTrue(esHoraValida('14:30'));
    }

    public function testEsHoraValidaFalsa(): void
    {
        $this->assertFalse(esHoraValida('25:00'));
    }
}
