<?php

use PHPUnit\Framework\TestCase;
use Illuminate\Http\Request;

class EmployeeTaxDeclarationControllerTest extends TestCase
{
    public function testCalculateTax_endpoint_sums_components_then_applies_slab()
    {
        $controller = new \App\Http\Controllers\EmployeeTaxDeclarationController();

        $request = new Request();
        $request->replace(['incomes' => ['saving' => 250000, 'fd' => 250000]]);

        $response = $controller->calculateTax($request);

        $this->assertIsArray($response->getData(true));
        $data = $response->getData(true);

        // total income = 500k -> tax should be 5,000
        $this->assertArrayHasKey('total_income', $data);
        $this->assertArrayHasKey('total_tax', $data);
        $this->assertEquals(500000, (float) $data['total_income']);
        $this->assertEquals(5000.0, round((float) $data['total_tax'], 2));
    }
}
