<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Support;

class HuaweiWsseSignature
{
    public function headers(string $appKey, string $appSecret): array
    {
        $created = gmdate('Y-m-d\TH:i:s\Z');
        $nonce = bin2hex(random_bytes(16));
        $digest = base64_encode(hash('sha256', $nonce . $created . $appSecret, true));

        return [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'Authorization' => 'WSSE realm="SDP",profile="UsernameToken",type="Appkey"',
            'X-WSSE' => sprintf(
                'UsernameToken Username="%s",PasswordDigest="%s",Nonce="%s",Created="%s"',
                $appKey,
                $digest,
                $nonce,
                $created
            ),
        ];
    }
}
