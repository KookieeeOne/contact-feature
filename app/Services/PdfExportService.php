<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\PdfExportOptions;

/**
 * PdfExportService — generates PDF documents for contact data using TCPDF.
 */
class PdfExportService
{
    /**
     * Generate a PDF containing contact data in tabular layout.
     *
     * @param Contact[] $contacts Array of Contact objects to include
     * @param PdfExportOptions $options Export configuration (scope, content)
     * @return string Raw PDF binary string
     * @throws \RuntimeException If PDF generation fails
     */
    public function generateContactsPdf(array $contacts, PdfExportOptions $options)
    {
        try {
            $pdf = new \TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);

            $pdf->SetCreator('Financio Accounting');
            $pdf->SetAuthor('Financio');
            $pdf->SetTitle('Contacts Export');
            $pdf->SetSubject('Contact Listing');

            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(true);
            $pdf->SetAutoPageBreak(true, 15);
            $pdf->SetFont('helvetica', '', 9);

            $pdf->AddPage();

            // Title
            $scopeLabel = $options->scope === 'all' ? 'All Contacts' : 'Filtered Contacts';
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->Cell(0, 10, $scopeLabel, 0, 1, 'C');
            $pdf->Ln(2);

            // Build the grid table
            $this->renderContactsTable($pdf, $contacts, $options);

            // If grid-with-details, add detail sections per contact
            if ($options->includesDetails()) {
                $this->renderContactDetails($pdf, $contacts);
            }

            return $pdf->Output('contacts.pdf', 'S');
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to generate PDF. Please try again.');
        }
    }

    /**
     * Render the main contacts grid table.
     *
     * @param \TCPDF $pdf
     * @param Contact[] $contacts
     * @param PdfExportOptions $options
     */
    private function renderContactsTable($pdf, array $contacts, PdfExportOptions $options)
    {
        $pdf->SetFont('helvetica', '', 9);

        // Column widths for landscape A4 (~277mm usable)
        $colWidths = [
            'type' => 30,
            'name' => 70,
            'email' => 60,
            'phone' => 45,
            'customer' => 25,
            'supplier' => 25,
            'status' => 22,
        ];

        // Header row
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor(220, 220, 220);

        $pdf->Cell($colWidths['type'], 7, 'Type', 1, 0, 'L', true);
        $pdf->Cell($colWidths['name'], 7, 'Name', 1, 0, 'L', true);
        $pdf->Cell($colWidths['email'], 7, 'Email', 1, 0, 'L', true);
        $pdf->Cell($colWidths['phone'], 7, 'Phone', 1, 0, 'L', true);
        $pdf->Cell($colWidths['customer'], 7, 'Customer', 1, 0, 'C', true);
        $pdf->Cell($colWidths['supplier'], 7, 'Supplier', 1, 0, 'C', true);
        $pdf->Cell($colWidths['status'], 7, 'Status', 1, 1, 'C', true);

        // Data rows
        $pdf->SetFont('helvetica', '', 9);
        foreach ($contacts as $contact) {
            $typeName = ucfirst($contact->type);
            $displayName = $contact->display_name ?: '';
            $email = $contact->email ?: '';
            $phone = $contact->phone ?: '';
            $customer = $contact->is_customer ? 'Yes' : 'No';
            $supplier = $contact->is_supplier ? 'Yes' : 'No';
            $status = $contact->is_active ? 'Active' : 'Inactive';

            $pdf->Cell($colWidths['type'], 6, $typeName, 1, 0, 'L');
            $pdf->Cell($colWidths['name'], 6, $displayName, 1, 0, 'L');
            $pdf->Cell($colWidths['email'], 6, $email, 1, 0, 'L');
            $pdf->Cell($colWidths['phone'], 6, $phone, 1, 0, 'L');
            $pdf->Cell($colWidths['customer'], 6, $customer, 1, 0, 'C');
            $pdf->Cell($colWidths['supplier'], 6, $supplier, 1, 0, 'C');
            $pdf->Cell($colWidths['status'], 6, $status, 1, 1, 'C');
        }
    }

    /**
     * Render detailed sections for each contact (addresses + contact persons).
     *
     * @param \TCPDF $pdf
     * @param Contact[] $contacts
     */
    private function renderContactDetails($pdf, array $contacts)
    {
        foreach ($contacts as $contact) {
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(0, 7, 'Details: ' . ($contact->display_name ?: 'N/A'), 0, 1, 'L');

            // Addresses
            if (!empty($contact->addresses)) {
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->Cell(0, 6, 'Addresses:', 0, 1, 'L');
                $pdf->SetFont('helvetica', '', 8);

                foreach ($contact->addresses as $address) {
                    $primary = $address->is_primary ? ' (Primary)' : '';
                    $line = $address->address_line_1;
                    if (!empty($address->address_line_2)) {
                        $line .= ', ' . $address->address_line_2;
                    }
                    $line .= ', ' . $address->city;
                    if (!empty($address->state)) {
                        $line .= ', ' . $address->state;
                    }
                    if (!empty($address->postal_code)) {
                        $line .= ' ' . $address->postal_code;
                    }
                    $line .= ', ' . $address->country;
                    $line .= $primary;

                    $pdf->Cell(0, 5, $line, 0, 1, 'L');
                }
            }

            // Contact Persons (Business only)
            if (!empty($contact->contactPersons)) {
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->Cell(0, 6, 'Contact Persons:', 0, 1, 'L');
                $pdf->SetFont('helvetica', '', 8);

                foreach ($contact->contactPersons as $cp) {
                    $cpLine = $cp->name;
                    if (!empty($cp->designation)) {
                        $cpLine .= ' (' . $cp->designation . ')';
                    }
                    if (!empty($cp->email)) {
                        $cpLine .= ' - ' . $cp->email;
                    }
                    if (!empty($cp->phone)) {
                        $cpLine .= ' - ' . $cp->phone;
                    }

                    $pdf->Cell(0, 5, $cpLine, 0, 1, 'L');
                }
            }
        }
    }
}
