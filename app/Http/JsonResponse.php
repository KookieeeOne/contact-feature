<?php

namespace App\Http;

/**
 * Simple JSON response class for plain PHP.
 */
class JsonResponse
{
    /** @var mixed */
    private $data;

    /** @var int */
    private $statusCode;

    /** @var array */
    private $headers;

    /**
     * @param mixed $data
     * @param int   $statusCode
     * @param array $headers
     */
    public function __construct($data = null, $statusCode = 200, array $headers = [])
    {
        $this->data = $data;
        $this->statusCode = $statusCode;
        $this->headers = array_merge(['Content-Type' => 'application/json'], $headers);
    }

    /**
     * Get the response data.
     *
     * @return mixed
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * Get the HTTP status code.
     *
     * @return int
     */
    public function getStatusCode()
    {
        return $this->statusCode;
    }

    /**
     * Get the response headers.
     *
     * @return array
     */
    public function getHeaders()
    {
        return $this->headers;
    }

    /**
     * Get the JSON-encoded body.
     *
     * @return string
     */
    public function getBody()
    {
        if ($this->data === null) {
            return '';
        }

        return json_encode($this->data);
    }

    /**
     * Send the response to the client.
     *
     * @return void
     */
    public function send()
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }

        $body = $this->getBody();
        if ($body !== '') {
            echo $body;
        }
    }
}
