<?php

namespace App\Http\Services\Message\Email;

use App\Http\InterFaces\MessageInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;

class EmailService implements MessageInterface
{
    private $details;
    private $subject;
    private $files;
    private $locale;
    private $subjectTranslation;
    private $subjectReplacements = [];
    private $view = 'emails.generic';
    private $from = [];
    private $to;
    private ?MailMessage $mailMessage = null;
    private bool $useMailMessage = false;

    public function getDetails()
    {
        return $this->details;
    }

    public function setDetails($details)
    {
        $this->details = $details;
    }

    public function getSubject()
    {
        return $this->subject;
    }

    public function setSubject($subject)
    {
        $this->subject = $subject;
    }

    public function getFiles()
    {
        return $this->files;
    }

    public function setFiles($files)
    {
        $this->files = $files;
    }

    public function setLocale(?string $locale)
    {
        $this->locale = $locale ?: config('app.locale');
    }

    public function setTranslatedSubject(string $key, array $replace = [])
    {
        $this->subjectTranslation = $key;
        $this->subjectReplacements = $replace;
    }

    public function setView(string $view)
    {
        $this->view = $view;
    }

    public function getFrom()
    {
        return $this->from;
    }

    public function setFrom($address, $name)
    {
        $this->from = [
            [
                'address' => $address,
                'name' => $name
            ]
        ];
    }

    public function getTo()
    {
        return $this->to;
    }

    public function setTo($to)
    {
        $this->to = $to;
    }

    public function setMailMessage(MailMessage $message)
    {
        $this->mailMessage = $message;
        $this->useMailMessage = true;
    }

    public function fire()
    {
        try {
            $locale = $this->locale ?: config('app.locale');

            $mail = Mail::to($this->to)->locale($locale);

            if ($this->useMailMessage) {
                $mail->send($this->mailMessage);
            } else {
                $subject = $this->subjectTranslation
                    ? __($this->subjectTranslation, $this->subjectReplacements, $locale)
                    : $this->subject;

                $mail->send(
                    new MailViewProvider(
                        $this->details,
                        $subject,
                        $this->from,
                        $this->files,
                        $this->view
                    )
                );
            }

            return true;
        } finally {
            $this->reset();
        }
    }

    private function reset(): void
    {
        $this->details = null;
        $this->subject = null;
        $this->files = null;
        $this->locale = null;
        $this->subjectTranslation = null;
        $this->subjectReplacements = [];
        $this->view = 'emails.generic';
        $this->from = [];
        $this->to = null;
        $this->mailMessage = null;
        $this->useMailMessage = false;
    }
}
