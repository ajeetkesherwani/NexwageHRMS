<?php

use Tests\TestCase;

class CalculateTaxRouteTest extends TestCase
{
    public function testCalculateTaxRouteSumsIncomesAndAppliesSlab()
    {
        $response = $this->postJson(route('tax_declaration.calculate_tax'), [
            'incomes' => ['saving' => 250000, 'fd' => 250000]
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertArrayHasKey('total_income', $data);
        $this->assertArrayHasKey('total_tax', $data);
        $this->assertEquals(500000, (float) $data['total_income']);
        $this->assertEquals(5000.0, round((float) $data['total_tax'], 2));
    }
}
