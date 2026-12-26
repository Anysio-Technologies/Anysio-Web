<?php

namespace App\Services\Hub;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to Anysio Hub: sign-in (OAuth authorization code + PKCE) and server calls
 * (client credentials, scope "accounts"). Same contract as Anysio PMS uses.
 */
class HubClient
{
    private const TOKEN_CACHE_KEY = 'hub.client-token';

    public function authorizeUrl(string $state, string $codeChallenge): string
    {
        return config('hub.url').'/oauth/authorize?'.http_build_query([
            'client_id' => config('hub.client_id'),
            'redirect_uri' => route('hub.callback'),
            'response_type' => 'code',
            'scope' => '',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    /** @return string access token for the person who signed in (used once, then forgotten) */
    public function exchangeCode(string $code, string $codeVerifier): string
    {
        return (string) $this->send(fn () => $this->http()->asForm()->post(config('hub.url').'/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => config('hub.client_id'),
            'client_secret' => config('hub.client_secret'),
            'redirect_uri' => route('hub.callback'),
            'code' => $code,
            'code_verifier' => $codeVerifier,
        ]))->json('access_token');
    }

    /** @return array{user: array, subscriptions: list<array>, products: list<array>} */
    public function me(string $accessToken): array
    {
        return $this->send(fn () => $this->http()->withToken($accessToken)->get(config('hub.url').'/api/v1/me'))->json();
    }

    /** @return list<array> this account's Anysio Web subscriptions */
    public function subscriptions(string $hubUserId): array
    {
        return (array) $this->send(fn () => $this->server()->get($this->account($hubUserId).'/subscriptions'))->json('subscriptions');
    }

    /**
     * This account's Anysio Web invoices, and the bank account to pay into.
     *
     * @return array{invoices: list<array>, pay_to: array<string, ?string>}
     */
    public function invoices(string $hubUserId): array
    {
        $response = $this->send(fn () => $this->server()->get($this->account($hubUserId).'/invoices'));

        return ['invoices' => (array) $response->json('invoices'), 'pay_to' => (array) $response->json('pay_to')];
    }

    /** @return array package name, trial days, price and currency for this account's country */
    public function previewCode(string $code, string $hubUserId): array
    {
        return (array) $this->send(fn () => $this->server()->get(config('hub.url').'/api/v1/plan-codes/'.rawurlencode($code), [
            'user_id' => $hubUserId,
        ]))->json('package');
    }

    /** Adds a subscription for a new website. Sending the same reference again returns the same subscription. */
    public function createSubscription(string $hubUserId, string $planCode, string $reference, string $label, ?string $ip): array
    {
        return (array) $this->send(fn () => $this->server()->post($this->account($hubUserId).'/subscriptions', array_filter([
            'plan_code' => $planCode, 'reference' => $reference, 'label' => $label, 'ip_address' => $ip,
        ], fn ($value) => $value !== null)))->json('subscription');
    }

    /**
     * Opens an account for a business that has not signed up yet, with a free month that has not started.
     * The same key always gives the same account.
     *
     * @return array{user: array, subscription: array}
     */
    public function prepareAccount(string $key, string $name, string $country, string $planCode): array
    {
        return $this->send(fn () => $this->server()->post(config('hub.url').'/api/v1/accounts/prepare', [
            'key' => $key, 'name' => $name, 'country' => $country, 'plan_code' => $planCode,
        ]))->json();
    }

    /** Links a subscription made on Hub (sign-up) to a website here, or renames it. */
    public function updateSubscription(string $hubUserId, string $subscriptionId, array $changes): array
    {
        return (array) $this->send(fn () => $this->server()->patch(
            $this->account($hubUserId).'/subscriptions/'.rawurlencode($subscriptionId), $changes
        ))->json('subscription');
    }

    /**
     * Tells Hub what identifies the business before its website goes live.
     *
     * @param  array<string, list<string>>  $identifiers  host, phone and email
     * @return list<string> what another account already used, when this free month may not go live; else empty
     */
    public function claimTrial(string $hubUserId, string $subscriptionId, array $identifiers): array
    {
        $response = $this->send(fn () => $this->server()->post(
            $this->account($hubUserId).'/subscriptions/'.rawurlencode($subscriptionId).'/trial-claims', ['identifiers' => $identifiers]
        ));

        return $response->json('allowed') === true ? [] : (array) ($response->json('matched') ?: ['host']);
    }

    /** The first invoice now, for a customer who pays before the free month ends. */
    public function earlyInvoice(string $hubUserId, string $subscriptionId): array
    {
        return (array) $this->send(fn () => $this->server()->post(
            $this->account($hubUserId).'/subscriptions/'.rawurlencode($subscriptionId).'/invoice'
        ))->json('invoice');
    }

    /** Sends an uploaded bank-transfer receipt to Hub, where Anysio reviews it. The id makes retries safe. */
    public function submitPayment(string $hubUserId, string $invoiceId, string $paymentId, string $contents, string $fileName, ?string $reference): array
    {
        return (array) $this->send(fn () => $this->server()->attach('proof', $contents, $fileName)
            ->post($this->account($hubUserId).'/invoices/'.rawurlencode($invoiceId).'/payments', array_filter([
                'id' => $paymentId, 'reference' => $reference,
            ], fn ($value) => $value !== null)))->json('payment');
    }

    public function url(string $path = ''): string
    {
        return config('hub.url').'/'.ltrim($path, '/');
    }

    private function account(string $hubUserId): string
    {
        return config('hub.url').'/api/v1/accounts/'.rawurlencode($hubUserId);
    }

    private function server(): PendingRequest
    {
        return $this->http()->withToken($this->clientToken());
    }

    private function clientToken(): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = $this->send(fn () => $this->http()->asForm()->post(config('hub.url').'/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => config('hub.client_id'),
            'client_secret' => config('hub.client_secret'),
            'scope' => 'accounts',
        ]));
        $token = (string) $response->json('access_token');
        Cache::put(self::TOKEN_CACHE_KEY, $token, max(60, (int) $response->json('expires_in', 3600) - 60));

        return $token;
    }

    private function http(): PendingRequest
    {
        // The live server's firewall answers 403 to PHP's default "GuzzleHttp" user agent (Hub and PMS do the same).
        return Http::withUserAgent('AnysioWeb/1.0')->acceptJson()->timeout(config('hub.timeout'));
    }

    private function send(callable $request): Response
    {
        try {
            return $request()->throw();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                Cache::forget(self::TOKEN_CACHE_KEY);
            }
            Log::warning('Anysio Hub request failed', ['status' => $e->response->status(), 'body' => mb_substr($e->response->body(), 0, 500)]);
            $message = $e->response->json('message');
            throw new HubException(is_string($message) && $e->response->status() === 422 ? $message : HubException::unavailable()->getMessage(), $e->response->status(), $e);
        } catch (ConnectionException $e) {
            Log::warning('Anysio Hub unreachable', ['error' => $e->getMessage()]);
            throw HubException::unavailable();
        }
    }
}
