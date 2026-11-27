<?php

declare(strict_types=1);

namespace Radowoj\Invoicer\Invoice;

/**
 * Invoice position taxed under the VAT margin scheme (procedura marży).
 *
 * The position's prices (gross unit price, gross total price) are selling prices.
 * Standard VAT does not apply to the position itself; VAT is due only on the margin,
 * i.e. on the difference between the selling price and the purchase price,
 * at the margin tax rate.
 */
interface MarginPositionInterface extends PositionInterface
{
    /**
     * @param string $unitPrice purchase price (kwota nabycia) of a single unit, decimal with two decimal digits
     */
    public function setPurchaseUnitPrice(string $unitPrice): MarginPositionInterface;

    public function getPurchaseUnitPrice(): string;

    /**
     * @return string purchase price of the whole position (unit purchase price * quantity)
     */
    public function getPurchaseTotalPrice(): string;

    /**
     * @param float $taxRatePercent VAT rate applied to the margin, e.g. 23
     */
    public function setMarginTaxRatePercent(float $taxRatePercent): MarginPositionInterface;

    public function getMarginTaxRatePercent(): float;
}
