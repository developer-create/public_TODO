<?php

namespace Modules\Crm\Notifications;

use App\Utils\NotificationUtil;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class SendCampaignNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public $campaign;

    public $business;

    public function __construct($campaign, $business)
    {
        $this->campaign = $campaign;
        $this->business = $business;
        Log::info('Campaign mail: configuring email', [
            'campaign_id' => $campaign->id,
            'campaign_name' => $campaign->name,
            'business_id' => $business->id,
        ]);
        // Use business email settings (From address, SMTP) for campaign bulk mail
        $notificationUtil = new NotificationUtil();
        $notificationUtil->configureEmail();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $subject = preg_replace(['/{contact_name}/', '/{campaign_name}/', '/{business_name}/'], [$notifiable->name, $this->campaign->name, $this->business->name], $this->campaign->subject);

        $body = preg_replace(['/{contact_name}/', '/{campaign_name}/', '/{business_name}/'], [$notifiable->name, $this->campaign->name, $this->business->name], $this->campaign->email_body);

        Log::info('Campaign mail: sending to recipient', [
            'campaign_id' => $this->campaign->id,
            'to_email' => $notifiable->email ?? '(empty)',
            'contact_id' => $notifiable->id ?? null,
            'contact_name' => $notifiable->name ?? null,
            'subject' => $subject,
        ]);

        return (new MailMessage)
            ->subject($subject)
            ->view(
                'emails.plain_html',
                ['content' => $body]
            );
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
