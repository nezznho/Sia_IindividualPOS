<?php

namespace App\Integrations;

use App\Models\IntegrationLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Base HTTP client for one partner system.
 *
 * - JSON in and out (Accept / Content-Type: application/json)
 * - Timeout from config (10 s background, 3 s while rendering a page)
 * - Up to 2 retries on timeouts and 5xx answers (background calls only)
 * - Every attempt is written to integration_logs; secrets are never logged
 */
abstract class IntegrationClient
{
    /** Key in config('integrations.systems') */
    protected string $system;

    public static function make(): static
    {
        return app(static::class);
    }

    public function system(): string
    {
        return $this->system;
    }

    public function config(?string $key = null, $default = null)
    {
        return config("integrations.systems.{$this->system}" . ($key ? ".{$key}" : ''), $default);
    }

    public function label(): string
    {
        return $this->config('label', ucfirst($this->system));
    }

    public function baseUrl(): ?string
    {
        $url = rtrim((string) $this->config('base_url'), '/');

        return $url !== '' ? $url : null;
    }

    public function hasKey(): bool
    {
        return filled($this->config('key'));
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl() && (! $this->config('key_required') || $this->hasKey());
    }

    /** Key shown as e.g. "7a75…b0b" */
    public static function mask(?string $secret): string
    {
        if (blank($secret)) {
            return '(not set)';
        }

        return strlen($secret) <= 8
            ? str_repeat('•', strlen($secret))
            : substr($secret, 0, 4) . '…' . substr($secret, -3);
    }

    public function maskedKey(): string
    {
        return static::mask($this->config('key'));
    }

    protected function headers(): array
    {
        $headers = [
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
            'User-Agent'   => 'GreenCart-POS-Integration/1.0',
        ];

        if ($this->hasKey()) {
            $header = $this->config('key_header');
            $headers[$header] = strcasecmp($header, 'Authorization') === 0
                ? 'Bearer ' . $this->config('key')
                : $this->config('key');
        }

        return $headers;
    }

    public function healthUrl(): ?string
    {
        if ($url = $this->config('health_url')) {
            return $url;
        }

        return $this->baseUrl() ? $this->baseUrl() . '/health' : null;
    }

    /**
     * Send one request. Returns the response for any HTTP status;
     * throws IntegrationException only when no answer was received.
     *
     * @param bool $interactive true while rendering a page: short timeout, no retries
     */
    public function send(string $method, string $path, array $body = [], array $query = [], bool $interactive = false): Response
    {
        if (! $this->baseUrl()) {
            throw new IntegrationException("{$this->label()} base URL is not configured.");
        }

        $url     = Str::startsWith($path, 'http') ? $path : $this->baseUrl() . '/' . ltrim($path, '/');
        $method  = strtoupper($method);
        $timeout = $interactive ? config('integrations.ui_timeout', 3) : config('integrations.timeout', 10);
        $retries = $interactive ? 0 : config('integrations.retries', 2);

        for ($attempt = 0; ; $attempt++) {
            $started = microtime(true);

            try {
                $request = Http::withHeaders($this->headers())
                    ->timeout($timeout)
                    ->connectTimeout(min($timeout, 5));

                $response = $method === 'GET'
                    ? $request->get($url, $query)
                    : $request->send($method, $url, array_filter([
                        'query' => $query ?: null,
                        'json'  => $body ?: null,
                    ]));

                $this->log($method, $url, $query, $response->status(), $started,
                    $response->successful() ? null : Str::limit($response->body(), 500));

                if ($response->serverError() && $attempt < $retries) {
                    usleep(300_000 * ($attempt + 1));
                    continue;
                }

                return $response;
            } catch (ConnectionException $e) {
                $this->log($method, $url, $query, null, $started, $e->getMessage());

                if ($attempt < $retries) {
                    usleep(300_000 * ($attempt + 1));
                    continue;
                }

                throw new IntegrationException("{$this->label()} unreachable: " . $e->getMessage());
            }
        }
    }

    /**
     * Send a request and return the decoded JSON body.
     * Throws IntegrationException for no answer or any non-2xx status.
     */
    public function json(string $method, string $path, array $body = [], array $query = [], bool $interactive = false): array
    {
        $response = $this->send($method, $path, $body, $query, $interactive);

        if (! $response->successful()) {
            $message = $response->json('message') ?? $response->json('error') ?? Str::limit($response->body(), 200);
            throw new IntegrationException(
                "{$this->label()} returned HTTP {$response->status()}: {$message}",
                $response->status(),
                is_array($response->json()) ? $response->json() : null,
            );
        }

        return is_array($response->json()) ? $response->json() : [];
    }

    /** Live health check: ['ok', 'status', 'ms', 'error'] */
    public function health(): array
    {
        $url = $this->healthUrl();

        if (! $url) {
            return ['ok' => false, 'status' => null, 'ms' => null, 'error' => 'Base URL not configured'];
        }

        $started = microtime(true);

        try {
            $response = $this->send('GET', $url, interactive: true);

            return [
                'ok'     => $response->successful(),
                'status' => $response->status(),
                'ms'     => (int) round((microtime(true) - $started) * 1000),
                'error'  => $response->successful() ? null : Str::limit($response->body(), 150),
            ];
        } catch (Throwable $e) {
            return [
                'ok'     => false,
                'status' => null,
                'ms'     => (int) round((microtime(true) - $started) * 1000),
                'error'  => $e->getMessage(),
            ];
        }
    }

    public function lastSuccessAt()
    {
        return IntegrationLog::where('system', $this->system)
            ->whereBetween('status_code', [200, 299])
            ->latest('id')
            ->value('created_at');
    }

    protected function log(string $method, string $url, array $query, ?int $status, float $started, ?string $error): void
    {
        try {
            // Never store secrets: drop key/token query values
            $safeQuery = collect($query)->map(fn ($v, $k) => preg_match('/key|token|secret|password/i', $k) ? '***' : $v)->all();
            $logUrl    = $safeQuery ? $url . '?' . http_build_query($safeQuery) : $url;

            IntegrationLog::create([
                'system'      => $this->system,
                'method'      => $method,
                'url'         => Str::limit($logUrl, 490),
                'status_code' => $status,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'error'       => $error ? Str::limit($error, 1000) : null,
            ]);
        } catch (Throwable $e) {
            // Logging must never break the call itself
            Log::warning("integration_logs write failed: {$e->getMessage()}");
        }
    }
}
