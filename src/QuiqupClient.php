<?php

namespace Shibin\Quiqup;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Shibin\Quiqup\Requests\CreateOrderRequest;

class QuiqupClient
{
    protected $clientId;
    protected $clientSecret;
    protected $baseUrl;
    protected $timeout;

    public function __construct(array $config)
    {
        $this->clientId = $config['client_id'];
        $this->clientSecret = $config['client_secret'];
        $this->baseUrl = $config['urls'][$config['environment']] ?? $config['urls']['staging'];
        $this->timeout = 30;
    }

    protected function getAccessToken()
    {
        $cacheKey = 'quiqup_token_' . md5($this->clientId);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
            ->withQueryParameters([
                'grant_type'    => 'client_credentials',
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
            ])
            // Casting to (object) ensures JSON is {} instead of []
            ->post("{$this->baseUrl}/42216471/oauth/token", (object) []);


        if (!$response->successful()) {
            throw new \Exception("Quiqup Auth Failed: " . $response->body());
        }

        $data = $response->json();
        $token = $data['access_token'] ?? null;

        if (!$token) {
            throw new \Exception("Quiqup Auth Failed: Access token missing in response.");
        }

        $expiresIn = $data['expires_in'] ?? 3600;
        Cache::put($cacheKey, $token, $expiresIn - 60);

        return $token;
    }

    protected function request(string $method, string $endpoint, array $data = [])
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->timeout($this->timeout)
            ->withHeaders(['Accept' => 'application/json', 'Content-Type' => 'application/json'])
            ->$method("{$this->baseUrl}/{$endpoint}", $data);

        Log::info("{$this->baseUrl}/{$endpoint}");


        if ($response->failed()) {
            throw new Exception("Quiqup API Error [{$endpoint}]: " . $response->status() . " - " . $response->body());
        }

        return $response->json();
    }

    protected function requestNoBody(string $method, string $endpoint)
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->timeout($this->timeout)
            ->withHeaders(['Accept' => 'application/json', 'Content-Type' => 'application/json'])
            ->send("{$method}", "{$this->baseUrl}/{$endpoint}");


        if ($response->failed()) {
            throw new Exception("Quiqup API Error [{$endpoint}]: " . $response->status() . " - " . $response->body());
        }

        return $response->json();
    }


    /**
     * List all orders
     */
    public function listOrders(array $filters = [])
    {
        return $this->request('get', '42216472/orders', $filters);
    }

    /**
     * Create a new order
     */
    public function createOrder(array $orderData)
    {
        $rules = (new CreateOrderRequest())->rules();
        $validator = Validator::make($orderData, $rules);

        if ($validator->fails()) {
            // Option A: Throwing this is fine, but ensure your request has 
            // the 'Accept: application/json' header to prevent redirects.
            throw new ValidationException($validator);
        }

        return $this->request('post', '42216472/orders', $orderData);
    }

    /**
     * Retrieve a specific order
     */
    public function getOrder(string $orderId)
    {
        return $this->request('get', "42216472/orders/{$orderId}");
    }

    /**
     * Update a pending order
     */
    public function updateOrder(string $orderId, array $data)
    {
        return $this->request('patch', "orders/{$orderId}", $data);
    }

    /**
     * Mark Ready for Collection
     */
    public function markReadyForCollection(string $orderId)
    {
        return $this->requestNoBody('PUT', "42216472/orders/{$orderId}/ready_for_collection");
        // return $this->requestNoBody('put', "42216472/orders/{$orderId}/ready_for_collection?order_id={$orderId}");
    }

    /**
     * Download the AWB Document (PDF)
     */
    public function getAWB(string $orderId)
    {
        $token = $this->getAccessToken();
        // Documentation endpoint: /order_label/{order_id}
        $response = Http::withToken($token)->get("{$this->baseUrl}/42216472/order_label/{$orderId}");

        if ($response->failed()) {
            throw new Exception("Failed to download AWB: " . $response->body());
        }

        return $response->body();
    }

    /**
     * Add a parcel to a pending order
     */
    public function addParcel(string $orderId, array $parcelData)
    {
        return $this->request('post', "orders/{$orderId}/parcels", $parcelData);
    }

    /**
     * Remove a parcel from a pending order
     */
    public function removeParcel(string $orderId, string $parcelId)
    {
        return $this->request('delete', "orders/{$orderId}/parcels/{$parcelId}");
    }

    /**
     * Cancel orders (Batch)
     */
    public function cancelOrders(array $orderIds)
    {
        return $this->request('post', "orders/batch/set_cancelled", [
            'ids' => $orderIds
        ]);
    }
}
