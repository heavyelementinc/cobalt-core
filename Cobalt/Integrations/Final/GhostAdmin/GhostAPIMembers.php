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
        $header = json_decode(self::base64UrlDecode($headerB64), true);
        $payload = json_decode(self::base64UrlDecode($payloadB64), true);
        $signature = self::base64UrlDecode($sigB64);
        
        return ['payload' => $payload, 'header' => $header, 'signature' => $signature];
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