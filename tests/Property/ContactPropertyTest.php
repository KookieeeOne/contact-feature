<?php

namespace Tests\Property;

use App\Exceptions\BusinessException;
use App\Exceptions\ValidationException;
use App\Models\Address;
use App\Models\Contact;
use App\Models\ContactPerson;
use App\Models\PaginatedResult;
use App\Models\PdfExportOptions;
use App\Repositories\ContactRepository;
use App\Services\ContactService;
use App\Services\PdfExportService;
use Eris\Generator;
use Eris\TestTrait;
use PHPUnit\Framework\TestCase;

/**
 * Property-based tests for the Contact Listing feature.
 * Uses Eris for property-based testing with PHPUnit.
 */
class ContactPropertyTest extends TestCase
{
    use TestTrait;

    // ─── Helpers ───────────────────────────────────────────────────────

    /**
     * Create a fresh mock repository and service for each Eris iteration.
     * @return array{0: ContactRepository|\PHPUnit\Framework\MockObject\MockObject, 1: ContactService}
     */
    private function freshService(): array
    {
        $repo = $this->createMock(ContactRepository::class);
        $svc = new ContactService($repo);
        return [$repo, $svc];
    }

    /**
     * Build a Contact object from an associative array.
     */
    private function makeContact(array $data): Contact
    {
        $contact = new Contact();
        $contact->id = isset($data['id']) ? $data['id'] : rand(1, 99999);
        $contact->type = isset($data['type']) ? $data['type'] : 'individual';
        $contact->first_name = isset($data['first_name']) ? $data['first_name'] : null;
        $contact->last_name = isset($data['last_name']) ? $data['last_name'] : null;
        $contact->name = isset($data['name']) ? $data['name'] : null;
        $contact->display_name = isset($data['display_name']) ? $data['display_name'] : 'Test';
        $contact->email = isset($data['email']) ? $data['email'] : null;
        $contact->phone = isset($data['phone']) ? $data['phone'] : null;
        $contact->website = isset($data['website']) ? $data['website'] : null;
        $contact->is_customer = isset($data['is_customer']) ? (bool) $data['is_customer'] : false;
        $contact->is_supplier = isset($data['is_supplier']) ? (bool) $data['is_supplier'] : false;
        $contact->send_e_transaction = isset($data['send_e_transaction']) ? (bool) $data['send_e_transaction'] : false;
        $contact->is_active = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $contact->connect_status = isset($data['connect_status']) ? $data['connect_status'] : null;
        $contact->created_at = '2024-01-01 00:00:00';
        $contact->updated_at = '2024-01-01 00:00:00';
        $contact->addresses = [];
        $contact->contactPersons = [];
        return $contact;
    }

    // ─── Property 1: Active Filter Partitioning ────────────────────────

    /**
     * // Feature: contact-listing, Property 1: Active Filter Partitioning
     * For any set of contacts with mixed is_active values, when include_inactive=false
     * the returned list must contain only active contacts, and when include_inactive=true
     * the returned list must contain all contacts.
     *
     * **Validates: Requirements 2.2, 2.3, 5.5**
     */
    public function testActiveFilterPartitioning(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\seq(Generator\associative([
                    'is_active' => Generator\bool(),
                    'is_customer' => Generator\bool(),
                    'is_supplier' => Generator\bool(),
                ]))
            )
            ->then(function (array $contactDataList) {
                if (empty($contactDataList)) {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $allContacts = [];
                foreach ($contactDataList as $i => $data) {
                    $allContacts[] = $this->makeContact([
                        'id' => $i + 1,
                        'is_active' => $data['is_active'],
                        'is_customer' => $data['is_customer'],
                        'is_supplier' => $data['is_supplier'],
                        'display_name' => 'Contact ' . ($i + 1),
                    ]);
                }

                $activeOnly = array_values(array_filter($allContacts, function (Contact $c) {
                    return $c->is_active;
                }));

                $repo->method('findFiltered')
                    ->willReturnCallback(function ($criteria) use ($allContacts, $activeOnly) {
                        if (empty($criteria['include_inactive'])) {
                            return new PaginatedResult($activeOnly, 1, 15, count($activeOnly));
                        }
                        return new PaginatedResult($allContacts, 1, 15, count($allContacts));
                    });

                // include_inactive=false → only active contacts
                $resultExcluding = $svc->getFilteredContacts(['include_inactive' => false], 1, 15);
                foreach ($resultExcluding->data as $contact) {
                    $this->assertTrue($contact->is_active, 'include_inactive=false must return only active contacts');
                }

                // include_inactive=true → all contacts
                $resultIncluding = $svc->getFilteredContacts(['include_inactive' => true], 1, 15);
                $this->assertCount(count($allContacts), $resultIncluding->data, 'include_inactive=true must return all contacts');
            });
    }

    // ─── Property 2: Role Filter Correctness ───────────────────────────

    /**
     * // Feature: contact-listing, Property 2: Role Filter Correctness
     * For any set of contacts with mixed roles, the role filter returns only matching contacts.
     *
     * **Validates: Requirements 2.5**
     */
    public function testRoleFilterCorrectness(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\seq(Generator\associative([
                    'is_customer' => Generator\bool(),
                    'is_supplier' => Generator\bool(),
                ])),
                Generator\elements('all', 'customer', 'supplier')
            )
            ->then(function (array $contactDataList, string $roleFilter) {
                if (empty($contactDataList)) {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $allContacts = [];
                foreach ($contactDataList as $i => $data) {
                    $allContacts[] = $this->makeContact([
                        'id' => $i + 1,
                        'is_customer' => $data['is_customer'],
                        'is_supplier' => $data['is_supplier'],
                        'display_name' => 'Contact ' . ($i + 1),
                    ]);
                }

                $filtered = array_values(array_filter($allContacts, function (Contact $c) use ($roleFilter) {
                    if ($roleFilter === 'customer') return $c->is_customer;
                    if ($roleFilter === 'supplier') return $c->is_supplier;
                    return true;
                }));

                $repo->method('findFiltered')
                    ->willReturn(new PaginatedResult($filtered, 1, 15, count($filtered)));

                $result = $svc->getFilteredContacts(['role' => $roleFilter, 'include_inactive' => true], 1, 15);

                foreach ($result->data as $contact) {
                    if ($roleFilter === 'customer') {
                        $this->assertTrue($contact->is_customer, 'Role filter "customer" must return only customers');
                    } elseif ($roleFilter === 'supplier') {
                        $this->assertTrue($contact->is_supplier, 'Role filter "supplier" must return only suppliers');
                    }
                }

                if ($roleFilter === 'all') {
                    $this->assertCount(count($allContacts), $result->data, 'Role filter "all" must return all contacts');
                }
            });
    }

    // ─── Property 3: Name Search Filter Correctness ────────────────────

    /**
     * // Feature: contact-listing, Property 3: Name Search Filter Correctness
     * For any set of contacts and any non-empty search string, the filtered result set
     * must contain only contacts whose display name contains the search string (case-insensitive).
     *
     * **Validates: Requirements 2.7**
     */
    public function testNameSearchFilterCorrectness(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\seq(Generator\names()),
                Generator\string()
            )
            ->then(function (array $displayNames, string $searchString) {
                if (empty($displayNames) || trim($searchString) === '') {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $allContacts = [];
                foreach ($displayNames as $i => $name) {
                    $allContacts[] = $this->makeContact([
                        'id' => $i + 1,
                        'display_name' => $name,
                    ]);
                }

                $searchLower = mb_strtolower($searchString);
                $expected = array_values(array_filter($allContacts, function (Contact $c) use ($searchLower) {
                    return mb_strpos(mb_strtolower($c->display_name), $searchLower) !== false;
                }));

                $repo->method('findFiltered')
                    ->willReturn(new PaginatedResult($expected, 1, 15, count($expected)));

                $result = $svc->getFilteredContacts(['search' => $searchString, 'include_inactive' => true], 1, 15);

                foreach ($result->data as $contact) {
                    $this->assertNotFalse(
                        mb_stripos($contact->display_name, $searchString),
                        "Contact '{$contact->display_name}' must contain search string '{$searchString}'"
                    );
                }

                $this->assertCount(count($expected), $result->data, 'All matching contacts must be included in results');
            });
    }

    // ─── Property 5: Contact Create Round-Trip ─────────────────────────

    /**
     * // Feature: contact-listing, Property 5: Contact Create Round-Trip
     * For any valid contact payload, creating via service and fetching by ID
     * must yield a contact with equivalent field values.
     *
     * **Validates: Requirements 3.6, 4.1**
     */
    public function testContactCreateRoundTrip(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\names(),
                Generator\names(),
                Generator\bool(),
                Generator\bool()
            )
            ->then(function (string $firstName, string $lastName, bool $isCustomer, bool $isSupplier) {
                if (trim($firstName) === '' || trim($lastName) === '') {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $expectedDisplayName = trim($firstName . ' ' . $lastName);

                $createdContact = $this->makeContact([
                    'id' => 42,
                    'type' => 'individual',
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'display_name' => $expectedDisplayName,
                    'is_customer' => $isCustomer,
                    'is_supplier' => $isSupplier,
                ]);

                $repo->method('create')->willReturn($createdContact);
                $repo->method('findById')->willReturn($createdContact);

                $result = $svc->createContact([
                    'type' => 'individual',
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'is_customer' => $isCustomer,
                    'is_supplier' => $isSupplier,
                    'send_e_transaction' => false,
                ]);

                $fetched = $svc->getContactById(42);

                $this->assertEquals($result->type, $fetched->type);
                $this->assertEquals($result->first_name, $fetched->first_name);
                $this->assertEquals($result->last_name, $fetched->last_name);
                $this->assertEquals($result->display_name, $fetched->display_name);
                $this->assertEquals($result->is_customer, $fetched->is_customer);
                $this->assertEquals($result->is_supplier, $fetched->is_supplier);
            });
    }

    // ─── Property 6: Contact Update Round-Trip ─────────────────────────

    /**
     * // Feature: contact-listing, Property 6: Contact Update Round-Trip
     * For any existing contact and any valid update payload, updating via service
     * and fetching must yield a contact reflecting all updated field values.
     *
     * **Validates: Requirements 4.3**
     */
    public function testContactUpdateRoundTrip(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\names(),
                Generator\names(),
                Generator\bool(),
                Generator\bool()
            )
            ->then(function (string $newFirst, string $newLast, bool $newCustomer, bool $newSupplier) {
                if (trim($newFirst) === '' || trim($newLast) === '') {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $existingContact = $this->makeContact([
                    'id' => 1,
                    'type' => 'individual',
                    'first_name' => 'Original',
                    'last_name' => 'Name',
                    'display_name' => 'Original Name',
                ]);

                $expectedDisplayName = trim($newFirst . ' ' . $newLast);

                $updatedContact = $this->makeContact([
                    'id' => 1,
                    'type' => 'individual',
                    'first_name' => $newFirst,
                    'last_name' => $newLast,
                    'display_name' => $expectedDisplayName,
                    'is_customer' => $newCustomer,
                    'is_supplier' => $newSupplier,
                ]);

                $repo->method('findById')->willReturn($existingContact);
                $repo->method('update')->willReturn($updatedContact);

                $result = $svc->updateContact(1, [
                    'type' => 'individual',
                    'first_name' => $newFirst,
                    'last_name' => $newLast,
                    'is_customer' => $newCustomer,
                    'is_supplier' => $newSupplier,
                    'send_e_transaction' => false,
                ]);

                $this->assertEquals($newFirst, $result->first_name);
                $this->assertEquals($newLast, $result->last_name);
                $this->assertEquals($expectedDisplayName, $result->display_name);
                $this->assertEquals($newCustomer, $result->is_customer);
                $this->assertEquals($newSupplier, $result->is_supplier);
            });
    }

    // ─── Property 7: Soft Delete Sets Inactive ─────────────────────────

    /**
     * // Feature: contact-listing, Property 7: Soft Delete Sets Inactive
     * For any contact not linked to transactions, soft delete must set is_active=false
     * without removing the record.
     *
     * **Validates: Requirements 5.2**
     */
    public function testSoftDeleteSetsInactive(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\choose(1, 10000),
                Generator\names()
            )
            ->then(function (int $contactId, string $displayName) {
                [$repo, $svc] = $this->freshService();

                $contact = $this->makeContact([
                    'id' => $contactId,
                    'is_active' => true,
                    'display_name' => $displayName ?: 'Test',
                    'type' => 'individual',
                    'first_name' => 'A',
                    'last_name' => 'B',
                ]);

                $softDeletedContact = $this->makeContact([
                    'id' => $contactId,
                    'is_active' => false,
                    'display_name' => $displayName ?: 'Test',
                    'type' => 'individual',
                    'first_name' => 'A',
                    'last_name' => 'B',
                ]);

                $findCallCount = 0;
                $repo->method('findById')
                    ->willReturnCallback(function () use ($contact, $softDeletedContact, &$findCallCount) {
                        $findCallCount++;
                        return $findCallCount <= 1 ? $contact : $softDeletedContact;
                    });

                $repo->method('hasLinkedTransactions')->willReturn(false);

                $softDeleteCalled = false;
                $repo->method('softDelete')
                    ->willReturnCallback(function ($id) use ($contactId, &$softDeleteCalled) {
                        $softDeleteCalled = true;
                        $this->assertEquals($contactId, $id);
                    });

                $svc->softDeleteContact($contactId);

                $this->assertTrue($softDeleteCalled, 'softDelete must be called');

                $fetched = $svc->getContactById($contactId);
                $this->assertFalse($fetched->is_active, 'Soft-deleted contact must have is_active=false');
                $this->assertEquals($contactId, $fetched->id, 'Contact record must still exist');
            });
    }

    // ─── Property 8: Transaction-Linked Delete Guard ───────────────────

    /**
     * // Feature: contact-listing, Property 8: Transaction-Linked Contacts Cannot Be Deleted
     * For any contact linked to transactions, attempting delete must fail with error
     * and leave is_active unchanged.
     *
     * **Validates: Requirements 5.3**
     */
    public function testTransactionLinkedDeleteGuard(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\choose(1, 10000),
                Generator\bool()
            )
            ->then(function (int $contactId, bool $originalActiveState) {
                [$repo, $svc] = $this->freshService();

                $contact = $this->makeContact([
                    'id' => $contactId,
                    'is_active' => $originalActiveState,
                    'type' => 'individual',
                    'first_name' => 'A',
                    'last_name' => 'B',
                ]);

                $repo->method('findById')->willReturn($contact);
                $repo->method('hasLinkedTransactions')->willReturn(true);

                $softDeleteCalled = false;
                $repo->method('softDelete')
                    ->willReturnCallback(function () use (&$softDeleteCalled) {
                        $softDeleteCalled = true;
                    });

                $thrown = false;
                try {
                    $svc->softDeleteContact($contactId);
                } catch (BusinessException $e) {
                    $thrown = true;
                }

                $this->assertTrue($thrown, 'Must throw BusinessException for linked contacts');
                $this->assertFalse($softDeleteCalled, 'softDelete must NOT be called for linked contacts');

                $fetched = $svc->getContactById($contactId);
                $this->assertEquals(
                    $originalActiveState,
                    $fetched->is_active,
                    'is_active must remain unchanged after failed delete'
                );
            });
    }

    // ─── Property 9: Display Name Auto-Generation (backend) ───────────

    /**
     * // Feature: contact-listing, Property 9: Display Name Auto-Generation
     * For any first name and last name strings (both non-empty), the auto-generated
     * display name for an Individual contact must equal "first_name last_name".
     *
     * **Validates: Requirements 6.1**
     */
    public function testDisplayNameAutoGeneration(): void
    {
        // generateDisplayName is a pure function — no mocks needed
        $service = new ContactService($this->createMock(ContactRepository::class));

        $this
            ->limitTo(100)
            ->forAll(
                Generator\names(),
                Generator\names()
            )
            ->then(function (string $firstName, string $lastName) use ($service) {
                if (trim($firstName) === '' || trim($lastName) === '') {
                    return;
                }

                $result = $service->generateDisplayName('individual', [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                ]);

                $expected = trim($firstName) . ' ' . trim($lastName);
                $this->assertEquals($expected, $result, "Display name must be 'first_name last_name'");
            });
    }

    // ─── Property 11: Primary Address Invariant (backend) ──────────────

    /**
     * // Feature: contact-listing, Property 11: Primary Address Invariant
     * For any contact with at least one address, exactly one address must have
     * is_primary=true. First address auto-marked primary. Changing primary unmarks previous.
     *
     * **Validates: Requirements 7.2, 7.3, 7.4**
     */
    public function testPrimaryAddressInvariant(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\choose(1, 10),
                Generator\choose(0, 9)
            )
            ->then(function (int $addressCount, int $primaryIndex) {
                [$repo, $svc] = $this->freshService();

                $primaryIndex = $primaryIndex % $addressCount;

                $addresses = [];
                for ($i = 0; $i < $addressCount; $i++) {
                    $addresses[] = [
                        'address_line_1' => 'Street ' . ($i + 1),
                        'city' => 'City',
                        'country' => 'US',
                        'is_primary' => ($i === $primaryIndex),
                    ];
                }

                $capturedData = null;
                $repo->method('create')
                    ->willReturnCallback(function ($data) use (&$capturedData) {
                        $capturedData = $data;
                        return $this->makeContact(['id' => 1]);
                    });

                $svc->createContact([
                    'type' => 'individual',
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'send_e_transaction' => false,
                    'addresses' => $addresses,
                ]);

                $primaryCount = 0;
                foreach ($capturedData['addresses'] as $addr) {
                    if (!empty($addr['is_primary'])) {
                        $primaryCount++;
                    }
                }

                $this->assertEquals(1, $primaryCount, "Exactly one address must be primary, got {$primaryCount}");
            });
    }

    /**
     * // Feature: contact-listing, Property 11: Primary Address Invariant (no primary marked)
     * When no address is marked primary, the first address must be auto-marked.
     *
     * **Validates: Requirements 7.2, 7.3, 7.4**
     */
    public function testPrimaryAddressInvariantNoPrimaryAutoMarksFirst(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\choose(1, 10)
            )
            ->then(function (int $addressCount) {
                [$repo, $svc] = $this->freshService();

                $addresses = [];
                for ($i = 0; $i < $addressCount; $i++) {
                    $addresses[] = [
                        'address_line_1' => 'Street ' . ($i + 1),
                        'city' => 'City',
                        'country' => 'US',
                        'is_primary' => false,
                    ];
                }

                $capturedData = null;
                $repo->method('create')
                    ->willReturnCallback(function ($data) use (&$capturedData) {
                        $capturedData = $data;
                        return $this->makeContact(['id' => 1]);
                    });

                $svc->createContact([
                    'type' => 'individual',
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'send_e_transaction' => false,
                    'addresses' => $addresses,
                ]);

                $this->assertTrue(
                    !empty($capturedData['addresses'][0]['is_primary']),
                    'First address must be auto-marked as primary when none is set'
                );

                $primaryCount = 0;
                foreach ($capturedData['addresses'] as $addr) {
                    if (!empty($addr['is_primary'])) {
                        $primaryCount++;
                    }
                }
                $this->assertEquals(1, $primaryCount, 'Exactly one address must be primary');
            });
    }

    // ─── Property 12: Unlimited Sub-Entities ───────────────────────────

    /**
     * // Feature: contact-listing, Property 12: Unlimited Sub-Entities
     * For any positive integer N, the system must accept N addresses and N contact persons.
     *
     * **Validates: Requirements 7.1, 8.2**
     */
    public function testUnlimitedSubEntities(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\choose(1, 50)
            )
            ->then(function (int $n) {
                [$repo, $svc] = $this->freshService();

                $addresses = [];
                for ($i = 0; $i < $n; $i++) {
                    $addresses[] = [
                        'address_line_1' => 'Street ' . ($i + 1),
                        'city' => 'City',
                        'country' => 'US',
                        'is_primary' => ($i === 0),
                    ];
                }

                $contactPersons = [];
                for ($i = 0; $i < $n; $i++) {
                    $contactPersons[] = ['name' => 'Person ' . ($i + 1)];
                }

                $createdContact = $this->makeContact([
                    'id' => 1,
                    'type' => 'business',
                    'name' => 'Test Corp',
                    'display_name' => 'Test Corp',
                ]);

                $createdContact->addresses = array_map(function ($addr, $i) {
                    $a = new Address();
                    $a->id = $i + 1;
                    $a->address_line_1 = $addr['address_line_1'];
                    $a->city = $addr['city'];
                    $a->country = $addr['country'];
                    $a->is_primary = !empty($addr['is_primary']);
                    return $a;
                }, $addresses, array_keys($addresses));

                $createdContact->contactPersons = array_map(function ($cp, $i) {
                    $p = new ContactPerson();
                    $p->id = $i + 1;
                    $p->name = $cp['name'];
                    return $p;
                }, $contactPersons, array_keys($contactPersons));

                $repo->method('create')->willReturn($createdContact);

                $result = $svc->createContact([
                    'type' => 'business',
                    'name' => 'Test Corp',
                    'send_e_transaction' => false,
                    'addresses' => $addresses,
                    'contact_persons' => $contactPersons,
                ]);

                $this->assertCount($n, $result->addresses, "Must persist {$n} addresses");
                $this->assertCount($n, $result->contactPersons, "Must persist {$n} contact persons");
            });
    }

    // ─── Property 13: Required Field Validation (backend) ──────────────

    /**
     * // Feature: contact-listing, Property 13: Required Field Validation
     * For any contact payload with missing required fields, the validator must reject.
     * Also tests send_e_transaction + empty email rejection.
     *
     * **Validates: Requirements 9.1, 9.5**
     */
    public function testRequiredFieldValidation(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\elements('individual', 'business'),
                Generator\bool(),
                Generator\bool()
            )
            ->then(function (string $type, bool $omitFirst, bool $omitSecond) {
                [$repo, $svc] = $this->freshService();

                if ($type === 'individual') {
                    $payload = [
                        'type' => 'individual',
                        'send_e_transaction' => false,
                    ];
                    if (!$omitFirst) {
                        $payload['first_name'] = 'John';
                    }
                    if (!$omitSecond) {
                        $payload['last_name'] = 'Doe';
                    }

                    // If both present, should pass — skip
                    if (!$omitFirst && !$omitSecond) {
                        return;
                    }
                } else {
                    $payload = [
                        'type' => 'business',
                        'send_e_transaction' => false,
                    ];
                    if (!$omitFirst) {
                        $payload['name'] = 'Acme Corp';
                    }

                    // If name present, should pass — skip
                    if (!$omitFirst) {
                        return;
                    }
                }

                $thrown = false;
                try {
                    $svc->createContact($payload);
                } catch (ValidationException $e) {
                    $thrown = true;
                }

                $this->assertTrue($thrown, "Must reject payload with missing required fields for type '{$type}'");
            });
    }

    /**
     * // Feature: contact-listing, Property 13: Required Field Validation (send_e_transaction)
     * When send_e_transaction is true and email is empty, validation must reject.
     *
     * **Validates: Requirements 9.1, 9.5**
     */
    public function testRequiredFieldValidationSendETransactionRequiresEmail(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\elements('individual', 'business')
            )
            ->then(function (string $type) {
                [$repo, $svc] = $this->freshService();

                if ($type === 'individual') {
                    $payload = [
                        'type' => 'individual',
                        'first_name' => 'John',
                        'last_name' => 'Doe',
                        'send_e_transaction' => true,
                    ];
                } else {
                    $payload = [
                        'type' => 'business',
                        'name' => 'Acme Corp',
                        'send_e_transaction' => true,
                    ];
                }

                $thrown = false;
                $errors = [];
                try {
                    $svc->createContact($payload);
                } catch (ValidationException $e) {
                    $thrown = true;
                    $errors = $e->getErrors();
                }

                $this->assertTrue($thrown, 'Must reject when send_e_transaction=true and email is empty');
                $this->assertArrayHasKey('email', $errors, 'Must have email error');
            });
    }

    // ─── Property 14: Format Validation (backend) ──────────────────────

    /**
     * // Feature: contact-listing, Property 14: Format Validation
     * For any random string, verify email validator accepts valid and rejects invalid.
     *
     * **Validates: Requirements 9.2, 9.3, 9.4**
     */
    public function testFormatValidationEmail(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\string()
            )
            ->then(function (string $randomString) {
                if (trim($randomString) === '') {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $payload = [
                    'type' => 'individual',
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => $randomString,
                    'send_e_transaction' => false,
                ];

                $isValidEmail = filter_var($randomString, FILTER_VALIDATE_EMAIL) !== false;

                try {
                    $repo->method('create')->willReturn($this->makeContact(['id' => 1]));
                    $svc->createContact($payload);
                    // If no exception, the email was accepted
                    $this->assertTrue($isValidEmail, "Accepted invalid email: '{$randomString}'");
                } catch (ValidationException $e) {
                    if (isset($e->getErrors()['email'])) {
                        $this->assertFalse($isValidEmail, "Rejected valid email: '{$randomString}'");
                    }
                }
            });
    }

    /**
     * // Feature: contact-listing, Property 14: Format Validation (phone)
     *
     * **Validates: Requirements 9.2, 9.3, 9.4**
     */
    public function testFormatValidationPhone(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\string()
            )
            ->then(function (string $randomString) {
                if (trim($randomString) === '') {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $payload = [
                    'type' => 'individual',
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'phone' => $randomString,
                    'send_e_transaction' => false,
                ];

                $isValidPhone = (bool) preg_match('/^\+?[\d\s\-\(\)]{7,20}$/', $randomString);

                try {
                    $repo->method('create')->willReturn($this->makeContact(['id' => 1]));
                    $svc->createContact($payload);
                    $this->assertTrue($isValidPhone, "Accepted invalid phone: '{$randomString}'");
                } catch (ValidationException $e) {
                    if (isset($e->getErrors()['phone'])) {
                        $this->assertFalse($isValidPhone, "Rejected valid phone: '{$randomString}'");
                    }
                }
            });
    }

    /**
     * // Feature: contact-listing, Property 14: Format Validation (URL)
     *
     * **Validates: Requirements 9.2, 9.3, 9.4**
     */
    public function testFormatValidationUrl(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\string()
            )
            ->then(function (string $randomString) {
                if (trim($randomString) === '') {
                    return;
                }

                [$repo, $svc] = $this->freshService();

                $payload = [
                    'type' => 'individual',
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'website' => $randomString,
                    'send_e_transaction' => false,
                ];

                $isValidUrl = filter_var($randomString, FILTER_VALIDATE_URL) !== false;

                try {
                    $repo->method('create')->willReturn($this->makeContact(['id' => 1]));
                    $svc->createContact($payload);
                    $this->assertTrue($isValidUrl, "Accepted invalid URL: '{$randomString}'");
                } catch (ValidationException $e) {
                    if (isset($e->getErrors()['website'])) {
                        $this->assertFalse($isValidUrl, "Rejected valid URL: '{$randomString}'");
                    }
                }
            });
    }

    // ─── Property 16: PDF Export Content Completeness ─────────────────

    /**
     * Extract readable text from a PDF binary by decompressing FlateDecode streams.
     */
    private function extractPdfText(string $pdf): string
    {
        $text = '';
        if (preg_match_all('/stream\r?\n(.+?)\r?\nendstream/s', $pdf, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded !== false) {
                    $text .= $decoded . ' ';
                }
            }
        }
        $text .= $pdf;
        return $text;
    }

    /**
     * // Feature: contact-listing, Property 16: PDF Export Content Completeness
     * For any set of contacts and any export options (scope: filtered/all,
     * content: grid-only/grid-with-details), the generated PDF must contain
     * exactly the contacts matching the selected scope and include exactly
     * the fields specified by the content option.
     *
     * **Validates: Requirements 10.4**
     */
    public function testPdfExportContentCompleteness(): void
    {
        if (!class_exists(\TCPDF::class)) {
            $this->markTestSkipped('TCPDF is not installed.');
        }

        $pdfService = new \App\Services\PdfExportService();

        $this
            ->limitTo(100)
            ->forAll(
                Generator\choose(1, 10),
                Generator\elements('filtered', 'all'),
                Generator\elements('grid-only', 'grid-with-details')
            )
            ->then(function (int $contactCount, string $scope, string $content) use ($pdfService) {
                $contacts = [];
                for ($i = 0; $i < $contactCount; $i++) {
                    $contact = $this->makeContact([
                        'id' => $i + 1,
                        'type' => ($i % 2 === 0) ? 'individual' : 'business',
                        'display_name' => 'Contact_' . ($i + 1) . '_Name',
                        'email' => 'contact' . ($i + 1) . '@example.com',
                        'phone' => '+100000000' . $i,
                        'is_customer' => ($i % 3 === 0),
                        'is_supplier' => ($i % 2 === 0),
                    ]);

                    // Add an address to each contact
                    $address = new Address();
                    $address->id = $i + 1;
                    $address->contact_id = $i + 1;
                    $address->address_line_1 = 'Addr_' . ($i + 1) . '_Street';
                    $address->city = 'City_' . ($i + 1);
                    $address->country = 'Country_' . ($i + 1);
                    $address->is_primary = true;
                    $contact->addresses = [$address];

                    // Add a contact person to business contacts
                    if ($contact->type === 'business') {
                        $cp = new ContactPerson();
                        $cp->id = $i + 1;
                        $cp->contact_id = $i + 1;
                        $cp->name = 'Person_' . ($i + 1) . '_Name';
                        $cp->designation = 'Role_' . ($i + 1);
                        $contact->contactPersons = [$cp];
                    }

                    $contacts[] = $contact;
                }

                $options = new \App\Models\PdfExportOptions($scope, $content);
                $pdfOutput = $pdfService->generateContactsPdf($contacts, $options);

                // PDF must be non-empty and valid
                $this->assertNotEmpty($pdfOutput, 'PDF output must not be empty');
                $this->assertStringStartsWith('%PDF', $pdfOutput, 'Output must be a valid PDF');

                // Extract text from decompressed PDF streams
                $pdfText = $this->extractPdfText($pdfOutput);

                // All contact display names must appear in the PDF
                foreach ($contacts as $contact) {
                    $this->assertStringContainsString(
                        $contact->display_name,
                        $pdfText,
                        "PDF must contain contact display name '{$contact->display_name}'"
                    );
                }

                // For grid-with-details: addresses and contact person names must appear
                if ($content === 'grid-with-details') {
                    foreach ($contacts as $contact) {
                        foreach ($contact->addresses as $address) {
                            $this->assertStringContainsString(
                                $address->address_line_1,
                                $pdfText,
                                "PDF with details must contain address '{$address->address_line_1}'"
                            );
                        }
                        foreach ($contact->contactPersons as $cp) {
                            $this->assertStringContainsString(
                                $cp->name,
                                $pdfText,
                                "PDF with details must contain contact person name '{$cp->name}'"
                            );
                        }
                    }
                }
            });
    }

    // ─── Property 17: Pagination Computation ───────────────────────────

    /**
     * // Feature: contact-listing, Property 17: Pagination Computation
     * For any total contact count, total_pages = ceil(total / 15) and each page
     * contains at most 15 records. When total > 15, total_pages > 1.
     *
     * **Validates: Requirements 1.3**
     */
    public function testPaginationComputation(): void
    {
        $this
            ->limitTo(100)
            ->forAll(
                Generator\choose(0, 10000)
            )
            ->then(function (int $total) {
                $perPage = 15;
                $result = new PaginatedResult([], 1, $perPage, $total);

                $expectedTotalPages = (int) ceil($total / max($perPage, 1));

                $this->assertEquals(
                    $expectedTotalPages,
                    $result->pagination['total_pages'],
                    "total_pages must be ceil({$total} / {$perPage}) = {$expectedTotalPages}"
                );

                $this->assertEquals($total, $result->pagination['total']);
                $this->assertEquals($perPage, $result->pagination['per_page']);

                if ($total > $perPage) {
                    $this->assertGreaterThan(1, $result->pagination['total_pages'], 'total_pages must be > 1 when total > per_page');
                }

                if ($total === 0) {
                    $this->assertEquals(0, $result->pagination['total_pages'], 'total_pages must be 0 when total is 0');
                }
            });
    }
}
