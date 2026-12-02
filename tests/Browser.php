<?php

declare(strict_types=1);

/**
 * Used by the HTTP tests (http_flow.php, page_check.php).
 * Requires the curl extension and tests/TestCase.php.
 */

/** Minimal browser: keeps cookies, does not follow redirects. */
class Browser
{
    private string $cookieFile;
    public string $lastBody = '';

    public function __construct(private string $baseUrl)
    {
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'logwatch-cookies');
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /** Sends a form, adding the CSRF token found on $formPage. */
    public function submit(string $formPage, string $action, array $fields): array
    {
        $this->get($formPage);
        preg_match('/name="_token" value="([a-f0-9]+)"/', $this->lastBody, $match);
        return $this->request('POST', $action, $fields + ['_token' => $match[1] ?? '']);
    }

    public function request(string $method, string $path, array $fields = []): array
    {
        $curl = curl_init($this->baseUrl . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($method === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($fields));
        }
        $response = (string) curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        curl_close($curl);

        $headers = substr($response, 0, $headerSize);
        $this->lastBody = substr($response, $headerSize);
        preg_match('/^Location:\s*(\S+)/mi', $headers, $location);

        return ['status' => $status, 'location' => $location[1] ?? null, 'body' => $this->lastBody];
    }

    public function login(string $email): void
    {
        $response = $this->submit('/login', '/login', ['email' => $email, 'password' => 'LogWatch2026!']);
        check($response['status'] === 302 && str_ends_with((string) $response['location'], '/'), "login as $email failed");
    }
}

/** Stops the test run early with a clear message when the application cannot be reached. */
function requireRunningApplication(string $baseUrl): void
{
    $response = (new Browser($baseUrl))->get('/login');
    if ($response['status'] !== 200 || !str_contains($response['body'], 'name="_token"')) {
        echo "The application is not reachable at $baseUrl/login (HTTP {$response['status']}).\n";
        echo "Start it first: php -S 127.0.0.1:8000 -t public public/index.php\n";
        exit(1);
    }
}
