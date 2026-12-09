<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PosApiClient
{
    public function createOrder(array $payload): array
    {
        return $this->request()
            ->withHeader('Idempotency-Key', $payload['external_order_uuid'] ?? '')
            // El comando de pedido es idempotente, por lo que un reintento ante
            // una caída transitoria no puede crear una venta duplicada en el POS.
            ->retry(2, 500, fn (\Throwable $exception) => $exception instanceof ConnectionException)
            ->post('/api/v1/orders', $payload)
            ->throw()
            ->json();
    }

    public function catalog(string $tenantUuid): array
    {
        return $this->request()->get("/api/v1/tenants/{$tenantUuid}/catalog")->throw()->json();
    }

    /** @return array<string, mixed> */
    public function storefrontTheme(string $tenantUuid): array
    {
        return $this->request()->get("/api/v1/tenants/{$tenantUuid}/storefront-theme")->throw()->json('palette') ?? [];
    }

    public function availability(string $tenantUuid): array
    {
        return $this->request()->get("/api/v1/tenants/{$tenantUuid}/availability")->throw()->json();
    }

    /** @param array{product_id?: int, product_ids?: list<int>, barber_user_id?: int|null, booking_code?: string|null} $filters */
    public function appointmentSlots(string $tenantUuid, string $date, array $filters): array
    {
        return $this->request()
            ->get("/api/v1/tenants/{$tenantUuid}/appointment-slots", array_filter($filters + ['date' => $date], fn ($value) => $value !== null))
            ->throw()
            ->json();
    }

    /** @param array{product_id?: int, product_ids?: list<int>, barber_user_id?: int|null, booking_code?: string|null} $filters */
    public function appointmentDates(string $tenantUuid, array $filters): array
    {
        return $this->request()
            ->get("/api/v1/tenants/{$tenantUuid}/appointment-dates", array_filter($filters, fn ($value) => $value !== null))
            ->throw()
            ->json();
    }

    /** @return list<array{id: int, name: string}> */
    public function appointmentBarbers(string $tenantUuid): array
    {
        return $this->request()->get("/api/v1/tenants/{$tenantUuid}/appointment-barbers")->throw()->json('barbers') ?? [];
    }

    public function validateAppointmentBookingCode(string $tenantUuid, string $token): void
    {
        $this->request()->get("/api/v1/tenants/{$tenantUuid}/appointment-booking-codes/{$token}")->throw();
    }

    public function appointmentCandidates(string $tenantUuid, array $booking): array
    {
        return $this->request()
            ->post("/api/v1/tenants/{$tenantUuid}/appointment-candidates", $booking)
            ->throw()
            ->json('slots');
    }

    public function createAppointment(string $tenantUuid, array $appointment): array
    {
        return $this->request()
            ->post("/api/v1/tenants/{$tenantUuid}/appointments", $appointment)
            ->throw()
            ->json('appointment');
    }

    /** @return array<int, array<string, mixed>> */
    public function customerAppointments(string $tenantUuid, string $externalCustomerUuid): array
    {
        return $this->request()
            ->get("/api/v1/tenants/{$tenantUuid}/customers/{$externalCustomerUuid}/appointments")
            ->throw()
            ->json('appointments');
    }

    /** @return array<string, mixed> */
    public function cancelCustomerAppointment(string $tenantUuid, string $externalCustomerUuid, int $appointmentId): array
    {
        return $this->request()
            ->post("/api/v1/tenants/{$tenantUuid}/customers/{$externalCustomerUuid}/appointments/{$appointmentId}/cancel")
            ->throw()
            ->json('appointment');
    }

    /** @param array<string, mixed> $contact */
    public function registerContact(string $tenantUuid, array $contact): array
    {
        return $this->request()->post("/api/v1/tenants/{$tenantUuid}/contacts", $contact)->throw()->json('customer');
    }

    /** @return array<string, mixed> */
    public function loginContact(string $tenantUuid, string $email, string $password): array
    {
        return $this->request()->post("/api/v1/tenants/{$tenantUuid}/contacts/login", compact('email', 'password'))->throw()->json('customer');
    }

    /** @return array<string, mixed>|null */
    public function findContact(string $tenantUuid, string $email): ?array
    {
        $response = $this->request()->post("/api/v1/tenants/{$tenantUuid}/contacts/lookup", compact('email'));

        return $response->status() === 404 ? null : $response->throw()->json('customer');
    }

    /** @param array<string, mixed> $changes */
    public function updateContact(string $tenantUuid, string $externalCustomerUuid, array $changes): array
    {
        return $this->request()
            ->patch("/api/v1/tenants/{$tenantUuid}/contacts/{$externalCustomerUuid}", $changes)
            ->throw()
            ->json('customer');
    }

    public function request(): PendingRequest
    {
        return Http::baseUrl(config('integration.pos_url'))
            ->acceptJson()
            ->asJson()
            ->withHeader('X-Internal-Token', config('integration.internal_token'))
            ->connectTimeout(5)
            ->timeout(30);
    }
}
