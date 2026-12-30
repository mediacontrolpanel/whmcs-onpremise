<?php

namespace MediaCP\WHMCS;

use WHMCS\UsageBilling\Contracts\Metrics\MetricInterface;
use WHMCS\UsageBilling\Contracts\Metrics\ProviderInterface;
use WHMCS\UsageBilling\Metrics\Metric;
use WHMCS\UsageBilling\Metrics\Units\GigaBytes;
use WHMCS\UsageBilling\Metrics\Units\WholeNumber;
use WHMCS\UsageBilling\Metrics\Usage as Reading;

final class MetricsProvider implements ProviderInterface
{
    private $params;

    public function __construct(array $params)
    {
        $this->params = $params;
    }

    public function metrics()
    {
        $metrics = [];
        foreach (Usage::LABELS as $key => $label) {
            if (array_key_exists('configoption9', $this->params) && empty($this->params['configoption9'])
                && in_array($key, ['customers', 'servers'], true)) {
                continue;
            }
            $unit = in_array($key, ['storage', 'bandwidth'], true)
                ? new GigaBytes() : new WholeNumber($label, rtrim(strtolower($label), 's'), strtolower($label));
            $type = $key === 'bandwidth' ? MetricInterface::TYPE_PERIOD_MONTH : MetricInterface::TYPE_SNAPSHOT;
            $metrics[] = new Metric($key, $label, $type, $unit);
        }
        return $metrics;
    }

    public function usage()
    {
        $result = [];
        foreach (Usage::tenants($this->params) as $domain => $rows) {
            $result[$domain] = $this->readings($rows);
        }
        return $result;
    }

    public function tenantUsage($tenant)
    {
        return $this->readings(Usage::tenants($this->params)->get($tenant));
    }

    private function readings($rows): array
    {
        if (!$rows || $rows->count() !== 1) {
            return [];
        }
        $row = (array) $rows->first();
        try {
            $data = Usage::read(new Panel($this->params), $row + $this->params, $row);
        } catch (\RuntimeException $e) {
            return [];
        }
        $result = [];
        $values = Usage::billable($data);
        foreach ($this->metrics() as $metric) {
            $value = $values[$metric->systemName()] ?? null;
            if ($value !== null) {
                $result[] = $metric->withUsage(new Reading($value));
            }
        }
        return $result;
    }
}
