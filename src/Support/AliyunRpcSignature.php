<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Support;

class AliyunRpcSignature
{
    public function sign(string $method, array $params, string $accessKeySecret): string
    {
        ksort($params);
        $query = [];
        foreach ($params as $key => $value) {
            $query[] = $this->percentEncode((string) $key) . '=' . $this->percentEncode((string) $value);
        }

        $canonicalizedQueryString = implode('&', $query);
        $stringToSign = strtoupper($method) . '&' . $this->percentEncode('/') . '&' . $this->percentEncode($canonicalizedQueryString);

        return base64_encode(hash_hmac('sha1', $stringToSign, $accessKeySecret . '&', true));
    }

    private function percentEncode(string $value): string
    {
        return str_replace(['+', '*', '%7E'], ['%20', '%2A', '~'], rawurlencode($value));
    }
}
