<?php

namespace Tests\Unit\Controllers;

use App\Controllers\ContactController;
use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Http\Response;
use App\Models\Address;
use App\Models\Contact;
use App\Models\ContactPerson;
use App\Models\PaginatedResult;
use App\Models\PdfExportOptions;
use App\Services\ContactService;
use App\Services\PdfExportService;
use PHPUnit\Framework\TestCase;

class ContactControllerTest extends TestCase
{
    /** @var ContactService|\PHPUnit\Framework\MockObject\MockObject */
    private $service;

    /** @var ContactController */
    private $controller;

    protected function setUp(): void
    {
        $this->service = $this->createMock(ContactService::class);
        $this->controller = new ContactController($this->service);
    }

    // ─── index action ──────────────────────────────────────────────────

    public function testIndexReturns200WithPaginatedContacts(): void
    {
        $contact = $this->makeContact(['id' => 1, 'display_name' => 'John Doe']);
        $paginated = new PaginatedResult([$contact], 1, 15, 1);

        $this->service->expects($this->once())
            ->method('getFilteredContacts')
            ->with(
                ['include_inactive' => false, 'role' => 'all', 'search' => null],
                1,
                15
            )
            ->willReturn($paginated);

        $request = new Request();
        $response = $this->controller->index($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(200, $response->getStatusCode());

        $data = $response->getData();
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('pagination', $data);
        $this->assertCount(1, $data['data']);
        $this->assertEquals('John Doe', $data['data'][0]['display_name']);
        $this->assertEquals(1, $data['pagination']['page']);
        $this->assertEquals(15, $data['pagination']['per_page']);
        $this->assertEquals(1, $data['pagination']['total']);
    }

    public function testIndexParsesQueryParameters(): void
    {
        $paginated = new PaginatedResult([], 2, 10, 0);

        $this->service->expects($this->once())
            ->method('getFilteredContacts')
            ->with(
                ['include_inactive' => true, 'role' => 'customer', 'search' => 'John'],
                2,
                10
            )
            ->willReturn($paginated);

        $request = new Request([
            'page'             => '2',
            'per_page'         => '10',
            'include_inactive' => 'true',
            'role'             => 'customer',
            'search'           => 'John',
        ]);

        $response = $this->controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals(2, $data['pagination']['page']);
        $this->assertEquals(10, $data['pagination']['per_page']);
    }

    public function testIndexDefaultsPageTo1AndPerPageTo15(): void
    {
        $paginated = new PaginatedResult([], 1, 15, 0);

        $this->service->expects($this->once())
            ->method('getFilteredContacts')
            ->with(
                $this->anything(),
                1,
                15
            )
            ->willReturn($paginated);

        $request = new Request();
        $response = $this->controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testIndexReturnsEmptyDataWhenNoContacts(): void
    {
        $paginated = new PaginatedResult([], 1, 15, 0);

        $this->service->method('getFilteredContacts')->willReturn($paginated);

        $request = new Request();
        $response = $this->controller->index($request);

        $data = $response->getData();
        $this->assertCount(0, $data['data']);
        $this->assertEquals(0, $data['pagination']['total']);
    }

    public function testIndexReturns500OnUnexpectedError(): void
    {
        $this->service->method('getFilteredContacts')
            ->willThrowException(new \RuntimeException('DB error'));

        $request = new Request();
        $response = $this->controller->index($request);

        $this->assertEquals(500, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('INTERNAL_ERROR', $data['error']);
    }

    public function testIndexParsesIncludeInactiveVariants(): void
    {
        $paginated = new PaginatedResult([], 1, 15, 0);

        // Test '1' as truthy
        $this->service->expects($this->once())
            ->method('getFilteredContacts')
            ->with(
                $this->callback(function ($filters) {
                    return $filters['include_inactive'] === true;
                }),
                $this->anything(),
                $this->anything()
            )
            ->willReturn($paginated);

        $request = new Request(['include_inactive' => '1']);
        $this->controller->index($request);
    }

    public function testIndexContactSummaryDoesNotIncludeAddresses(): void
    {
        $contact = $this->makeContact(['id' => 1]);
        $contact->addresses = [$this->makeAddress()];
        $paginated = new PaginatedResult([$contact], 1, 15, 1);

        $this->service->method('getFilteredContacts')->willReturn($paginated);

        $request = new Request();
        $response = $this->controller->index($request);

        $data = $response->getData();
        $this->assertArrayNotHasKey('addresses', $data['data'][0]);
        $this->assertArrayNotHasKey('contact_persons', $data['data'][0]);
    }

    // ─── show action ───────────────────────────────────────────────────

    public function testShowReturns200WithContactDetail(): void
    {
        $contact = $this->makeContact(['id' => 5]);
        $contact->addresses = [$this->makeAddress(['id' => 10, 'contact_id' => 5])];
        $contact->contactPersons = [$this->makeContactPerson(['id' => 20, 'contact_id' => 5])];

        $this->service->expects($this->once())
            ->method('getContactById')
            ->with(5)
            ->willReturn($contact);

        $response = $this->controller->show(5);

        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->getData();
        $this->assertArrayHasKey('data', $data);
        $this->assertEquals(5, $data['data']['id']);
        $this->assertCount(1, $data['data']['addresses']);
        $this->assertCount(1, $data['data']['contact_persons']);
        $this->assertEquals(10, $data['data']['addresses'][0]['id']);
        $this->assertEquals(20, $data['data']['contact_persons'][0]['id']);
    }

    public function testShowReturns404WhenContactNotFound(): void
    {
        $this->service->method('getContactById')
            ->willThrowException(new NotFoundException('Contact with ID 99 not found.'));

        $response = $this->controller->show(99);

        $this->assertEquals(404, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('CONTACT_NOT_FOUND', $data['error']);
        $this->assertStringContainsString('99', $data['message']);
    }

    public function testShowReturns500OnUnexpectedError(): void
    {
        $this->service->method('getContactById')
            ->willThrowException(new \RuntimeException('DB error'));

        $response = $this->controller->show(1);

        $this->assertEquals(500, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('INTERNAL_ERROR', $data['error']);
    }

    public function testShowIncludesAllDetailFields(): void
    {
        $contact = $this->makeContact([
            'id'                 => 1,
            'type'               => 'business',
            'name'               => 'Acme Corp',
            'display_name'       => 'Acme Corp',
            'email'              => 'info@acme.com',
            'phone'              => '+1234567890',
            'website'            => 'https://acme.com',
            'is_customer'        => true,
            'is_supplier'        => false,
            'send_e_transaction' => true,
        ]);

        $this->service->method('getContactById')->willReturn($contact);

        $response = $this->controller->show(1);
        $data = $response->getData()['data'];

        $this->assertEquals('business', $data['type']);
        $this->assertEquals('Acme Corp', $data['name']);
        $this->assertEquals('info@acme.com', $data['email']);
        $this->assertEquals('+1234567890', $data['phone']);
        $this->assertEquals('https://acme.com', $data['website']);
        $this->assertTrue($data['is_customer']);
        $this->assertFalse($data['is_supplier']);
        $this->assertTrue($data['send_e_transaction']);
        $this->assertArrayHasKey('created_at', $data);
        $this->assertArrayHasKey('updated_at', $data);
    }

    // ─── store action ──────────────────────────────────────────────────

    public function testStoreReturns201WithCreatedContact(): void
    {
        $contact = $this->makeContact(['id' => 10, 'display_name' => 'Jane Smith']);

        $this->service->expects($this->once())
            ->method('createContact')
            ->willReturn($contact);

        $request = new Request([], [
            'type'       => 'individual',
            'first_name' => 'Jane',
            'last_name'  => 'Smith',
        ]);

        $response = $this->controller->store($request);

        $this->assertEquals(201, $response->getStatusCode());
        $data = $response->getData();
        $this->assertArrayHasKey('data', $data);
        $this->assertEquals(10, $data['data']['id']);
    }

    public function testStorePassesRequestBodyToService(): void
    {
        $inputData = [
            'type'       => 'business',
            'name'       => 'Acme Corp',
            'email'      => 'info@acme.com',
            'is_customer' => true,
        ];

        $this->service->expects($this->once())
            ->method('createContact')
            ->with($inputData)
            ->willReturn($this->makeContact());

        $request = new Request([], $inputData);
        $this->controller->store($request);
    }

    public function testStoreReturns422OnValidationError(): void
    {
        $errors = ['first_name' => ['First name is required.']];
        $this->service->method('createContact')
            ->willThrowException(new ValidationException($errors));

        $request = new Request([], ['type' => 'individual']);
        $response = $this->controller->store($request);

        $this->assertEquals(422, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('VALIDATION_ERROR', $data['error']);
        $this->assertEquals('Validation failed.', $data['message']);
        $this->assertArrayHasKey('details', $data);
        $this->assertArrayHasKey('first_name', $data['details']);
    }

    public function testStoreReturns500OnUnexpectedError(): void
    {
        $this->service->method('createContact')
            ->willThrowException(new \RuntimeException('DB error'));

        $request = new Request([], ['type' => 'individual']);
        $response = $this->controller->store($request);

        $this->assertEquals(500, $response->getStatusCode());
    }

    // ─── update action ─────────────────────────────────────────────────

    public function testUpdateReturns200WithUpdatedContact(): void
    {
        $contact = $this->makeContact(['id' => 5, 'display_name' => 'Updated Name']);

        $this->service->expects($this->once())
            ->method('updateContact')
            ->with(5, $this->anything())
            ->willReturn($contact);

        $request = new Request([], ['first_name' => 'Updated', 'last_name' => 'Name']);
        $response = $this->controller->update($request, 5);

        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals(5, $data['data']['id']);
        $this->assertEquals('Updated Name', $data['data']['display_name']);
    }

    public function testUpdateReturns404WhenContactNotFound(): void
    {
        $this->service->method('updateContact')
            ->willThrowException(new NotFoundException('Contact with ID 99 not found.'));

        $request = new Request([], ['first_name' => 'Test']);
        $response = $this->controller->update($request, 99);

        $this->assertEquals(404, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('CONTACT_NOT_FOUND', $data['error']);
    }

    public function testUpdateReturns422OnValidationError(): void
    {
        $errors = ['email' => ['Invalid email format.']];
        $this->service->method('updateContact')
            ->willThrowException(new ValidationException($errors));

        $request = new Request([], ['email' => 'bad-email']);
        $response = $this->controller->update($request, 1);

        $this->assertEquals(422, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('VALIDATION_ERROR', $data['error']);
        $this->assertArrayHasKey('email', $data['details']);
    }

    public function testUpdateReturns500OnUnexpectedError(): void
    {
        $this->service->method('updateContact')
            ->willThrowException(new \RuntimeException('DB error'));

        $request = new Request([], ['first_name' => 'Test']);
        $response = $this->controller->update($request, 1);

        $this->assertEquals(500, $response->getStatusCode());
    }

    public function testUpdatePassesIdAndBodyToService(): void
    {
        $inputData = ['first_name' => 'Updated', 'last_name' => 'Name'];

        $this->service->expects($this->once())
            ->method('updateContact')
            ->with(7, $inputData)
            ->willReturn($this->makeContact());

        $request = new Request([], $inputData);
        $this->controller->update($request, 7);
    }

    // ─── destroy action ────────────────────────────────────────────────

    public function testDestroyReturns204OnSuccess(): void
    {
        $this->service->expects($this->once())
            ->method('softDeleteContact')
            ->with(5);

        $response = $this->controller->destroy(5);

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertNull($response->getData());
    }

    public function testDestroyReturns404WhenContactNotFound(): void
    {
        $this->service->method('softDeleteContact')
            ->willThrowException(new NotFoundException('Contact with ID 99 not found.'));

        $response = $this->controller->destroy(99);

        $this->assertEquals(404, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('CONTACT_NOT_FOUND', $data['error']);
    }

    public function testDestroyReturns409WhenLinkedToTransactions(): void
    {
        $this->service->method('softDeleteContact')
            ->willThrowException(new BusinessException('Cannot delete contact because it is linked to existing transactions.'));

        $response = $this->controller->destroy(1);

        $this->assertEquals(409, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('CONTACT_LINKED_TO_TRANSACTIONS', $data['error']);
        $this->assertStringContainsString('linked to existing transactions', $data['message']);
    }

    public function testDestroyReturns500OnUnexpectedError(): void
    {
        $this->service->method('softDeleteContact')
            ->willThrowException(new \RuntimeException('DB error'));

        $response = $this->controller->destroy(1);

        $this->assertEquals(500, $response->getStatusCode());
    }

    // ─── checkTransactionLinks action ──────────────────────────────────

    public function testCheckTransactionLinksReturnsLinkedTrue(): void
    {
        $this->service->expects($this->once())
            ->method('hasTransactionLinks')
            ->with(5)
            ->willReturn(true);

        $response = $this->controller->checkTransactionLinks(5);

        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->getData();
        $this->assertArrayHasKey('linked', $data);
        $this->assertTrue($data['linked']);
    }

    public function testCheckTransactionLinksReturnsLinkedFalse(): void
    {
        $this->service->method('hasTransactionLinks')
            ->with(3)
            ->willReturn(false);

        $response = $this->controller->checkTransactionLinks(3);

        $this->assertEquals(200, $response->getStatusCode());
        $data = $response->getData();
        $this->assertFalse($data['linked']);
    }

    public function testCheckTransactionLinksReturns500OnUnexpectedError(): void
    {
        $this->service->method('hasTransactionLinks')
            ->willThrowException(new \RuntimeException('DB error'));

        $response = $this->controller->checkTransactionLinks(1);

        $this->assertEquals(500, $response->getStatusCode());
    }

    // ─── Response format verification ──────────────────────────────────

    public function testJsonResponseHasCorrectContentTypeHeader(): void
    {
        $paginated = new PaginatedResult([], 1, 15, 0);
        $this->service->method('getFilteredContacts')->willReturn($paginated);

        $request = new Request();
        $response = $this->controller->index($request);

        $headers = $response->getHeaders();
        $this->assertArrayHasKey('Content-Type', $headers);
        $this->assertEquals('application/json', $headers['Content-Type']);
    }

    public function testPaginationResponseFormat(): void
    {
        $contacts = [
            $this->makeContact(['id' => 1]),
            $this->makeContact(['id' => 2]),
        ];
        $paginated = new PaginatedResult($contacts, 2, 15, 42);

        $this->service->method('getFilteredContacts')->willReturn($paginated);

        $request = new Request(['page' => '2']);
        $response = $this->controller->index($request);

        $data = $response->getData();
        $pagination = $data['pagination'];
        $this->assertEquals(2, $pagination['page']);
        $this->assertEquals(15, $pagination['per_page']);
        $this->assertEquals(42, $pagination['total']);
        $this->assertEquals(3, $pagination['total_pages']);
    }

    public function testErrorResponseFormat(): void
    {
        $this->service->method('getContactById')
            ->willThrowException(new NotFoundException('Contact with ID 1 not found.'));

        $response = $this->controller->show(1);

        $data = $response->getData();
        $this->assertArrayHasKey('error', $data);
        $this->assertArrayHasKey('message', $data);
        $this->assertIsString($data['error']);
        $this->assertIsString($data['message']);
    }

    public function testValidationErrorResponseIncludesDetails(): void
    {
        $errors = [
            'first_name' => ['First name is required.'],
            'email'      => ['Invalid email format.', 'Email is required when Send eTransaction is enabled.'],
        ];
        $this->service->method('createContact')
            ->willThrowException(new ValidationException($errors));

        $request = new Request([], ['type' => 'individual']);
        $response = $this->controller->store($request);

        $data = $response->getData();
        $this->assertEquals('VALIDATION_ERROR', $data['error']);
        $this->assertArrayHasKey('details', $data);
        $this->assertCount(1, $data['details']['first_name']);
        $this->assertCount(2, $data['details']['email']);
    }

    // ─── exportPdf action ─────────────────────────────────────────────

    public function testExportPdfReturns200WithPdfResponse(): void
    {
        $pdfService = $this->createMock(PdfExportService::class);
        $controller = new ContactController($this->service, $pdfService);

        $contact = $this->makeContact(['display_name' => 'John Doe']);
        $paginated = new PaginatedResult([$contact], 1, PHP_INT_MAX, 1);

        $this->service->method('getFilteredContacts')->willReturn($paginated);
        $pdfService->expects($this->once())
            ->method('generateContactsPdf')
            ->willReturn('%PDF-fake-content');

        $request = new Request(['scope' => 'filtered', 'content' => 'grid-only']);
        $response = $controller->exportPdf($request);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('%PDF-fake-content', $response->getBody());
        $this->assertEquals('application/pdf', $response->getHeaders()['Content-Type']);
        $this->assertStringContainsString('contacts.pdf', $response->getHeaders()['Content-Disposition']);
    }

    public function testExportPdfDefaultsToFilteredAndGridOnly(): void
    {
        $pdfService = $this->createMock(PdfExportService::class);
        $controller = new ContactController($this->service, $pdfService);

        $paginated = new PaginatedResult([], 1, PHP_INT_MAX, 0);
        $this->service->method('getFilteredContacts')->willReturn($paginated);

        $capturedOptions = null;
        $pdfService->method('generateContactsPdf')
            ->willReturnCallback(function ($contacts, $options) use (&$capturedOptions) {
                $capturedOptions = $options;
                return '%PDF-content';
            });

        $request = new Request();
        $controller->exportPdf($request);

        $this->assertInstanceOf(PdfExportOptions::class, $capturedOptions);
        $this->assertEquals('filtered', $capturedOptions->scope);
        $this->assertEquals('grid-only', $capturedOptions->content);
    }

    public function testExportPdfAllScopeIgnoresFilters(): void
    {
        $pdfService = $this->createMock(PdfExportService::class);
        $controller = new ContactController($this->service, $pdfService);

        $capturedFilters = null;
        $this->service->method('getFilteredContacts')
            ->willReturnCallback(function ($filters) use (&$capturedFilters) {
                $capturedFilters = $filters;
                return new PaginatedResult([], 1, PHP_INT_MAX, 0);
            });

        $pdfService->method('generateContactsPdf')->willReturn('%PDF-content');

        $request = new Request(['scope' => 'all', 'role' => 'customer', 'search' => 'test']);
        $controller->exportPdf($request);

        $this->assertTrue($capturedFilters['include_inactive']);
        $this->assertEquals('all', $capturedFilters['role']);
        $this->assertNull($capturedFilters['search']);
    }

    public function testExportPdfFilteredScopeUsesQueryFilters(): void
    {
        $pdfService = $this->createMock(PdfExportService::class);
        $controller = new ContactController($this->service, $pdfService);

        $capturedFilters = null;
        $this->service->method('getFilteredContacts')
            ->willReturnCallback(function ($filters) use (&$capturedFilters) {
                $capturedFilters = $filters;
                return new PaginatedResult([], 1, PHP_INT_MAX, 0);
            });

        $pdfService->method('generateContactsPdf')->willReturn('%PDF-content');

        $request = new Request(['scope' => 'filtered', 'role' => 'supplier', 'search' => 'acme', 'include_inactive' => 'true']);
        $controller->exportPdf($request);

        $this->assertTrue($capturedFilters['include_inactive']);
        $this->assertEquals('supplier', $capturedFilters['role']);
        $this->assertEquals('acme', $capturedFilters['search']);
    }

    public function testExportPdfReturns500OnPdfGenerationFailure(): void
    {
        $pdfService = $this->createMock(PdfExportService::class);
        $controller = new ContactController($this->service, $pdfService);

        $paginated = new PaginatedResult([], 1, PHP_INT_MAX, 0);
        $this->service->method('getFilteredContacts')->willReturn($paginated);

        $pdfService->method('generateContactsPdf')
            ->willThrowException(new \RuntimeException('PDF generation failed'));

        $request = new Request(['scope' => 'filtered']);
        $response = $controller->exportPdf($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('PDF_GENERATION_FAILED', $data['error']);
    }

    public function testExportPdfReturns500OnUnexpectedError(): void
    {
        $pdfService = $this->createMock(PdfExportService::class);
        $controller = new ContactController($this->service, $pdfService);

        $this->service->method('getFilteredContacts')
            ->willThrowException(new \Exception('Database error'));

        $request = new Request(['scope' => 'filtered']);
        $response = $controller->exportPdf($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());
        $data = $response->getData();
        $this->assertEquals('INTERNAL_ERROR', $data['error']);
    }

    public function testExportPdfPassesGridWithDetailsOption(): void
    {
        $pdfService = $this->createMock(PdfExportService::class);
        $controller = new ContactController($this->service, $pdfService);

        $paginated = new PaginatedResult([], 1, PHP_INT_MAX, 0);
        $this->service->method('getFilteredContacts')->willReturn($paginated);

        $capturedOptions = null;
        $pdfService->method('generateContactsPdf')
            ->willReturnCallback(function ($contacts, $options) use (&$capturedOptions) {
                $capturedOptions = $options;
                return '%PDF-content';
            });

        $request = new Request(['scope' => 'all', 'content' => 'grid-with-details']);
        $controller->exportPdf($request);

        $this->assertEquals('grid-with-details', $capturedOptions->content);
        $this->assertEquals('all', $capturedOptions->scope);
    }

    // ─── Helpers ───────────────────────────────────────────────────────

    private function makeContact(array $overrides = []): Contact
    {
        $contact = new Contact();
        $contact->id                 = isset($overrides['id']) ? $overrides['id'] : 1;
        $contact->type               = isset($overrides['type']) ? $overrides['type'] : 'individual';
        $contact->first_name         = isset($overrides['first_name']) ? $overrides['first_name'] : 'John';
        $contact->last_name          = isset($overrides['last_name']) ? $overrides['last_name'] : 'Doe';
        $contact->name               = isset($overrides['name']) ? $overrides['name'] : null;
        $contact->display_name       = isset($overrides['display_name']) ? $overrides['display_name'] : 'John Doe';
        $contact->email              = isset($overrides['email']) ? $overrides['email'] : null;
        $contact->phone              = isset($overrides['phone']) ? $overrides['phone'] : null;
        $contact->website            = isset($overrides['website']) ? $overrides['website'] : null;
        $contact->is_customer        = isset($overrides['is_customer']) ? $overrides['is_customer'] : false;
        $contact->is_supplier        = isset($overrides['is_supplier']) ? $overrides['is_supplier'] : false;
        $contact->send_e_transaction = isset($overrides['send_e_transaction']) ? $overrides['send_e_transaction'] : false;
        $contact->is_active          = isset($overrides['is_active']) ? $overrides['is_active'] : true;
        $contact->connect_status     = isset($overrides['connect_status']) ? $overrides['connect_status'] : null;
        $contact->created_at         = '2024-01-01 00:00:00';
        $contact->updated_at         = '2024-01-01 00:00:00';
        $contact->addresses          = [];
        $contact->contactPersons     = [];

        return $contact;
    }

    private function makeAddress(array $overrides = []): Address
    {
        $address = new Address();
        $address->id             = isset($overrides['id']) ? $overrides['id'] : 1;
        $address->contact_id     = isset($overrides['contact_id']) ? $overrides['contact_id'] : 1;
        $address->address_line_1 = isset($overrides['address_line_1']) ? $overrides['address_line_1'] : '123 Main St';
        $address->address_line_2 = isset($overrides['address_line_2']) ? $overrides['address_line_2'] : null;
        $address->city           = isset($overrides['city']) ? $overrides['city'] : 'Springfield';
        $address->state          = isset($overrides['state']) ? $overrides['state'] : 'IL';
        $address->postal_code    = isset($overrides['postal_code']) ? $overrides['postal_code'] : '62701';
        $address->country        = isset($overrides['country']) ? $overrides['country'] : 'US';
        $address->is_primary     = isset($overrides['is_primary']) ? $overrides['is_primary'] : true;
        $address->created_at     = '2024-01-01 00:00:00';
        $address->updated_at     = '2024-01-01 00:00:00';

        return $address;
    }

    private function makeContactPerson(array $overrides = []): ContactPerson
    {
        $cp = new ContactPerson();
        $cp->id          = isset($overrides['id']) ? $overrides['id'] : 1;
        $cp->contact_id  = isset($overrides['contact_id']) ? $overrides['contact_id'] : 1;
        $cp->name        = isset($overrides['name']) ? $overrides['name'] : 'Jane Smith';
        $cp->designation = isset($overrides['designation']) ? $overrides['designation'] : 'Manager';
        $cp->email       = isset($overrides['email']) ? $overrides['email'] : 'jane@example.com';
        $cp->phone       = isset($overrides['phone']) ? $overrides['phone'] : '+1234567890';
        $cp->created_at  = '2024-01-01 00:00:00';
        $cp->updated_at  = '2024-01-01 00:00:00';

        return $cp;
    }
}
