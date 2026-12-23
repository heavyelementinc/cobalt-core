<?php

namespace Cobalt\Integrations\Final\GhostAdmin;

use Cobalt\Integrations\Final\Ghost\Ghost;
use Cobalt\Integrations\Final\Ghost\GhostConfig;
use Cobalt\Integrations\Final\GhostAdmin\Models\EnumGhostMemberStatus;
use Cobalt\Integrations\Final\GhostAdmin\Models\GhostMember;
use Cobalt\Integrations\Final\GhostAdmin\Models\GhostMembersResponse;
use Cobalt\Integrations\Final\GhostAdmin\Models\GhostMemberTier;
use Cobalt\Membership\Enums\PaymentCadence;
use Cobalt\Membership\Enums\Platform;
use Cobalt\Membership\Membership;
use DateTime;
use Generator;
use MongoDB\BSON\UTCDateTime;

class GhostAPIMembers extends GhostAdmin {
    /**
     * Summary of get_member_by_email
     * @param string $email
     * @param array $include
     * @return GhostMembersResponse|null
     */
    function fetchMemberByEmailAddress(string $email, array $include = ['tiers', 'subscriptions']):?GhostMembersResponse {
        $query = http_build_query([
            'filter' => "email:'" . str_replace("'", "\\'", $email) . "'",
            'include' => join(',', $include),
        ]);
        $url = '/ghost/api/admin/members/?' . $query;
        $response = $this->fetch("GET", $this->config->api_url . $url);
        if($response['error']) return null;
        return GhostMembersResponse::fromArray($response['response']);
    }

    /**
     * Fetches all member data
     * @return array<int,GhostMember>
     */
    public function fetchAllMembershipData(){
        $cli = function_exists("say");
        $host = $this->get_host();
        $result = [];
        $cursor = null;
        $iterations = 0;
        $total = null;
        while (true) {
            $page = "";
            if ($cursor) $page = "&page=$cursor";
            $response = $this->fetch("GET", "$host/ghost/api/admin/members/?include=newsletters%2Clabels&limit=100$page");
            if ($cli) print("Fetched ".fmt("Ghost", "i"). " memberships (".($iterations + 1)."/".$response['response']['meta']['pagination']['pages'].")");
            array_push($result, $response['response']['members']);
            $cursor = $response['response']['meta']['pagination']['next'];
            if ($cursor === null) {
                break;
            }
            $iterations += 1;
            if ($iterations > $response['response']['meta']['pagination']['pages']) {
                break;
            }
            if ($cli) print("\r");
        }
        if ($cli) print("\n");
        return $result;
    }

    /**
     * Summary of yieldMembershipData
     * @param array $include
     * @param int $limit
     * @return Generator<mixed, GhostMember, mixed, void>
     */
    public function yieldMembershipData(array $include = ['newsletters','labels'], int $limit = 100):Generator {
        $host = $this->get_host();
        $cursor = null;
        $iterations = 0;
        $params = ['include' => join(',',$include),'limit' => $limit];
        while (true) {
            if ($cursor) $params['page'] = $cursor;
            $response = $this->fetch("GET", "$host/ghost/api/admin/members/?".http_build_query($params));
            $cursor = $response['response']['meta']['pagination']['next'];
            foreach ($response['response']['members'] as $member) {
                yield GhostMember::fromArray($member);
            }
            if ($cursor === null) {
                break;
            }
            $iterations += 1;
            if ($iterations > $response['response']['meta']['pagination']['pages']) {
                break;
            }
        }
    }

    /**
     * Create a new Ghost Member using the Ghost API
     * https://docs.ghost.org/admin-api/members/creating-a-member
     * @param GhostMember $ghostMember
     * @return ?GhostMember
     */
    function createMember(GhostMember $ghostMember):?GhostMember {

    }

    /**
     * Update an existing Ghost Member using the Ghost API
     * https://docs.ghost.org/admin-api/members/creating-a-member
     * @param string $id
     * @param GhostMember $ghostMember
     * @return GhostMember
     */
    function updateMember(string $id, GhostMember $ghostMember):?GhostMember {

    }

    /**
     * Get custom member fields (metafields)
     * https://docs.ghost.org/admin-api/custom-fields/overview
     * @return ?
     */
    function yieldCustomFields():Generator {

    }

    /**
     * Get custom member fields (metafields)
     * https://docs.ghost.org/admin-api/custom-fields/overview
     * @return ?GhostMember
     */
    function createCustomFields():Generator {

    }


    /**
     * Summary of parse_member_token
     * @param string $token
     * @return array{header: mixed, payload: mixed, signature: mixed|null}
     */
    static function parse_member_token(string $token):array|null {
        $segments = explode('.', $token);
        if (count($segments) !== 3) {
            return null;
        }
        [$headerB64, $payloadB64, $sigB64] = $segments;
        $headerJson = self::base64UrlDecode($headerB64);
        $payloadJson = self::base64UrlDecode($payloadB64);
        $signature = self::base64UrlDecode($sigB64);

        if($headerJson === '' || $payloadJson === '' || $signature === '') return null;
        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);
        if(!is_array($header) || !is_array($payload)) return null;
        if(($header['alg'] ?? null) !== 'RS512' || !is_string($header['kid'] ?? null) || $header['kid'] === '') return null;
        if(!isset($payload['sub']) || !is_string($payload['sub']) || $payload['sub'] === '') return null;
        if(!isset($payload['exp']) || !is_numeric($payload['exp']) || (int)$payload['exp'] <= time()) return null;
        if(isset($payload['nbf']) && (!is_numeric($payload['nbf']) || (int)$payload['nbf'] > time())) return null;
        if(($payload['scope'] ?? null) !== 'members:identity') return null;

        $ghost = new self();
        $issuer = $ghost->get_host() . '/members/api';
        $audiences = $payload['aud'] ?? null;
        if(!is_array($audiences)) $audiences = [$audiences];
        if(($payload['iss'] ?? null) !== $issuer || !in_array($issuer, $audiences, true)) return null;

        $keySetField = $ghost->config->jwks_member_key;
        if(is_object($keySetField) && method_exists($keySetField, 'getValue')) $keySetField = $keySetField->raw;
        $jwksJson = is_string($keySetField) ? $keySetField : null;

        $keyExpiry = $ghost->config->jwks_member_expires;
        if(is_object($keyExpiry) && method_exists($keyExpiry, 'getValue')) $keyExpiry = $keyExpiry->getValue();
        if($keyExpiry instanceof UTCDateTime) $keyExpiry = $keyExpiry->toDateTime();
        if(!is_string($jwksJson) || $jwksJson === '' || !($keyExpiry instanceof DateTime) || $keyExpiry <= new DateTime()) {
            $jwksJson = $ghost->updateJWTkey();
        }

        $jwks = json_decode($jwksJson, true);
        if(!is_array($jwks) || !isset($jwks['keys']) || !is_array($jwks['keys'])) return null;

        $jwk = null;
        foreach($jwks['keys'] as $candidate) {
            if(!is_array($candidate) || ($candidate['kid'] ?? null) !== $header['kid']) continue;
            $jwk = $candidate;
            break;
        }
        if($jwk === null) return null;

        $publicKey = self::jwkToPem($jwk);
        if($publicKey === null) return null;
        if(openssl_verify("$headerB64.$payloadB64", $signature, $publicKey, OPENSSL_ALGO_SHA512) !== 1) return null;

        return ['payload' => $payload, 'header' => $header, 'signature' => $signature];
    }

    private static function jwkToPem(array $jwk):?string {
        if(($jwk['kty'] ?? null) !== 'RSA' || !is_string($jwk['n'] ?? null) || !is_string($jwk['e'] ?? null)) return null;
        $modulus = self::base64UrlDecode($jwk['n']);
        $exponent = self::base64UrlDecode($jwk['e']);
        if($modulus === '' || $exponent === '') return null;

        $rsaPublicKey = self::derSequence(self::derInteger($modulus) . self::derInteger($exponent));
        $algorithmIdentifier = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $subjectPublicKey = "\x03" . self::derLength(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;
        $subjectPublicKeyInfo = self::derSequence($algorithmIdentifier . $subjectPublicKey);

        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function derSequence(string $value):string {
        return "\x30" . self::derLength(strlen($value)) . $value;
    }

    private static function derInteger(string $value):string {
        $value = ltrim($value, "\x00");
        if($value === '') $value = "\x00";
        if((ord($value[0]) & 0x80) !== 0) $value = "\x00" . $value;
        return "\x02" . self::derLength(strlen($value)) . $value;
    }

    private static function derLength(int $length):string {
        if($length < 0x80) return chr($length);
        $encodedLength = '';
        while($length > 0) {
            $encodedLength = chr($length & 0xff) . $encodedLength;
            $length >>= 8;
        }
        return chr(0x80 | strlen($encodedLength)) . $encodedLength;
    }

    static function base64UrlDecode(string $input): string {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($input, '-_', '+/'), true) ?: '';
    }

    static function base64UrlEncode(string $input): string {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }

    
}