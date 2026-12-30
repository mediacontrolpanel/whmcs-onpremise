<?php

namespace MediaCP\WHMCS;

final class Overview
{
    public static function render(array $params): array
    {
        $reseller = !empty($params['configoption9']);
        $model = [
            'name' => $params['domain'] ?: $params['username'],
            'type' => $reseller ? 'Reseller account' : 'Streaming service',
            'status' => 'Unavailable', 'online' => false, 'panel' => '', 'available' => false,
        ];
        try {
            $panel = new Panel($params);
            $model['panel'] = $panel->origin() . '/';
            $fields = mediacp_AdminServicesTabFieldsGet($params);
            $data = Usage::read($panel, $params, $fields);
            $model['meters'] = self::meters($data, $reseller);
            if ($reseller) {
                $model['name'] = $params['username'];
                $model['online'] = (bool) $data['active'];
                $model['status'] = $model['online'] ? 'Active' : 'Suspended';
            } else {
                $model = self::stream($panel, $data) + $model;
            }
            $model['available'] = true;
        } catch (\Throwable $e) {
            // Billing details remain accessible even during a panel outage.
        }
        return [
            'tabOverviewReplacementTemplate' => $reseller ? 'templates/reseller.tpl' : 'templates/streaming.tpl',
            'templateVariables' => ['mcp' => $model],
        ];
    }

    public static function meters(array $data, bool $reseller): array
    {
        $meters = [];
        foreach (Usage::LABELS as $key => $label) {
            if (!$reseller && in_array($key, ['customers', 'servers'], true)) {
                continue;
            }
            $value = $data['usage'][$key] ?? null;
            $limit = $data['limits'][$key] ?? null;
            $unit = in_array($key, ['storage', 'bandwidth'], true) ? ' GB' : '';
            $unlimited = $key === 'stream_targets' ? -1 : 0;
            $meters[] = [
                'label' => $label,
                'used' => is_numeric($value) ? round($value, 3) . $unit : 'Unavailable',
                'limit' => !is_numeric($limit) ? '' : ($limit == $unlimited ? 'Unlimited' : round($limit, 3) . $unit),
                'percent' => is_numeric($value) && $limit > 0 ? min(100, round(100 * $value / $limit)) : null,
            ];
        }
        return $meters;
    }

    public static function stream(Panel $panel, array $data): array
    {
        $service = $data['service'];
        $info = $data['info'];
        $video = Panel::isVideo($service);
        $slug = rawurlencode($service['slug'] ?? '');
        $origin = $panel->origin();
        $suspended = !empty($service['suspended']);
        $history = [];
        try {
            $rows = $panel->request((int) $service['id'] . '/media-service/track-history?limit=5');
            foreach (array_slice($rows, 0, 5) as $row) {
                if (!empty($row['text']) && is_string($row['text'])) {
                    $history[] = ['title' => $row['text'], 'when' => $row['when'] ?? ''];
                }
            }
        } catch (\RuntimeException $e) {
            // Live inputs may not provide track history.
        }
        $now = $info['nowPlaying'] ?? [];
        return [
            'video' => $video,
            'type' => $video ? 'Video streaming' : 'Audio streaming',
            'online' => !$suspended && !empty($info['status']),
            'status' => $suspended ? 'Suspended' : ($info['broadcasting']['readable'] ?? ($info['status'] ? 'Online' : 'Offline')),
            'audience' => (int) ($info['connections'] ?? 0),
            'capacity' => (int) ($service['maxuser'] ?? 0),
            'track' => implode(' — ', array_filter([$now['artist'] ?? '', $now['track'] ?? ''])),
            'history' => $history,
            'public' => $slug && ($service['public_page'] ?? true) ? "$origin/public/$slug" : '',
            'player' => !$slug || $suspended ? '' : $origin . ($video ? '/VideoPlayer/' : '/AudioPlayer/') . $slug . '?autoplay=0',
        ];
    }
}
