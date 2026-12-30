<?php
/**
 * Cloudflare D1 REST API Database Adapter for Directory Management System.
 * Replaces local MySQL/mysqli with Cloudflare D1 serverless SQLite over HTTPS.
 */

if (!function_exists('dms_load_env')) {
    function dms_load_env(): void
    {
        $candidates = [
            dirname(__DIR__, 5) . '/.env',
            dirname(__DIR__, 4) . '/.env',
            dirname(__DIR__, 3) . '/.env',
            dirname(__DIR__, 2) . '/.env',
            dirname(__DIR__, 1) . '/.env',
        ];
        foreach ($candidates as $envPath) {
            if (!is_file($envPath) || !is_readable($envPath)) {
                continue;
            }
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines === false) {
                continue;
            }
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                    continue;
                }
                $eqPos = strpos($trimmed, '=');
                if ($eqPos === false) {
                    continue;
                }
                $key = trim(substr($trimmed, 0, $eqPos));
                $val = trim(substr($trimmed, $eqPos + 1));
                if (
                    (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                    (str_starts_with($val, "'") && str_ends_with($val, "'"))
                ) {
                    $val = substr($val, 1, -1);
                }
                if ($key !== '' && getenv($key) === false) {
                    putenv("$key=$val");
                    $_ENV[$key] = $val;
                    $_SERVER[$key] = $val;
                }
            }
            break;
        }
    }
}

if (!function_exists('dms_env')) {
    function dms_env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string)$val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        return $default;
    }
}

if (!class_exists('D1Result')) {
    class D1Result
    {
        /** @var array<int, array<string, mixed>> */
        public array $rows;
        private int $cursor = 0;
        public int $changes = 0;
        public int $lastRowId = 0;

        /**
         * @param array<int, array<string, mixed>> $rows
         * @param array<string, mixed> $meta
         */
        public function __construct(array $rows, array $meta = [])
        {
            $this->rows = array_values($rows);
            $this->changes = (int)($meta['changes'] ?? 0);
            $this->lastRowId = (int)($meta['last_row_id'] ?? 0);
        }

        /**
         * @return array<string, mixed>|null
         */
        public function fetchArray(): ?array
        {
            if ($this->cursor >= count($this->rows)) {
                return null;
            }
            return $this->rows[$this->cursor++];
        }

        public function numRows(): int
        {
            return count($this->rows);
        }
    }
}

if (!class_exists('D1Connection')) {
    class D1Connection
    {
        private string $accountId;
        private string $databaseId;
        private string $apiToken;
        public string $lastError = '';

        public function __construct(string $accountId, string $databaseId, string $apiToken)
        {
            $this->accountId = $accountId;
            $this->databaseId = $databaseId;
            $this->apiToken = $apiToken;
        }

        public function isConfigured(): bool
        {
            return $this->accountId !== '' && $this->databaseId !== '' && $this->apiToken !== '';
        }

        /**
         * Execute SQL against Cloudflare D1 REST API.
         *
         * @param string $sql
         * @param array<int, mixed> $params
         * @return D1Result|bool
         */
        public function query(string $sql, array $params = [])
        {
            if (!$this->isConfigured()) {
                $this->lastError = 'Cloudflare D1 credentials are not configured.';
                return false;
            }

            $url = sprintf(
                'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
                rawurlencode($this->accountId),
                rawurlencode($this->databaseId)
            );

            $payload = ['sql' => $sql];
            if (!empty($params)) {
                $payload['params'] = array_values($params);
            }

            $bodyJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($bodyJson === false) {
                $this->lastError = 'Failed to encode SQL payload.';
                return false;
            }

            [$statusCode, $rawResponse, $transportError] = $this->postJson($url, $bodyJson);
            if ($transportError !== '') {
                $this->lastError = $transportError;
                return false;
            }

            $decoded = json_decode($rawResponse, true);
            if (!is_array($decoded) || empty($decoded['success'])) {
                $errMsg = $decoded['errors'][0]['message'] ?? ("HTTP $statusCode D1 query error");
                $this->lastError = (string)$errMsg;
                return false;
            }

            $first = $decoded['result'][0] ?? null;
            if (!is_array($first) || empty($first['success'])) {
                $this->lastError = 'D1 statement did not succeed.';
                return false;
            }

            $trimmed = ltrim($sql);
            $isSelect = (bool)preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $trimmed)
                || (bool)preg_match('/\bRETURNING\b/i', $trimmed);

            if ($isSelect) {
                $rows = is_array($first['results'] ?? null) ? $first['results'] : [];
                $meta = is_array($first['meta'] ?? null) ? $first['meta'] : [];
                return new D1Result($rows, $meta);
            }

            return true;
        }

        /**
         * @return array{0:int, 1:string, 2:string}
         */
        private function postJson(string $url, string $bodyJson): array
        {
            $headers = [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ];

            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $bodyJson,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 20,
                    CURLOPT_CONNECTTIMEOUT => 10,
                ]);
                $response = curl_exec($ch);
                $err = curl_error($ch);
                $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($response === false) {
                    return [$status, '', 'cURL error: ' . $err];
                }
                return [$status, (string)$response, ''];
            }

            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers) . "\r\n",
                    'content' => $bodyJson,
                    'timeout' => 20,
                    'ignore_errors' => true,
                ],
            ]);
            $response = @file_get_contents($url, false, $context);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $status = (int)$m[1];
            }
            if ($response === false) {
                return [$status, '', 'HTTP stream request failed.'];
            }
            return [$status, (string)$response, ''];
        }
    }
}

if (!function_exists('dms_query')) {
    /**
     * @param D1Connection $con
     * @param string $sql
     * @param array<int, mixed> $params
     * @return D1Result|bool
     */
    function dms_query($con, string $sql, array $params = [])
    {
        if (!($con instanceof D1Connection)) {
            return false;
        }
        return $con->query($sql, $params);
    }
}

if (!function_exists('dms_fetch_array')) {
    /**
     * @param mixed $result
     * @return array<string, mixed>|null
     */
    function dms_fetch_array($result): ?array
    {
        if (!($result instanceof D1Result)) {
            return null;
        }
        return $result->fetchArray();
    }
}

if (!function_exists('dms_num_rows')) {
    /**
     * @param mixed $result
     */
    function dms_num_rows($result): int
    {
        if (!($result instanceof D1Result)) {
            return 0;
        }
        return $result->numRows();
    }
}

dms_load_env();

$con = new D1Connection(
    dms_env('CLOUDFLARE_ACCOUNT_ID'),
    dms_env('CLOUDFLARE_D1_DATABASE_ID'),
    dms_env('CLOUDFLARE_API_TOKEN')
);

if (!$con->isConfigured()) {
    error_log('DMS Warning: Cloudflare D1 environment variables (CLOUDFLARE_ACCOUNT_ID, CLOUDFLARE_D1_DATABASE_ID, CLOUDFLARE_API_TOKEN) are not set.');
}
