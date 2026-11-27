<?php

declare(strict_types=1);

require_once(__DIR__ . '/../vendor/autoload.php');
$config = require_once('config.php');

use Radowoj\Invoicer\Invoice\Party\Seller;
use Radowoj\Invoicer\Invoice\Party\Buyer;
use Radowoj\Invoicer\Invoice\Positions\Collection;
use Radowoj\Invoicer\Invoice\MarginPosition;
use Radowoj\Invoicer\Invoice\Position;

$seller = new Seller([
    'companyName' => 'Januszpol sp. z o.o.',
    'taxIdentificationNumber' => '5824502734',
    'street' => 'Asfaltowa 123/4',
    'postCode' => '12-345',
    'city' => 'Miasto',
    'country' => 'Polska',
]);

$buyer = new Buyer([
    'companyName' => 'Some Company',
    'taxIdentificationNumber' => '5824502734',
    'personName' => 'Gżdyl Grząślik',
    'street' => 'Brukowa 432/1',
    'postCode' => '54-321',
    'city' => 'Mniejsze Miasto',
    'country' => 'Polska',
]);

$positions = new Collection();

// Pozycja marżowa: cena sprzedaży brutto idzie 1:1, VAT (23%) liczony jest od marży,
// czyli od różnicy między ceną sprzedaży a ceną zakupu.
$position = new MarginPosition();
$position
    ->setPurchaseUnitPrice('80.00')
    ->setMarginTaxRatePercent(23)
    ->setName('Pozycja marżowa kupiona za 80, sprzedana za 100 brutto')
    ->setGrossUnitPrice('100.00')
    ->setQuantity(2)
    ->setUnit('szt.');
$positions->add($position);

// Faktura marża może zawierać też zwykłe pozycje z VAT (ale co najmniej jedną marżową).
$position = new Position();
$position
    ->setName('Wysyłka')
    ->setTaxRatePercent(23)
    ->setGrossUnitPrice('15.99')
    ->setQuantity(1)
    ->setUnit('szt.');
$positions->add($position);

$marginInvoice = new \Radowoj\Invoicer\Invoice\Margin(
    $seller,
    $buyer,
    $positions,
    null,
    null,
    \Radowoj\Invoicer\Invoice\Margin::PROCEDURE_VAT_MARGIN_COLLECTIBLES
);
$marginInvoice->setPlaceOfIssue('Wąchock');
$marginInvoice->setTransactionDate(new DateTime('2017-12-01'));
$marginInvoice->setDueDate(new DateTime('2018-01-05'));
$marginInvoice->setDescription('Lorem ipsum dolor');
$marginInvoice->setLanguageCode('en');

$fakturowniaConnector = new \Radowoj\Invoicer\Connector\Fakturownia\Connector([]);
$fakturowniaConnector->setToken($config['fakturownia']['token'])
    ->setUsername($config['fakturownia']['username']);

echo "Całkowita cena netto: {$marginInvoice->getInvoiceNetTotal()}\n";
echo "Całkowita cena brutto: {$marginInvoice->getInvoiceGrossTotal()}\n";

// Wartości marży liczone lokalnie, tylko informacyjnie; Fakturownia wylicza je sama.
foreach ($positions as $position) {
    if ($position instanceof MarginPosition) {
        echo "Marża \"{$position->getName()}\": brutto {$position->getMarginGrossTotalPrice()}, "
            . "VAT {$position->getMarginTaxTotalPrice()}, netto {$position->getMarginNetTotalPrice()}\n";
    }
}

try {
    $response = $fakturowniaConnector->issue($marginInvoice);
} catch (Exception $e) {
    echo "Wystąpił błąd podczas wystawiania faktury: {$e->getMessage()}\n";
    exit(1);
}

echo "Kod odpowiedzi API: {$response->getStatusCode()}\n";
echo "Odpowiedź API: {$response->getStatusString()}\n";
echo "Identyfikator zasobu: {$response->getResourceIdentifier()}\n";
echo "Numer wystawionej faktury: {$response->getInvoiceNumber()}\n";
