<?php

namespace Tests\Unit\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Contact;
use App\Models\PaginatedResult;
use App\Repositories\ContactRepository;
use App\Services\ContactService;
use PHPUnit\Framework\TestCase;

class ContactServiceTest extends TestCase
{
    /** @var ContactRepository|\PHPUnit\Framework\MockObject\MockObject */
    private $repository;

    /** @var ContactService */
    private $service;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(ContactRepository::class);
        $this->service = new ContactService($this->repository);
    }

    // ─── getFilteredContacts ───────────────────────────────────────────

    public function testGetFilteredContactsDelegatesToRepository(): void
    {
        $expected = new PaginatedResult([], 1, 15, 0);

        $this->repository->expects($this->once())
            ->method('findFiltered')
            ->with(
                ['include_inactive' => false, 'role' => 'all', 'search' => null],
                1,
                15
            )
            ->willReturn($expected);

        $result = $this->service->getFilteredContacts([], 1, 15);
        $this->assertSame($expected, $result);
    }

    public function testGetFilteredContactsMapsFiltersCorrectly(): void
    {
        $expected = new PaginatedResult([], 1, 10, 0);

        $this->repository->expects($this->once())
            ->method('findFiltered')
            ->with(
                ['include_inactive' => true, 'role' => 'customer', 'search' => 'John'],
                2,
                10
            )
            ->willReturn($expected);

        $result = $this->service->getFilteredContacts(
            ['include_inactive' => true, 'role' => 'customer', 'search' => 'John'],
            2,
            10
        );
        $this->assertSame($expected, $result);
    }

    // ─── getContactById ────────────────────────────────────────────────

    public function testGetContactByIdReturnsContact(): void
    {
        $contact = $this->makeContact(['id' => 5]);

        $this->repository->method('findById')->with(5)->willReturn($contact);

        $result = $this->service->getContactById(5);
        $this->assertSame($contact, $result);
    }

    public function testGetContactByIdThrowsNotFoundWhenNull(): void
    {
        $this->repository->method('findById')->with(99)->willReturn(null);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Contact with ID 99 not found.');

        $this->service->getContactById(99);
    }

    // ─── generateDisplayName ───────────────────────────────────────────

    public function testGenerateDisplayNameForIndividual(): void
    {
        $result = $this->service->generateDisplayName('individual', [
            'first_name' => 'John',
            'last_name'  => 'Doe',
        ]);
        $this->assertEquals('John Doe', $result);
    }

    public function testGenerateDisplayNameForIndividualTrimsWhitespace(): void
    {
        $result = $this->service->generateDisplayName('individual', [
            'first_name' => '  Jane  ',
            'last_name'  => '  Smith  ',
        ]);
        $this->assertEquals('Jane Smith', $result);
    }

    public function testGenerateDisplayNameForIndividualWithMissingFields(): void
    {
        $result = $this->service->generateDisplayName('individual', []);
        $this->assertEquals('', $result);
    }

    public function testGenerateDisplayNameForBusiness(): void
    {
        $result = $this->service->generateDisplayName('business', [
            'name' => 'Acme Corp',
        ]);
        $this->assertEquals('Acme Corp', $result);
    }

    public function testGenerateDisplayNameForBusinessWithMissingName(): void
    {
        $result = $this->service->generateDisplayName('business', []);
        $this->assertEquals('', $result);
    }

    // ─── createContact ─────────────────────────────────────────────────

    public function testCreateContactValidatesAndDelegatesToRepository(): void
    {
        $data = [
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
        ];

        $expectedContact = $this->makeContact(['id' => 1, 'display_name' => 'John Doe']);

        $this->repository->expects($this->once())
            ->method('create')
            ->willReturnCallback(function ($passedData) use ($expectedContact) {
                $this->assertEquals('John Doe', $passedData['display_name']);
                return $expectedContact;
            });

        $result = $this->service->createContact($data);
        $this->assertSame($expectedContact, $result);
    }

    public function testCreateContactAutoGeneratesDisplayName(): void
    {
        $data = [
            'type'       => 'individual',
            'first_name' => 'Jane',
            'last_name'  => 'Smith',
        ];

        $this->repository->expects($this->once())
            ->method('create')
            ->willReturnCallback(function ($passedData) {
                $this->assertEquals('Jane Smith', $passedData['display_name']);
                return $this->makeContact();
            });

        $this->service->createContact($data);
    }

    public function testCreateContactPreservesExplicitDisplayName(): void
    {
        $data = [
            'type'         => 'individual',
            'first_name'   => 'Jane',
            'last_name'    => 'Smith',
            'display_name' => 'Custom Name',
        ];

        $this->repository->expects($this->once())
            ->method('create')
            ->willReturnCallback(function ($passedData) {
                $this->assertEquals('Custom Name', $passedData['display_name']);
                return $this->makeContact();
            });

        $this->service->createContact($data);
    }

    public function testCreateContactAutoMarksPrimaryOnFirstAddress(): void
    {
        $data = [
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'addresses'  => [
                ['address_line_1' => '123 Main St', 'city' => 'NYC', 'country' => 'US'],
                ['address_line_1' => '456 Oak Ave', 'city' => 'LA', 'country' => 'US'],
            ],
        ];

        $this->repository->expects($this->once())
            ->method('create')
            ->willReturnCallback(function ($passedData) {
                $this->assertTrue($passedData['addresses'][0]['is_primary']);
                $this->assertFalse($passedData['addresses'][1]['is_primary']);
                return $this->makeContact();
            });

        $this->service->createContact($data);
    }

    public function testCreateContactKeepsExplicitPrimaryAddress(): void
    {
        $data = [
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'addresses'  => [
                ['address_line_1' => '123 Main St', 'city' => 'NYC', 'country' => 'US', 'is_primary' => false],
                ['address_line_1' => '456 Oak Ave', 'city' => 'LA', 'country' => 'US', 'is_primary' => true],
            ],
        ];

        $this->repository->expects($this->once())
            ->method('create')
            ->willReturnCallback(function ($passedData) {
                $this->assertFalse($passedData['addresses'][0]['is_primary']);
                $this->assertTrue($passedData['addresses'][1]['is_primary']);
                return $this->makeContact();
            });

        $this->service->createContact($data);
    }

    public function testCreateContactThrowsValidationForMissingIndividualFields(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->createContact([
            'type' => 'individual',
        ]);
    }

    public function testCreateContactThrowsValidationForMissingBusinessName(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->createContact([
            'type' => 'business',
        ]);
    }

    // ─── updateContact ─────────────────────────────────────────────────

    public function testUpdateContactValidatesAndDelegatesToRepository(): void
    {
        $existing = $this->makeContact(['id' => 1, 'type' => 'individual']);
        $this->repository->method('findById')->with(1)->willReturn($existing);

        $updatedContact = $this->makeContact(['id' => 1, 'display_name' => 'Updated']);
        $this->repository->expects($this->once())
            ->method('update')
            ->with(1, $this->anything())
            ->willReturn($updatedContact);

        $result = $this->service->updateContact(1, [
            'first_name' => 'Updated',
            'last_name'  => 'Name',
        ]);
        $this->assertSame($updatedContact, $result);
    }

    public function testUpdateContactThrowsNotFoundWhenContactMissing(): void
    {
        $this->repository->method('findById')->with(99)->willReturn(null);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Contact with ID 99 not found.');

        $this->service->updateContact(99, ['first_name' => 'Test']);
    }

    public function testUpdateContactEnforcesPrimaryAddressInvariant(): void
    {
        $existing = $this->makeContact(['id' => 1, 'type' => 'individual']);
        $this->repository->method('findById')->with(1)->willReturn($existing);

        $this->repository->expects($this->once())
            ->method('update')
            ->willReturnCallback(function ($id, $passedData) {
                // Exactly one primary
                $primaryCount = 0;
                foreach ($passedData['addresses'] as $addr) {
                    if ($addr['is_primary']) {
                        $primaryCount++;
                    }
                }
                $this->assertEquals(1, $primaryCount);
                return $this->makeContact();
            });

        $this->service->updateContact(1, [
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'addresses'  => [
                ['address_line_1' => '123 Main', 'city' => 'NYC', 'country' => 'US'],
                ['address_line_1' => '456 Oak', 'city' => 'LA', 'country' => 'US'],
            ],
        ]);
    }

    public function testUpdateContactUsesExistingTypeWhenNotProvided(): void
    {
        $existing = $this->makeContact(['id' => 1, 'type' => 'business']);
        $this->repository->method('findById')->with(1)->willReturn($existing);

        $this->repository->expects($this->once())
            ->method('update')
            ->willReturnCallback(function ($id, $passedData) {
                // Should use existing type 'business' for validation
                $this->assertEquals('business', $passedData['type']);
                return $this->makeContact();
            });

        $this->service->updateContact(1, [
            'name' => 'Updated Corp',
        ]);
    }

    // ─── softDeleteContact ─────────────────────────────────────────────

    public function testSoftDeleteContactDelegatesToRepository(): void
    {
        $contact = $this->makeContact(['id' => 1]);
        $this->repository->method('findById')->with(1)->willReturn($contact);
        $this->repository->method('hasLinkedTransactions')->with(1)->willReturn(false);

        $this->repository->expects($this->once())->method('softDelete')->with(1);

        $this->service->softDeleteContact(1);
    }

    public function testSoftDeleteContactThrowsNotFoundWhenMissing(): void
    {
        $this->repository->method('findById')->with(99)->willReturn(null);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Contact with ID 99 not found.');

        $this->service->softDeleteContact(99);
    }

    public function testSoftDeleteContactThrowsBusinessExceptionWhenLinked(): void
    {
        $contact = $this->makeContact(['id' => 1]);
        $this->repository->method('findById')->with(1)->willReturn($contact);
        $this->repository->method('hasLinkedTransactions')->with(1)->willReturn(true);

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('Cannot delete contact because it is linked to existing transactions.');

        $this->service->softDeleteContact(1);
    }

    public function testSoftDeleteContactDoesNotCallSoftDeleteWhenLinked(): void
    {
        $contact = $this->makeContact(['id' => 1]);
        $this->repository->method('findById')->with(1)->willReturn($contact);
        $this->repository->method('hasLinkedTransactions')->with(1)->willReturn(true);

        $this->repository->expects($this->never())->method('softDelete');

        try {
            $this->service->softDeleteContact(1);
        } catch (BusinessException $e) {
            // Expected
        }
    }

    // ─── hasTransactionLinks ───────────────────────────────────────────

    public function testHasTransactionLinksDelegatesToRepository(): void
    {
        $this->repository->method('hasLinkedTransactions')->with(5)->willReturn(true);
        $this->assertTrue($this->service->hasTransactionLinks(5));

        $this->repository->method('hasLinkedTransactions')->with(6)->willReturn(false);
        // Note: the mock is already set up for 5 returning true
    }

    // ─── Validation tests ──────────────────────────────────────────────

    public function testValidationRejectsIndividualWithoutFirstName(): void
    {
        try {
            $this->service->createContact([
                'type'      => 'individual',
                'last_name' => 'Doe',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('first_name', $errors);
            $this->assertContains('First name is required.', $errors['first_name']);
        }
    }

    public function testValidationRejectsIndividualWithoutLastName(): void
    {
        try {
            $this->service->createContact([
                'type'       => 'individual',
                'first_name' => 'John',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('last_name', $errors);
            $this->assertContains('Last name is required.', $errors['last_name']);
        }
    }

    public function testValidationRejectsBusinessWithoutName(): void
    {
        try {
            $this->service->createContact([
                'type' => 'business',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('name', $errors);
            $this->assertContains('Name is required.', $errors['name']);
        }
    }

    public function testValidationRejectsInvalidEmail(): void
    {
        try {
            $this->service->createContact([
                'type'       => 'individual',
                'first_name' => 'John',
                'last_name'  => 'Doe',
                'email'      => 'not-an-email',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('email', $errors);
            $this->assertContains('Invalid email format.', $errors['email']);
        }
    }

    public function testValidationAcceptsValidEmail(): void
    {
        $contact = $this->makeContact();
        $this->repository->method('create')->willReturn($contact);

        $result = $this->service->createContact([
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'email'      => 'john@example.com',
        ]);
        $this->assertSame($contact, $result);
    }

    public function testValidationRejectsInvalidPhone(): void
    {
        try {
            $this->service->createContact([
                'type'       => 'individual',
                'first_name' => 'John',
                'last_name'  => 'Doe',
                'phone'      => 'abc',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('phone', $errors);
            $this->assertContains('Invalid phone format.', $errors['phone']);
        }
    }

    public function testValidationAcceptsValidPhone(): void
    {
        $contact = $this->makeContact();
        $this->repository->method('create')->willReturn($contact);

        $result = $this->service->createContact([
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'phone'      => '+1 (555) 123-4567',
        ]);
        $this->assertSame($contact, $result);
    }

    public function testValidationRejectsInvalidUrl(): void
    {
        try {
            $this->service->createContact([
                'type'       => 'individual',
                'first_name' => 'John',
                'last_name'  => 'Doe',
                'website'    => 'not-a-url',
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('website', $errors);
            $this->assertContains('Invalid URL format.', $errors['website']);
        }
    }

    public function testValidationAcceptsValidUrl(): void
    {
        $contact = $this->makeContact();
        $this->repository->method('create')->willReturn($contact);

        $result = $this->service->createContact([
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'website'    => 'https://example.com',
        ]);
        $this->assertSame($contact, $result);
    }

    public function testValidationRequiresEmailWhenSendETransactionEnabled(): void
    {
        try {
            $this->service->createContact([
                'type'               => 'individual',
                'first_name'         => 'John',
                'last_name'          => 'Doe',
                'send_e_transaction' => true,
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('email', $errors);
            $this->assertContains('Email is required when Send eTransaction is enabled.', $errors['email']);
        }
    }

    public function testValidationPassesWhenSendETransactionEnabledWithEmail(): void
    {
        $contact = $this->makeContact();
        $this->repository->method('create')->willReturn($contact);

        $result = $this->service->createContact([
            'type'               => 'individual',
            'first_name'         => 'John',
            'last_name'          => 'Doe',
            'email'              => 'john@example.com',
            'send_e_transaction' => true,
        ]);
        $this->assertSame($contact, $result);
    }

    public function testValidationCollectsMultipleErrors(): void
    {
        try {
            $this->service->createContact([
                'type'               => 'individual',
                'email'              => 'bad-email',
                'phone'              => 'abc',
                'website'            => 'bad-url',
                'send_e_transaction' => true,
            ]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            $this->assertArrayHasKey('first_name', $errors);
            $this->assertArrayHasKey('last_name', $errors);
            $this->assertArrayHasKey('email', $errors);
            $this->assertArrayHasKey('phone', $errors);
            $this->assertArrayHasKey('website', $errors);
        }
    }

    // ─── Primary address enforcement ───────────────────────────────────

    public function testPrimaryAddressEnforcementWithNoPrimaryMarked(): void
    {
        $this->repository->method('create')->willReturnCallback(function ($data) {
            $this->assertTrue($data['addresses'][0]['is_primary']);
            $this->assertFalse($data['addresses'][1]['is_primary']);
            return $this->makeContact();
        });

        $this->service->createContact([
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'addresses'  => [
                ['address_line_1' => '123 Main', 'city' => 'NYC', 'country' => 'US'],
                ['address_line_1' => '456 Oak', 'city' => 'LA', 'country' => 'US'],
            ],
        ]);
    }

    public function testPrimaryAddressEnforcementWithMultiplePrimaries(): void
    {
        $this->repository->method('create')->willReturnCallback(function ($data) {
            $primaryCount = 0;
            foreach ($data['addresses'] as $addr) {
                if ($addr['is_primary']) {
                    $primaryCount++;
                }
            }
            $this->assertEquals(1, $primaryCount);
            return $this->makeContact();
        });

        $this->service->createContact([
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'addresses'  => [
                ['address_line_1' => '123 Main', 'city' => 'NYC', 'country' => 'US', 'is_primary' => true],
                ['address_line_1' => '456 Oak', 'city' => 'LA', 'country' => 'US', 'is_primary' => true],
            ],
        ]);
    }

    public function testCreateContactWithNoAddresses(): void
    {
        $contact = $this->makeContact();
        $this->repository->method('create')->willReturn($contact);

        $result = $this->service->createContact([
            'type'       => 'individual',
            'first_name' => 'John',
            'last_name'  => 'Doe',
        ]);
        $this->assertSame($contact, $result);
    }

    // ─── Business contact creation ─────────────────────────────────────

    public function testCreateBusinessContactAutoGeneratesDisplayName(): void
    {
        $this->repository->method('create')->willReturnCallback(function ($data) {
            $this->assertEquals('Acme Corp', $data['display_name']);
            return $this->makeContact();
        });

        $this->service->createContact([
            'type' => 'business',
            'name' => 'Acme Corp',
        ]);
    }

    // ─── Helper ────────────────────────────────────────────────────────

    private function makeContact(array $overrides = []): Contact
    {
        $contact = new Contact();
        $contact->id           = isset($overrides['id']) ? $overrides['id'] : 1;
        $contact->type         = isset($overrides['type']) ? $overrides['type'] : 'individual';
        $contact->first_name   = isset($overrides['first_name']) ? $overrides['first_name'] : 'John';
        $contact->last_name    = isset($overrides['last_name']) ? $overrides['last_name'] : 'Doe';
        $contact->name         = isset($overrides['name']) ? $overrides['name'] : null;
        $contact->display_name = isset($overrides['display_name']) ? $overrides['display_name'] : 'John Doe';
        $contact->email        = isset($overrides['email']) ? $overrides['email'] : null;
        $contact->phone        = isset($overrides['phone']) ? $overrides['phone'] : null;
        $contact->website      = isset($overrides['website']) ? $overrides['website'] : null;
        $contact->is_customer  = isset($overrides['is_customer']) ? $overrides['is_customer'] : false;
        $contact->is_supplier  = isset($overrides['is_supplier']) ? $overrides['is_supplier'] : false;
        $contact->send_e_transaction = isset($overrides['send_e_transaction']) ? $overrides['send_e_transaction'] : false;
        $contact->is_active    = isset($overrides['is_active']) ? $overrides['is_active'] : true;
        $contact->created_at   = '2024-01-01 00:00:00';
        $contact->updated_at   = '2024-01-01 00:00:00';

        return $contact;
    }
}
