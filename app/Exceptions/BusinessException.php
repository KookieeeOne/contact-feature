<?php

namespace App\Exceptions;

/**
 * BusinessException — thrown when a business rule is violated.
 */
class BusinessException extends \RuntimeException
{
    /**
     * @param string $message
     * @param int    $code
     */
    public function __construct($message = 'Business rule violation.', $code = 0)
    {
        parent::__construct($message, $code);
    }
}
