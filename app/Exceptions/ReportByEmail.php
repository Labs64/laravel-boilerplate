<?php

namespace App\Exceptions;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mails reported exceptions to the addresses in APP_DEBUG_EMAILS.
 */
class ReportByEmail
{
    public function __invoke(Throwable $exception): void
    {
        $emails = array_filter(array_map('trim', explode(',', (string) config('app.debug_emails'))));

        if (! $emails) {
            return;
        }

        try {
            Mail::raw((string) $exception, function (Message $message) use ($exception, $emails) {
                $message->to($emails)
                    ->subject(config('app.name').' '.config('app.env').' | Error '.class_basename($exception));
            });
        } catch (Throwable $mailError) {
            // Never let a broken mail setup replace the original error.
            logger()->warning('Could not mail the error report: '.$mailError->getMessage());
        }
    }
}
