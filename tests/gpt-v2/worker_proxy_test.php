<?php
declare(strict_types=1);

require_once __DIR__ . '/test_helpers.php';

$worker = read_repo_file('cloudflare/nbb-gpt-proxy-worker.js');

assert_contains($worker, 'isGptV2Path', 'Worker detects GPT v2 paths');
assert_contains($worker, 'const ORIGIN = "https://api.nbb.choirbuddy.com";', 'Worker proxies GPT actions to the documented API origin');
assert_contains($worker, 'NON_JSON_ORIGIN_RESPONSE', 'Worker wraps non-JSON GPT v2 origin responses');
assert_contains($worker, 'The GPT v2 origin returned a non-JSON response.', 'Worker returns a GPT-readable non-JSON origin error');
assert_contains($worker, 'responseHeaders.set("content-type", "application/json; charset=utf-8")', 'Worker forces JSON content type for GPT v2 responses');
assert_contains($worker, 'bodyText.slice(0, 300)', 'Worker truncates non-JSON origin detail');

pass('gpt-v2 worker proxy contract');
