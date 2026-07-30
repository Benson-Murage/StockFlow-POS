<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScheduledReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public $reportName;
    public $csvContent;
    public $filename;

    public function __construct($reportName, $csvContent, $filename)
    {
        $this->reportName = $reportName;
        $this->csvContent = $csvContent;
        $this->filename = $filename;
    }

    public function envelope()
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: 'Scheduled Report: ' . $this->reportName,
        );
    }

    public function content()
    {
        return new Content(
            view: 'emails.scheduled-report',
            with: [
                'reportName' => $this->reportName,
                'filename' => $this->filename,
            ],
        );
    }

    public function attachments()
    {
        return [
            new \Illuminate\Mail\Mailables\Attachment(
                $this->csvContent,
                $this->filename,
                [
                    'mime' => 'text/csv',
                ],
            ),
        ];
    }
}
