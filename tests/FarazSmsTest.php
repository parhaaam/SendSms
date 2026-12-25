<?php

use Parhaaam\SendSms\Drivers\FarazSms\FarazSms;
use Parhaaam\SendSms\SmsProviderService;

function farazsmsSetEnv(string $key, string $value): void
{
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

function farazsmsDriver(): FarazSms
{
    return new class () extends FarazSms {
        public array $requests = [];

        protected function execute($url, $data = null, $headers = [])
        {
            $this->requests[] = [
                'url' => $url,
                'data' => $data,
                'headers' => $headers,
            ];

            return (object) [
                'status' => 'success',
            ];
        }
    };
}

beforeEach(function () {
    farazsmsSetEnv('farazsms_key', 'test-faraz-api-key');
    farazsmsSetEnv('farazsms_line_number', '90008361');
    farazsmsSetEnv('farazsms_number_format', 'english');
});

it('registers farazsms as a first-class driver in config', function () {
    $config = require __DIR__ . '/../config/sendsms.php';

    expect($config['drivers'])->toHaveKey('farazsms')
        ->and($config['drivers']['farazsms']['provider_class'])->toBe(FarazSms::class)
        ->and($config['drivers']['farazsms'])->toHaveKeys(['key', 'line_number', 'number_format', 'provider_class']);
});

it('implements the sms provider service contract', function () {
    expect(new FarazSms())->toBeInstanceOf(SmsProviderService::class);
});

it('sends simple sms to the farazsms simple endpoint with the expected json payload', function () {
    $driver = farazsmsDriver();

    $driver->sendSms('Hello from Faraz SMS', '90008361', '09120000000');

    expect($driver->requests)->toHaveCount(1)
        ->and($driver->requests[0]['url'])->toBe('https://api.farazsms.com/ws/v1/sms/simple')
        ->and($driver->requests[0]['data'])->toBe([
            'text' => 'Hello from Faraz SMS',
            'recipients' => ['09120000000'],
            'line_number' => '90008361',
            'number_format' => 'english',
        ]);
});

it('sends pattern sms to the farazsms pattern endpoint with the expected json payload', function () {
    $driver = farazsmsDriver();

    $driver->sendLookup('09120000000', 'pattern_code', ['var1' => '1']);

    expect($driver->requests)->toHaveCount(1)
        ->and($driver->requests[0]['url'])->toBe('https://api.farazsms.com/ws/v1/sms/pattern')
        ->and($driver->requests[0]['data'])->toBe([
            'code' => 'pattern_code',
            'attributes' => ['var1' => '1'],
            'recipient' => '09120000000',
            'line_number' => '90008361',
            'number_format' => 'english',
        ]);
});

it('maps sequential lookup tokens to var attributes', function () {
    $driver = farazsmsDriver();

    $driver->sendLookup('09120000000', 'pattern_code', ['12345']);

    expect($driver->requests[0]['data']['attributes'])->toBe(['var1' => '12345']);
});

it('posts simple sms with the Api-Key header and json body', function () {
    $captureFile = sys_get_temp_dir() . '/farazsms-simple-capture.json';
    @unlink($captureFile);

    $port = 18081;
    $router = __DIR__ . '/farazsms-router.php';
    $command = sprintf(
        'FARAZSMS_CAPTURE_FILE=%s php -S 127.0.0.1:%d %s',
        escapeshellarg($captureFile),
        $port,
        escapeshellarg($router)
    );

    $process = proc_open($command, [
        0 => ['pipe', 'r'],
        1 => ['file', '/tmp/farazsms-simple-server.log', 'w'],
        2 => ['file', '/tmp/farazsms-simple-server.log', 'a'],
    ], $pipes);

    expect($process)->not->toBeFalse();

    usleep(200000);

    try {
        $driver = new class ($port) extends FarazSms {
            public function __construct(private int $port)
            {
                parent::__construct();
            }

            protected function getBaseUrl(): string
            {
                return 'http://127.0.0.1:' . $this->port;
            }
        };

        $response = $driver->sendSms('Hello from Faraz SMS', '90008361', '09120000000');

        expect($response->status)->toBe('success');

        $captured = json_decode(file_get_contents($captureFile), true);

        expect($captured['method'])->toBe('POST')
            ->and($captured['uri'])->toBe('/ws/v1/sms/simple')
            ->and($captured['headers']['Api-Key'] ?? null)->toBe('test-faraz-api-key')
            ->and($captured['headers']['Content-Type'] ?? null)->toContain('application/json')
            ->and($captured['headers']['Accept'] ?? null)->toBe('application/json')
            ->and(json_decode($captured['body'], true))->toBe([
                'text' => 'Hello from Faraz SMS',
                'recipients' => ['09120000000'],
                'line_number' => '90008361',
                'number_format' => 'english',
            ]);
    } finally {
        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }
        proc_terminate($process);
        proc_close($process);
        @unlink($captureFile);
    }
});

it('posts pattern sms with the Api-Key header and json body', function () {
    $captureFile = sys_get_temp_dir() . '/farazsms-pattern-capture.json';
    @unlink($captureFile);

    $port = 18082;
    $router = __DIR__ . '/farazsms-router.php';
    $command = sprintf(
        'FARAZSMS_CAPTURE_FILE=%s php -S 127.0.0.1:%d %s',
        escapeshellarg($captureFile),
        $port,
        escapeshellarg($router)
    );

    $process = proc_open($command, [
        0 => ['pipe', 'r'],
        1 => ['file', '/tmp/farazsms-pattern-server.log', 'w'],
        2 => ['file', '/tmp/farazsms-pattern-server.log', 'a'],
    ], $pipes);

    expect($process)->not->toBeFalse();

    usleep(200000);

    try {
        $driver = new class ($port) extends FarazSms {
            public function __construct(private int $port)
            {
                parent::__construct();
            }

            protected function getBaseUrl(): string
            {
                return 'http://127.0.0.1:' . $this->port;
            }
        };

        $response = $driver->sendLookup('09120000000', 'pattern_code', ['var1' => '1']);

        expect($response->status)->toBe('success');

        $captured = json_decode(file_get_contents($captureFile), true);

        expect($captured['method'])->toBe('POST')
            ->and($captured['uri'])->toBe('/ws/v1/sms/pattern')
            ->and($captured['headers']['Api-Key'] ?? null)->toBe('test-faraz-api-key')
            ->and($captured['headers']['Content-Type'] ?? null)->toContain('application/json')
            ->and($captured['headers']['Accept'] ?? null)->toBe('application/json')
            ->and(json_decode($captured['body'], true))->toBe([
                'code' => 'pattern_code',
                'attributes' => ['var1' => '1'],
                'recipient' => '09120000000',
                'line_number' => '90008361',
                'number_format' => 'english',
            ]);
    } finally {
        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }
        proc_terminate($process);
        proc_close($process);
        @unlink($captureFile);
    }
});
