<?php

namespace App\Exceptions;

use Exception;

/**
 * Exception thrown when Google OAuth tokens have expired or been revoked.
 * This requires the user to reconnect their Google account on the web dashboard.
 */
class GoogleTokenExpiredException extends Exception
{
    public function __construct(string $message = 'Google authentication expired. Please reconnect your Google account.')
    {
        parent::__construct($message);
    }
}
