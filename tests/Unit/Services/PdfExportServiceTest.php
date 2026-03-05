<?php

namespace Tests\Unit\Services;

use App\Models\Address;
use App\Models\Contact;
use App\Models\ContactPerson;
use App\Models\PdfExportOptions;
use App\Services\PdfExportService;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for PdfExportService.
 *
 * TCPDF compresses content streams with FlateDecode, so raw PDF binary
 * cannot be searched for text directly. These tests verify:
 * - PDF validity (starts with %PDF)
 * - Non-empty output
 * - Correct structure by extracting text from decompressed streams
 */
class PdfExportServiceTest extends TestCase
{
    /** @var PdfExportService */
    private $service;

    /** @var bool */
    private static $tcpdfAvailable;

    public static function setUpBeforeClass(): void
    {
        self::$tcpdfAvailable = class_exists(\TCPDF::class);
    }

    protected function setUp(): void
    {
        if (!self::$tcpdfAvailable) {
            $this->markTestSkipped('TCPDF is not installed.');
        }
        $this->service = new PdfExportService();
    }

    /**
     * Extract readable text from a PDF binary by decompressing FlateDecode streams.
     */
    private function extractPdfText(string $pdf): string
    {
        $text = '';

        // Try to decompress FlateDecode streams
        if (preg_match_all('/stream\r?\n(.+?)\r?\nendstream/s', $pdf, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded !== false) {
                    $text .= $decoded . ' ';
                }
            }
        }

        // Also include any uncompressed text in the PDF
        $text .= $pdf;

        return $text;
    }

    // ─── Grid-Only Tests ───────────────────────────────────────────────

    public function testGeneratesPdfWithGridOnlyContent(): void
    {
        $contacts = [$this->makeContact(['display_name' => 'John Doe', 'type' => 'individual'])];
        $options = new PdfExportOptions('filtered', 'grid-only');

        $pdf = $this->service->generateContactsPdf($contacts, $options);

        $this->assertNotEmpty($pdf, 'PDF output must not be empty');
        $this->assertStringStartsWith('%PDF', $pdf, 'Output must be a valid PDF');
    }

    public function testGridOnlyPdfContainsContactDisplayNames(): void
    {
        $contacts = [
            $this->makeContact(['display_name' => 'Alice Smith', 'type' => 'individual']),
            $this->makeContact(['display_name' => 'Bob Corp', 'type' => 'business']),
        ];
        $options = new PdfExportOptions('filtered', 'grid-only');

        $pdf = $this->service->generateContactsPdf($contacts, $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('Alice Smith', $text);
        $this->assertStringContainsString('Bob Corp', $text);
    }

    public function testGridOnlyPdfContainsColumnHeaders(): void
    {
        $contacts = [$this->makeContact()];
        $options = new PdfExportOptions('filtered', 'grid-only');

        $pdf = $this->service->generateContactsPdf($contacts, $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('Type', $text);
        $this->assertStringContainsString('Name', $text);
        $this->assertStringContainsString('Customer', $text);
        $this->assertStringContainsString('Supplier', $text);
    }

    public function testGridOnlyPdfShowsCustomerSupplierStatus(): void
    {
        $contacts = [
            $this->makeContact(['display_name' => 'Cust Only', 'is_customer' => true, 'is_supplier' => false]),
        ];
        $options = new PdfExportOptions('filtered', 'grid-only');

        $pdf = $this->service->generateContactsPdf($contacts, $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('Yes', $text);
        $this->assertStringContainsString('No', $text);
    }

    // ─── Grid-With-Details Tests ───────────────────────────────────────

    public function testGridWithDetailsPdfContainsAddresses(): void
    {
        $contact = $this->makeContact(['display_name' => 'Jane Doe']);
        $address = new Address();
        $address->id = 1;
        $address->address_line_1 = '123 Main St';
        $address->address_line_2 = 'Suite 100';
        $address->city = 'Springfield';
        $address->state = 'IL';
        $address->postal_code = '62701';
        $address->country = 'US';
        $address->is_primary = true;
        $contact->addresses = [$address];

        $options = new PdfExportOptions('filtered', 'grid-with-details');

        $pdf = $this->service->generateContactsPdf([$contact], $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('123 Main St', $text);
        $this->assertStringContainsString('Springfield', $text);
        $this->assertStringContainsString('Primary', $text);
    }

    public function testGridWithDetailsPdfContainsContactPersons(): void
    {
        $contact = $this->makeContact(['display_name' => 'Acme Corp', 'type' => 'business']);
        $cp = new ContactPerson();
        $cp->id = 1;
        $cp->name = 'Jane Smith';
        $cp->designation = 'Manager';
        $cp->email = 'jane@acme.com';
        $cp->phone = '+1234567890';
        $contact->contactPersons = [$cp];

        $options = new PdfExportOptions('filtered', 'grid-with-details');

        $pdf = $this->service->generateContactsPdf([$contact], $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('Jane Smith', $text);
        $this->assertStringContainsString('Manager', $text);
    }

    public function testGridWithDetailsIncludesDetailsHeader(): void
    {
        $contact = $this->makeContact(['display_name' => 'Test Contact']);
        $options = new PdfExportOptions('filtered', 'grid-with-details');

        $pdf = $this->service->generateContactsPdf([$contact], $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('Details', $text);
    }

    // ─── Scope Tests ───────────────────────────────────────────────────

    public function testFilteredScopePdfShowsFilteredTitle(): void
    {
        $contacts = [$this->makeContact()];
        $options = new PdfExportOptions('filtered', 'grid-only');

        $pdf = $this->service->generateContactsPdf($contacts, $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('Filtered Contacts', $text);
    }

    public function testAllScopePdfShowsAllTitle(): void
    {
        $contacts = [$this->makeContact()];
        $options = new PdfExportOptions('all', 'grid-only');

        $pdf = $this->service->generateContactsPdf($contacts, $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('All Contacts', $text);
    }

    // ─── Empty Contacts ────────────────────────────────────────────────

    public function testGeneratesPdfWithEmptyContactList(): void
    {
        $options = new PdfExportOptions('filtered', 'grid-only');

        $pdf = $this->service->generateContactsPdf([], $options);

        $this->assertNotEmpty($pdf, 'PDF must be generated even with no contacts');
        $this->assertStringStartsWith('%PDF', $pdf);
    }

    // ─── Multiple Contacts ─────────────────────────────────────────────

    public function testGeneratesPdfWithMultipleContacts(): void
    {
        $contacts = [
            $this->makeContact(['display_name' => 'Contact One']),
            $this->makeContact(['display_name' => 'Contact Two']),
            $this->makeContact(['display_name' => 'Contact Three']),
        ];
        $options = new PdfExportOptions('all', 'grid-only');

        $pdf = $this->service->generateContactsPdf($contacts, $options);
        $text = $this->extractPdfText($pdf);

        $this->assertStringContainsString('Contact One', $text);
        $this->assertStringContainsString('Contact Two', $text);
        $this->assertStringContainsString('Contact Three', $text);
    }

    // ─── Helpers ───────────────────────────────────────────────────────

    private function makeContact(array $overrides = []): Contact
    {
        $contact = new Contact();
        $contact->id = isset($overrides['id']) ? $overrides['id'] : 1;
        $contact->type = isset($overrides['type']) ? $overrides['type'] : 'individual';
        $contact->first_name = isset($overrides['first_name']) ? $overrides['first_name'] : 'John';
        $contact->last_name = isset($overrides['last_name']) ? $overrides['last_name'] : 'Doe';
        $contact->name = isset($overrides['name']) ? $overrides['name'] : null;
        $contact->display_name = isset($overrides['display_name']) ? $overrides['display_name'] : 'John Doe';
        $contact->email = isset($overrides['email']) ? $overrides['email'] : 'john@example.com';
        $contact->phone = isset($overrides['phone']) ? $overrides['phone'] : '+1234567890';
        $contact->website = isset($overrides['website']) ? $overrides['website'] : null;
        $contact->is_customer = isset($overrides['is_customer']) ? (bool) $overrides['is_customer'] : true;
        $contact->is_supplier = isset($overrides['is_supplier']) ? (bool) $overrides['is_supplier'] : false;
        $contact->send_e_transaction = isset($overrides['send_e_transaction']) ? (bool) $overrides['send_e_transaction'] : false;
        $contact->is_active = isset($overrides['is_active']) ? (bool) $overrides['is_active'] : true;
        $contact->connect_status = isset($overrides['connect_status']) ? $overrides['connect_status'] : null;
        $contact->created_at = '2024-01-01 00:00:00';
        $contact->updated_at = '2024-01-01 00:00:00';
        $contact->addresses = [];
        $contact->contactPersons = [];
        return $contact;
    }
}
