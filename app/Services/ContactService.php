<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Contact;
use App\Models\PaginatedResult;
use App\Repositories\ContactRepository;

/**
 * ContactService — business logic layer for contact management.
 */
class ContactService
{
    /** @var ContactRepository */
    private $repository;

    public function __construct(ContactRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get filtered, paginated contacts.
     *
     * @param array $filters  Keys: include_inactive, role, search
     * @param int   $page
     * @param int   $perPage
     * @return PaginatedResult
     */
    public function getFilteredContacts(array $filters, $page, $perPage)
    {
        $criteria = [
            'include_inactive' => !empty($filters['include_inactive']),
            'role'             => isset($filters['role']) ? $filters['role'] : 'all',
            'search'           => isset($filters['search']) ? $filters['search'] : null,
        ];

        return $this->repository->findFiltered($criteria, $page, $perPage);
    }

    /**
     * Get a single contact by ID.
     *
     * @param int $id
     * @return Contact
     * @throws NotFoundException
     */
    public function getContactById($id)
    {
        $contact = $this->repository->findById($id);

        if ($contact === null) {
            throw new NotFoundException("Contact with ID {$id} not found.");
        }

        return $contact;
    }

    /**
     * Create a new contact with validation, display name generation, and primary address enforcement.
     *
     * @param array $data
     * @return Contact
     * @throws ValidationException
     */
    public function createContact(array $data)
    {
        $this->validateContactData($data);

        $type = $data['type'];

        // Auto-generate display name if not provided
        if (empty($data['display_name'])) {
            $data['display_name'] = $this->generateDisplayName($type, $data);
        }

        // Enforce primary address: first address auto-marked primary
        if (!empty($data['addresses'])) {
            $data['addresses'] = $this->enforcePrimaryAddress($data['addresses']);
        }

        return $this->repository->create($data);
    }

    /**
     * Update an existing contact with validation and primary address invariant enforcement.
     *
     * @param int   $id
     * @param array $data
     * @return Contact
     * @throws NotFoundException
     * @throws ValidationException
     */
    public function updateContact($id, array $data)
    {
        // Verify contact exists
        $existing = $this->repository->findById($id);
        if ($existing === null) {
            throw new NotFoundException("Contact with ID {$id} not found.");
        }

        // Merge type from existing if not provided in update data
        if (!isset($data['type'])) {
            $data['type'] = $existing->type;
        }

        $this->validateContactData($data);

        // Auto-generate display name if not provided
        if (!isset($data['display_name']) || $data['display_name'] === '') {
            $data['display_name'] = $this->generateDisplayName($data['type'], $data);
        }

        // Enforce primary address invariant
        if (isset($data['addresses']) && !empty($data['addresses'])) {
            $data['addresses'] = $this->enforcePrimaryAddress($data['addresses']);
        }

        return $this->repository->update($id, $data);
    }

    /**
     * Delete a contact. Hard-deletes if inactive, soft-deletes if active.
     * Throws if linked to transactions.
     *
     * @param int $id
     * @return void
     * @throws NotFoundException
     * @throws BusinessException
     */
    public function softDeleteContact($id)
    {
        $contact = $this->repository->findById($id);
        if ($contact === null) {
            throw new NotFoundException("Contact with ID {$id} not found.");
        }

        if ($this->hasTransactionLinks($id)) {
            throw new BusinessException('Cannot delete contact because it is linked to existing transactions.');
        }

        // Hard delete if already inactive, soft delete if active
        if (!$contact->is_active) {
            $this->repository->hardDelete($id);
        } else {
            $this->repository->softDelete($id);
        }
    }

    /**
     * Check if a contact has linked transactions.
     *
     * @param int $id
     * @return bool
     */
    public function hasTransactionLinks($id)
    {
        return $this->repository->hasLinkedTransactions($id);
    }

    /**
     * Generate display name based on contact type.
     *
     * @param string $type  "individual" or "business"
     * @param array  $data
     * @return string
     */
    public function generateDisplayName($type, array $data)
    {
        if ($type === 'individual') {
            $firstName = isset($data['first_name']) ? trim($data['first_name']) : '';
            $lastName  = isset($data['last_name']) ? trim($data['last_name']) : '';
            return trim($firstName . ' ' . $lastName);
        }

        // Business type
        return isset($data['name']) ? trim($data['name']) : '';
    }

    /**
     * Validate contact data. Throws ValidationException on failure.
     *
     * @param array $data
     * @throws ValidationException
     */
    private function validateContactData(array $data)
    {
        $errors = [];

        $type = isset($data['type']) ? $data['type'] : null;

        // Required fields per type
        if ($type === 'individual') {
            if (empty($data['first_name']) || trim($data['first_name']) === '') {
                $errors['first_name'] = ['First name is required.'];
            }
            if (empty($data['last_name']) || trim($data['last_name']) === '') {
                $errors['last_name'] = ['Last name is required.'];
            }
        } elseif ($type === 'business') {
            if (empty($data['name']) || trim($data['name']) === '') {
                $errors['name'] = ['Name is required.'];
            }
        }

        // Email format validation (if provided)
        if (!empty($data['email']) && !$this->isValidEmail($data['email'])) {
            $errors['email'] = isset($errors['email']) ? $errors['email'] : [];
            $errors['email'][] = 'Invalid email format.';
        }

        // Phone format validation (if provided)
        if (!empty($data['phone']) && !$this->isValidPhone($data['phone'])) {
            $errors['phone'] = ['Invalid phone format.'];
        }

        // URL format validation (if provided)
        if (!empty($data['website']) && !$this->isValidUrl($data['website'])) {
            $errors['website'] = ['Invalid URL format.'];
        }

        // Cross-field: send_e_transaction requires email
        if (!empty($data['send_e_transaction']) && (empty($data['email']) || trim($data['email']) === '')) {
            $errors['email'] = isset($errors['email']) ? $errors['email'] : [];
            $errors['email'][] = 'Email is required when Send eTransaction is enabled.';
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }
    }

    /**
     * Validate email format.
     *
     * @param string $email
     * @return bool
     */
    private function isValidEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate phone format. Accepts digits, spaces, dashes, parentheses, and optional leading +.
     *
     * @param string $phone
     * @return bool
     */
    private function isValidPhone($phone)
    {
        return (bool) preg_match('/^\+?[\d\s\-\(\)]{7,20}$/', $phone);
    }

    /**
     * Validate URL format.
     *
     * @param string $url
     * @return bool
     */
    private function isValidUrl($url)
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Enforce primary address invariant:
     * - If no address is marked primary, mark the first one as primary.
     * - If multiple addresses are marked primary, keep only the last one marked.
     * - Ensures exactly one primary address.
     *
     * @param array $addresses
     * @return array
     */
    private function enforcePrimaryAddress(array $addresses)
    {
        if (empty($addresses)) {
            return $addresses;
        }

        // Check if any address is marked primary
        $hasPrimary = false;
        foreach ($addresses as $addr) {
            if (!empty($addr['is_primary'])) {
                $hasPrimary = true;
                break;
            }
        }

        // If no primary, mark the first one
        if (!$hasPrimary) {
            foreach ($addresses as $i => &$addr) {
                $addr['is_primary'] = ($i === 0);
            }
            unset($addr);
            return $addresses;
        }

        // Ensure exactly one primary: keep the last one marked as primary
        $lastPrimaryIndex = -1;
        foreach ($addresses as $i => $addr) {
            if (!empty($addr['is_primary'])) {
                $lastPrimaryIndex = $i;
            }
        }

        foreach ($addresses as $i => &$addr) {
            $addr['is_primary'] = ($i === $lastPrimaryIndex);
        }

        return $addresses;
    }
}
