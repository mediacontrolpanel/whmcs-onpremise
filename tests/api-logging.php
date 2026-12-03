<?php

// Run separately so the module loads the test transport in place of the XML-RPC library.
require_once __DIR__ . '/module-log.php';

class IXR_Value {}

class IXR_Client
{
    private $scenario;

    public function query($method, $args)
    {
        $this->scenario = $method;
        return $method === 'success';
    }

    public function getResponse()
    {
        return ['status' => 'success', 'usage' => 42];
    }

    public function getErrorMessage()
    {
        return $this->scenario === 'redirect'
            ? 'transport error - HTTP status was redirect'
            : 'connection failed';
    }

    public function getErrorCode()
    {
        return 500;
    }
}

require_once __DIR__ . '/../modules/servers/mediacp/mediacp.php';

$params = ['serverhostname' => 'example.test', 'serverport' => 2020, 'serversecure' => false];
$expectedResults = [
    'success' => ['status' => 'success', 'usage' => 42],
    'invalid-key' => [
        'status' => 'failed',
        'error' => 'The provided API key for the server is not valid. Refer to https://www.mediacp.net/documentation/whmcs-integration-guide/',
    ],
    'redirect' => ['status' => 'failed', 'error' => 'There is a license issue with your MediaCP license at this address of example.test'],
    'transport-error' => ['status' => 'failed', 'error' => 'connection failed'],
];

foreach ($expectedResults as $scenario => $expected) {
    $api = [
        'rpc' => $scenario,
        'args' => ['auth' => $scenario === 'invalid-key' ? 'short' : str_repeat('x', 24)],
        'path' => 'example.test',
    ];
    if (mediacp_api($api, $params) !== $expected) {
        throw new RuntimeException("Unexpected API result for $scenario");
    }
}
