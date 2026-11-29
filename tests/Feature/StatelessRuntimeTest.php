<?php

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

test('cron keep alive returns 401 without creating a session when secret is missing or invalid', function () {
    $sessionCookie = config('session.cookie');
    $this->assertDatabaseCount('sessions', 0);

    // Reject requests when CRON_SECRET is not configured, even with a bearer header.
    config()->set('services.cron.secret', '');
    $this->withHeaders(['Authorization' => 'Bearer test-cron-secret'])
        ->getJson(route('cron.keep-alive'))
        ->assertUnauthorized()
        ->assertJson(['status' => 'unauthorized'])
        ->assertCookieMissing($sessionCookie);

    // Reject requests missing the Authorization header when CRON_SECRET is configured.
    $this->flushHeaders();
    config()->set('services.cron.secret', 'test-cron-secret');
    $this->getJson(route('cron.keep-alive'))
        ->assertUnauthorized()
        ->assertJson(['status' => 'unauthorized'])
        ->assertCookieMissing($sessionCookie);

    // Reject requests carrying an invalid bearer token.
    $this->withHeaders(['Authorization' => 'Bearer wrong-secret'])
        ->getJson(route('cron.keep-alive'))
        ->assertUnauthorized()
        ->assertJson(['status' => 'unauthorized'])
        ->assertCookieMissing($sessionCookie);

    $this->assertDatabaseCount('sessions', 0);
});

test('cron keep alive returns 200 and verifies database connectivity statelessly', function () {
    $sessionCookie = config('session.cookie');
    $this->assertDatabaseCount('sessions', 0);

    $executedSql = [];
    DB::listen(function ($query) use (&$executedSql): void {
        $executedSql[] = $query->sql;
    });

    config()->set('services.cron.secret', 'test-cron-secret');

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-cron-secret',
    ])->getJson(route('cron.keep-alive'));

    $response->assertOk()
        ->assertJson([
            'status' => 'ok',
            'database' => 'connected',
        ])
        ->assertJsonStructure([
            'status',
            'database',
            'checked_at',
        ])
        ->assertCookieMissing($sessionCookie);

    expect($executedSql)->toContain('SELECT 1');
    $this->assertDatabaseCount('sessions', 0);
});

test('cron keep alive returns 503 without leaking database exception details on failure', function () {
    config()->set('services.cron.secret', 'test-cron-secret');

    DB::partialMock()
        ->shouldReceive('select')
        ->once()
        ->with('SELECT 1')
        ->andThrow(new RuntimeException('SQLSTATE[08006] sensitive-db-host-leak'));

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-cron-secret',
    ])->getJson(route('cron.keep-alive'));

    $response->assertStatus(503)
        ->assertJson([
            'status' => 'error',
            'message' => 'Database connectivity check failed.',
        ])
        ->assertDontSee('SQLSTATE')
        ->assertDontSee('sensitive-db-host-leak');
});

test('trusted proxies resolve forwarded https scheme and host for requests and generated urls', function () {
    $response = $this->withServerVariables([
        'REMOTE_ADDR' => '10.0.0.10',
    ])->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'puskesmap.example.test',
    ])->get('/map');

    $response->assertRedirect('https://puskesmap.example.test/peta');

    expect(request()->isSecure())->toBeTrue()
        ->and(route('peta'))->toBe('https://puskesmap.example.test/peta')
        ->and(url('/peta'))->toBe('https://puskesmap.example.test/peta');
});

test('dompdf config resolves env configurable paths and renders pdf stream cleanly', function () {
    $tempDir = sys_get_temp_dir();
    $envKeys = ['DOMPDF_FONT_DIR', 'DOMPDF_FONT_CACHE', 'DOMPDF_TEMP_DIR'];
    $previous = [];

    foreach ($envKeys as $key) {
        $previous[$key] = [
            'getenv' => getenv($key),
            'env' => $_ENV[$key] ?? null,
            'server' => $_SERVER[$key] ?? null,
        ];

        putenv("{$key}={$tempDir}");
        $_ENV[$key] = $tempDir;
        $_SERVER[$key] = $tempDir;
    }

    try {
        $resolvedConfig = require config_path('dompdf.php');
    } finally {
        foreach ($envKeys as $key) {
            if ($previous[$key]['getenv'] === false) {
                putenv($key);
            } else {
                putenv("{$key}={$previous[$key]['getenv']}");
            }

            if ($previous[$key]['env'] === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $previous[$key]['env'];
            }

            if ($previous[$key]['server'] === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $previous[$key]['server'];
            }
        }
    }

    expect($resolvedConfig['options']['font_dir'])->toBe($tempDir)
        ->and($resolvedConfig['options']['font_cache'])->toBe($tempDir)
        ->and($resolvedConfig['options']['temp_dir'])->toBe($tempDir)
        ->and($resolvedConfig['options']['enable_php'])->toBeFalse()
        ->and($resolvedConfig['options']['enable_remote'])->toBeFalse()
        ->and($resolvedConfig['options']['chroot'])->toBe(realpath(base_path()));

    config()->set('dompdf.options.font_dir', $tempDir);
    config()->set('dompdf.options.font_cache', $tempDir);
    config()->set('dompdf.options.temp_dir', $tempDir);

    $pdf = Pdf::loadHTML('<html><body><h1>PuskesMap Stateless PDF</h1></body></html>');
    $options = $pdf->getDomPDF()->getOptions();
    $streamResponse = $pdf->stream('stateless-runtime-check.pdf');

    expect($options->getFontDir())->toBe($tempDir)
        ->and($options->getFontCache())->toBe($tempDir)
        ->and($options->getTempDir())->toBe($tempDir)
        ->and($streamResponse->getStatusCode())->toBe(200)
        ->and($streamResponse->headers->get('content-type'))->toBe('application/pdf')
        ->and(str_starts_with((string) $streamResponse->getContent(), '%PDF'))->toBeTrue();
});
