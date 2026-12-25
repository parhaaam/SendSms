<?php

namespace Parhaaam\SendSms\Drivers\FarazSms;

use Parhaaam\SendSms\SmsProviderService;
use Parhaaam\SendSms\Traits\HasConfigs;

class FarazSms implements SmsProviderService
{
    use HasConfigs;
    private $apiKey;
    private $lineNumber;
    private $numberFormat;
    public const BASE_URL = "https://api.farazsms.com";

    public function __construct()
    {
        $this->apiKey = static::getDriverConfigsByKey("farazsms", "key");
        $this->lineNumber = static::getDriverConfigsByKey("farazsms", "line_number");
        $this->numberFormat = static::getDriverConfigsByKey("farazsms", "number_format");
    }

    protected function get_path($method)
    {
        return rtrim($this->getBaseUrl(), '/') . '/' . ltrim($method, '/');
    }

    protected function getBaseUrl(): string
    {
        return self::BASE_URL;
    }

    protected function execute($url, $data = null, $headers = [])
    {
        $defaultHeaders = collect([
            'Accept: application/json',
            'Content-Type: application/json',
            'Api-Key: ' . $this->apiKey,
        ]);
        $headers = collect($headers);
        $headers = $defaultHeaders->merge($headers)->toArray();
        $fields_string = "";
        if (! is_null($data)) {
            $fields_string = json_encode($data, JSON_UNESCAPED_UNICODE);
        }

        $handle = curl_init();
        curl_setopt($handle, CURLOPT_URL, $url);
        curl_setopt($handle, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $fields_string);

        $response = curl_exec($handle);

        $code = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $content_type = curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
        $curl_errno = curl_errno($handle);
        $curl_error = curl_error($handle);
        curl_close($handle);

        if ($curl_errno) {
            return $curl_error . '**' . $curl_errno;
            //throw new HttpException($curl_error, $curl_errno);
        }
        $json_response = json_decode($response);

        if ($code != 200 && is_null($json_response)) {
            return "Request have errors " . $code;
            //throw new HttpException("Request have errors", $code);
        }

        return $json_response;
    }

    public function sendSms($message, $sender, $receptor): mixed
    {
        $path = $this->get_path("ws/v1/sms/simple");
        $params = [
            'text' => $message,
            'recipients' => array_values((array) $receptor),
            'line_number' => $sender ?: $this->lineNumber,
            'number_format' => $this->numberFormat ?: 'english',
        ];

        return $this->execute($path, $params);
    }

    public function sendLookup($receptor, $template, array $tokens): mixed
    {
        $path = $this->get_path("ws/v1/sms/pattern");
        $params = [
            'code' => $template,
            'attributes' => $this->normalizeAttributes($tokens),
            'recipient' => $receptor,
            'line_number' => $this->lineNumber,
            'number_format' => $this->numberFormat ?: 'english',
        ];

        return $this->execute($path, $params);
    }

    /**
     * Map lookup tokens to Faraz SMS pattern attributes.
     *
     * @param  array  $tokens
     * @return array
     */
    protected function normalizeAttributes(array $tokens): array
    {
        $attributes = [];
        $isList = array_is_list($tokens);

        foreach ($tokens as $key => $value) {
            $attributeKey = $isList ? 'var' . ($key + 1) : (string) $key;
            $attributes[$attributeKey] = (string) $value;
        }

        return $attributes;
    }
}
