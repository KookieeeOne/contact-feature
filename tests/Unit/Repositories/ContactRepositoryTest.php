<?php

namespace Tests\Unit\Repositories;

use App\Models\Address;
use App\Models\Contact;
use App\Models\ContactPerson;
use App\Models\PaginatedResult;
use App\Repositories\ContactRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

class ContactRepositoryTest extends TestCase
{
    /** @var PDO|\PHPUnit\Framework\MockObject\MockObject */
    private $pdo;

    /** @var ContactRepository */
    private $repository;

    protected function setUp(): void
    {
        $this->pdo = $this->createMock(PDO::class);
        $this->repository = new ContactRepository($this->pdo);
    }

    // ─── findFiltered ──────────────────────────────────────────────────

    public function testFindFilteredReturnsOnlyActiveContactsByDefault(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(1);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn([
            $this->sampleContactRow(['id' => 1, 'is_active' => 1]),
        ]);

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    // Verify the WHERE clause includes is_active filter
                    $this->assertStringContainsString('is_active', $sql);
                    return $countStmt;
                }
                return $dataStmt;
            });

        $result = $this->repository->findFiltered(['include_inactive' => false], 1, 15);

        $this->assertInstanceOf(PaginatedResult::class, $result);
        $this->assertCount(1, $result->data);
        $this->assertEquals(1, $result->pagination['total']);
        $this->assertEquals(1, $result->pagination['page']);
        $this->assertEquals(15, $result->pagination['per_page']);
    }

    public function testFindFilteredIncludesInactiveWhenFlagIsTrue(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(2);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn([
            $this->sampleContactRow(['id' => 1, 'is_active' => 1]),
            $this->sampleContactRow(['id' => 2, 'is_active' => 0]),
        ]);

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    // No is_active filter when include_inactive is true
                    $this->assertStringNotContainsString('is_active', $sql);
                    return $countStmt;
                }
                return $dataStmt;
            });

        $result = $this->repository->findFiltered(['include_inactive' => true], 1, 15);

        $this->assertCount(2, $result->data);
        $this->assertEquals(2, $result->pagination['total']);
    }

    public function testFindFilteredFiltersCustomerRole(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(1);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn([
            $this->sampleContactRow(['id' => 1, 'is_customer' => 1]),
        ]);

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    $this->assertStringContainsString('is_customer', $sql);
                    return $countStmt;
                }
                return $dataStmt;
            });

        $result = $this->repository->findFiltered(
            ['include_inactive' => false, 'role' => 'customer'],
            1,
            15
        );

        $this->assertCount(1, $result->data);
    }

    public function testFindFilteredFiltersSupplierRole(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(1);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn([
            $this->sampleContactRow(['id' => 1, 'is_supplier' => 1]),
        ]);

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    $this->assertStringContainsString('is_supplier', $sql);
                    return $countStmt;
                }
                return $dataStmt;
            });

        $result = $this->repository->findFiltered(
            ['include_inactive' => false, 'role' => 'supplier'],
            1,
            15
        );

        $this->assertCount(1, $result->data);
    }

    public function testFindFilteredRoleAllDoesNotFilterByRole(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(0);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn([]);

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    $this->assertStringNotContainsString('is_customer', $sql);
                    $this->assertStringNotContainsString('is_supplier', $sql);
                    return $countStmt;
                }
                return $dataStmt;
            });

        $this->repository->findFiltered(
            ['include_inactive' => true, 'role' => 'all'],
            1,
            15
        );
    }

    public function testFindFilteredSearchByName(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(1);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn([
            $this->sampleContactRow(['id' => 1, 'display_name' => 'John Doe']),
        ]);

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    $this->assertStringContainsString('display_name LIKE', $sql);
                    return $countStmt;
                }
                return $dataStmt;
            });

        $result = $this->repository->findFiltered(
            ['include_inactive' => false, 'search' => 'John'],
            1,
            15
        );

        $this->assertCount(1, $result->data);
    }

    public function testFindFilteredPaginationComputation(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(42);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn(
            array_fill(0, 15, $this->sampleContactRow())
        );

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    return $countStmt;
                }
                return $dataStmt;
            });

        $result = $this->repository->findFiltered(['include_inactive' => true], 2, 15);

        $this->assertEquals(2, $result->pagination['page']);
        $this->assertEquals(15, $result->pagination['per_page']);
        $this->assertEquals(42, $result->pagination['total']);
        $this->assertEquals(3, $result->pagination['total_pages']); // ceil(42/15) = 3
    }

    public function testFindFilteredReturnsEmptyResultWhenNoMatches(): void
    {
        $countStmt = $this->createMock(PDOStatement::class);
        $countStmt->method('execute');
        $countStmt->method('fetchColumn')->willReturn(0);

        $dataStmt = $this->createMock(PDOStatement::class);
        $dataStmt->method('bindValue');
        $dataStmt->method('execute');
        $dataStmt->method('fetchAll')->willReturn([]);

        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use ($countStmt, $dataStmt) {
                if (strpos($sql, 'COUNT(*)') !== false) {
                    return $countStmt;
                }
                return $dataStmt;
            });

        $result = $this->repository->findFiltered(['include_inactive' => false, 'search' => 'nonexistent'], 1, 15);

        $this->assertCount(0, $result->data);
        $this->assertEquals(0, $result->pagination['total']);
        $this->assertEquals(0, $result->pagination['total_pages']);
    }

    // ─── findById ──────────────────────────────────────────────────────

    public function testFindByIdReturnsContactWithAddressesAndContactPersons(): void
    {
        $contactStmt = $this->createMock(PDOStatement::class);
        $contactStmt->method('execute');
        $contactStmt->method('fetch')->willReturn(
            $this->sampleContactRow(['id' => 5, 'type' => 'business', 'name' => 'Acme Corp'])
        );

        $addrStmt = $this->createMock(PDOStatement::class);
        $addrStmt->method('execute');
        $addrStmt->method('fetchAll')->willReturn([
            $this->sampleAddressRow(['id' => 10, 'contact_id' => 5, 'is_primary' => 1]),
        ]);

        $cpStmt = $this->createMock(PDOStatement::class);
        $cpStmt->method('execute');
        $cpStmt->method('fetchAll')->willReturn([
            $this->sampleContactPersonRow(['id' => 20, 'contact_id' => 5, 'name' => 'Jane']),
        ]);

        $callIndex = 0;
        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use (&$callIndex, $contactStmt, $addrStmt, $cpStmt) {
                $callIndex++;
                if ($callIndex === 1) {
                    return $contactStmt; // SELECT * FROM contacts
                } elseif ($callIndex === 2) {
                    return $addrStmt;    // SELECT * FROM addresses
                }
                return $cpStmt;          // SELECT * FROM contact_persons
            });

        $contact = $this->repository->findById(5);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertEquals(5, $contact->id);
        $this->assertEquals('business', $contact->type);
        $this->assertCount(1, $contact->addresses);
        $this->assertInstanceOf(Address::class, $contact->addresses[0]);
        $this->assertTrue($contact->addresses[0]->is_primary);
        $this->assertCount(1, $contact->contactPersons);
        $this->assertInstanceOf(ContactPerson::class, $contact->contactPersons[0]);
        $this->assertEquals('Jane', $contact->contactPersons[0]->name);
    }

    public function testFindByIdReturnsNullWhenNotFound(): void
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->method('execute');
        $stmt->method('fetch')->willReturn(false);

        $this->pdo->method('prepare')->willReturn($stmt);

        $result = $this->repository->findById(999);

        $this->assertNull($result);
    }

    // ─── create ────────────────────────────────────────────────────────

    public function testCreateInsertsContactAndReturnsWithRelations(): void
    {
        $insertStmt = $this->createMock(PDOStatement::class);
        $insertStmt->method('execute')->willReturn(true);

        $addrInsertStmt = $this->createMock(PDOStatement::class);
        $addrInsertStmt->method('execute')->willReturn(true);

        $cpInsertStmt = $this->createMock(PDOStatement::class);
        $cpInsertStmt->method('execute')->willReturn(true);

        // findById stubs for the return value
        $contactStmt = $this->createMock(PDOStatement::class);
        $contactStmt->method('execute');
        $contactStmt->method('fetch')->willReturn(
            $this->sampleContactRow(['id' => 1, 'type' => 'business', 'name' => 'Acme'])
        );

        $addrStmt = $this->createMock(PDOStatement::class);
        $addrStmt->method('execute');
        $addrStmt->method('fetchAll')->willReturn([
            $this->sampleAddressRow(['id' => 1, 'contact_id' => 1]),
        ]);

        $cpStmt = $this->createMock(PDOStatement::class);
        $cpStmt->method('execute');
        $cpStmt->method('fetchAll')->willReturn([
            $this->sampleContactPersonRow(['id' => 1, 'contact_id' => 1]),
        ]);

        $this->pdo->expects($this->once())->method('beginTransaction');
        $this->pdo->expects($this->once())->method('commit');
        $this->pdo->expects($this->never())->method('rollBack');
        $this->pdo->method('lastInsertId')->willReturn('1');

        $callIndex = 0;
        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use (
                &$callIndex, $insertStmt, $addrInsertStmt, $cpInsertStmt,
                $contactStmt, $addrStmt, $cpStmt
            ) {
                $callIndex++;
                if ($callIndex === 1) return $insertStmt;       // INSERT contacts
                if ($callIndex === 2) return $addrInsertStmt;    // INSERT addresses
                if ($callIndex === 3) return $cpInsertStmt;      // INSERT contact_persons
                if ($callIndex === 4) return $contactStmt;       // findById: SELECT contacts
                if ($callIndex === 5) return $addrStmt;          // findById: SELECT addresses
                return $cpStmt;                                   // findById: SELECT contact_persons
            });

        $data = [
            'type'         => 'business',
            'name'         => 'Acme',
            'display_name' => 'Acme Corp',
            'is_customer'  => true,
            'is_supplier'  => false,
            'addresses'    => [
                ['address_line_1' => '123 Main', 'city' => 'Springfield', 'country' => 'US', 'is_primary' => true],
            ],
            'contact_persons' => [
                ['name' => 'Jane Smith', 'designation' => 'Manager'],
            ],
        ];

        $contact = $this->repository->create($data);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertEquals(1, $contact->id);
    }

    public function testCreateRollsBackOnException(): void
    {
        $insertStmt = $this->createMock(PDOStatement::class);
        $insertStmt->method('execute')->willThrowException(new \RuntimeException('DB error'));

        $this->pdo->expects($this->once())->method('beginTransaction');
        $this->pdo->expects($this->never())->method('commit');
        $this->pdo->expects($this->once())->method('rollBack');
        $this->pdo->method('prepare')->willReturn($insertStmt);

        $this->expectException(\RuntimeException::class);

        $this->repository->create([
            'type'         => 'individual',
            'first_name'   => 'John',
            'last_name'    => 'Doe',
            'display_name' => 'John Doe',
        ]);
    }

    // ─── update ────────────────────────────────────────────────────────

    public function testUpdateModifiesContactAndSyncsRelations(): void
    {
        $updateStmt = $this->createMock(PDOStatement::class);
        $updateStmt->method('execute')->willReturn(true);

        $deleteAddrStmt = $this->createMock(PDOStatement::class);
        $deleteAddrStmt->method('execute')->willReturn(true);

        $insertAddrStmt = $this->createMock(PDOStatement::class);
        $insertAddrStmt->method('execute')->willReturn(true);

        $deleteCpStmt = $this->createMock(PDOStatement::class);
        $deleteCpStmt->method('execute')->willReturn(true);

        // findById stubs
        $contactStmt = $this->createMock(PDOStatement::class);
        $contactStmt->method('execute');
        $contactStmt->method('fetch')->willReturn(
            $this->sampleContactRow(['id' => 1, 'display_name' => 'Updated Name'])
        );

        $addrStmt = $this->createMock(PDOStatement::class);
        $addrStmt->method('execute');
        $addrStmt->method('fetchAll')->willReturn([
            $this->sampleAddressRow(['id' => 2, 'contact_id' => 1]),
        ]);

        $cpStmt = $this->createMock(PDOStatement::class);
        $cpStmt->method('execute');
        $cpStmt->method('fetchAll')->willReturn([]);

        $this->pdo->expects($this->once())->method('beginTransaction');
        $this->pdo->expects($this->once())->method('commit');
        $this->pdo->expects($this->never())->method('rollBack');

        $callIndex = 0;
        $this->pdo->method('prepare')
            ->willReturnCallback(function ($sql) use (
                &$callIndex, $updateStmt, $deleteAddrStmt, $insertAddrStmt,
                $deleteCpStmt, $contactStmt, $addrStmt, $cpStmt
            ) {
                $callIndex++;
                if ($callIndex === 1) return $updateStmt;       // UPDATE contacts
                if ($callIndex === 2) return $deleteAddrStmt;    // DELETE addresses
                if ($callIndex === 3) return $insertAddrStmt;    // INSERT addresses
                if ($callIndex === 4) return $deleteCpStmt;      // DELETE contact_persons
                if ($callIndex === 5) return $contactStmt;       // findById: SELECT contacts
                if ($callIndex === 6) return $addrStmt;          // findById: SELECT addresses
                return $cpStmt;                                   // findById: SELECT contact_persons
            });

        $contact = $this->repository->update(1, [
            'display_name'    => 'Updated Name',
            'addresses'       => [
                ['address_line_1' => '456 Oak', 'city' => 'Portland', 'country' => 'US', 'is_primary' => true],
            ],
            'contact_persons' => [],
        ]);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertEquals('Updated Name', $contact->display_name);
    }

    public function testUpdateRollsBackOnException(): void
    {
        $updateStmt = $this->createMock(PDOStatement::class);
        $updateStmt->method('execute')->willThrowException(new \RuntimeException('DB error'));

        $this->pdo->expects($this->once())->method('beginTransaction');
        $this->pdo->expects($this->never())->method('commit');
        $this->pdo->expects($this->once())->method('rollBack');
        $this->pdo->method('prepare')->willReturn($updateStmt);

        $this->expectException(\RuntimeException::class);

        $this->repository->update(1, ['display_name' => 'Fail']);
    }

    // ─── softDelete ────────────────────────────────────────────────────

    public function testSoftDeleteSetsIsActiveFalse(): void
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->expects($this->once())
            ->method('execute')
            ->with($this->callback(function ($params) {
                return $params['id'] === 5 && isset($params['updated_at']);
            }))
            ->willReturn(true);

        $this->pdo->method('prepare')
            ->with($this->callback(function ($sql) {
                return strpos($sql, 'is_active = 0') !== false;
            }))
            ->willReturn($stmt);

        $this->repository->softDelete(5);
    }

    // ─── hasLinkedTransactions ──────────────────────────────────────────

    public function testHasLinkedTransactionsReturnsFalseAsPlaceholder(): void
    {
        // Placeholder: always returns false until transaction tables exist
        $this->assertFalse($this->repository->hasLinkedTransactions(1));
        $this->assertFalse($this->repository->hasLinkedTransactions(999));
    }

    // ─── PaginatedResult model ─────────────────────────────────────────

    public function testPaginatedResultComputesTotalPagesCorrectly(): void
    {
        $result = new PaginatedResult([], 1, 15, 0);
        $this->assertEquals(0, $result->pagination['total_pages']);

        $result = new PaginatedResult([], 1, 15, 1);
        $this->assertEquals(1, $result->pagination['total_pages']);

        $result = new PaginatedResult([], 1, 15, 15);
        $this->assertEquals(1, $result->pagination['total_pages']);

        $result = new PaginatedResult([], 1, 15, 16);
        $this->assertEquals(2, $result->pagination['total_pages']);

        $result = new PaginatedResult([], 1, 15, 45);
        $this->assertEquals(3, $result->pagination['total_pages']);
    }

    // ─── Hydration ─────────────────────────────────────────────────────

    public function testFindByIdHydratesContactFieldsCorrectly(): void
    {
        $row = $this->sampleContactRow([
            'id'                => 7,
            'type'              => 'individual',
            'first_name'        => 'Alice',
            'last_name'         => 'Smith',
            'display_name'      => 'Alice Smith',
            'email'             => 'alice@example.com',
            'is_customer'       => 1,
            'is_supplier'       => 0,
            'send_e_transaction' => 1,
            'is_active'         => 1,
        ]);

        $contactStmt = $this->createMock(PDOStatement::class);
        $contactStmt->method('execute');
        $contactStmt->method('fetch')->willReturn($row);

        $emptyStmt = $this->createMock(PDOStatement::class);
        $emptyStmt->method('execute');
        $emptyStmt->method('fetchAll')->willReturn([]);

        $callIndex = 0;
        $this->pdo->method('prepare')
            ->willReturnCallback(function () use (&$callIndex, $contactStmt, $emptyStmt) {
                $callIndex++;
                return $callIndex === 1 ? $contactStmt : $emptyStmt;
            });

        $contact = $this->repository->findById(7);

        $this->assertEquals(7, $contact->id);
        $this->assertEquals('individual', $contact->type);
        $this->assertEquals('Alice', $contact->first_name);
        $this->assertEquals('Smith', $contact->last_name);
        $this->assertEquals('Alice Smith', $contact->display_name);
        $this->assertEquals('alice@example.com', $contact->email);
        $this->assertTrue($contact->is_customer);
        $this->assertFalse($contact->is_supplier);
        $this->assertTrue($contact->send_e_transaction);
        $this->assertTrue($contact->is_active);
    }

    // ─── Helpers ───────────────────────────────────────────────────────

    private function sampleContactRow(array $overrides = []): array
    {
        return array_merge([
            'id'                => 1,
            'type'              => 'individual',
            'first_name'        => 'John',
            'last_name'         => 'Doe',
            'name'              => null,
            'display_name'      => 'John Doe',
            'email'             => 'john@example.com',
            'phone'             => '+1234567890',
            'website'           => null,
            'is_customer'       => 1,
            'is_supplier'       => 0,
            'send_e_transaction' => 0,
            'is_active'         => 1,
            'connect_status'    => null,
            'created_at'        => '2024-01-01 00:00:00',
            'updated_at'        => '2024-01-01 00:00:00',
        ], $overrides);
    }

    private function sampleAddressRow(array $overrides = []): array
    {
        return array_merge([
            'id'             => 1,
            'contact_id'     => 1,
            'address_line_1' => '123 Main St',
            'address_line_2' => null,
            'city'           => 'Springfield',
            'state'          => 'IL',
            'postal_code'    => '62701',
            'country'        => 'US',
            'is_primary'     => 1,
            'created_at'     => '2024-01-01 00:00:00',
            'updated_at'     => '2024-01-01 00:00:00',
        ], $overrides);
    }

    private function sampleContactPersonRow(array $overrides = []): array
    {
        return array_merge([
            'id'          => 1,
            'contact_id'  => 1,
            'name'        => 'Jane Smith',
            'designation' => 'Manager',
            'email'       => 'jane@example.com',
            'phone'       => '+0987654321',
            'created_at'  => '2024-01-01 00:00:00',
            'updated_at'  => '2024-01-01 00:00:00',
        ], $overrides);
    }
}
