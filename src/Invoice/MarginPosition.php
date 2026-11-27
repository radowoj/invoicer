<?php

declare(strict_types=1);

namespace Radowoj\Invoicer\Invoice;

use Exception;
use InvalidArgumentException;
use LogicException;

/**
 * Invoice position taxed under the VAT margin scheme (procedura marży).
 *
 * Prices of this position are gross selling prices and are used as they are:
 * no standard VAT rate applies to the position, so setGrossUnitPrice() stores
 * the price without dividing it by a tax multiplier, and net prices are equal
 * to gross prices. setTaxRatePercent() and setNetUnitPrice() throw LogicException.
 * VAT on the margin is described by the purchase price and the margin tax rate
 * (see MarginPositionInterface).
 *
 * Usage:
 *   (new MarginPosition())
 *       ->setPurchaseUnitPrice('20.00')
 *       ->setMarginTaxRatePercent(23)
 *       ->setName('Item')
 *       ->setGrossUnitPrice('150.00')
 *       ->setQuantity(2);
 */
class MarginPosition extends Position implements MarginPositionInterface
{
    /**
     * @var float|null
     */
    protected $purchaseUnitPrice = null;

    /**
     * @var float|null
     */
    protected $marginTaxRatePercent = null;


    /**
     * @param string $unitPrice
     * @return MarginPositionInterface
     * @throws InvalidArgumentException when price format is invalid
     */
    public function setPurchaseUnitPrice(string $unitPrice): MarginPositionInterface
    {
        $this->purchaseUnitPrice = $this->stringToFloat($unitPrice);
        return $this;
    }


    /**
     * @return string
     * @throws Exception when purchase price is not set
     */
    public function getPurchaseUnitPrice(): string
    {
        $this->assertPurchasePriceIsSet();
        return $this->floatToString($this->purchaseUnitPrice);
    }


    /**
     * @return string
     * @throws Exception when purchase price is not set
     */
    public function getPurchaseTotalPrice(): string
    {
        $this->assertPurchasePriceIsSet();
        return $this->floatToString(
            $this->purchaseUnitPrice * $this->getQuantity()
        );
    }


    /**
     * @param float $taxRatePercent
     * @return MarginPositionInterface
     * @throws InvalidArgumentException when tax rate is negative
     */
    public function setMarginTaxRatePercent(float $taxRatePercent): MarginPositionInterface
    {
        if ($taxRatePercent < 0) {
            throw new InvalidArgumentException('Margin tax rate percent must be zero or greater');
        }
        // the rate is sent to the invoicing service with two decimal digits at most,
        // so reject more precise rates instead of silently calculating with a different one
        if (abs(round($taxRatePercent, 2) - $taxRatePercent) > 1e-9) {
            throw new InvalidArgumentException('Margin tax rate percent must have at most two decimal digits');
        }
        $this->marginTaxRatePercent = round($taxRatePercent, 2);
        return $this;
    }


    /**
     * @return float
     * @throws Exception when margin tax rate is not set
     */
    public function getMarginTaxRatePercent(): float
    {
        if (is_null($this->marginTaxRatePercent)) {
            throw new Exception('Margin tax rate has not been set');
        }
        return $this->marginTaxRatePercent;
    }


    /**
     * Margin of the whole position: gross total (selling) price minus total purchase price.
     * Negative when the position is sold below its purchase price or has a negative quantity (e.g. a return).
     *
     * Informational only (e.g. for debugging), not sent to the invoicing service,
     * which calculates margin values on its own (rounding may differ).
     *
     * @return string
     * @throws Exception when price or purchase price is not set
     */
    public function getMarginGrossTotalPrice(): string
    {
        return $this->floatToString($this->getMarginGrossTotalCents() / 100);
    }


    /**
     * VAT on the margin. The margin already contains the tax,
     * so it is calculated as: margin * rate / (100 + rate).
     * Zero when the unit selling price does not exceed the unit purchase price (no VAT on a negative margin);
     * negative for a negative quantity, so that a return reverses the tax of the original sale.
     *
     * Informational only, see getMarginGrossTotalPrice().
     *
     * @return string
     * @throws Exception when price, purchase price or margin tax rate is not set
     */
    public function getMarginTaxTotalPrice(): string
    {
        return $this->floatToString($this->getMarginTaxTotalCents() / 100);
    }


    /**
     * Margin without VAT: margin gross total minus VAT on the margin.
     *
     * Informational only, see getMarginGrossTotalPrice().
     *
     * @return string
     * @throws Exception when price, purchase price or margin tax rate is not set
     */
    public function getMarginNetTotalPrice(): string
    {
        return $this->floatToString(
            ($this->getMarginGrossTotalCents() - $this->getMarginTaxTotalCents()) / 100
        );
    }


    /**
     * @return float whole number of cents
     */
    protected function getMarginGrossTotalCents(): float
    {
        return round((float)$this->getGrossTotalPrice() * 100) - round((float)$this->getPurchaseTotalPrice() * 100);
    }


    /**
     * @return float whole number of cents
     */
    protected function getMarginTaxTotalCents(): float
    {
        $taxRatePercent = $this->getMarginTaxRatePercent();

        // decided per unit, so that a negative quantity does not look like a negative margin
        $unitMarginCents = round((float)$this->getGrossUnitPrice() * 100) - round((float)$this->getPurchaseUnitPrice() * 100);
        if ($unitMarginCents <= 0) {
            return 0.0;
        }

        // "+ 0.0" turns -0.0 (tiny negative tax rounded to zero) into 0.0, which would otherwise print as "-0.00"
        return round($this->getMarginGrossTotalCents() * $taxRatePercent / (100 + $taxRatePercent)) + 0.0;
    }


    /**
     * Prices of a margin position are gross selling prices, so a "net" price would be ambiguous.
     *
     * @param string $unitPrice
     * @return PositionInterface
     * @throws LogicException always
     */
    public function setNetUnitPrice(string $unitPrice): PositionInterface
    {
        throw new LogicException(
            'Margin position prices are gross selling prices, use setGrossUnitPrice() instead'
        );
    }


    /**
     * Standard VAT rate does not apply to a margin position.
     *
     * @param float $taxRatePercent
     * @return PositionInterface
     * @throws LogicException always
     */
    public function setTaxRatePercent(float $taxRatePercent): PositionInterface
    {
        throw new LogicException(
            'Standard tax rate does not apply to a margin position, use setMarginTaxRatePercent() instead'
        );
    }


    /**
     * Standard VAT rate of a margin position is always zero, so that
     * gross price equals net price (VAT is due on the margin only).
     *
     * @return float
     */
    public function getTaxRatePercent(): float
    {
        return 0.0;
    }


    /**
     * Selling price is taken as it is, without applying any tax rate.
     *
     * @return float
     */
    protected function getTaxMultiplier(): float
    {
        return 1.0;
    }


    /**
     * @throws Exception
     */
    protected function assertPurchasePriceIsSet()
    {
        if (is_null($this->purchaseUnitPrice)) {
            throw new Exception('Purchase price has not been set');
        }
    }
}
