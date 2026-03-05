<?php

namespace App\Exceptions;

/**
 * NotFoundException — thrown when a requested resource is not found.
 */
class NotFoundException extends \RuntimeException
{
    /**
     * @param string $message
     * @param int    $code
     */
    public function __construct($message = 'Resource not found.', $code = 0)
    {
        parent::__construct($message, $code);
    }
}
