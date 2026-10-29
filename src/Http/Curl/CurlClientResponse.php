<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Curl;

use OWC\Centric\Http\Response;

class CurlClientResponse extends Response
{
    public static function fromResponse(string $response, \CurlHandle $handle): self
    {
        return new self(
            [], // No headers
            [
                'code' => curl_getinfo($handle, CURLINFO_HTTP_CODE),
                'message' => '',
            ],
            $response,
            [], // No cookies
        );
    }
}
