<?php

namespace App\Http\Services\Notification;

use Illuminate\Notifications\Messages\MailMessage;
use InvalidArgumentException;

class MailMessageSerializer
{
    public function serialize(MailMessage $mailMessage): array
    {
        return [
            'subject' => $mailMessage->subject,
            'lines' => $mailMessage->introLines,
        ];
    }

    public function deserialize(array $data): MailMessage
    {
        if (
            !isset($data['subject'], $data['lines']) ||
            !is_string($data['subject']) ||
            !is_array($data['lines'])
        ) {
            throw new InvalidArgumentException('Invalid deferred email payload.');
        }

        $mailMessage = (new MailMessage)->subject($data['subject']);

        foreach ($data['lines'] as $line) {
            if (!is_string($line)) {
                throw new InvalidArgumentException('Invalid deferred email line.');
            }

            $mailMessage->line($line);
        }

        return $mailMessage;
    }
}