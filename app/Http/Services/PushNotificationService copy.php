<?php

namespace App\Http\Services;

use Google\Client;
use App\Models\User;
use App\Enums\NotificationType;
use GuzzleHttp\Client as guzzle;
use App\Notifications\OrderUpdated;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Exception\RequestException;

class PushNotificationService
{
    public function sendPushNotification($notification, $topicName = null)
    {
        try {
            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];

            $messageData = [
                'notification' => [
                    'title' => $notification->title,
                    'body' => $notification->description,
                ],
                'data' => [
                    'title' => $notification->title,
                    'body' => $notification->description,
                    'sound' => 'default',
                    'image' => $notification->image ?? null,
                    'topicName' => $topicName,
                ],
                'webpush' => [
                    'headers' => [
                        'Urgency' => 'high'
                    ]
                ]
            ];

            if ($notification->type == NotificationType::SINGLE) {
                $webToken = User::where('id', $notification->customer_id)
                    ->whereNotNull('web_token')
                    ->value('web_token');

                if (!$webToken) {
                    throw new \Exception('Web token not found for customer ID ' . $notification->customer_id);
                }

                $messageData['token'] = $webToken;
                $message = ['message' => $messageData];
                return $this->sendRequest($url, $headers, $message);
            } else {
                $webTokens = User::whereNotNull('web_token')
                    ->pluck('web_token')
                    ->toArray();

                if (empty($webTokens)) {
                    throw new \Exception('No web tokens found for sending notifications.');
                }

                $results = [];
                foreach ($webTokens as $webToken) {
                    $messageData['token'] = $webToken;
                    $message = ['message' => $messageData];
                    $results[] = $this->sendRequest($url, $headers, $message);
                }
                return $results;
            }
        } catch (\Exception $exception) {
            Log::error('Failed to send notification: ' . $exception->getMessage());
            return false;
        }
    }

    private function sendRequest($url, $headers, $message)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
        $result = curl_exec($ch);
        curl_close($ch);
        return $result ?: false;
    }

    // -------------------------------------------------------------------
    // FCM Subscribe/Unsubscribe (unchanged)
    // -------------------------------------------------------------------
    public function fcmSubscribe($request)
    {
        $deviceToken = $request->device_token;
        $topic = env('FCM_TOPIC') . '_' . str_replace(['@', '.', '+'], ['_', '_', ''], $request->topic);
        $headers = array(
            'Authorization: key=' . env('FCM_SECRET_KEY'),
            'Content-Type: application/json'
        );
        $this->fcmGlobalSubscribe($request);
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://iid.googleapis.com/iid/v1/$deviceToken/rel/topics/$topic");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, array());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $result = curl_exec($ch);
            return response()->json([
                'status' => 200,
                'message' => 'Subscribed',
            ], 200);
        } catch (\Exception $exception) {
            return response()->json([
                'status'  => 401,
                'message' => $exception,
            ], 401);
        }
    }

    public function fcmGlobalSubscribe($request)
    {
        $deviceToken = $request->device_token;
        $topic = env('FCM_TOPIC');
        $headers = array(
            'Authorization: key=' . env('FCM_SECRET_KEY'),
            'Content-Type: application/json'
        );
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://iid.googleapis.com/iid/v1/$deviceToken/rel/topics/$topic");
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, array());
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $result = curl_exec($ch);
            return response()->json([
                'status' => 200,
                'message' => 'Global Subscription',
            ], 200);
        } catch (\Exception $exception) {
            return response()->json([
                'status'  => 401,
                'message' => $exception,
            ], 401);
        }
    }

    public function fcmUnsubscribe($request)
    {
        $request->validate([
            'device_token' => 'required',
            'topic' => 'nullable',
        ]);
        $deviceToken = $request->token;
        $headers = array(
            'Authorization: key=' . env('FCM_SECRET_KEY'),
            'Content-Type: application/json'
        );
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://iid.googleapis.com/v1/web/iid/$deviceToken");
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $result = curl_exec($ch);
            return response()->json([
                'status' => 200,
                'message' => 'Unsubscribed',
            ], 200);
        } catch (\Exception $exception) {
            return response()->json([
                'status'  => 401,
                'message' => $exception,
            ], 401);
        }
    }

    // -------------------------------------------------------------------
    // WEB NOTIFICATIONS (unified)
    // -------------------------------------------------------------------
    public function sendWebNotification($order)
    {
        $vendorName = $this->getVendorName($order);
        $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
        $FcmWebToken = User::where(['id' => auth()->user()->id])->whereNotNull('web_token')->pluck('web_token')->toArray();
        if (empty($FcmWebToken)) {
            Log::error('No web token for current user');
            return false;
        }
        $message = [
            "message" => [
                'token' => $FcmWebToken[0],
                "notification" => [
                    "body" => "A new order has been placed at {$vendorName}. The order amount is " . $order->total,
                    "title" => "New Order #" . $order->id,
                    'sound' => 'default',
                    'icon' => public_path('images/fav.png'),
                ]
            ]
        ];
        $encodedData = json_encode($message);
        $headers = [
            'Authorization: Bearer ' . $this->getAccessToken(),
            'Content-Type: application/json'
        ];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedData);
        $result = curl_exec($ch);
        if ($result === FALSE) {
            Log::error('Curl failed: ' . curl_error($ch));
            return false;
        }
        curl_close($ch);
        return true;
    }

    // -------------------------------------------------------------------
    // RESERVATION NOTIFICATIONS (unchanged - they already use restaurant name)
    // -------------------------------------------------------------------
    public function NotificationReservationRestaurant($reservation, $user, $type)
    {
        try {
            $FcmWabToken = User::where(['id' => $user->id])->whereNotNull('web_token')->pluck('web_token')->toArray();
            if (empty($FcmWabToken)) return;
            $message = [
                "message" => [
                    "token" => $FcmWabToken[0],
                    "notification" => [
                        'title' => 'Hello, ' . $user->name,
                        'body'  => "A New Reservation #" . $reservation->id . " has been created by " . $reservation->user->name,
                    ]
                ]
            ];
            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
            $result = curl_exec($ch);
            curl_close($ch);
            return $result;
        } catch (\Exception $exception) {
            Log::error("FCM Error: " . $exception->getMessage());
        }
    }

    public function NotificationReservationCustomer($reservation, $user, $type)
    {
        try {
            $FcmWabToken = User::where(['id' => $user->id])->whereNotNull('web_token')->pluck('web_token')->toArray();
            if (empty($FcmWabToken)) return;
            $message = [
                "message" => [
                    "token" => $FcmWabToken[0],
                    "notification" => [
                        'title' => 'Hello ' . $user->name,
                        'body'  => "Reservation #" . $reservation->id . " has been created By " . $reservation->restaurant->name,
                    ]
                ]
            ];
            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
            $result = curl_exec($ch);
            curl_close($ch);
            return $result;
        } catch (\Exception $exception) {
            Log::error("FCM Error: " . $exception->getMessage());
        }
    }

    // -------------------------------------------------------------------
    // VENDOR NOTIFICATION (unified replacement for NotificationForRestaurant)
    // -------------------------------------------------------------------
    public function NotificationForVendor($order, $user, $type)
    {
        try {
            $vendorName = $this->getVendorName($order);
            $FcmWabToken = User::where(['id' => $user->id])->whereNotNull('web_token')->pluck('web_token')->toArray();
            if (empty($FcmWabToken)) return;
            $message = [
                "message" => [
                    "token" => $FcmWabToken[0],
                    "notification" => [
                        'title' => 'Hello ' . $user->name,
                        'body'  => "A new order #" . $order->id . " has been created by " . $order->user->name . " on your {$vendorName} store.",
                    ]
                ]
            ];
            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
            $result = curl_exec($ch);
            if ($result === FALSE) {
                Log::error('Curl failed: ' . curl_error($ch));
            }
            curl_close($ch);
            return $result;
        } catch (\Exception $exception) {
            Log::error("FCM Error: " . $exception->getMessage());
        }
    }

    // Keep old method for backward compatibility (but mark as deprecated)
    public function NotificationForRestaurant($order, $user, $type)
    {
        return $this->NotificationForVendor($order, $user, $type);
    }

    // -------------------------------------------------------------------
    // CUSTOMER NOTIFICATIONS (unchanged)
    // -------------------------------------------------------------------
    public function NotificationForCustomer($order, $user, $type)
    {
        try {
            $FcmWabToken = User::where(['id' => $user->id])->whereNotNull('web_token')->pluck('web_token')->toArray();
            if (empty($FcmWabToken)) return;
            $message = [
                "message" => [
                    "token" => $FcmWabToken[0],
                    "notification" => [
                        'title' => 'Hello ' . $user->name,
                        'body'  => "Order #" . $order->order_code . " has been Successfully Created.",
                    ]
                ]
            ];
            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
            $result = curl_exec($ch);
            if ($result === FALSE) {
                Log::error('Curl failed: ' . curl_error($ch));
            }
            curl_close($ch);
            return $result;
        } catch (\Exception $exception) {
            Log::error("FCM Error: " . $exception->getMessage());
        }
    }

    // -------------------------------------------------------------------
    // APP NOTIFICATIONS (mobile device tokens) – unified
    // -------------------------------------------------------------------
    public function NotificationForAppVendor($order, $user, $type)
    {
        try {
            $deviceToken = User::where(['id' => $user->id])->whereNotNull('device_token')->value('device_token');
            if (!$deviceToken) return;
            $vendorName = $this->getVendorName($order);
            $message = [
                "message" => [
                    "token" => $deviceToken,
                    "data" => [
                        'title' => 'Hello ' . $user->name,
                        'body'  => "A new order #" . $order->id . " has been created by " . $order->user->name . " on your {$vendorName} store.",
                    ],
                ]
            ];
            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
            $result = curl_exec($ch);
            if ($result === FALSE) {
                Log::error('Curl failed: ' . curl_error($ch));
            }
            curl_close($ch);
            return $result;
        } catch (\Exception $exception) {
            Log::error("FCM Error: " . $exception->getMessage());
        }
    }

    // Old method – keep for compatibility
    public function NotificationForAppRestaurant($order, $user, $type)
    {
        return $this->NotificationForAppVendor($order, $user, $type);
    }

    public function NotificationForAppCustomer($order, $user, $type)
    {
        try {
            $deviceToken = User::where('id', $user->id)->whereNotNull('device_token')->value('device_token');
            if (!$deviceToken) return;
            $message = [
                "message" => [
                    "token" => $deviceToken,
                    "data" => [
                        'title' => 'Hello ' . $user->name,
                        'body'  => "Order #" . $order->order_code . " has been Successfully Created."
                    ],
                ]
            ];
            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
            $result = curl_exec($ch);
            if ($result === FALSE) {
                Log::error('Curl failed: ' . curl_error($ch));
            }
            curl_close($ch);
            Log::info("FCM Response: " . $result);
            return $result;
        } catch (\Exception $exception) {
            Log::error("FCM Error: " . $exception->getMessage());
        }
    }

    public function NotificationForDeliveryBoys(\App\Models\Order $order)
    {
        try {
            // Zone ke basis pe delivery boys fetch karo
            if ($order->zone_id) {
                $zone = \App\Models\Zone::with('deliveryBoys')->find($order->zone_id);
                $deliveryBoys = $zone ? $zone->deliveryBoys : collect();
            } else {
                // Fallback: zone nahi mila toh sare delivery boys
                \Log::warning("Order #{$order->id} has no zone_id. Notifying ALL delivery boys.");
                $deliveryBoys = \App\Models\User::role('DeliveryBoy')->get();
            }

            if ($deliveryBoys->isEmpty()) {
                \Log::warning("No delivery boys found for zone_id: {$order->zone_id}");
                return;
            }

            $url = 'https://fcm.googleapis.com/v1/projects/' . setting('projectId') . '/messages:send';
            $headers = [
                'Authorization: Bearer ' . $this->getAccessToken(),
                'Content-Type: application/json'
            ];

            foreach ($deliveryBoys as $boy) {
                // Web token (browser/web panel)
                $webToken = $boy->web_token ?? null;
                if ($webToken) {
                    $message = [
                        "message" => [
                            "token" => $webToken,
                            "notification" => [
                                'title' => 'New Order Available!',
                                'body'  => "Order #{$order->id} is ready for pickup in your zone.",
                            ]
                        ]
                    ];
                    $this->sendRequest($url, $headers, $message);
                }

                // Device token (mobile app)
                $deviceToken = $boy->device_token ?? null;
                if ($deviceToken) {
                    $message = [
                        "message" => [
                            "token" => $deviceToken,
                            "data" => [
                                'title'    => 'New Order Available!',
                                'body'     => "Order #{$order->id} is ready for pickup in your zone.",
                                'order_id' => (string) $order->id,
                                'type'     => 'new_order',
                            ]
                        ]
                    ];
                    $this->sendRequest($url, $headers, $message);
                }
            }
        } catch (\Exception $exception) {
            \Log::error("NotificationForDeliveryBoys error: " . $exception->getMessage());
        }
    }
    // -------------------------------------------------------------------
    // ORDER UPDATE NOTIFICATION (unified)
    // -------------------------------------------------------------------
    public function sendNotificationOrderUpdate($order, $user, $type)
    {
        try {
            $fcmTokens = User::where(['id' => $user->id])->whereNotNull('device_token')->pluck('device_token')->toArray();
            $webTokens = User::where(['id' => $user->id])->whereNotNull('web_token')->pluck('web_token')->toArray();
            
            $notification = new OrderUpdated($order, []);
            // We'll send to each token individually via the notification class.
            // But OrderUpdated may handle tokens internally. To avoid breaking, we pass tokens.
            if (!empty($fcmTokens)) {
                if ($type == 'customer') {
                    $user->notify(new OrderUpdated($order, $fcmTokens));
                } elseif ($type == 'deliveryboy') {
                    $user->notify(new OrderUpdated($order, $fcmTokens));
                }
            }
            if (!empty($webTokens)) {
                if ($type == 'customer') {
                    $user->notify(new OrderUpdated($order, $webTokens));
                } elseif ($type == 'deliveryboy') {
                    $user->notify(new OrderUpdated($order, $webTokens));
                }
            }
        } catch (\Exception $exception) {
            Log::error("sendNotificationOrderUpdate error: " . $exception->getMessage());
        }
    }

    // -------------------------------------------------------------------
    // ACCESS TOKEN (unchanged)
    // -------------------------------------------------------------------
    public function getAccessToken()
    {
        $client = new Client();
        $client->setAuthConfig(storage_path('app/firebase/service-account-file.json'));
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $client->useApplicationDefaultCredentials();
        $token = $client->fetchAccessTokenWithAssertion()['access_token'];
        return $token;
    }

    // -------------------------------------------------------------------
    // HELPER: Get vendor name dynamically
    // -------------------------------------------------------------------
    private function getVendorName($order)
    {
        // Try to get from vendor relation
        if ($order->relationLoaded('vendor') && $order->vendor) {
            return $order->vendor->name ?? ucfirst($order->vendor_type);
        }
        // Fallback: if vendor_type is set but vendor not loaded
        if ($order->vendor_type) {
            return ucfirst($order->vendor_type);
        }
        // Old restaurant based fallback
        if ($order->restaurant) {
            return $order->restaurant->name;
        }
        return 'Store';
    }

    // -------------------------------------------------------------------
    // Legacy method kept for compatibility (but updated)
    // -------------------------------------------------------------------
    public function sendWebNotificationn($order)
    {
        $vendorName = $this->getVendorName($order);
        $projectId = setting('projectId') ?: 'nula-5b66d';
        $url = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';
        $FcmWebToken = User::where(['id' => auth()->user()->id])->whereNotNull('web_token')->pluck('web_token')->first();
        if (!$FcmWebToken) {
            Log::error('No web token found for user.');
            return false;
        }
        $message = [
            "message" => [
                'token' => $FcmWebToken,
                "notification" => [
                    "body" => "A new order has been placed at {$vendorName}. The order amount is " . $order->total,
                    "title" => "New Order #" . $order->id,
                ]
            ]
        ];
        $encodedData = json_encode($message);
        $headers = [
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'Content-Type' => 'application/json'
        ];
        try {
            $client = new guzzle();
            $response = $client->post($url, [
                'headers' => $headers,
                'body' => $encodedData,
            ]);
            if ($response->getStatusCode() != 200) {
                Log::error('Failed to send notification. Response: ' . $response->getBody());
                return false;
            }
        } catch (RequestException $e) {
            Log::error('Failed to send notification: ' . $e->getMessage());
            return false;
        }
        Log::info('Notification sent successfully.');
        return true;
    }
}