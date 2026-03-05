<?php

namespace App\Http;

/**
 * Simple Request wrapper for plain PHP — wraps $_GET, $_POST, and php://input.
 */
class Request
{
    /** @var array */
    private $query;

    /** @var array */
    private $body;

    /** @var string */
    private $method;

    /** @var array */
    private $routeParams;

    /**
     * @param array  $query       Query parameters ($_GET)
     * @param array  $body        Parsed request body
     * @param string $method      HTTP method
     * @param array  $routeParams Route parameters (e.g., ['id' => 5])
     */
    public function __construct(array $query = [], array $body = [], $method = 'GET', array $routeParams = [])
    {
        $this->query = $query;
        $this->body = $body;
        $this->method = strtoupper($method);
        $this->routeParams = $routeParams;
    }

    /**
     * Create a Request from PHP globals.
     *
     * @return self
     */
    public static function fromGlobals()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
        $body = [];

        if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'])) {
            $rawBody = file_get_contents('php://input');
            if ($rawBody !== false && $rawBody !== '') {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded)) {
                    $body = $decoded;
                }
            }
        }

        return new self($_GET, $body, $method);
    }

    /**
     * Get a query parameter with optional default.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public function query($key, $default = null)
    {
        return isset($this->query[$key]) ? $this->query[$key] : $default;
    }

    /**
     * Get all query parameters.
     *
     * @return array
     */
    public function allQuery()
    {
        return $this->query;
    }

    /**
     * Get a body parameter with optional default.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public function input($key, $default = null)
    {
        return isset($this->body[$key]) ? $this->body[$key] : $default;
    }

    /**
     * Get all body parameters.
     *
     * @return array
     */
    public function allInput()
    {
        return $this->body;
    }

    /**
     * Get the HTTP method.
     *
     * @return string
     */
    public function getMethod()
    {
        return $this->method;
    }

    /**
     * Get a route parameter.
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public function route($key, $default = null)
    {
        return isset($this->routeParams[$key]) ? $this->routeParams[$key] : $default;
    }

    /**
     * Set route parameters.
     *
     * @param array $params
     * @return self
     */
    public function setRouteParams(array $params)
    {
        $this->routeParams = $params;
        return $this;
    }
}
