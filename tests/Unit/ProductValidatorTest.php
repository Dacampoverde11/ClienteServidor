<?php

use PHPUnit\Framework\TestCase;

final class ProductValidatorTest extends TestCase
{
    private function validProduct(array $overrides = []): array
    {
        return array_merge([
            'sku' => 'SUP-003',
            'name' => 'Proteína Whey 5 lb',
            'category' => 'supplement',
            'price' => '89.90',
            'stock' => '10',
            'min_stock' => '5',
            'status' => 'active',
        ], $overrides);
    }

    public function testValidProductHasNoErrors(): void
    {
        $this->assertSame([], ProductValidator::validateProduct($this->validProduct(), true));
        $this->assertSame([], ProductValidator::validateProduct($this->validProduct(), false));
    }

    public function testSkuIsRequiredAndMustMatchPattern(): void
    {
        foreach (['', '   ', 'SUP 001', 'SUP_001', 'ÑANDU-1', str_repeat('A', 21), "SUP-1'--"] as $sku) {
            $errors = ProductValidator::validateProduct($this->validProduct(['sku' => $sku]), true);
            $this->assertArrayHasKey('sku', $errors, "SKU '$sku' debería ser inválido");
        }
    }

    public function testSkuAcceptsLettersNumbersAndDashes(): void
    {
        foreach (['abc-123', 'X', str_repeat('A', 20)] as $sku) {
            $errors = ProductValidator::validateProduct($this->validProduct(['sku' => $sku]), true);
            $this->assertArrayNotHasKey('sku', $errors, "SKU '$sku' debería ser válido");
        }
    }

    public function testNameIsRequiredAndLimited(): void
    {
        $empty = ProductValidator::validateProduct($this->validProduct(['name' => '']), true);
        $long = ProductValidator::validateProduct($this->validProduct(['name' => str_repeat('x', 101)]), true);

        $this->assertArrayHasKey('name', $empty);
        $this->assertArrayHasKey('name', $long);
    }

    public function testCategoryMustBeAllowedValue(): void
    {
        $errors = ProductValidator::validateProduct($this->validProduct(['category' => 'food']), true);

        $this->assertArrayHasKey('category', $errors);
    }

    public function testPriceMustBeNumericAndInRange(): void
    {
        foreach (['', 'abc', '-0.01', '10000'] as $price) {
            $errors = ProductValidator::validateProduct($this->validProduct(['price' => $price]), true);
            $this->assertArrayHasKey('price', $errors, "precio '$price' debería ser inválido");
        }
    }

    public function testPriceAcceptsZero(): void
    {
        $errors = ProductValidator::validateProduct($this->validProduct(['price' => '0']), true);

        $this->assertArrayNotHasKey('price', $errors);
    }

    public function testStockIsValidatedOnlyOnCreate(): void
    {
        foreach (['', '-1', '100001', '1.5', 'x'] as $stock) {
            $onCreate = ProductValidator::validateProduct($this->validProduct(['stock' => $stock]), true);
            $onUpdate = ProductValidator::validateProduct($this->validProduct(['stock' => $stock]), false);
            $this->assertArrayHasKey('stock', $onCreate, "stock '$stock' debería ser inválido al crear");
            $this->assertArrayNotHasKey('stock', $onUpdate, 'el stock no se valida al editar');
        }
    }

    public function testStockAcceptsBoundaries(): void
    {
        foreach (['0', '100000'] as $stock) {
            $errors = ProductValidator::validateProduct($this->validProduct(['stock' => $stock]), true);
            $this->assertArrayNotHasKey('stock', $errors, "stock '$stock' debería ser válido");
        }
    }

    public function testMinStockMustBeIntegerInRange(): void
    {
        foreach (['', '-1', '10001', '2.5'] as $minStock) {
            $errors = ProductValidator::validateProduct($this->validProduct(['min_stock' => $minStock]), false);
            $this->assertArrayHasKey('min_stock', $errors, "stock mínimo '$minStock' debería ser inválido");
        }
    }

    public function testStatusMustBeAllowedValue(): void
    {
        $errors = ProductValidator::validateProduct($this->validProduct(['status' => 'deleted']), true);

        $this->assertArrayHasKey('status', $errors);
    }

    public function testNonStringInputIsTreatedAsEmpty(): void
    {
        $errors = ProductValidator::validateProduct($this->validProduct(['sku' => ['array']]), true);

        $this->assertArrayHasKey('sku', $errors);
    }

    public function testValidMovementsHaveNoErrors(): void
    {
        $this->assertSame([], ProductValidator::validateMovement(['type' => 'in', 'quantity' => '1']));
        $this->assertSame([], ProductValidator::validateMovement(['type' => 'out', 'quantity' => '10000']));
    }

    public function testMovementTypeMustBeAllowedValue(): void
    {
        foreach (['', 'adjust', 'IN'] as $type) {
            $errors = ProductValidator::validateMovement(['type' => $type, 'quantity' => '5']);
            $this->assertArrayHasKey('type', $errors, "tipo '$type' debería ser inválido");
        }
    }

    public function testMovementQuantityMustBePositiveIntegerInRange(): void
    {
        foreach (['', '0', '-5', '10001', '1.5', 'x'] as $quantity) {
            $errors = ProductValidator::validateMovement(['type' => 'in', 'quantity' => $quantity]);
            $this->assertArrayHasKey('quantity', $errors, "cantidad '$quantity' debería ser inválida");
        }
    }
}
