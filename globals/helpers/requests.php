<?php

use Cobalt\Captcha\Classes\Captcha;
use Cobalt\Captcha\Exceptions\HumanTest;
use Cobalt\Pages\Classes\PageManager;
use Exceptions\HTTP\Reauthorize;
use Exceptions\HTTP\Unauthorized;
use GuzzleHttp\Exception\GuzzleException;
use MongoDB\BSON\ObjectId;
use Routes\Exceptions\UnexpectedBasePath;
use Validation\Exceptions\NoValue;

/**
 * Checks if the HTTPS protocol is being used.
 * 
 * @return bool 
 */
function is_secure():bool {
    if(!isset($_SERVER['HTTP_ORIGIN']) && !isset($_SERVER['HTTP_REFERER'])) return __APP_SETTINGS__['session_secure_status'];
    $origin = preg_match('/^https/',$_SERVER['HTTP_ORIGIN'] ?? "");
    $referer = preg_match('/^https/',$_SERVER['HTTP_REFERRER'] ?? "");
    if(isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === "https") return true;
    if(isset($_SERVER['HTTP_X_FORWARDED_FOR']) && $origin || $referer) return true;
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $_SERVER['SERVER_PORT'] == 443;
}
function resolve_request_origin(?string $from = null): ?string {
    $raw = $from ?? $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? getHeader('x-capacitor-origin') ?? null;
    if (!$raw) {
        return null;
    }

    $parsed = parse_url($raw);
    if (empty($parsed['scheme']) || empty($parsed['host'])) {
        return null;
    }

    $origin = "{$parsed['scheme']}://{$parsed['host']}";
    if (!empty($parsed['port'])) {
        $origin .= ":{$parsed['port']}";
    }

    return $origin;
}

function is_trusted_host(array $hosts = [], ?string $from = null): bool {
    $origin = resolve_request_origin($from);
    if (!$origin) {
        return false;
    }

    $allowed = [...__APP_SETTINGS__['API_CORS_allowed_origins'], ...$hosts];
    $parsed = parse_url($origin);
    $hostWithPort = $parsed['host'] . (!empty($parsed['port']) ? ":{$parsed['port']}" : '');

    // Match either full origin ("https://localhost") or bare hostname ("localhost")
    return in_array($origin, $allowed, true) || in_array($hostWithPort, $allowed, true);
}

function send_access_control_allow_origin_header(array $trusts_hosts, ?string $from = null, bool $credentialed = false, array $allowed_headers = []): bool {
    $origin = resolve_request_origin($from);
    if (!$origin || !is_trusted_host($trusts_hosts, $origin)) {
        return false;
    }

    header("Access-Control-Allow-Origin: $origin");
    header("Access-Control-Allow-Headers: ".implode(",", $allowed_headers));
    if($credentialed) header("Access-Control-Allow-Credentials: true");
    header('Vary: Origin');
    return true;
}

function send_cache_control_expires_at_future_date(DateTime $sharedFutureDate, int $browserAge = 0): void {
    $now = new DateTime('now', new DateTimeZone('UTC'));
    $secondsUntilExpiry = max(0, $sharedFutureDate->getTimestamp() - $now->getTimestamp());

    // s-maxage controls Cloudflare / CDNs
    // max-age controls the end-user browser
    header("Cache-Control: public, max-age={$browserAge}, s-maxage={$secondsUntilExpiry}");
    // Remove any existing Pragma header
    header_remove("Pragma");
    // Direct browsers to consider the response expired immediately
    // header("Expires: 0");
}

function unparse_url($parsed_url) {
  $scheme   = isset($parsed_url['scheme']) ? $parsed_url['scheme'] . '://' : '';
  $host     = isset($parsed_url['host']) ? $parsed_url['host'] : '';
  $port     = isset($parsed_url['port']) ? ':' . $parsed_url['port'] : '';
  $user     = isset($parsed_url['user']) ? $parsed_url['user'] : '';
  $pass     = isset($parsed_url['pass']) ? ':' . $parsed_url['pass']  : '';
  $pass     = ($user || $pass) ? "$pass@" : '';
  $path     = isset($parsed_url['path']) ? $parsed_url['path'] : '';
  $query    = isset($parsed_url['query']) ? '?' . $parsed_url['query'] : '';
  $fragment = isset($parsed_url['fragment']) ? '#' . $parsed_url['fragment'] : '';
  return "$scheme$user$pass$host$port$path$query$fragment";
}

/**
 * Check for confirmation headers and throw an exception if they don't exist
 * 
 * @param string $message confirmation message that the user will see
 * @param array $data data that the confirmation dialog will re-submit
 * @param string $okay the message to "continue"
 * @return bool true if headers exist 
 * @throws Confirm if headers are not detected throw Confirm
 */
function confirm($message, $data, $okay = "Continue", $dangerous = true) {
    $altModSet = isKeyboardModifierSet(ALT_KEY);
    if($altModSet) return true;
    try {
        $header = getHeader("X-Confirm-Dangerous");
        if($header) return true;
    } catch (Exception $e) {
        throw new \Exceptions\HTTP\Confirm($message, $data, $okay, $dangerous);
    }
}

/**
 * 
 * @param string $message - Prompt the client will display with the reauth request
 * @param mixed $resubmit - Data the client must return to complete the reauth request
 * @return true         - This function will only ever return true, it will throw an exception in any failure case
 * @throws Unauthorized - If the user is not logged in
 * @throws Reauthorize  - If the user must reauthorize or fails a password verification
 */
function reauthorize($message = "You must re-authroize your account", $resubmit) {
    // Check if session doesn't exist
    if(!session()) throw new Unauthorized("You must be logged in");
    $reauth_session_name = 'last_reauthorized';
    
    try {
        // Check if the X-Reauthorization header is set
        $reauth = getHeader("X-Reauthorization");
    } catch(Exception $e) {
        $reauth = false;
    }

    if($reauth) {
        $password_plain_text = base64_decode($reauth);
        $session_pword = session('pword');
        if(!password_verify($password_plain_text, $session_pword)) throw new Reauthorize($message, $resubmit);
        $_SESSION[$reauth_session_name] = time();
        return true;
    }
    // Check if the session meets the minimum reauth timeline
    if(!isset($_SESSION[$reauth_session_name]) || time() - $_SESSION[$reauth_session_name] >= app("Auth_reauth_timeout")) {
        throw new Reauthorize($message, $resubmit);
    }

    // If everything checks out, return true;
    return true;
}

function captcha_check($message = "Please confirm you're human", $resubmit) {
    $captcha = new Captcha();
    $header = getHeader($captcha::HEADER_FIELD_NAME,null,true, false);
    if($header) {
        if($captcha->validate($header)) return true;
    }
    throw new HumanTest($message, $resubmit);
}

/**
 * 
 * @param mixed $url 
 * @param string $method 
 * @param array $headers 
 * @param bool $return_headers 
 * @return string|array{body:string, headers:array}
 * @throws GuzzleException 
 * @throws RuntimeException 
 */
function fetch($url, $method = "GET", $headers = [], $return_headers = false) {
    $client = new \GuzzleHttp\Client();
    $request = $client->request($method, $url, [
        'headers' => $headers
    ]);
    $headers = $request->getHeaders();
    $html = $request->getBody()->getContents();
    if (strpos($headers['Content-Type'][0], 'json')) $html = json_decode($html, true);
    if (!$return_headers) return $html;
    return ['body' => $html, 'headers' => $headers];
}

function post_fetch($url, $data, $headers = [], $return_headers = false) {
    $client = new \GuzzleHttp\Client();
    $request = $client->request('POST', $url, [
        'headers' => $headers,
        'form_params' => $data
    ]);
    $html = $request->getBody()->getContents();
    $headers = $request->getHeaders();
    if (strpos($headers['Content-Type'][0], 'json')) $html = json_decode($html, true);
    if (!$return_headers) return $html;
    return ['body' => $html, 'headers' => $headers];
}

function fetch_and_save($url) {
}


function register_individual_post_routes($collection = __APP_SETTINGS__['Posts_collection_name']) {
    $manager = new PageManager(null, $collection);
    $pages = $manager->find($manager->public_query(), ['limit' => 100]);
    $server_name = server_name();

    $html = "";
    foreach($pages as $page) {
        if($page->flags->and($page::FLAGS_EXCLUDE_FROM_SITEMAP)) continue;
        $html .= view("sitemap/url.xml", [
            'location' => $server_name . $page->url_slug->get_path(),
            'lastModified' => $page->body->lastModified(),//$page->live_date->format("Y-m-d"),
            'priority' => 999,
        ]);
    }
    return $html;
}

/**
 * 
 * @param mixed $remote_url 
 * @param mixed $path 
 * @return bool true on success, false on failure
 */
function fetch_remote_file($remote_url, $path):bool {
    $result = copy($remote_url, $path);
    return $result;
    // return file_put_contents($path, $result);

    // $dir            =   $path;
    // $fileName       =   basename($remote_url);
    // $saveFilePath   =   $dir . $fileName;
    // $ch = curl_init($remote_url);
    // $fp = fopen($path, 'wb');
    // curl_setopt($ch, CURLOPT_FILE, $fp);
    // curl_setopt($ch, CURLOPT_HEADER, 0);
    // $result = curl_exec($ch);
    // curl_close($ch);
    // fclose($fp);
    // return $result;

    // //This is the file where we save the information
    // $fp = fopen($path, 'w+');
    // //Here is the file we are downloading, replace spaces with %20
    // $ch = curl_init(str_replace(" ","%20",$remote_url));
    // // make sure to set timeout to a high enough value
    // // if this is too low the download will be interrupted
    // curl_setopt($ch, CURLOPT_TIMEOUT, 600);
    // // write curl response to file
    // curl_setopt($ch, CURLOPT_FILE, $fp); 
    // curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    // // get curl response
    // $result = curl_exec($ch); 
    // curl_close($ch);
    // fclose($fp);

    // return $result;
}


function getHeader($header, $headerList = null, $latest = true, $exception = true) {
    if($headerList === null) $headerList = getallheaders();
    $toMatch = strtolower($header);
    $headers = [];
    foreach($headerList as $key => $value){
        $headers[strtolower($key)] = $value;
    }
    $match = null;
    if(key_exists($toMatch, $headers)) $match = $headers[$toMatch];

    if(gettype($match) === "array" && $latest) return $match[count($match) - 1];
    if($match) return $match;
    if($exception) throw new NoValue("The specified header ($header) was not found among the request headers");
    return null;
}


function createJWT(array $header, array $payload, $secret) {
    // Create token header as a JSON string
    $header = json_encode(array_merge([
        'typ' => 'JWT',
        'alg' => 'HS256'
    ],$header));

    // Create token payload as a JSON string
    $payload = json_encode($payload);

    // Encode Header to Base64Url String
    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));

    // Encode Payload to Base64Url String
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

    // Create Signature Hash
    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $secret, true);

    // Encode Signature to Base64Url String
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

    // Create JWT
    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;

    return $jwt;
}


/**
 * Will return the $_FILES superglobal to a more sane format:
 * [
 *    [0] => Array
 *        (
 *             [input_name] => 'example',
 *             [name]       => 'example.jpg',
 *             [type]       => 'image/jpeg',
 *             [tmp_name]   => 'tmp/php8830t4',
 *             [error]      => 0,
 *             [size]       => 21509
 *        )
 * ]
 * @deprecated use `normalize_uploaded_files` instead
 * @return array
 */
function normalize_file_array() {
    return normalize_uploaded_files($_FILES);
}


/**
 * Get the current app's domain name (based on request headers and app settings).
 * If $defaultToAppSetting is true, then this function will always return a value.
 * 
 * @throws Exception if $defatulToAppSetting is true and the incoming server name doesn't exist as the apps domain_name or in the allowed_origins list
 * @return string the domain name of this app (with protocol and NO TRAILING SLASH)
 */
function server_name(bool $defaultToAppSetting = true, ?bool $isSecure = null) {
    $request_from = $_SERVER['SERVER_NAME'];
    $name = "https://$request_from";

    if($isSecure === null) $isSecure = is_secure();
    if($isSecure === false) $name = "http://$request_from";
    
    if($request_from === __APP_SETTINGS__['domain_name']) {
        return $name;
    }
    if(in_array($request_from, __APP_SETTINGS__['API_CORS_allowed_origins'])) {
        return $name;
    }
    if($defaultToAppSetting == false) throw new Exception("Request has no valid server name. Aborting.");
    return ($isSecure) ? "https://".__APP_SETTINGS__['domain_name'] : "http://".__APP_SETTINGS__['domain_name'];
}

function to_base_url(string $url, bool $defaultToAppSetting = true, ?bool $isSecure = null) {
    return preg_replace("/\/{2,}/", "/", __APP_SETTINGS__['cobalt_base_path'] . $url);
}

function remove_base_path(string $route) {
    // Check if we have a base_path set
    if(__APP_SETTINGS__['cobalt_base_path']) {
        // If we do, let's update our route so that there's *no* base path set
        $ln = strlen(__APP_SETTINGS__['cobalt_base_path']);
        if(substr($route, 0, $ln) !== __APP_SETTINGS__['cobalt_base_path']) throw new UnexpectedBasePath("The beginning of this path does not match cobalt_base_path");
        $route = substr($route, $ln);
    }
    return $route;
}


function str_to_id($str) {
    $replace = preg_replace("/([^\w])/", "-", $str);
    return strtolower(preg_replace("/(-{2,})/", "-", $replace));
}

function is_bot(?string $useragent = null) {
    if(!$useragent) $useragent = $_SERVER['HTTP_USER_AGENT'];
    if(!isset($useragent)) return false;
    return (preg_match('/bot|crawl|curl|dataprovider|search|get|spider|find|java|majesticsEO|google|yahoo|teoma|contaxe|yandex|libwww-perl|facebookexternalhit|mediapartners/i', $useragent));
}

function is_cli() {
    return http_response_code() === false;
}

/**
 * 
 * @param array<string,array{name:string|array<int,string>,type:string|array<int,string>,tmp_name:string|array<int,string>,error:int|array<int,int>,size:int|array<int,int>}> $files The raw $_FILES superglobal structure.
 * @return array<string,array{name:string|array,type:string|array,tmp_name:string|array,error:int|array,size:int|array,id:ObjectId|null}>
 */
function normalize_uploaded_files(array $files):array {
    $newArray = [];
    foreach($files as $fieldName => $data) {
        // Add our current field to the new array
        if(!key_exists($fieldName, $newArray)) $newArray[$fieldName] = [];
        // Check if the field 'name' exists in the data, otherwise we skip it
        if(!key_exists('name', $data)) continue;
        // If the 'name' field is a string, let's set our data and continue
        if(is_string($data['name'])) {
            $newArray[$fieldName] = $data;
            continue;
        }
        // Otherwise, let's unwind this absolute mess of a list and store it in
        // a sane way
        foreach($data['name'] as $index => $value) {
            $newArray[$fieldName][] = [
                'input_name' => $fieldName,
                'name' => $value,
                'type' => $data['type'][$index],
                'tmp_name' => $data['tmp_name'][$index],
                'error' => $data['error'][$index],
                'size' => $data['size'][$index],
                'id' => $data['id'][$index] ?? null,
            ];
        }
    }
    return $newArray;
}

function geocode_address(string $address, string $token) {
    return json_decode(file_get_contents("https://maps.googleapis.com/maps/api/geocode/json?address={$address}&key={$token}"), true);
}