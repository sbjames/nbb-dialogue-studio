<?php
declare(strict_types=1);

namespace App\AiAssist\Providers;

final class OpenAiCompatibleProvider implements ProviderInterface
{
    public function generate(array $profile, array $request): ProviderResult
    {
        $start = microtime(true);
        $baseUrl = rtrim((string)($profile['base_url'] ?? ''), '/');
        try {
            $this->validateServerUrl($baseUrl, (string)$profile['execution_mode']);
            $settings = json_decode((string)($profile['settings_json'] ?? '{}'), true) ?: [];
            $payload = [
                'model' => (string)($request['model'] ?? $profile['model']),
                'messages' => $request['messages'] ?? [],
                'temperature' => (float)($settings['temperature'] ?? 0.2),
                'max_tokens' => (int)($settings['max_tokens'] ?? 800),
            ];
            $response = $this->jsonRequest($baseUrl . '/chat/completions', 'POST', $payload, $this->headers($profile), (int)($settings['timeout_seconds'] ?? 45));
            if (!$response['ok']) {
                return new ProviderResult(false, [], ['http_status' => $response['status'], 'body' => $response['body']], $this->errorCode((int)$response['status']), $response['message'], (int)((microtime(true) - $start) * 1000));
            }
            $json = json_decode((string)$response['body'], true);
            if (!is_array($json)) {
                return new ProviderResult(false, [], ['body' => mb_substr((string)$response['body'], 0, 500)], 'MALFORMED_JSON', 'Provider returned malformed JSON.', (int)((microtime(true) - $start) * 1000));
            }
            $candidates = [];
            foreach (($json['choices'] ?? []) as $choice) {
                $content = $choice['message']['content'] ?? $choice['text'] ?? '';
                if (is_string($content)) {
                    $candidates[] = $content;
                }
            }
            if (!$candidates) {
                return new ProviderResult(false, [], ['response' => $json], 'EMPTY_CONTENT', 'Provider returned no text content.', (int)((microtime(true) - $start) * 1000));
            }
            return new ProviderResult(true, $candidates, [
                'provider_request_id' => $json['id'] ?? null,
                'model' => $json['model'] ?? $profile['model'],
                'input_tokens' => $json['usage']['prompt_tokens'] ?? null,
                'output_tokens' => $json['usage']['completion_tokens'] ?? null,
            ], null, null, (int)((microtime(true) - $start) * 1000));
        } catch (\Throwable $e) {
            return new ProviderResult(false, [], [], 'PROVIDER_UNAVAILABLE', 'Provider unavailable: ' . $e->getMessage(), (int)((microtime(true) - $start) * 1000));
        }
    }

    public function test(array $profile): ProviderResult
    {
        $baseUrl = rtrim((string)($profile['base_url'] ?? ''), '/');
        try {
            $this->validateServerUrl($baseUrl, (string)$profile['execution_mode']);
            $response = $this->jsonRequest($baseUrl . '/models', 'GET', null, $this->headers($profile), 10);
            if (!$response['ok']) {
                return new ProviderResult(false, [], ['http_status' => $response['status']], $this->errorCode((int)$response['status']), $response['message']);
            }
            $json = json_decode((string)$response['body'], true);
            $models = array_map(static fn(array $m): string => (string)($m['id'] ?? ''), is_array($json['data'] ?? null) ? $json['data'] : []);
            $model = (string)$profile['model'];
            return new ProviderResult(true, ['Provider reachable.'], ['model_present' => in_array($model, $models, true), 'models' => array_values(array_filter($models))]);
        } catch (\Throwable $e) {
            return new ProviderResult(false, [], [], 'PROVIDER_UNAVAILABLE', $e->getMessage());
        }
    }

    /** @param array<string,mixed>|null $payload @param array<int,string> $headers @return array<string,mixed> */
    private function jsonRequest(string $url, string $method, ?array $payload, array $headers, int $timeout): array
    {
        $body = $payload === null ? null : (json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}');
        $headers[] = 'Content-Type: application/json';
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => $timeout,
                'ignore_errors' => true,
                'max_redirects' => 0,
            ],
        ]);
        $result = @file_get_contents($url, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $matches)) {
                $status = (int)$matches[1];
                break;
            }
        }
        if ($result === false) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'message' => $status === 0 ? 'Network failure or timeout.' : 'Provider request failed.'];
        }
        return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'body' => $result, 'message' => $status >= 200 && $status < 300 ? 'OK' : 'Provider HTTP ' . $status . '.'];
    }

    /** @return array<int,string> */
    private function headers(array $profile): array
    {
        $headers = [];
        $secretRef = trim((string)($profile['secret_ref'] ?? ''));
        if ($secretRef !== '') {
            $config = \app_config();
            $secret = getenv($secretRef) ?: ($config[$secretRef] ?? $config[strtolower($secretRef)] ?? null);
            if (is_string($secret) && $secret !== '') {
                $headers[] = 'Authorization: Bearer ' . $secret;
            }
        }
        return $headers;
    }

    private function validateServerUrl(string $baseUrl, string $mode): void
    {
        $parts = parse_url($baseUrl);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        if ($scheme === '' || $host === '') {
            throw new \RuntimeException('Provider URL is invalid.');
        }
        $loopback = in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
        if ($mode === 'browser_local' && !$loopback) {
            throw new \RuntimeException('Browser-local providers must use loopback hosts.');
        }
        if ($mode === 'server' && $scheme !== 'https' && !$loopback) {
            throw new \RuntimeException('Remote server providers must use HTTPS.');
        }
    }

    private function errorCode(int $status): string
    {
        return match ($status) {
            401, 403 => 'AUTH_FAILED',
            404 => 'MODEL_OR_ENDPOINT_MISSING',
            429 => 'RATE_LIMIT',
            500, 502, 503, 504 => 'PROVIDER_SERVER_ERROR',
            default => $status === 0 ? 'TIMEOUT_OR_NETWORK' : 'PROVIDER_HTTP_ERROR',
        };
    }
}
