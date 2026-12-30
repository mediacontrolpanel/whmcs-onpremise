<?php
// Simulate cURL in the module namespace without sending credentials to a server.
namespace MediaCP\WHMCS {
    function curl_init($url) { return new \stdClass(); }
    function curl_setopt_array($handle, $options) { $handle->options = $options; }
    function curl_setopt($handle, $key, $value) { $handle->options[$key] = $value; }
    function curl_getinfo($handle, $key) { return 200; }
    function curl_errno($handle) { return 0; }
    function curl_exec($handle) {
        if (!in_array('Authorization: Bearer test-token', $handle->options[CURLOPT_HTTPHEADER], true)
            || $handle->options[CURLOPT_POSTFIELDS] !== 'password=test-secret') {
            throw new \RuntimeException('Unexpected authentication or body.');
        }
        return '{"status":"success","private":"test-private"}';
    }
}
namespace {
    function logModuleCall($module, $action, $request, $response, $processed = '', array $replaceVars = []) {
        $GLOBALS['record'] = json_encode(func_get_args());
    }
    require __DIR__ . '/bootstrap.php';
    $panel = new MediaCP\WHMCS\Panel(['serversecure' => true, 'serverhostname' => 'panel.example', 'serveraccesshash' => 'test-token']);
    $panel->request('user/update-account/1', ['password' => 'test-secret']);
    if (empty($record) || strpos($record, 'HTTP 200') === false || strpos($record, 'test-') !== false) {
        throw new RuntimeException('Module log must include status only.');
    }
    echo "REST logging passed\n";
}
