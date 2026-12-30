<?php

namespace MediaCP\WHMCS;

use RuntimeException;

class Panel
{
    private $token;
    private $origin;

    public function __construct(array $params)
    {
        $host = trim($params['serverhostname'] ?? '');
        $port = (int) (($params['serverport'] ?? 0) ?: 2020);
        if (!in_array($params['serversecure'] ?? false, [true, 1, '1', 'on'], true) || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || $port < 1 || $port > 65535) {
            throw new RuntimeException('Configure a valid MediaCP hostname and enable secure connections.');
        }
        $this->origin = 'https://' . $host . ($port === 443 ? '' : ':' . $port);
        $this->token = trim($params['serveraccesshash'] ?? '');
        if ($this->token === '' || preg_match('/[\r\n]/', $this->token)) {
            throw new RuntimeException('Check the MediaCP API key in WHMCS server settings.');
        }
    }

    public function origin(): string
    {
        return $this->origin;
    }

    public function request(string $path, ?array $data = null): array
    {
        $curl = curl_init($this->origin . '/api/' . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $data === null ? 10 : 40,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->token, 'Accept: application/json'],
        ]);
        if ($data !== null) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        $body = curl_exec($curl);
        $http = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_errno($curl);
        // Both user and service responses can include private configuration.
        logModuleCall('mediacp', explode('?', $path)[0], $data === null ? 'GET' : 'POST', "HTTP $http, cURL $error", '', []);
        if ($error) {
            throw new RuntimeException("MediaCP connection failed (cURL $error). Check the panel before retrying.");
        }
        return self::decode($body, $http, $data !== null);
    }

    public static function decode(string $body, int $http, bool $write): array
    {
        $result = json_decode($body, true);
        if ($http < 200 || $http >= 300 || !is_array($result)) {
            throw new RuntimeException("Unexpected MediaCP response (HTTP $http). Check the server and API permissions.");
        }
        $status = $result['status'] ?? null;
        if (!empty($result['error']) || !empty($result['errors']) || in_array($status, ['failed', 'error'], true)
            || ($result['reason'] ?? '') === 'maintenance'
            || ($write && !in_array($status, [true, 'success', 'ok', 'queued', 1], true))) {
            throw new RuntimeException('MediaCP could not complete the request. Check the account, permissions and service settings.');
        }
        return $result;
    }

    public function profile(): array
    {
        $profile = $this->request('profile/me');
        if (empty($profile['is_admin']) && empty($profile['is_reseller'])) {
            throw new RuntimeException('An administrator or reseller API key is required.');
        }
        if (empty($profile['is_admin']) && empty($profile['account_management'])) {
            throw new RuntimeException('Upgrade MediaCP before using a reseller API key.');
        }
        return $profile;
    }

    public function users(): iterable
    {
        $page = 1;
        do {
            $result = $this->request('user/list?page=' . $page);
            if (!isset($result['data'], $result['last_page'], $result['current_page']) || (int) $result['current_page'] !== $page) {
                throw new RuntimeException('Invalid customer list from MediaCP.');
            }
            yield from $result['data'];
        } while (++$page <= $result['last_page']);
    }

    public function services(int $userId = 0): iterable
    {
        $seen = [];
        for ($page = 1; ; $page++) {
            $rows = $this->request('media-service/list?page=' . $page . ($userId ? '&user_id=' . $userId : ''));
            foreach ($rows as $row) {
                if (empty($row['id']) || isset($seen[$row['id']])) {
                    throw new RuntimeException('Incomplete MediaCP service list. Retry the sync.');
                }
                $seen[$row['id']] = true;
                yield $row;
            }
            if (count($rows) < 15) {
                return;
            }
        }
    }

    public function service(int $id, int $owner, string $username, string $domain, string $hostname): array
    {
        if (!$id || !$owner || !$username) {
            throw new RuntimeException('Link the MediaCP customer and service before continuing.');
        }
        $service = $this->request("$id/media-service/show");
        if ((int) ($service['id'] ?? 0) !== $id || (int) ($service['user_id'] ?? 0) !== $owner
            || ($service['owner'] ?? '') !== $username
            || ($domain !== '' && self::domain($service, $hostname) !== $domain)) {
            throw new RuntimeException('MediaCP service ownership or domain mismatch. Check the service mapping.');
        }
        return $service;
    }

    public static function isVideo(array $service): bool
    {
        return in_array($service['plugin'], ['NginxRtmp', 'WowzaMedia', 'Flussonic'], true);
    }

    public static function product(string $plugin): string
    {
        $names = [
            'shoutcast2' => 'Shoutcast 2', 'shoutcast198' => 'Shoutcast 198',
            'icecast' => 'Icecast 2', 'icecast_kh' => 'Icecast 2 KH',
            'WowzaMedia' => 'Wowza Streaming Engine', 'AudioTranscoder' => 'Audio Transcoder',
        ];
        return $names[$plugin] ?? $plugin;
    }

    public static function domain(array $service, string $host): string
    {
        return self::isVideo($service) && !empty($service['unique_id'])
            ? $service['unique_id'] : $host . ':' . $service['portbase'];
    }
}
