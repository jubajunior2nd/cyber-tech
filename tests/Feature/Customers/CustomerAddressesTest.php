<?php

namespace Tests\Feature\Customers;

use App\Models\AuditLog;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAddressesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_an_address_and_the_first_address_becomes_default(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('account.addresses.store'), $this->addressData())
            ->assertRedirect(route('account.addresses.index'))
            ->assertSessionHas('status');

        $address = CustomerAddress::query()->sole();

        $this->assertSame($customer->id, $address->user_id);
        $this->assertSame('BD', $address->country_code);
        $this->assertTrue($address->is_default);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'customers.address.created',
            'actor_id' => $customer->id,
            'subject_id' => (string) $customer->id,
        ]);
        $audit = AuditLog::query()->where('action', 'customers.address.created')->sole();
        $this->assertSame([
            'address_id' => $address->id,
            'is_default' => true,
            'default_address_id' => $address->id,
        ], $audit->after);
        $this->get(route('account.addresses.create'))
            ->assertOk()
            ->assertSee('Add address')
            ->assertSee($customer->name)
            ->assertSee($customer->email)
            ->assertSee($customer->phone)
            ->assertSee('12 Sample Road')
            ->assertSee('Dhaka')
            ->assertSee('Dhanmondi');
        $this->get(route('account.addresses.edit', $address))
            ->assertOk()
            ->assertSee('Sample Customer');
    }

    public function test_setting_a_new_default_and_deleting_it_promotes_the_next_address(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer);

        $this->post(route('account.addresses.store'), $this->addressData([
            'label' => 'Home',
        ]))->assertRedirect();
        $firstAddress = CustomerAddress::query()->sole();

        $this->post(route('account.addresses.store'), $this->addressData([
            'label' => 'Office',
            'is_default' => '1',
        ]))->assertRedirect();
        $secondAddress = CustomerAddress::query()->where('label', 'Office')->sole();

        $this->assertNull($firstAddress->fresh()->is_default);
        $this->assertTrue($secondAddress->is_default);
        $this->put(route('account.addresses.update', $secondAddress), $this->addressData([
            'label' => 'Office',
            'address_line1' => '99 Work Road',
            'is_default' => '1',
        ]))->assertRedirect(route('account.addresses.index'));
        $secondAddress->refresh();
        $this->assertSame('Office', $secondAddress->label);
        $this->assertSame('99 Work Road', $secondAddress->address_line1);
        $this->assertTrue($secondAddress->is_default);

        $this->delete(route('account.addresses.destroy', $secondAddress))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertTrue($firstAddress->fresh()->is_default);
        $this->assertDatabaseMissing('customer_addresses', ['id' => $secondAddress->id]);
    }

    public function test_address_email_is_optional_and_label_is_restricted_to_home_or_office(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('account.addresses.store'), $this->addressData(['recipient_email' => '', 'label' => 'Home']))
            ->assertRedirect(route('account.addresses.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $customer->id,
            'label' => 'Home',
            'recipient_email' => null,
        ]);

        $this->post(route('account.addresses.store'), $this->addressData(['label' => 'Other']))
            ->assertSessionHasErrors(['label']);
    }

    public function test_customers_cannot_view_or_change_another_customers_address(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $address = $this->createAddress($owner);

        $this->actingAs($otherCustomer)
            ->get(route('account.addresses.index'))
            ->assertOk()
            ->assertDontSee('12 Sample Road');

        $this->get(route('account.addresses.edit', $address))->assertNotFound();
        $this->put(route('account.addresses.update', $address), $this->addressData([
            'recipient_name' => 'Changed by another user',
        ]))->assertForbidden();
        $this->delete(route('account.addresses.destroy', $address))->assertNotFound();

        $this->assertSame('Sample Customer', $address->fresh()->recipient_name);
        $this->assertDatabaseHas('customer_addresses', [
            'id' => $address->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_client_cannot_choose_address_owner_or_country_or_grant_privileges(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('account.addresses.store'), $this->addressData([
                'user_id' => $customer->id,
                'country_code' => 'US',
                'role' => 'super-admin',
                'is_active' => true,
            ]))
            ->assertSessionHasErrors(['user_id', 'country_code', 'role', 'is_active']);

        $this->assertDatabaseCount('customer_addresses', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function addressData(array $overrides = []): array
    {
        return array_replace([
            'label' => 'Home',
            'recipient_name' => 'Sample Customer',
            'recipient_phone' => '01712345678',
            'recipient_email' => 'sample@example.test',
            'division' => 'Dhaka',
            'address_line1' => '12 Sample Road',
            'address_line2' => 'Apartment 4',
            'district' => 'Dhaka',
            'city' => 'Dhanmondi',
            'postal_code' => '1200',
        ], $overrides);
    }

    private function createAddress(User $owner): CustomerAddress
    {
        return $owner->customerAddresses()->create([
            ...$this->addressData(),
            'country_code' => 'BD',
            'is_default' => true,
        ]);
    }
}
