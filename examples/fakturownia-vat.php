<?php

declare(strict_types=1);

require_once(__DIR__ . '/../vendor/autoload.php');
$config = require_once('config.php');

use Radowoj\Invoicer\Invoice\Party\Seller;
use Radowoj\Invoicer\Invoice\Party\Buyer;
use Radowoj\Invoicer\Invoice\Positions\Collection;
use Radowoj\Invoicer\Invoice\Position;

$seller = new Seller([
    'companyName' => 'Januszpol sp. z o.o.',
    'taxIdentificationNumber' => 'PL5824502734',
    'street' => 'Asfaltowa 123/4',
    'postCode' => '12-345',
    'city' => 'Miasto',
    'country' => 'Polska',
]);

$buyer = new Buyer([
    'companyName' => 'Some Company',
    'taxIdentificationNumber' => 'DE5824502734',
    'personName' => 'Gżdyl Grząślik',
    'street' => 'Brukowa 432/1',
    'postCode' => '54-321',
    'city' => 'Mniejsze Miasto',
    'country' => 'Polska',
]);

$positions = new Collection();

$position = new Position();
$position->setName('Test darkowy')
    ->setTaxRatePercent(23)
    ->setGrossUnitPrice('2.97')
    ->setQuantity(5)
    ->setUnit('szt.');

$positions->add($position);

$position = new Position();
$position->setName('Pozycja faktury za sto osiem brutto')
    ->setTaxRatePercent(8)
    ->setNetUnitPrice('100.00')
    ->setQuantity(1)
    ->setUnit('szt.');
$positions->add($position);

$vat = new \Radowoj\Invoicer\Invoice\Vat($seller, $buyer, $positions);
$vat->setPlaceOfIssue('Wąchock');
//$vat->setLanguageCode('pl');

$fakturowniaConnector = new \Radowoj\Invoicer\Connector\Fakturownia\Connector([]);
$fakturowniaConnector->setToken($config['fakturownia']['token'])
    ->setUsername($config['fakturownia']['username']);

echo "Całkowita cena netto: {$vat->getInvoiceNetTotal()}\n";
echo "Całkowita cena brutto: {$vat->getInvoiceGrossTotal()}\n";

try {
    $response = $fakturowniaConnector->issue($vat);
} catch (Exception $e) {
    echo "Wystąpił błąd podczas wystawiania faktury: {$e->getMessage()}\n";
    exit(1);
}

echo "Kod odpowiedzi API: {$response->getStatusCode()}\n";
echo "Odpowiedź API: {$response->getStatusString()}\n";
echo "Identyfikator zasobu: {$response->getResourceIdentifier()}\n";
echo "Numer wystawionej faktury: {$response->getInvoiceNumber()}\n";
