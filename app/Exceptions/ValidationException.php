<?php

namespace App\Exceptions;

/**
 * ValidationException — thrown when input data fails validation.
 * Contains field-level error details.
 */
class ValidationException extends \RuntimeException
{
    /** @var array Field-level error messages: ['field' => ['error1', 'error2']] */
    private $errors;

    /**
     * @param array  $errors  Associative array of field => error messages
     * @param string $message
     * @param int    $code
     */
    public function __construct(array $errors, $message = 'Validation failed.', $code = 0)
    {
        parent::__construct($message, $code);
        $this->errors = $errors;
    }

    /**
     * @return array
     */
    public function getErrors()
    {
        return $this->errors;
    }
}
