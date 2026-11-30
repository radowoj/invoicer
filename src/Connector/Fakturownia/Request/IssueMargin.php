<?php

namespace Radowoj\Invoicer\Connector\Fakturownia\Request;

use Radowoj\Invoicer\Connector\Fakturownia\Request;
use Radowoj\Invoicer\Invoice\Margin;
use Radowoj\Invoicer\Invoice\MarginPositionInterface;
use Radowoj\Invoicer\Invoice\PositionInterface;
use Radowoj\Invoicer\Connector\ConnectorResponseInterface;
use Radowoj\Invoicer\Connector\Fakturownia\Response\IssueResponse;

class IssueMargin extends Request
{
    protected $endpoint = 'https://__USERNAME__.fakturownia.pl/invoices.json';

    protected $kind = 'vat_margin';

    public function __construct(Margin $invoice)
    {
        $this->invoice = $invoice;
    }


    /**
     * Creates response of class associated with this request type
     * @param array $response
     * @return ConnectorResponseInterface
     */
    protected function createResponse(array $response): ConnectorResponseInterface
    {
        return new IssueResponse($response);
    }


    /**
     * Margin positions are sent with tax "disabled", purchase price and margin tax rate;
     * regular positions (allowed on a mixed margin invoice) are sent as on a VAT invoice.
     *
     * @param PositionInterface $position
     * @return array
     */
    protected function getInvoicePosition(PositionInterface $position): array
    {
        if (!$position instanceof MarginPositionInterface) {
            return parent::getInvoicePosition($position);
        }

        return [
            'name' => $position->getName(),
            'tax' => 'disabled',
            'total_price_gross' => $position->getGrossTotalPrice(),
            'quantity' => $position->getQuantity(),
            'total_purchase_price' => $position->getPurchaseTotalPrice(),
            'vat_margin_tax' => $this->formatTaxRate($position->getMarginTaxRatePercent()),
        ] + $this->getQuantityUnit($position);
    }


    /**
     * Formats tax rate the way Fakturownia documents it, e.g. 23.0 => "23", 8.5 => "8.5"
     *
     * @param float $taxRatePercent
     * @return string
     */
    protected function formatTaxRate(float $taxRatePercent): string
    {
        return rtrim(rtrim(sprintf('%.2F', $taxRatePercent), '0'), '.');
    }
}
