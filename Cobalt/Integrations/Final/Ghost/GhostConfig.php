<?php

namespace Cobalt\Integrations\Final\Ghost;

use Cobalt\Integrations\Config;
use Cobalt\Model\Types\DateType;
use Cobalt\SchemaPrototypes\Basic\StringResult;
use Drivers\Database;
use TypeError;

class GhostConfig extends Config {
    const MODE_CONTENT = 0;
    const MODE_ADMIN = 1;
    private int $mode = self::MODE_CONTENT;

    public function fields(): array {
        return [
            // '__auth_mode' => [
                
            //     'default' => self::AUTH_BEARER
            // ],
            'content_api_key' => new StringResult,
            'admin_api_key' => new StringResult,
            'api_url' => new StringResult,
            'jwks_member_key' => new StringResult,
            'jwks_member_expires' => new DateType,
        ];
    }

    public function getToken(): string {
        switch($this->mode) {
            case self::MODE_CONTENT:
                return (string)$this->content_api_key;
            case self::MODE_ADMIN:
                return $this->getAdminApiKey();
        }
        return (string)$this->content_api_key;
    }

    private function getAdminApiKey() {
        $exploded = explode(":",(string)$this->admin_api_key);
        $tk = [
            'kid' => $exploded[0]
            // [
            //     'id' => $exploded[0],
            //     'secret' => $exploded[1],
            // ]
        ];
        return createJWT($tk, [
            'exp' => strtotime("+4 min"),
            'iat' => time(),
            'aud' => "/admin"

        ], \hex2bin($exploded[1]));
    }

    public function getParam(): string {
        return (string)$this->content_api_key;
    }

    public function __set_manager(?Database $manager = null): ?Database {
        return null;
    }
    public function setMode(int $mode) {
        if($mode !== self::MODE_CONTENT && $mode !== self::MODE_ADMIN) {
            throw new TypeError("invalid mode");
        }
        $this->mode = $mode;
    }

    function getTokenPrefix():?string {
        switch($this->mode) {
            case self::MODE_ADMIN:
                return "Ghost";
            default:
                return null;
        }
    }

    
    static function validateWebhookRequest(#[\SensitiveParameter] string $secret, ?string $hash = null, ?string $body = null):bool {
        $body = $body ?? $_REQUEST['input'];
        $hash = $hash ?? getHeader('x-ghost-signature');
        $parsedSignature = [];
        $split = explode(',', $hash);
        foreach($split as $str) {
            [$key, $value] = explode('=', trim($str));
            $parsedSignature[trim($key)] = $value;
        }

        $foreignHash = $parsedSignature['sha256'];
        $calculatedHash = hash_hmac('sha256', $body.$parsedSignature['t'], $secret, false);

        return hash_equals($foreignHash, $calculatedHash);
    }
}