<?php

namespace MediaCP\WHMCS;

use WHMCS\Database\Capsule;
use RuntimeException;

final class Usage
{
    const LABELS = [
        'bandwidth' => 'Data transfer',
        'storage' => 'Storage',
        'customers' => 'Customers',
        'servers' => 'Servers',
        'stream_targets' => 'Stream targets',
    ];

    public static function tenants(array $params)
    {
        return Capsule::table('tblhosting as h')
            ->join('tblproducts as p', 'p.id', '=', 'h.packageid')
            ->join('mod_mediacp_fields as f', 'f.service_id', '=', 'h.id')
            ->where('p.servertype', 'mediacp')
            ->where('h.server', $params['serverid'])
            ->whereIn('h.domainstatus', ['Active', 'Suspended'])
            ->where('h.domain', '<>', '')
            ->get(['h.id', 'h.domain', 'h.username', 'p.configoption9', 'f.CustomerID', 'f.ServiceID'])
            ->groupBy('domain');
    }

    public static function read(Panel $panel, array $params, array $fields, bool $targets = true): array
    {
        $id = (int) $fields['ServiceID'];
        $customer = (int) $fields['CustomerID'];
        if (!empty($params['configoption9'])) {
            return self::reseller($panel, $customer, $params['username']);
        }
        $service = $panel->service($id, $customer, $params['username'], $params['domain'], $params['serverhostname']);
        $info = $panel->request("$id/media-service/json-service-info");
        $usage = self::resources($info);
        $limits = self::resources($info, 'Limit');
        if ($targets) {
            $usage['stream_targets'] = $service['stream_targets_count'] ?? self::targets($panel, $id);
            $limits['stream_targets'] = $service['stream_targets_limit'] ?? null;
        }
        return compact('service', 'info', 'usage', 'limits');
    }

    public static function billable(array $data): array
    {
        $values = $data['usage'];
        $service = $data['service'] ?? null;
        if ($service && in_array($service['plugin'], ['icecast', 'icecast_kh', 'shoutcast198', 'shoutcast2'], true)
            && ($service['shared_storage'] ?? true)) {
            // Older panels cannot tell us whether this entire library is also billed elsewhere.
            unset($values['storage']);
        }
        return array_filter($values, static function ($value) {
            return is_numeric($value) && $value >= 0;
        });
    }

    public static function resources(array $info, string $suffix = ''): array
    {
        $result = [];
        foreach (['bandwidth', 'storage'] as $key) {
            $bytes = $info[$key . $suffix] ?? null;
            if (!is_numeric($bytes) || $bytes < 0) {
                throw new RuntimeException('Incomplete MediaCP usage data.');
            }
            $result[$key] = $bytes / 1000000000;
        }
        return $result;
    }

    private static function targets(Panel $panel, int $id): ?int
    {
        try {
            $rows = $panel->request("$id/stream-targets/list");
            foreach ($rows as $row) {
                if (!isset($row['id'])) {
                    return null;
                }
            }
            return count($rows);
        } catch (RuntimeException $e) {
            return null;
        }
    }

    private static function reseller(Panel $panel, int $id, string $username): array
    {
        if (!$id || !$username) {
            throw new RuntimeException('Link the reseller account before collecting usage.');
        }
        $data = $panel->request("user/reseller-usage/$id");
        if ((int) ($data['id'] ?? 0) !== $id || ($data['username'] ?? '') !== $username
            || !isset($data['active'], $data['usage'], $data['limits'])) {
            throw new RuntimeException('Incorrect reseller account mapping.');
        }
        foreach (['usage', 'limits'] as $key) {
            foreach (['storage', 'bandwidth'] as $resource) {
                $bytes = $data[$key][$resource] ?? null;
                $data[$key][$resource] = is_numeric($bytes) && $bytes >= 0 ? $bytes / 1000000000 : null;
            }
        }
        return $data;
    }

    public static function update(array $params)
    {
        $failed = 0;
        $panel = new Panel($params);
        foreach (self::tenants($params) as $rows) {
            if ($rows->count() !== 1) {
                $failed++;
                continue;
            }
            $row = (array) $rows->first();
            try {
                $data = self::read($panel, $row + $params, $row, false);
                if (!isset($data['usage']['bandwidth'], $data['usage']['storage'])) {
                    $failed++;
                    continue;
                }
                $changes = [
                    'bwusage' => round($data['usage']['bandwidth'] * 1000),
                    'diskusage' => round($data['usage']['storage'] * 1000),
                    'lastupdate' => Capsule::raw('now()'),
                ];
                if (isset($data['limits']['bandwidth'], $data['limits']['storage'])) {
                    $changes['bwlimit'] = round($data['limits']['bandwidth'] * 1000);
                    $changes['disklimit'] = round($data['limits']['storage'] * 1000);
                }
                Capsule::table('tblhosting')->where('server', $params['serverid'])->where('id', $row['id'])->update($changes);
            } catch (RuntimeException $e) {
                $failed++;
            }
        }
        return $failed ? "Unable to verify usage for $failed service(s)." : 'success';
    }
}
