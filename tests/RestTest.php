<?php

use MediaCP\WHMCS\Overview;
use MediaCP\WHMCS\Panel;
use MediaCP\WHMCS\Usage;
use PHPUnit\Framework\TestCase;

final class RestTest extends TestCase
{
    private function panel(array $responses): Panel
    {
        return new class($responses) extends Panel {
            private $responses;

            public function __construct(array $responses)
            {
                parent::__construct(['serversecure' => 'on', 'serverhostname' => 'panel.example', 'serveraccesshash' => 'token']);
                $this->responses = $responses;
            }

            public function request(string $path, ?array $data = null): array
            {
                if (!isset($this->responses[$path])) {
                    throw new RuntimeException('No response');
                }
                return $this->responses[$path];
            }
        };
    }

    public function testUntrustedResponsesNeverBecomeSuccessfulWrites(): void
    {
        foreach ([['{}', 200], ['<html>', 200], ['{"status":"success"}', 403],
            ['{"status":false}', 200], ['{"status":"failed","error":"private"}', 200]] as $case) {
            try {
                Panel::decode($case[0], $case[1], true);
                self::fail('Write should fail');
            } catch (RuntimeException $e) {
                self::assertStringNotContainsString('private', $e->getMessage());
            }
        }
        self::assertFalse(Panel::decode('{"status":false}', 200, false)['status']);
        self::assertSame('queued', Panel::decode('{"status":"queued"}', 200, true)['status']);
    }

    public function testSecureOriginAndNoCredentialInLink(): void
    {
        $params = ['serversecure' => 1, 'serverhostname' => 'panel.example', 'serveraccesshash' => 'secret'];
        self::assertSame('https://panel.example:2020', (new Panel($params))->origin());
        self::assertSame('https://panel.example', (new Panel($params + ['serverport' => 443]))->origin());
        self::assertStringNotContainsString('secret', mediacp_AdminLink($params));
        $params['serversecure'] = 'off';
        self::assertSame('', mediacp_AdminLink($params));
    }

    public function testRequiresScopedPanelForResellerKey(): void
    {
        $profile = ['is_admin' => false, 'is_reseller' => true];
        self::assertTrue($this->panel(['profile/me' => $profile + ['account_management' => true]])->profile()['is_reseller']);
        $this->expectException(RuntimeException::class);
        $this->panel(['profile/me' => $profile])->profile();
    }

    public function testWrongOwnerCannotUseARecycledServiceId(): void
    {
        $panel = $this->panel(['1/media-service/show' => ['id' => 1, 'user_id' => 42, 'owner' => 'other']]);
        $this->expectException(RuntimeException::class);
        $panel->service(1, 7, 'owner', 'panel.example:8000', 'panel.example');
    }

    public function testStreamingDataIsSeparatedFromPrivatePanelConfiguration(): void
    {
        foreach (['icecast_kh' => 'Audio', 'NginxRtmp' => 'Video'] as $plugin => $type) {
            $service = [
                'id' => 3, 'user_id' => 9, 'owner' => 'client', 'plugin' => $plugin, 'slug' => 'test station',
                'portbase' => 8000, 'unique_id' => 'station', 'password' => 'private', 'stream_targets_limit' => 3,
                'stream_targets_count' => 2, 'public_page' => false, 'shared_storage' => false,
            ];
            $domain = $type === 'Video' ? 'station' : 'panel.example:8000';
            $panel = $this->panel([
                '3/media-service/show' => $service,
                '3/media-service/json-service-info' => [
                    'status' => true, 'connections' => 8, 'storage' => 0, 'storageLimit' => 1000000000,
                    'bandwidth' => 2000000000, 'bandwidthLimit' => 4000000000,
                    'nowPlaying' => ['artist' => 'Artist', 'track' => 'Title'],
                ],
                '3/media-service/track-history?limit=5' => [['text' => 'Earlier title']],
            ]);
            $data = Usage::read($panel, ['username' => 'client', 'domain' => $domain, 'serverhostname' => 'panel.example'],
                ['CustomerID' => 9, 'ServiceID' => 3]);
            self::assertEquals(['storage' => 0, 'bandwidth' => 2, 'stream_targets' => 2], Usage::billable($data));
            self::assertEquals(50, Overview::meters($data, false)[0]['percent']);
            $stream = Overview::stream($panel, $data);
            self::assertSame("https://panel.example:2020/{$type}Player/test%20station?autoplay=0", $stream['player']);
            self::assertSame('', $stream['public']);
            self::assertSame('Artist — Title', $stream['track']);
            self::assertSame('Earlier title', $stream['history'][0]['title']);
            self::assertStringNotContainsString('private', json_encode($stream));
        }
    }

    public function testOnlyVerifiedAndUnambiguousReadingsAreBilled(): void
    {
        $usage = ['bandwidth' => 0, 'storage' => 5, 'stream_targets' => null];
        foreach ([[], ['shared_storage' => true]] as $flags) {
            $service = ['plugin' => 'icecast'] + $flags;
            self::assertSame(['bandwidth' => 0], Usage::billable(compact('service', 'usage')));
        }
        $this->expectException(RuntimeException::class);
        Usage::resources(['storage' => 12]);
    }

    public function testResellerUsageAndLimitsAreScopedAndConverted(): void
    {
        $panel = $this->panel(['user/reseller-usage/5' => [
            'id' => 5, 'username' => 'partner', 'active' => true,
            'usage' => ['bandwidth' => 2500000000, 'storage' => null, 'customers' => 2, 'servers' => 3, 'stream_targets' => 0],
            'limits' => ['bandwidth' => 0, 'storage' => 5000000000, 'customers' => 4, 'servers' => 4],
        ]]);
        $params = ['configoption9' => 12, 'username' => 'partner'];
        $fields = ['CustomerID' => 5, 'ServiceID' => 0];
        $data = Usage::read($panel, $params, $fields);
        self::assertSame(2.5, $data['usage']['bandwidth']);
        self::assertEquals(5, $data['limits']['storage']);
        self::assertCount(4, Usage::billable($data));
        $meters = Overview::meters($data, true);
        self::assertCount(5, $meters);
        self::assertSame('Unlimited', $meters[0]['limit']);
        self::assertSame('Unavailable', $meters[1]['used']);
        self::assertSame([], mediacp_ClientAreaCustomButtonArray($params));
        $params['username'] = 'different';
        $this->expectException(RuntimeException::class);
        Usage::read($panel, $params, $fields);
    }
}
