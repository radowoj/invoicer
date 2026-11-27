<?php

declare(strict_types=1);

namespace Radowoj\Invoicer\Tests\Invoice;

use PHPUnit\Framework\TestCase;
use Radowoj\Invoicer\Invoice\MarginPosition;
use Radowoj\Invoicer\Invoice\MarginPositionInterface;
use Radowoj\Invoicer\Invoice\PositionInterface;
use Radowoj\Invoicer\Invoice\Positions\Collection;

class MarginPositionTest extends TestCase
{

    public function testIsAPosition()
    {
        $position = new MarginPosition();
        $this->assertInstanceOf(PositionInterface::class, $position);
        $this->assertInstanceOf(MarginPositionInterface::class, $position);
    }


    public function testGrossPriceIsTakenAsItIs()
    {
        $position = new MarginPosition();
        $position->setGrossUnitPrice('12.34')->setQuantity(3);

        $this->assertSame('12.34', $position->getGrossUnitPrice());
        $this->assertSame('37.02', $position->getGrossTotalPrice());
    }


    public function testNetPriceEqualsGrossPrice()
    {
        $position = new MarginPosition();
        $position->setGrossUnitPrice('99.99')->setQuantity(2);

        $this->assertSame('99.99', $position->getNetUnitPrice());
        $this->assertSame('199.98', $position->getNetTotalPrice());
    }


    public function testStandardTaxRateIsZero()
    {
        $position = new MarginPosition();
        $this->assertSame(0.0, $position->getTaxRatePercent());
        $this->assertSame(0.0, $position->getTaxRateDecimal());
    }


    public function testExceptionOnSettingStandardTaxRate()
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('use setMarginTaxRatePercent() instead');

        $position = new MarginPosition();
        $position->setTaxRatePercent(23);
    }


    public function testPurchasePrice()
    {
        $position = new MarginPosition();
        $position->setPurchaseUnitPrice('3.33')->setQuantity(3);

        $this->assertSame('3.33', $position->getPurchaseUnitPrice());
        $this->assertSame('9.99', $position->getPurchaseTotalPrice());
    }


    public function testExceptionOnGettingNotSetPurchasePrice()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Purchase price has not been set');

        $position = new MarginPosition();
        $position->getPurchaseTotalPrice();
    }


    public function testExceptionOnInvalidPurchasePriceFormat()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Input string must be numeric (integer or decimal with two decimal digits)');

        $position = new MarginPosition();
        $position->setPurchaseUnitPrice('1,50');
    }


    public function testMarginTaxRate()
    {
        $position = new MarginPosition();
        $position->setMarginTaxRatePercent(23);
        $this->assertSame(23.0, $position->getMarginTaxRatePercent());
    }


    public function testExceptionOnGettingNotSetMarginTaxRate()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Margin tax rate has not been set');

        $position = new MarginPosition();
        $position->getMarginTaxRatePercent();
    }


    public function testExceptionOnNegativeMarginTaxRate()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Margin tax rate percent must be zero or greater');

        $position = new MarginPosition();
        $position->setMarginTaxRatePercent(-1);
    }


    public function testExceptionOnMarginTaxRateWithMoreThanTwoDecimalDigits()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Margin tax rate percent must have at most two decimal digits');

        $position = new MarginPosition();
        $position->setMarginTaxRatePercent(8.125);
    }


    public function testMarginTaxRateWithTwoDecimalDigits()
    {
        $position = new MarginPosition();
        $position->setMarginTaxRatePercent(8.25);
        $this->assertSame(8.25, $position->getMarginTaxRatePercent());
    }


    public function testExceptionOnSettingNetPrice()
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('use setGrossUnitPrice() instead');

        $position = new MarginPosition();
        $position->setNetUnitPrice('100.00');
    }


    public function testCollectionTotals()
    {
        $collection = new Collection();
        $collection->add(
            (new MarginPosition())->setPurchaseUnitPrice('20.00')->setGrossUnitPrice('150.00')->setQuantity(2)
        );
        $collection->add(
            (new MarginPosition())->setPurchaseUnitPrice('3.33')->setGrossUnitPrice('12.34')->setQuantity(3)
        );

        $this->assertSame('337.02', $collection->getGrossTotal());
        $this->assertSame('337.02', $collection->getNetTotal());
    }


    public static function marginValuesProvider(): array
    {
        return [
            // gross unit price, purchase unit price, quantity, margin tax rate => margin gross, tax, net
            'example from docs' => ['100.00', '80.00', 2, 23, '40.00', '7.48', '32.52'],
            'rounding down' => ['12.34', '3.33', 3, 8, '27.03', '2.00', '25.03'],
            'rounding up' => ['150.00', '20.00', 2, 23, '260.00', '48.62', '211.38'],
            'fractional rate' => ['10.00', '5.00', 1, 8.5, '5.00', '0.39', '4.61'],
            'zero rate' => ['10.00', '5.00', 1, 0, '5.00', '0.00', '5.00'],
            'zero margin' => ['60.00', '60.00', 1, 23, '0.00', '0.00', '0.00'],
            'negative margin has no tax' => ['50.00', '60.00', 1, 23, '-10.00', '0.00', '-10.00'],
            'zero quantity' => ['100.00', '80.00', 0, 23, '0.00', '0.00', '0.00'],
            'negative quantity reverses tax' => ['100.00', '80.00', -1, 23, '-20.00', '-3.74', '-16.26'],
            'negative quantity of item sold below purchase price' => ['50.00', '60.00', -1, 23, '10.00', '0.00', '10.00'],
            'tiny negative tax is not printed as -0.00' => ['10.01', '10.00', -1, 23, '-0.01', '0.00', '-0.01'],
        ];
    }


    /**
     * @dataProvider marginValuesProvider
     */
    public function testMarginValues(
        string $grossUnitPrice,
        string $purchaseUnitPrice,
        int $quantity,
        float $marginTaxRate,
        string $expectedMarginGross,
        string $expectedMarginTax,
        string $expectedMarginNet
    ) {
        $position = new MarginPosition();
        $position->setPurchaseUnitPrice($purchaseUnitPrice)
            ->setMarginTaxRatePercent($marginTaxRate)
            ->setGrossUnitPrice($grossUnitPrice)
            ->setQuantity($quantity);

        $this->assertSame($expectedMarginGross, $position->getMarginGrossTotalPrice(), 'margin gross');
        $this->assertSame($expectedMarginTax, $position->getMarginTaxTotalPrice(), 'margin tax');
        $this->assertSame($expectedMarginNet, $position->getMarginNetTotalPrice(), 'margin net');
    }


    public function testExceptionOnMarginTaxWithoutMarginTaxRate()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Margin tax rate has not been set');

        $position = new MarginPosition();
        $position->setPurchaseUnitPrice('80.00')->setGrossUnitPrice('100.00')->setQuantity(1);
        $position->getMarginTaxTotalPrice();
    }


    public function testExceptionOnMarginWithoutPurchasePrice()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Purchase price has not been set');

        $position = new MarginPosition();
        $position->setGrossUnitPrice('100.00')->setQuantity(1);
        $position->getMarginGrossTotalPrice();
    }
}
