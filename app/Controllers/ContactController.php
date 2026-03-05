<?php

namespace App\Controllers;

use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Http\Response;
use App\Models\Contact;
use App\Models\PdfExportOptions;
use App\Services\ContactService;
use App\Services\PdfExportService;

/**
 * ContactController — REST API endpoints for contact management.
 */
class ContactController
{
    /** @var ContactService */
    private $service;

    /** @var PdfExportService */
    private $pdfExportService;

    public function __construct(ContactService $service, ?PdfExportService $pdfExportService = null)
    {
        $this->service = $service;
        $this->pdfExportService = $pdfExportService;
    }

    /**
     * GET /api/contacts — list contacts with filtering and pagination.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $page = (int) $request->query('page', 1);
            $perPage = (int) $request->query('per_page', 15);
            $filters = [
                'include_inactive' => $this->parseBool($request->query('include_inactive', 'false')),
                'role'             => $request->query('role', 'all'),
                'contact_type'     => $request->query('contact_type', 'all'),
                'search'           => $request->query('search', null),
            ];

            $result = $this->service->getFilteredContacts($filters, $page, $perPage);

            return new JsonResponse([
                'data'       => array_map([$this, 'serializeContactSummary'], $result->data),
                'pagination' => $result->pagination,
            ]);
        } catch (\Exception $e) {
            return $this->handleUnexpectedError($e);
        }
    }

    /**
     * GET /api/contacts/{id} — get a single contact with addresses and contact persons.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            $contact = $this->service->getContactById($id);

            return new JsonResponse([
                'data' => $this->serializeContactDetail($contact),
            ]);
        } catch (NotFoundException $e) {
            return new JsonResponse([
                'error'   => 'CONTACT_NOT_FOUND',
                'message' => $e->getMessage(),
            ], 404);
        } catch (\Exception $e) {
            return $this->handleUnexpectedError($e);
        }
    }

    /**
     * POST /api/contacts — create a new contact.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request)
    {
        try {
            $data = $request->allInput();
            $contact = $this->service->createContact($data);

            return new JsonResponse([
                'data' => $this->serializeContactDetail($contact),
            ], 201);
        } catch (ValidationException $e) {
            return new JsonResponse([
                'error'   => 'VALIDATION_ERROR',
                'message' => $e->getMessage(),
                'details' => $e->getErrors(),
            ], 422);
        } catch (\Exception $e) {
            return $this->handleUnexpectedError($e);
        }
    }

    /**
     * PUT /api/contacts/{id} — update an existing contact.
     *
     * @param Request $request
     * @param int     $id
     * @return JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->allInput();
            $contact = $this->service->updateContact($id, $data);

            return new JsonResponse([
                'data' => $this->serializeContactDetail($contact),
            ]);
        } catch (NotFoundException $e) {
            return new JsonResponse([
                'error'   => 'CONTACT_NOT_FOUND',
                'message' => $e->getMessage(),
            ], 404);
        } catch (ValidationException $e) {
            return new JsonResponse([
                'error'   => 'VALIDATION_ERROR',
                'message' => $e->getMessage(),
                'details' => $e->getErrors(),
            ], 422);
        } catch (\Exception $e) {
            return $this->handleUnexpectedError($e);
        }
    }

    /**
     * DELETE /api/contacts/{id} — soft-delete a contact.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->service->softDeleteContact($id);

            return new JsonResponse(null, 204);
        } catch (NotFoundException $e) {
            return new JsonResponse([
                'error'   => 'CONTACT_NOT_FOUND',
                'message' => $e->getMessage(),
            ], 404);
        } catch (BusinessException $e) {
            return new JsonResponse([
                'error'   => 'CONTACT_LINKED_TO_TRANSACTIONS',
                'message' => $e->getMessage(),
            ], 409);
        } catch (\Exception $e) {
            return $this->handleUnexpectedError($e);
        }
    }

    /**
     * GET /api/contacts/{id}/transaction-links — check if contact has linked transactions.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function checkTransactionLinks($id)
    {
        try {
            $linked = $this->service->hasTransactionLinks($id);

            return new JsonResponse([
                'linked' => $linked,
            ]);
        } catch (\Exception $e) {
            return $this->handleUnexpectedError($e);
        }
    }

    /**
     * GET /api/contacts/export/pdf — export contacts to PDF.
     *
     * @param Request $request
     * @return Response|JsonResponse
     */
    public function exportPdf(Request $request)
    {
        try {
            $scope = $request->query('scope', 'filtered');
            $content = $request->query('content', 'grid-only');

            $options = new PdfExportOptions($scope, $content);

            // Build filters from query params (same as index action)
            $filters = [
                'include_inactive' => $this->parseBool($request->query('include_inactive', 'false')),
                'role'             => $request->query('role', 'all'),
                'search'           => $request->query('search', null),
            ];

            // Fetch contacts: if scope is 'all', ignore filters; otherwise use current filters
            if ($options->scope === 'all') {
                $result = $this->service->getFilteredContacts(['include_inactive' => true, 'role' => 'all', 'search' => null], 1, PHP_INT_MAX);
            } else {
                $result = $this->service->getFilteredContacts($filters, 1, PHP_INT_MAX);
            }

            $pdfContent = $this->pdfExportService->generateContactsPdf($result->data, $options);

            return new Response($pdfContent, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="contacts.pdf"',
                'Content-Length'      => strlen($pdfContent),
            ]);
        } catch (\RuntimeException $e) {
            return new JsonResponse([
                'error'   => 'PDF_GENERATION_FAILED',
                'message' => 'Failed to generate PDF. Please try again.',
            ], 500);
        } catch (\Exception $e) {
            return $this->handleUnexpectedError($e);
        }
    }

    // ─── Serialization helpers ─────────────────────────────────────────

    /**
     * Serialize a contact for list/summary view (no addresses or contact persons).
     *
     * @param Contact $contact
     * @return array
     */
    private function serializeContactSummary(Contact $contact)
    {
        return [
            'id'             => $contact->id,
            'type'           => $contact->type,
            'first_name'     => $contact->first_name,
            'last_name'      => $contact->last_name,
            'name'           => $contact->name,
            'display_name'   => $contact->display_name,
            'email'          => $contact->email,
            'phone'          => $contact->phone,
            'mobile'         => $contact->mobile,
            'fax'            => $contact->fax,
            'title'          => $contact->title,
            'department'     => $contact->department,
            'industry'       => $contact->industry,
            'credit_limit'   => $contact->credit_limit,
            'account_code'   => $contact->account_code,
            'is_customer'    => $contact->is_customer,
            'is_supplier'    => $contact->is_supplier,
            'is_active'      => $contact->is_active,
            'connect_status' => $contact->connect_status,
            'notes'          => $contact->notes,
            'bank_name'      => $contact->bank_name,
            'bank_account_name' => $contact->bank_account_name,
            'bank_account_number' => $contact->bank_account_number,
        ];
    }

    /**
     * Serialize a contact for detail view (with addresses and contact persons).
     *
     * @param Contact $contact
     * @return array
     */
    private function serializeContactDetail(Contact $contact)
    {
        $data = [
            'id'                 => $contact->id,
            'type'               => $contact->type,
            'first_name'         => $contact->first_name,
            'last_name'          => $contact->last_name,
            'name'               => $contact->name,
            'display_name'       => $contact->display_name,
            'email'              => $contact->email,
            'phone'              => $contact->phone,
            'mobile'             => $contact->mobile,
            'fax'                => $contact->fax,
            'website'            => $contact->website,
            'title'              => $contact->title,
            'department'         => $contact->department,
            'industry'           => $contact->industry,
            'tax_number'         => $contact->tax_number,
            'registration_number' => $contact->registration_number,
            'currency'           => $contact->currency,
            'payment_terms'      => $contact->payment_terms,
            'credit_limit'       => $contact->credit_limit,
            'account_code'       => $contact->account_code,
            'is_customer'        => $contact->is_customer,
            'is_supplier'        => $contact->is_supplier,
            'send_e_transaction' => $contact->send_e_transaction,
            'is_active'          => $contact->is_active,
            'connect_status'     => $contact->connect_status,
            'notes'              => $contact->notes,
            'bank_name'          => $contact->bank_name,
            'bank_account_name'  => $contact->bank_account_name,
            'bank_account_number' => $contact->bank_account_number,
            'created_at'         => $contact->created_at,
            'updated_at'         => $contact->updated_at,
            'addresses'          => [],
            'contact_persons'    => [],
        ];

        foreach ($contact->addresses as $address) {
            $data['addresses'][] = [
                'id'             => $address->id,
                'contact_id'     => $address->contact_id,
                'address_line_1' => $address->address_line_1,
                'address_line_2' => $address->address_line_2,
                'city'           => $address->city,
                'state'          => $address->state,
                'postal_code'    => $address->postal_code,
                'country'        => $address->country,
                'is_primary'     => $address->is_primary,
                'created_at'     => $address->created_at,
                'updated_at'     => $address->updated_at,
            ];
        }

        foreach ($contact->contactPersons as $cp) {
            $data['contact_persons'][] = [
                'id'          => $cp->id,
                'contact_id'  => $cp->contact_id,
                'name'        => $cp->name,
                'designation' => $cp->designation,
                'email'       => $cp->email,
                'phone'       => $cp->phone,
                'created_at'  => $cp->created_at,
                'updated_at'  => $cp->updated_at,
            ];
        }

        return $data;
    }

    /**
     * Parse a boolean query parameter value.
     *
     * @param mixed $value
     * @return bool
     */
    private function parseBool($value)
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['true', '1', 'yes'], true);
    }

    /**
     * Handle unexpected errors with a generic 500 response.
     *
     * @param \Exception $e
     * @return JsonResponse
     */
    private function handleUnexpectedError(\Exception $e)
    {
        return new JsonResponse([
            'error'   => 'INTERNAL_ERROR',
            'message' => 'An unexpected error occurred. Please try again.',
        ], 500);
    }
}
