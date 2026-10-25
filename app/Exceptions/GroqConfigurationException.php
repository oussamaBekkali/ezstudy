<?php

namespace App\Exceptions;

use RuntimeException;

class GroqConfigurationException extends RuntimeException
{
    public function __construct(string $message = 'Groq API key is not configured. Please set GROQ_API_KEY in your environment.')
    {
        parent::__construct($message);
    }
}
