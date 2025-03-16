<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $tenant;
    public $invitationUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(Tenant $tenant, $invitationUrl)
    {
        $this->tenant = $tenant;
        $this->invitationUrl = $invitationUrl;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject("You're Invited to Manage " . $this->tenant->name)
            ->view('emails.tenant_invitation')
            ->with([
                'tenantName' => $this->tenant->name,
                'invitationUrl' => $this->invitationUrl,
            ]);
    }
}
