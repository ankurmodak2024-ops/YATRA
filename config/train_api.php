<?php
/**
 * RailCore Indian Railways API v1 configuration and helper functions.
 */

require_once __DIR__ . '/env.php';

if (!defined('RAILCORE_BASE_URL')) {
    define('RAILCORE_BASE_URL', getenv('RAILCORE_BASE_URL') ?: 'https://ir.railcore.tech/v1');
}

if (!defined('RAILCORE_API_KEY')) {
    define('RAILCORE_API_KEY', getenv('RAILCORE_API_KEY') ?: '');
}

/**
 * Execute a GET request against the RailCore REST API.
 */
function railcore_request(string $endpoint, array $query = []): array
{
    $url = rtrim(RAILCORE_BASE_URL, '/') . '/' . ltrim($endpoint, '/');
    if ($query) {
        $url .= '?' . http_build_query($query);
    }

    $headers = [
        'X-RailCore-Key: ' . RAILCORE_API_KEY,
        'Accept: application/json',
    ];

    $rawBody = false;
    $statusCode = 0;
    $transportError = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $rawBody = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($rawBody === false) {
            $transportError = curl_error($ch) ?: 'Network request failed.';
        }
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers) . "\r\n",
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ]);
        $rawBody = @file_get_contents($url, false, $context);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }
        if ($rawBody === false) {
            $transportError = 'Unable to reach RailCore API server.';
        }
    }

    if ($rawBody === false) {
        return [
            'ok' => false,
            'status' => $statusCode,
            'code' => 'NETWORK_ERROR',
            'data' => null,
            'error' => $transportError,
        ];
    }

    $decoded = json_decode($rawBody, true);
    if (!is_array($decoded)) {
        return [
            'ok' => false,
            'status' => $statusCode,
            'code' => 'INVALID_JSON',
            'data' => null,
            'error' => 'Invalid JSON response from RailCore API (HTTP ' . $statusCode . ').',
        ];
    }

    $isSuccess = ($statusCode >= 200 && $statusCode < 300) && (($decoded['success'] ?? false) === true);
    if (!$isSuccess) {
        $errObj = $decoded['error'] ?? null;
        $errCode = is_array($errObj) ? (string) ($errObj['code'] ?? '') : '';
        $apiMessage = is_array($errObj)
            ? (string) ($errObj['message'] ?? $errCode)
            : (string) ($decoded['message'] ?? $decoded['error'] ?? ('RailCore API returned HTTP ' . $statusCode));

        return [
            'ok' => false,
            'status' => $statusCode,
            'code' => $errCode,
            'data' => $decoded['data'] ?? null,
            'error' => $apiMessage !== '' ? $apiMessage : 'RailCore API error.',
        ];
    }

    return [
        'ok' => true,
        'status' => $statusCode,
        'code' => '',
        'data' => $decoded['data'] ?? [],
        'error' => '',
    ];
}

/**
 * Format duration minutes into "Xh Ym".
 */
function railcore_format_duration(int $minutes): string
{
    if ($minutes <= 0) {
        return '';
    }
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    return $hours . 'h ' . str_pad((string) $mins, 2, '0', STR_PAD_LEFT) . 'm';
}

/**
 * Normalize YYYY-MM-DD journey date.
 */
function railcore_normalize_date(string $dateInput): string
{
    $dt = DateTime::createFromFormat('Y-m-d', trim($dateInput));
    if ($dt instanceof DateTime) {
        return $dt->format('Y-m-d');
    }
    return date('Y-m-d');
}

/**
 * Search stations by partial name or code via RailCore /stations/search.
 */
function railcore_search_stations(string $query, int $limit = 10): array
{
    $res = railcore_request('/stations/search', [
        'q' => trim($query),
        'limit' => $limit,
    ]);

    if (!$res['ok']) {
        return ['ok' => false, 'stations' => [], 'error' => $res['error']];
    }

    $results = $res['data']['results'] ?? [];
    $stations = [];
    if (is_array($results)) {
        foreach ($results as $item) {
            $code = strtoupper((string) ($item['station_code'] ?? ''));
            if ($code === '') {
                continue;
            }
            $name = (string) ($item['display_name'] ?? $item['station_name'] ?? $code);
            $stations[] = [
                'code' => $code,
                'name' => $name,
                'city' => (string) ($item['city'] ?? ''),
                'state' => (string) ($item['state'] ?? ''),
            ];
        }
    }

    return [
        'ok' => true,
        'stations' => $stations,
        'error' => '',
    ];
}

/**
 * Resolve a station name or code (e.g. "Howrah", "Howrah Jn (HWH)", "HWH") to a station code.
 */
function railcore_resolve_station_code(string $input): array
{
    $clean = trim($input);
    if ($clean === '') {
        return ['code' => '', 'name' => ''];
    }

    if (preg_match('/\(([A-Za-z]{2,5})\)\s*$/', $clean, $matches)) {
        return [
            'code' => strtoupper($matches[1]),
            'name' => trim(preg_replace('/\([A-Za-z]{2,5}\)\s*$/', '', $clean)),
        ];
    }

    $commonStations = [
        'HOWRAH' => ['code' => 'HWH', 'name' => 'Howrah Junction'],
        'HOWRAH JN' => ['code' => 'HWH', 'name' => 'Howrah Junction'],
        'NEW JALPAIGURI' => ['code' => 'NJP', 'name' => 'New Jalpaiguri'],
        'SILIGURI' => ['code' => 'NJP', 'name' => 'New Jalpaiguri'],
        'SEALDAH' => ['code' => 'SDAH', 'name' => 'Sealdah'],
        'KOLKATA' => ['code' => 'KOAA', 'name' => 'Kolkata'],
        'DURGAPUR' => ['code' => 'DGR', 'name' => 'Durgapur'],
        'ASANSOL' => ['code' => 'ASN', 'name' => 'Asansol Jn'],
        'ASANSOL JN' => ['code' => 'ASN', 'name' => 'Asansol Jn'],
        'MALDA TOWN' => ['code' => 'MLDT', 'name' => 'Malda Town'],
        'KHARAGPUR' => ['code' => 'KGP', 'name' => 'Kharagpur Jn'],
        'NEW DELHI' => ['code' => 'NDLS', 'name' => 'New Delhi'],
        'DELHI' => ['code' => 'DLI', 'name' => 'Delhi Jn'],
        'PATNA' => ['code' => 'PNBE', 'name' => 'Patna Jn'],
        'MUMBAI' => ['code' => 'CSMT', 'name' => 'Mumbai CSMT'],
        'PUNE' => ['code' => 'PUNE', 'name' => 'Pune Jn'],
        'CHENNAI' => ['code' => 'MAS', 'name' => 'Chennai Central'],
        'BENGALURU' => ['code' => 'SBC', 'name' => 'KSR Bengaluru'],
        'BANGALORE' => ['code' => 'SBC', 'name' => 'KSR Bengaluru'],
        'BHUBANESWAR' => ['code' => 'BBS', 'name' => 'Bhubaneswar'],
        'PURI' => ['code' => 'PURI', 'name' => 'Puri'],
        'GUWAHATI' => ['code' => 'GHY', 'name' => 'Guwahati'],
    ];

    $upper = strtoupper($clean);
    if (isset($commonStations[$upper])) {
        return $commonStations[$upper];
    }

    if ($clean === $upper && preg_match('/^[A-Z]{2,5}$/', $clean)) {
        return ['code' => $clean, 'name' => $clean];
    }

    $search = railcore_search_stations($clean, 3);
    if ($search['ok'] && !empty($search['stations'])) {
        $first = $search['stations'][0];
        return [
            'code' => $first['code'],
            'name' => $first['name'],
        ];
    }

    if (preg_match('/^[A-Za-z]{2,5}$/', $clean)) {
        return ['code' => $upper, 'name' => $upper];
    }

    return ['code' => '', 'name' => $clean];
}

/**
 * Search trains running between two stations for a given YYYY-MM-DD date.
 */
function railcore_search_trains(string $fromInput, string $toInput, string $dateYmd, string $quota = 'GN'): array
{
    $from = railcore_resolve_station_code($fromInput);
    $to = railcore_resolve_station_code($toInput);

    if ($from['code'] === '' || $to['code'] === '') {
        return [
            'ok' => false,
            'trains' => [],
            'from' => $from,
            'to' => $to,
            'error' => 'Could not resolve station code. Please enter a valid station name or code (e.g., HWH, NJP, NDLS).',
        ];
    }

    $dateIso = railcore_normalize_date($dateYmd);
    $res = railcore_request('/routes/trains', [
        'from' => $from['code'],
        'to' => $to['code'],
        'date' => $dateIso,
        'quota' => strtoupper(trim($quota)) ?: 'GN',
    ]);

    if (!$res['ok']) {
        return [
            'ok' => false,
            'trains' => [],
            'from' => $from,
            'to' => $to,
            'error' => $res['error'],
        ];
    }

    $trains = $res['data']['trains'] ?? [];
    return [
        'ok' => true,
        'trains' => is_array($trains) ? $trains : [],
        'from' => $from,
        'to' => $to,
        'error' => '',
    ];
}

/**
 * Fetch train schedule, metadata, classes, and stoppages.
 */
function railcore_get_train_schedule(string $trainNo): array
{
    return railcore_request('/trains/' . rawurlencode(trim($trainNo)) . '/schedule');
}

/**
 * Fetch seat availability & fare, falling back to /routes/trains availability_summary if availability:read scope is absent.
 */
function railcore_get_seat_availability(
    string $trainNo,
    string $fromCode,
    string $toCode,
    string $dateYmd,
    string $coach,
    string $quota = 'GN'
): array {
    $dateIso = railcore_normalize_date($dateYmd);
    $coachUpper = strtoupper(trim($coach));
    $quotaUpper = strtoupper(trim($quota)) ?: 'GN';
    $fromUpper = strtoupper(trim($fromCode));
    $toUpper = strtoupper(trim($toCode));

    $res = railcore_request('/availability/seats', [
        'train_number' => trim($trainNo),
        'from' => $fromUpper,
        'to' => $toUpper,
        'class' => $coachUpper,
        'quota' => $quotaUpper,
        'date' => $dateIso,
    ]);

    if ($res['ok']) {
        return [
            'ok' => true,
            'source' => 'availability',
            'data' => $res['data'],
            'error' => '',
        ];
    }

    // Fallback: read cached live availability_summary & fare from /routes/trains
    $routeRes = railcore_request('/routes/trains', [
        'from' => $fromUpper,
        'to' => $toUpper,
        'date' => $dateIso,
        'quota' => $quotaUpper,
    ]);

    if ($routeRes['ok'] && !empty($routeRes['data']['trains'])) {
        foreach ($routeRes['data']['trains'] as $tr) {
            if ((string) ($tr['train_number'] ?? '') === trim($trainNo)) {
                return [
                    'ok' => true,
                    'source' => 'route_summary',
                    'data' => [
                        'availability_summary' => $tr['availability_summary'] ?? [],
                        'classes' => $tr['classes'] ?? [],
                        'from_station_code' => $tr['from_station_code'] ?? $fromUpper,
                        'to_station_code' => $tr['to_station_code'] ?? $toUpper,
                        'departure_time' => $tr['departure_time'] ?? '',
                        'arrival_time' => $tr['arrival_time'] ?? '',
                        'duration_minutes' => $tr['duration_minutes'] ?? 0,
                    ],
                    'error' => '',
                ];
            }
        }
    }

    return [
        'ok' => false,
        'source' => '',
        'data' => null,
        'error' => $res['error'],
    ];
}

/**
 * Fetch live running status of a train for a given YYYY-MM-DD journey date.
 */
function railcore_get_live_status(string $trainNo, string $dateYmd): array
{
    $dateIso = railcore_normalize_date($dateYmd);
    return railcore_request('/trains/' . rawurlencode(trim($trainNo)) . '/live', [
        'date' => $dateIso,
    ]);
}
