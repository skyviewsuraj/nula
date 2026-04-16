<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use GuzzleHttp\Client;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }
    public function createPayment(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
            'restaurant_id' => 'required',
            'order_id' => 'required',
            'amount' => 'required|numeric|min:1'
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ],422);
        }
        
        try {
            $client = new Client();
            $invoice_id = uniqid('INV_');
    
            $payment = new Payment();
            $payment->user_id = auth()->user()->id; //done
            $payment->restaurant_id = $request->restaurant_id;
            $payment->order_id = $request->order_id;
            $payment->invoice_id = $invoice_id; //done
            $payment->tran_type = 'SALE'; //done
            // $payment->total_amount = $request->amount; //done
            $payment->order_status = 'pending'; //done
            $payment->payment_status = 'pending'; //done
            $payment->payment_mode = 'ABSA'; //done
            $payment->save();
            
            $clientRequestId = Str::uuid()->toString();
            $timestamp = (string) round(microtime(true) * 1000);
            
            $body = [
                "storeId" => env('FISERV_STORE_ID'),
                "merchantTransactionId" => $invoice_id,
                "transactionOrigin" => "ECOM",
                "transactionType" => "SALE",
                "transactionAmount" => [
                    "currency" => "EUR",
                    "total" => (float) $request->amount
                ]
            ];
            
            $payload = json_encode($body);
            
            
            
            $apiKey = env('FISERV_API_KEY');
            $apiSecret = env('FISERV_API_SECRET');
            
            $stringToSign = $apiKey . $clientRequestId . $timestamp . $payload;
            
            $signature = base64_encode(
                hash_hmac('sha256', $stringToSign, $apiSecret, true)
            );
            
            \Log::info('Fiserv Signature Data', [
                'stringToSign' => $stringToSign,
                'payload' => $payload
            ]);
            
            \Log::info('Server IP', ['ip' => request()->server('SERVER_ADDR')]);
            
            $response = $client->post(env('FISERV_BASE_URL'), [
                'headers' => [
                    'accept' => 'application/json',
                    'content-type' => 'application/json',
                    'Api-Key' => env('FISERV_API_KEY'),
                    'Client-Request-Id' => $clientRequestId,
                    'Timestamp' => $timestamp,
                    'Message-Signature' => $signature,
                    'User-Agent' => 'Laravel-Fiserv-Client'
                ],
                'body' => $payload,
                'http_errors' => false
            ]);
    
            $responseBody = $response->getBody()->getContents();
            \Log::info('Fiserv Raw Response', ['body' => $responseBody]);
            $result = json_decode($responseBody, true);
            
            $traceId = $response->getHeader('Trace-Id');
            \Log::info('Fiserv Trace ID', $traceId);
            
            if (!$result) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid response from Fiserv'
                ]);
            }
            
            // $result = json_decode($response->getBody(), true);
    
            $payment->checkout_id = $result['checkoutId'] ?? null;
            $payment->save();
            
            if (isset($result['errors'])) {
                return response()->json([
                    'status' => false,
                    'message' => $result['errors'][0]['detail']
                ]);
            }
            
            return response()->json([
                'status' => true,
                'checkout_url' => $result['checkoutPageUrl'],
                'invoice_id' => $invoice_id
            ]);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
    
            // API returned 4xx error
            \Log::error('Fiserv Client Error: '.$e->getResponse()->getBody());
    
            return response()->json([
                'status' => false,
                'message' => 'Payment gateway rejected the request'
            ], 400);
    
        } catch (\GuzzleHttp\Exception\RequestException $e) {
    
            // Network or connection error
            \Log::error('Fiserv Request Error: '.$e->getMessage());
    
            return response()->json([
                'status' => false,
                'message' => 'Unable to connect to payment gateway'
            ], 500);
    
        } catch (\Exception $e) {
    
            // Any other error
            \Log::error('Payment Error: '.$e->getMessage());
    
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating payment'
            ], 500);
        }
    }

    public function webhook(Request $request)
    {
        $invoice_id = $request->merchantTransactionId;
        $status = $request->transactionStatus;
        $payment = Payment::where('invoice_id', $invoice_id)->first();
        if ($status == "APPROVED") {
            $payment->payment_status = "success";
            $payment->order_status = "confirmed";
        } else {
            $payment->payment_status = "failed";
            $payment->order_status = "cancelled";
        }
        $payment->transaction_id = $request->transactionId ?? null;
        $payment->save();

        return response()->json(['status' => true]);
    }

    public function paymentStatus(Request $request)
    {
        $invoice_id = $request->invoice_id;
        $payment = Payment::where('invoice_id', $invoice_id)->first();
        if (!$payment) {
            return response()->json([
                'status' => false,
                'message' => 'Payment not found'
            ], 404);
        }
        return response()->json([
            'status' => true,
            'payment_status' => $payment->payment_status,
            'order_status' => $payment->order_status
        ]);
    }
}
