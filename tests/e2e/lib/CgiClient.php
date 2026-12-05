<?php
declare(strict_types=1);

final class CgiClient
{
    private string $projectRoot;
    private string $realRoot;
    private string $phpCgiPath;
    private string $tmpDir;

    /** @var array<string, string> */
    private array $cookies = [];
    private string $lastUri = '';

    public function __construct(string $projectRoot, string $phpCgiPath, string $tmpDir)
    {
        $this->projectRoot = rtrim($projectRoot, '/\\');
        $real = realpath($this->projectRoot);
        if ($real === false) {
            throw new \RuntimeException("Invalid project root: {$projectRoot}");
        }
        $this->realRoot = $real;
        $this->phpCgiPath = $phpCgiPath;
        $this->tmpDir = rtrim($tmpDir, '/\\');
    }

    /**
     * @param string|array<string, mixed>|null $body
     * @param array<string, string> $headers
     * @param array<string, array{filename?:string, mime?:string, bytes:string}> $files
     * @return array{status:int, headers:array<string, string[]>, location:?string, cookies:array<string,string>, body:string, stderr:string}
     */
    public function request(string $method, string $uri, string|array|null $body = null, array $headers = [], array $files = []): array
    {
        $parsed = parse_url($uri);
        if ($parsed === false) {
            throw new \InvalidArgumentException("Invalid request URI: {$uri}");
        }
        $rawPath = ltrim((string)($parsed['path'] ?? 'index.php'), '/\\');
        if ($rawPath === '') {
            $rawPath = 'index.php';
        }
        $query = (string)($parsed['query'] ?? '');

        $targetPath = $this->realRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rawPath);
        $scriptFile = realpath($targetPath);
        if ($scriptFile === false || !is_file($scriptFile) || !str_starts_with(strtolower($scriptFile), strtolower($this->realRoot . DIRECTORY_SEPARATOR))) {
            throw new \RuntimeException("Target script not found inside project root: {$rawPath}");
        }

        $scriptName = '/' . str_replace('\\', '/', $rawPath);
        $requestUri = $scriptName . ($query !== '' ? '?' . $query : '');
        $upperMethod = strtoupper($method);

        $env = getenv();
        if (!is_array($env)) {
            $env = [];
        }
        foreach ([
            'CONTENT_TYPE',
            'CONTENT_LENGTH',
            'HTTP_COOKIE',
            'QUERY_STRING',
            'REQUEST_METHOD',
            'SCRIPT_FILENAME',
            'SCRIPT_NAME',
            'PHP_SELF',
            'REQUEST_URI',
            'HTTPS',
        ] as $clearKey) {
            unset($env[$clearKey]);
        }

        $env['REDIRECT_STATUS'] = '200';
        $env['GATEWAY_INTERFACE'] = 'CGI/1.1';
        $env['SERVER_PROTOCOL'] = 'HTTP/1.1';
        $env['SERVER_SOFTWARE'] = 'E2E-CGI/1.0';
        $env['SERVER_NAME'] = '127.0.0.1';
        $env['SERVER_PORT'] = '80';
        $env['HTTP_HOST'] = '127.0.0.1';
        $env['DOCUMENT_ROOT'] = $this->realRoot;
        $env['SCRIPT_FILENAME'] = $scriptFile;
        $env['SCRIPT_NAME'] = $scriptName;
        $env['PHP_SELF'] = $scriptName;
        $env['REQUEST_METHOD'] = $upperMethod;
        $env['QUERY_STRING'] = $query;
        $env['REQUEST_URI'] = $requestUri;

        if ($this->cookies !== []) {
            $pairs = [];
            foreach ($this->cookies as $k => $v) {
                $pairs[] = $k . '=' . $v;
            }
            $env['HTTP_COOKIE'] = implode('; ', $pairs);
        }

        $rawBody = '';
        $contentType = null;
        if ($files !== []) {
            $boundary = '----3DPrintHubE2E' . bin2hex(random_bytes(10));
            $fields = is_array($body) ? $body : [];
            $rawBody = $this->buildMultipartBody($boundary, $fields, $files);
            $contentType = 'multipart/form-data; boundary=' . $boundary;
        } elseif (is_array($body)) {
            $rawBody = http_build_query($body, '', '&', PHP_QUERY_RFC1738);
            $contentType = 'application/x-www-form-urlencoded';
        } elseif (is_string($body)) {
            $rawBody = $body;
            $contentType = $headers['Content-Type'] ?? $headers['content-type'] ?? 'application/x-www-form-urlencoded';
        }

        if ($contentType !== null) {
            $env['CONTENT_TYPE'] = $contentType;
        }
        if ($rawBody !== '' || in_array($upperMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $env['CONTENT_LENGTH'] = (string)strlen($rawBody);
        }

        foreach ($headers as $hName => $hVal) {
            $lower = strtolower($hName);
            if ($lower === 'content-type' || $lower === 'content-length') {
                continue;
            }
            $cgiKey = 'HTTP_' . strtoupper(str_replace('-', '_', $hName));
            $env[$cgiKey] = $hVal;
        }

        $cmd = [
            $this->phpCgiPath,
            '-d',
            'session.save_path=' . $this->tmpDir,
            '-d',
            'upload_tmp_dir=' . $this->tmpDir,
        ];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = proc_open($cmd, $descriptors, $pipes, $this->realRoot, $env);
        if (!is_resource($proc)) {
            throw new \RuntimeException("Failed to spawn php-cgi process: {$this->phpCgiPath}");
        }

        $written = 0;
        $len = strlen($rawBody);
        while ($written < $len) {
            $n = fwrite($pipes[0], substr($rawBody, $written));
            if ($n === false || $n === 0) {
                break;
            }
            $written += $n;
        }
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        if (!is_string($stdout)) {
            $stdout = '';
        }
        if (!is_string($stderr)) {
            $stderr = '';
        }
        if ($exitCode !== 0 || trim($stdout) === '') {
            $errDetail = trim($stderr) !== '' ? trim($stderr) : '(no stderr)';
            throw new \RuntimeException(
                "php-cgi execution failed (exit={$exitCode}, uri={$requestUri}): {$errDetail}"
            );
        }

        $this->lastUri = $rawPath . ($query !== '' ? '?' . $query : '');
        return $this->parseCgiResponse($stdout, $stderr);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     */
    public function get(string $uri, array $query = [], array $headers = []): array
    {
        if ($query !== []) {
            $sep = str_contains($uri, '?') ? '&' : '?';
            $uri .= $sep . http_build_query($query, '', '&', PHP_QUERY_RFC1738);
        }
        return $this->request('GET', $uri, null, $headers);
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, string> $headers
     */
    public function postForm(string $uri, array $fields = [], array $headers = []): array
    {
        return $this->request('POST', $uri, $fields, $headers);
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, array{filename?:string, mime?:string, bytes:string}> $files
     * @param array<string, string> $headers
     */
    public function postMultipart(string $uri, array $fields = [], array $files = [], array $headers = []): array
    {
        return $this->request('POST', $uri, $fields, $headers, $files);
    }

    public function followRedirects(array $response, int $maxHops = 5): array
    {
        $hops = 0;
        while (in_array((int)($response['status'] ?? 0), [301, 302, 303, 307, 308], true)) {
            if ($hops >= $maxHops) {
                Assertions::fail("Exceeded max redirect hops ({$maxHops})");
            }
            $loc = (string)($response['location'] ?? '');
            if ($loc === '') {
                Assertions::fail('Redirect response missing Location header');
            }
            $parsed = parse_url($loc);
            $nextUri = ltrim((string)($parsed['path'] ?? 'index.php'), '/');
            if ($nextUri === '') {
                $nextUri = 'index.php';
            }
            if (isset($parsed['query']) && $parsed['query'] !== '') {
                $nextUri .= '?' . $parsed['query'];
            }
            $response = $this->get($nextUri);
            $hops++;
        }
        return $response;
    }

    /**
     * @return array<int, array{
     *   url:string,
     *   method:string,
     *   enctype:string,
     *   id:string,
     *   class:string,
     *   fields:array<string,string>,
     *   all_field_names:string[],
     *   buttons:array<int, array{name:string, value:string, type:string, text:string}>
     * }>
     */
    public function extractForms(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }
        $prev = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($dom);
            $formNodes = $xpath->query('//form');
            if ($formNodes === false) {
                return [];
            }

            $forms = [];
            foreach ($formNodes as $formEl) {
                if (!$formEl instanceof \DOMElement) {
                    continue;
                }
                $fields = [];
                $allNames = [];
                $buttons = [];

                $inputs = $xpath->query('.//input | .//select | .//textarea | .//button', $formEl);
                if ($inputs !== false) {
                    foreach ($inputs as $ctrl) {
                        if (!$ctrl instanceof \DOMElement || $ctrl->hasAttribute('disabled')) {
                            continue;
                        }
                        $tag = strtolower($ctrl->tagName);
                        $name = $ctrl->getAttribute('name');

                        if ($tag === 'button') {
                            $btnType = strtolower($ctrl->getAttribute('type') ?: 'submit');
                            $buttons[] = [
                                'name' => $name,
                                'value' => $ctrl->getAttribute('value'),
                                'type' => $btnType,
                                'text' => trim($ctrl->textContent),
                            ];
                            if ($name !== '') {
                                $allNames[] = $name;
                            }
                            continue;
                        }

                        if ($name === '') {
                            continue;
                        }
                        $allNames[] = $name;

                        if ($tag === 'input') {
                            $type = strtolower($ctrl->getAttribute('type') ?: 'text');
                            if (in_array($type, ['submit', 'button', 'image', 'reset'], true)) {
                                $buttons[] = [
                                    'name' => $name,
                                    'value' => $ctrl->getAttribute('value'),
                                    'type' => $type,
                                    'text' => $ctrl->getAttribute('value'),
                                ];
                                continue;
                            }
                            if ($type === 'file') {
                                continue;
                            }
                            if (in_array($type, ['checkbox', 'radio'], true)) {
                                if ($ctrl->hasAttribute('checked')) {
                                    $fields[$name] = $ctrl->hasAttribute('value') ? $ctrl->getAttribute('value') : 'on';
                                }
                                continue;
                            }
                            $fields[$name] = $ctrl->getAttribute('value');
                        } elseif ($tag === 'textarea') {
                            $fields[$name] = $ctrl->textContent;
                        } elseif ($tag === 'select') {
                            $selectedVal = null;
                            $firstVal = null;
                            $opts = $xpath->query('.//option', $ctrl);
                            if ($opts !== false) {
                                foreach ($opts as $opt) {
                                    if (!$opt instanceof \DOMElement || $opt->hasAttribute('disabled')) {
                                        continue;
                                    }
                                    $val = $opt->hasAttribute('value') ? $opt->getAttribute('value') : trim($opt->textContent);
                                    if ($firstVal === null) {
                                        $firstVal = $val;
                                    }
                                    if ($opt->hasAttribute('selected')) {
                                        $selectedVal = $val;
                                        break;
                                    }
                                }
                            }
                            $fields[$name] = $selectedVal ?? ($firstVal ?? '');
                        }
                    }
                }

                $forms[] = [
                    'url' => $formEl->getAttribute('action'),
                    'method' => strtoupper($formEl->getAttribute('method') ?: 'GET'),
                    'enctype' => strtolower($formEl->getAttribute('enctype') ?: 'application/x-www-form-urlencoded'),
                    'id' => $formEl->getAttribute('id'),
                    'class' => $formEl->getAttribute('class'),
                    'fields' => $fields,
                    'all_field_names' => array_values(array_unique($allNames)),
                    'buttons' => $buttons,
                ];
            }
            return $forms;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    /**
     * @param array<string, scalar> $matchFields
     */
    public function findForm(string $html, ?string $actionName = null, array $matchFields = []): array
    {
        $forms = $this->extractForms($html);
        foreach ($forms as $form) {
            if ($actionName !== null) {
                $matchesAction = ($form['fields']['action'] ?? null) === $actionName;
                if (!$matchesAction) {
                    foreach ($form['buttons'] as $btn) {
                        if ($btn['name'] === 'action' && $btn['value'] === $actionName) {
                            $matchesAction = true;
                            break;
                        }
                    }
                }
                if (!$matchesAction) {
                    continue;
                }
            }
            $fieldsMatch = true;
            foreach ($matchFields as $k => $v) {
                if (!array_key_exists($k, $form['fields']) || (string)$form['fields'][$k] !== (string)$v) {
                    $fieldsMatch = false;
                    break;
                }
            }
            if ($fieldsMatch) {
                return $form;
            }
        }
        $desc = ($actionName ?? '*') . ($matchFields !== [] ? ' with ' . json_encode($matchFields, JSON_UNESCAPED_UNICODE) : '');
        Assertions::fail("Could not find HTML <form> matching action={$desc}");
    }

    /**
     * @param string[] $requiredFields
     * @param array<string, scalar> $matchFields
     */
    public function findFormByFields(string $html, array $requiredFields, array $matchFields = []): array
    {
        $forms = $this->extractForms($html);
        foreach ($forms as $form) {
            $hasAll = true;
            foreach ($requiredFields as $reqField) {
                if (!in_array($reqField, $form['all_field_names'], true)) {
                    $hasAll = false;
                    break;
                }
            }
            if (!$hasAll) {
                continue;
            }
            $fieldsMatch = true;
            foreach ($matchFields as $k => $v) {
                if (!array_key_exists($k, $form['fields']) || (string)$form['fields'][$k] !== (string)$v) {
                    $fieldsMatch = false;
                    break;
                }
            }
            if ($fieldsMatch) {
                return $form;
            }
        }
        Assertions::fail('Could not find HTML <form> containing fields: ' . implode(', ', $requiredFields));
    }

    /**
     * @param array<string, scalar> $matchFields
     */
    public function extractCsrf(string $html, ?string $actionName = null, array $matchFields = []): string
    {
        if ($actionName !== null || $matchFields !== []) {
            $form = $this->findForm($html, $actionName, $matchFields);
            if (!isset($form['fields']['csrf']) || $form['fields']['csrf'] === '') {
                Assertions::fail("Matched form for action '{$actionName}' is missing csrf token");
            }
            return (string)$form['fields']['csrf'];
        }
        foreach ($this->extractForms($html) as $form) {
            if (isset($form['fields']['csrf']) && $form['fields']['csrf'] !== '') {
                return (string)$form['fields']['csrf'];
            }
        }
        Assertions::fail('Could not find any csrf hidden input in HTML response');
    }

    /**
     * @param array<string, mixed> $overrides
     * @param array<string, array{filename?:string, mime?:string, bytes:string}> $files
     * @param array<string, scalar> $matchFields
     */
    public function submitForm(
        string $html,
        ?string $actionName,
        array $overrides = [],
        array $files = [],
        bool $followRedirects = false,
        array $matchFields = []
    ): array {
        $form = $this->findForm($html, $actionName, $matchFields);
        return $this->submitParsedForm($form, $actionName, $overrides, $files, $followRedirects);
    }

    /**
     * @param array<string, mixed> $overrides
     * @param array<string, array{filename?:string, mime?:string, bytes:string}> $files
     */
    public function submitParsedForm(
        array $form,
        ?string $actionName = null,
        array $overrides = [],
        array $files = [],
        bool $followRedirects = false
    ): array {
        $payload = $form['fields'];
        if ($actionName !== null && !array_key_exists('action', $payload)) {
            $payload['action'] = $actionName;
        } elseif ($actionName === null && !array_key_exists('action', $payload)) {
            $actionButtons = [];
            foreach ($form['buttons'] as $btn) {
                if (($btn['name'] ?? '') === 'action') {
                    $actionButtons[] = (string)($btn['value'] ?? '');
                }
            }
            if (count($actionButtons) === 1 && $actionButtons[0] !== '') {
                $payload['action'] = $actionButtons[0];
            }
        }
        foreach ($overrides as $k => $v) {
            if ($v === null) {
                unset($payload[$k]);
            } else {
                $payload[$k] = (string)$v;
            }
        }

        $targetUrl = (string)$form['url'];
        if ($targetUrl === '') {
            $targetUrl = $this->lastUri !== '' ? $this->lastUri : 'index.php';
        }

        if ($form['method'] === 'GET') {
            $res = $this->get($targetUrl, $payload);
        } elseif ($files !== [] || str_contains((string)$form['enctype'], 'multipart/form-data')) {
            $res = $this->postMultipart($targetUrl, $payload, $files);
        } else {
            $res = $this->postForm($targetUrl, $payload);
        }

        return $followRedirects ? $this->followRedirects($res) : $res;
    }

    /**
     * @return array<int, array{label:string, href:string}>
     */
    public function extractPaginationLinks(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }
        $prev = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($dom);
            $nodes = $xpath->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' admin-pagination ')]//a[@href]");
            $links = [];
            if ($nodes !== false) {
                foreach ($nodes as $a) {
                    if ($a instanceof \DOMElement) {
                        $links[] = [
                            'label' => trim($a->textContent),
                            'href' => $a->getAttribute('href'),
                        ];
                    }
                }
            }
            return $links;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    /**
     * @return array{href:string, param:string}
     */
    public function resolvePaginationPage2(string $html, string $context = 'pagination'): array
    {
        $links = $this->extractPaginationLinks($html);
        $page2Href = null;
        foreach ($links as $lnk) {
            if ($lnk['label'] === '2') {
                $page2Href = $lnk['href'];
                break;
            }
        }
        Assertions::assertTrue(
            is_string($page2Href) && $page2Href !== '',
            "Expected page 2 link in .admin-pagination ({$context})"
        );
        $queryStr = (string)(parse_url($page2Href, PHP_URL_QUERY) ?? '');
        parse_str($queryStr, $qParams);
        $pgParam = '';
        $skip = ['section', 'q', 'status', 'role', 'payment', 'shop', 'id'];
        foreach (['pg', 'p', 'page'] as $candidate) {
            if (array_key_exists($candidate, $qParams) && (string)$qParams[$candidate] === '2') {
                $pgParam = $candidate;
                break;
            }
        }
        if ($pgParam === '') {
            foreach ($qParams as $k => $v) {
                $key = (string)$k;
                if (!in_array($key, $skip, true) && (string)$v === '2') {
                    $pgParam = $key;
                    break;
                }
            }
        }
        Assertions::assertTrue($pgParam !== '', "Could not discover pagination query parameter in '{$page2Href}' ({$context})");
        Assertions::assertTrue(
            $pgParam !== 'page',
            "Pagination parameter must not be 'page' (collides with admin.php routing) in '{$page2Href}' ({$context})"
        );

        return ['href' => $page2Href, 'param' => $pgParam];
    }

    public function parseJson(array $response): array
    {
        $decoded = json_decode((string)($response['body'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            Assertions::fail('Expected JSON object/array response');
        }
        return $decoded;
    }

    public function login(string $email, string $password): array
    {
        $loginPage = $this->get('index.php', ['page' => 'login']);
        Assertions::assertHttpStatus(200, $loginPage, 'GET login page');
        return $this->submitForm($loginPage['body'], 'login', [
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function loginAndFollow(string $email, string $password): array
    {
        $res = $this->login($email, $password);
        Assertions::assertHttpStatus(303, $res, "Login failed for {$email}");
        return $this->followRedirects($res);
    }

    public function logout(): array
    {
        $page = $this->get('index.php', ['page' => 'home']);
        return $this->submitForm($page['body'], 'logout');
    }

    public function resetSession(): void
    {
        $this->cookies = [];
        $this->lastUri = '';
    }

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    public static function makePngBytes(int $w = 16, int $h = 16): string
    {
        $img = imagecreatetruecolor($w, $h);
        if ($img === false) {
            throw new \RuntimeException('GD imagecreatetruecolor failed');
        }
        $bg = imagecolorallocate($img, 12, 110, 140);
        imagefilledrectangle($img, 0, 0, $w, $h, $bg);
        ob_start();
        imagepng($img);
        $bytes = (string)ob_get_clean();
        imagedestroy($img);
        return $bytes;
    }

    public static function makeJpegBytes(int $w = 16, int $h = 16): string
    {
        $img = imagecreatetruecolor($w, $h);
        if ($img === false) {
            throw new \RuntimeException('GD imagecreatetruecolor failed');
        }
        $bg = imagecolorallocate($img, 200, 90, 40);
        imagefilledrectangle($img, 0, 0, $w, $h, $bg);
        ob_start();
        imagejpeg($img, null, 85);
        $bytes = (string)ob_get_clean();
        imagedestroy($img);
        return $bytes;
    }

    public static function makeWebpBytes(int $w = 16, int $h = 16): string
    {
        $img = imagecreatetruecolor($w, $h);
        if ($img === false) {
            throw new \RuntimeException('GD imagecreatetruecolor failed');
        }
        $bg = imagecolorallocate($img, 40, 160, 90);
        imagefilledrectangle($img, 0, 0, $w, $h, $bg);
        ob_start();
        imagewebp($img, null, 85);
        $bytes = (string)ob_get_clean();
        imagedestroy($img);
        return $bytes;
    }

    public static function makeInvalidBytes(): string
    {
        return 'NOT_A_VALID_IMAGE_BINARY_PAYLOAD_' . str_repeat('X', 32);
    }

    /**
     * @param array<string, mixed> $fields
     * @param array<string, array{filename?:string, mime?:string, bytes:string}> $files
     */
    private function buildMultipartBody(string $boundary, array $fields, array $files): string
    {
        $chunks = [];
        $flatFields = [];
        $this->flattenFields($fields, '', $flatFields);
        foreach ($flatFields as $name => $value) {
            $chunks[] = "--{$boundary}\r\n"
                . "Content-Disposition: form-data; name=\"{$name}\"\r\n\r\n"
                . $value . "\r\n";
        }
        foreach ($files as $fieldName => $file) {
            $filename = str_replace(['"', "\r", "\n"], '', (string)($file['filename'] ?? 'upload.bin'));
            $mime = str_replace(["\r", "\n"], '', (string)($file['mime'] ?? 'application/octet-stream'));
            $bytes = (string)($file['bytes'] ?? '');
            $chunks[] = "--{$boundary}\r\n"
                . "Content-Disposition: form-data; name=\"{$fieldName}\"; filename=\"{$filename}\"\r\n"
                . "Content-Type: {$mime}\r\n\r\n"
                . $bytes . "\r\n";
        }
        $chunks[] = "--{$boundary}--\r\n";
        return implode('', $chunks);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $out
     */
    private function flattenFields(array $input, string $prefix, array &$out): void
    {
        foreach ($input as $k => $v) {
            $key = $prefix === '' ? (string)$k : "{$prefix}[{$k}]";
            if (is_array($v)) {
                $this->flattenFields($v, $key, $out);
            } else {
                $out[$key] = (string)$v;
            }
        }
    }

    /**
     * @return array{status:int, headers:array<string, string[]>, location:?string, cookies:array<string,string>, body:string, stderr:string}
     */
    private function parseCgiResponse(string $raw, string $stderr): array
    {
        $sepPos = strpos($raw, "\r\n\r\n");
        $sepLen = 4;
        if ($sepPos === false) {
            $sepPos = strpos($raw, "\n\n");
            $sepLen = 2;
        }
        if ($sepPos === false) {
            return [
                'status' => 200,
                'headers' => [],
                'location' => null,
                'cookies' => $this->cookies,
                'body' => $raw,
                'stderr' => $stderr,
            ];
        }

        $headerBlock = substr($raw, 0, $sepPos);
        $body = substr($raw, $sepPos + $sepLen);
        $lines = preg_split('/\r\n|\n|\r/', $headerBlock) ?: [];

        $status = 200;
        $headers = [];
        foreach ($lines as $line) {
            $colon = strpos($line, ':');
            if ($colon === false) {
                continue;
            }
            $name = trim(substr($line, 0, $colon));
            $value = trim(substr($line, $colon + 1));
            $lower = strtolower($name);
            $headers[$lower][] = $value;

            if ($lower === 'status' && preg_match('/^(\d{3})\b/', $value, $m)) {
                $status = (int)$m[1];
            } elseif ($lower === 'set-cookie') {
                $this->applySetCookie($value);
            }
        }

        $location = null;
        if (!empty($headers['location'])) {
            $location = (string)end($headers['location']);
        }

        return [
            'status' => $status,
            'headers' => $headers,
            'location' => $location,
            'cookies' => $this->cookies,
            'body' => $body,
            'stderr' => $stderr,
        ];
    }

    private function applySetCookie(string $headerValue): void
    {
        $parts = explode(';', $headerValue);
        $nv = trim((string)($parts[0] ?? ''));
        $eq = strpos($nv, '=');
        if ($eq === false) {
            return;
        }
        $name = trim(substr($nv, 0, $eq));
        $val = trim(substr($nv, $eq + 1));
        if ($name === '') {
            return;
        }
        $deleted = ($val === '' || strtolower($val) === 'deleted');
        if (!$deleted) {
            foreach (array_slice($parts, 1) as $attr) {
                $attr = trim($attr);
                if (stripos($attr, 'max-age=0') === 0) {
                    $deleted = true;
                    break;
                }
            }
        }
        if ($deleted) {
            unset($this->cookies[$name]);
        } else {
            $this->cookies[$name] = $val;
        }
    }
}
