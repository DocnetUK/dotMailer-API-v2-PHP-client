<?php

$sourceDirectory = isset($argv[1]) ? $argv[1] : dirname(__DIR__) . '/src';
$diagnostics = array();
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) use (&$diagnostics) {
    $diagnostics[] = basename($file) . ':' . $line . ': ' . $message;
    return true;
});
spl_autoload_register(function ($class) use ($sourceDirectory) {
    $prefix = 'DotMailer\\Api\\';
    if (strpos($class, $prefix) === 0) {
        require $sourceDirectory . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});
require __DIR__ . '/fixtures/RecordingClient.php';
$assertions = 0;
$assertSame = function ($expected, $actual, $case) use (&$assertions) {
    if ($expected !== $actual) {
        throw new RuntimeException($case . ' failed');
    }
    ++$assertions;
};

$values = array('Mary "QA" & Co', '', 0, 12.5, true, false, array('wine', 'events'), null);
foreach ($values as $value) {
    $data = new \DotMailer\Api\DataTypes\ApiContactData(array('key' => 'FIRSTNAME', 'value' => $value));
    $assertSame(array('Key' => 'FIRSTNAME', 'Value' => $value), json_decode($data->toJson(), true), 'Contact field JSON');
}

$contactFields = array(
    array('key' => 'FIRSTNAME', 'value' => 'PHP85 QA'),
    array('key' => 'DOGOWNER', 'value' => false),
    array('key' => 'LOCAL', 'value' => 0)
);
$contact = new \DotMailer\Api\DataTypes\ApiContact(array(
    'email' => 'php85-qa@example.invalid',
    'dataFields' => $contactFields
));
$expected = array(
    'Email' => 'php85-qa@example.invalid',
    'DataFields' => array(
        array('Key' => 'FIRSTNAME', 'Value' => 'PHP85 QA'),
        array('Key' => 'DOGOWNER', 'Value' => false),
        array('Key' => 'LOCAL', 'Value' => 0)
    )
);
$assertSame($expected, json_decode($contact->toJson(), true), 'Full contact JSON');
$client = new \DotMailer\Tests\Fixtures\RecordingClient('', '');
$resources = new \DotMailer\Api\Resources\Resources($client);
foreach (array(null, 123) as $addressBookId) {
    $response = $addressBookId === null
        ? $resources->PostContacts($contact)
        : $resources->PostAddressBookContacts($addressBookId, $contact);
    $request = $client->requests[count($client->requests) - 1];
    $assertSame($addressBookId === null ? 'contacts' : 'address-books/123/contacts', $request[0], 'API route');
    $assertSame('POST', $request[1], 'API method');
    $assertSame($expected, json_decode($request[2], true), 'API request payload');
    $assertSame($expected, json_decode($response->toJson(), true), 'API response hydration');
}

$field = new \DotMailer\Api\DataTypes\ApiDataField(array('defaultValue' => 0));
$assertSame(array('DefaultValue' => 0), json_decode($field->toJson(), true), 'Data field default');
$roi = new \DotMailer\Api\DataTypes\ApiCampaignContactRoiDetail(array('value' => 123.45));
$assertSame(array('Value' => 123.45), json_decode($roi->toJson(), true), 'Campaign ROI');
class_exists('DotMailer\\Api\\Container');
if (PHP_VERSION_ID < 80000) {
    $legacyClass = 'DotMailer\\Api\\DataTypes\\Mixed';
    $legacy = new $legacyClass('legacy');
    $assertSame('"legacy"', $legacy->toJson(), 'Legacy class alias');
}
$assertSame(array(), $diagnostics, 'No PHP diagnostics');
echo json_encode(array('php' => PHP_VERSION, 'assertions' => $assertions, 'diagnostics' => $diagnostics)) . "\n";
