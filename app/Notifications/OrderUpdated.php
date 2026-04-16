<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Kutia\Larafirebase\Messages\FirebaseMessage;
use NotificationChannels\Twilio\TwilioChannel;
use NotificationChannels\Twilio\TwilioSmsMessage;
use Google\Client;
use GuzzleHttp\Client as guzzle;
use GuzzleHttp\Exception\RequestException;
use App\Models\User;

class OrderUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    private $order;
    protected $fcmTokens;

    /**
     * Create a new notification instance.
     *
     * @param $order
     */
    public function __construct($order,$fcmTokens)
    {
        $this->order = $order;
        $this->fcmTokens = $fcmTokens;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        $array = ['database', 'firebase'];

        if (setting('twilio_disabled') != true &&
            !blank(setting('twilio_from')) &&
            !blank(setting('twilio_account_sid')) &&
            !blank(setting('twilio_account_sid'))
        ) {
            array_push($array, TwilioChannel::class);
        }

        if (setting('mail_disabled') != true &&
            !blank(setting('mail_host')) &&
            !blank(setting('mail_username')) &&
            !blank(setting('mail_password')) &&
            !blank(setting('mail_port')) &&
            !blank(setting('mail_from_name')) &&
            !blank(setting('mail_from_address'))
        ) {
            array_push($array, 'mail');
        }

        return $array;
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject("Your order #".$this->order->id." status updated")
            ->greeting('Hello '.$notifiable->name.',')
            ->line("Your order ".$this->order->id.", status is updated to ".trans('order_status.' .$this->order->status))
            ->line('Thank you for making order on '.setting('site_name'));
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

    /**
     * @param $notifiable
     * @return \NotificationChannels\Twilio\TwilioMessage|TwilioSmsMessage
     */
    public function toTwilio($notifiable)
    {
        return (new TwilioSmsMessage())
            ->content("Your order #".$this->order->id." has been updated to".trans('order_status.' .$this->order->status));
    }


    public function toFirebase($notifiable)
    {
        
        $title = 'Hello '.$notifiable->name;
        $body  = "Your order #".$this->order->id." has been updated to ".trans('order_status.' .$this->order->status);
        $icon  = public_path('images/fav_icon.png');
        try {
            $FcmWabToken = User::where('id', $notifiable->id)->whereNotNull('device_token')->value('device_token');
            
            ///////////////////
            $url = "https://fcm.googleapis.com/v1/projects/". setting('projectId')."/messages:send";

            $postData = [
                "message" => [
                    "token" => $FcmWabToken,
                    "notification" => [
                        "title" => $title,
                        "body" => $body
                    ],
                    "data" => [
                        "screen" => "home",
                        "click_action" => "FLUTTER_NOTIFICATION_CLICK"
                    ]
                ]
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Authorization: Bearer ".$this->getAccessToken(),
                "Content-Type: application/json"
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        
            $result = curl_exec($ch);
            return true;
            ///////////////////
    
        } catch (\Exception $exception) {
            \Log::error("FCM Error: " . $exception->getMessage());
        }
        

        return (new FirebaseMessage)
            ->withTitle($title)
            ->withBody($body)
            ->withIcon($icon)
            ->withClickAction('FLUTTER_NOTIFICATION_CLICK')
            ->withPriority('high')->asMessage($this->fcmTokens);
            
    }
    
    
    public function getAccessToken()
    {
        $client = new Client();
        $client->setAuthConfig(storage_path('app/firebase/service-account-file.json'));
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $client->useApplicationDefaultCredentials();

        $token = $client->fetchAccessTokenWithAssertion()['access_token'];
        return $token;
    }
}
