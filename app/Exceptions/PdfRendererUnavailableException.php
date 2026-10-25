<?php

namespace App\Exceptions;

use RuntimeException;

class PdfRendererUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'PDF rendering is unavailable. Please ensure a compatible renderer (such as Python with pypdfium2 or poppler-utils pdftoppm) is installed.')
    {
        parent::__construct($message);
    }
}
