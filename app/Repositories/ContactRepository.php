<?php

namespace App\Repositories;

use App\Models\Address;
use App\Models\Contact;
use App\Models\ContactPerson;
use App\Models\PaginatedResult;
use PDO;

/**
 * ContactRepository — handles all database queries for contacts.
 */
class ContactRepository
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Find contacts with filtering, search, and pagination.
     *
     * @param array $criteria  Keys: include_inactive (bool), role (string), search (string)
     * @param int   $page
     * @param int   $perPage
     * @return PaginatedResult
     */
    public function findFiltered(array $criteria, $page, $perPage)
    {
        $where  = [];
        $params = [];

        // Active filter: exclude inactive unless explicitly included
        if (empty($criteria['include_inactive'])) {
            $where[]  = 'c.is_active = :is_active';
            $params['is_active'] = 1;
        }

        // Role filter
        if (!empty($criteria['role']) && $criteria['role'] !== 'all') {
            if ($criteria['role'] === 'customer') {
                $where[]  = 'c.is_customer = :is_customer';
                $params['is_customer'] = 1;
            } elseif ($criteria['role'] === 'supplier') {
                $where[]  = 'c.is_supplier = :is_supplier';
                $params['is_supplier'] = 1;
            }
        }

        // Name search (LIKE-based, case-insensitive)
        if (!empty($criteria['search'])) {
            $where[]  = 'c.display_name LIKE :search';
            $params['search'] = '%' . $criteria['search'] . '%';
        }

        // Contact type filter
        if (!empty($criteria['contact_type']) && $criteria['contact_type'] !== 'all') {
            $where[]  = 'c.type = :contact_type';
            $params['contact_type'] = $criteria['contact_type'];
        }

        $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

        // Count total matching records
        $countSql = "SELECT COUNT(*) FROM contacts c {$whereClause}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Fetch paginated results
        $offset = ($page - 1) * $perPage;
        $dataSql = "SELECT c.* FROM contacts c {$whereClause} ORDER BY c.id ASC LIMIT :limit OFFSET :offset";
        $dataStmt = $this->pdo->prepare($dataSql);

        foreach ($params as $key => $value) {
            $dataStmt->bindValue(':' . $key, $value);
        }
        $dataStmt->bindValue(':limit', (int) $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $dataStmt->execute();

        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        $contacts = array_map([$this, 'hydrateContact'], $rows);

        return new PaginatedResult($contacts, $page, $perPage, $total);
    }

    /**
     * Find a single contact by ID with eager-loaded addresses and contact persons.
     *
     * @param int $id
     * @return Contact|null
     */
    public function findById($id)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM contacts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $contact = $this->hydrateContact($row);

        // Eager-load addresses
        $addrStmt = $this->pdo->prepare('SELECT * FROM addresses WHERE contact_id = :contact_id ORDER BY id ASC');
        $addrStmt->execute(['contact_id' => $id]);
        $contact->addresses = array_map([$this, 'hydrateAddress'], $addrStmt->fetchAll(PDO::FETCH_ASSOC));

        // Eager-load contact persons
        $cpStmt = $this->pdo->prepare('SELECT * FROM contact_persons WHERE contact_id = :contact_id ORDER BY id ASC');
        $cpStmt->execute(['contact_id' => $id]);
        $contact->contactPersons = array_map([$this, 'hydrateContactPerson'], $cpStmt->fetchAll(PDO::FETCH_ASSOC));

        return $contact;
    }

    /**
     * Create a new contact with addresses and contact persons in a single transaction.
     *
     * @param array $data
     * @return Contact
     */
    public function create(array $data)
    {
        $this->pdo->beginTransaction();

        try {
            $now = date('Y-m-d H:i:s');

            $stmt = $this->pdo->prepare(
                'INSERT INTO contacts (type, first_name, last_name, name, display_name, email, phone, mobile, fax, website, title, department, industry, tax_number, registration_number, currency, payment_terms, credit_limit, account_code, is_customer, is_supplier, send_e_transaction, is_active, connect_status, notes, bank_name, bank_account_name, bank_account_number, created_at, updated_at)
                 VALUES (:type, :first_name, :last_name, :name, :display_name, :email, :phone, :mobile, :fax, :website, :title, :department, :industry, :tax_number, :registration_number, :currency, :payment_terms, :credit_limit, :account_code, :is_customer, :is_supplier, :send_e_transaction, :is_active, :connect_status, :notes, :bank_name, :bank_account_name, :bank_account_number, :created_at, :updated_at)'
            );

            $stmt->execute([
                'type'               => $data['type'],
                'first_name'         => isset($data['first_name']) ? $data['first_name'] : null,
                'last_name'          => isset($data['last_name']) ? $data['last_name'] : null,
                'name'               => isset($data['name']) ? $data['name'] : null,
                'display_name'       => $data['display_name'],
                'email'              => isset($data['email']) ? $data['email'] : null,
                'phone'              => isset($data['phone']) ? $data['phone'] : null,
                'mobile'             => isset($data['mobile']) ? $data['mobile'] : null,
                'fax'                => isset($data['fax']) ? $data['fax'] : null,
                'website'            => isset($data['website']) ? $data['website'] : null,
                'title'              => isset($data['title']) ? $data['title'] : null,
                'department'         => isset($data['department']) ? $data['department'] : null,
                'industry'           => isset($data['industry']) ? $data['industry'] : null,
                'tax_number'         => isset($data['tax_number']) ? $data['tax_number'] : null,
                'registration_number' => isset($data['registration_number']) ? $data['registration_number'] : null,
                'currency'           => isset($data['currency']) ? $data['currency'] : null,
                'payment_terms'      => isset($data['payment_terms']) ? $data['payment_terms'] : null,
                'credit_limit'       => isset($data['credit_limit']) ? $data['credit_limit'] : null,
                'account_code'       => isset($data['account_code']) ? $data['account_code'] : null,
                'is_customer'        => !empty($data['is_customer']) ? 1 : 0,
                'is_supplier'        => !empty($data['is_supplier']) ? 1 : 0,
                'send_e_transaction' => !empty($data['send_e_transaction']) ? 1 : 0,
                'is_active'          => isset($data['is_active']) ? ($data['is_active'] ? 1 : 0) : 1,
                'connect_status'     => isset($data['connect_status']) ? $data['connect_status'] : null,
                'notes'              => isset($data['notes']) ? $data['notes'] : null,
                'bank_name'          => isset($data['bank_name']) ? $data['bank_name'] : null,
                'bank_account_name'  => isset($data['bank_account_name']) ? $data['bank_account_name'] : null,
                'bank_account_number' => isset($data['bank_account_number']) ? $data['bank_account_number'] : null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);

            $contactId = (int) $this->pdo->lastInsertId();

            // Insert addresses
            if (!empty($data['addresses'])) {
                $this->insertAddresses($contactId, $data['addresses'], $now);
            }

            // Insert contact persons
            if (!empty($data['contact_persons'])) {
                $this->insertContactPersons($contactId, $data['contact_persons'], $now);
            }

            $this->pdo->commit();

            return $this->findById($contactId);
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update an existing contact, syncing addresses and contact persons in a transaction.
     *
     * @param int   $id
     * @param array $data
     * @return Contact
     */
    public function update($id, array $data)
    {
        $this->pdo->beginTransaction();

        try {
            $now = date('Y-m-d H:i:s');

            $fields = [];
            $params = ['id' => $id];

            $updatable = [
                'type', 'first_name', 'last_name', 'name', 'display_name',
                'email', 'phone', 'mobile', 'fax', 'website',
                'title', 'department', 'industry',
                'tax_number', 'registration_number', 'currency', 'payment_terms',
                'credit_limit', 'account_code',
                'is_customer', 'is_supplier',
                'send_e_transaction', 'is_active', 'connect_status', 'notes',
                'bank_name', 'bank_account_name', 'bank_account_number',
            ];

            $boolFields = ['is_customer', 'is_supplier', 'send_e_transaction', 'is_active'];

            foreach ($updatable as $field) {
                if (array_key_exists($field, $data)) {
                    $fields[] = "{$field} = :{$field}";
                    if (in_array($field, $boolFields)) {
                        $params[$field] = $data[$field] ? 1 : 0;
                    } else {
                        $params[$field] = $data[$field];
                    }
                }
            }

            $fields[] = 'updated_at = :updated_at';
            $params['updated_at'] = $now;

            if (count($fields) > 0) {
                $sql = 'UPDATE contacts SET ' . implode(', ', $fields) . ' WHERE id = :id';
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
            }

            // Sync addresses: delete existing, re-insert
            if (array_key_exists('addresses', $data)) {
                $delStmt = $this->pdo->prepare('DELETE FROM addresses WHERE contact_id = :contact_id');
                $delStmt->execute(['contact_id' => $id]);

                if (!empty($data['addresses'])) {
                    $this->insertAddresses($id, $data['addresses'], $now);
                }
            }

            // Sync contact persons: delete existing, re-insert
            if (array_key_exists('contact_persons', $data)) {
                $delStmt = $this->pdo->prepare('DELETE FROM contact_persons WHERE contact_id = :contact_id');
                $delStmt->execute(['contact_id' => $id]);

                if (!empty($data['contact_persons'])) {
                    $this->insertContactPersons($id, $data['contact_persons'], $now);
                }
            }

            $this->pdo->commit();

            return $this->findById($id);
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Soft-delete a contact by setting is_active = false.
     *
     * @param int $id
     * @return void
     */
    public function softDelete($id)
    {
        $stmt = $this->pdo->prepare('UPDATE contacts SET is_active = 0, updated_at = :updated_at WHERE id = :id');
        $stmt->execute([
            'id'         => $id,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Hard-delete a contact and all related addresses and contact persons.
     *
     * @param int $id
     * @return void
     */
    public function hardDelete($id)
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM addresses WHERE contact_id = :id')->execute(['id' => $id]);
            $this->pdo->prepare('DELETE FROM contact_persons WHERE contact_id = :id')->execute(['id' => $id]);
            $this->pdo->prepare('DELETE FROM contacts WHERE id = :id')->execute(['id' => $id]);
            $this->pdo->commit();
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Check if a contact is linked to existing transactions.
     *
     * @param int $id
     * @return bool
     */
    public function hasLinkedTransactions($id)
    {
        // TODO: Implement when transaction tables exist.
        // For now, return false as a placeholder since transaction tables don't exist yet.
        return false;
    }

    // ─── Private helpers ───────────────────────────────────────────────

    /**
     * Insert addresses for a contact.
     *
     * @param int    $contactId
     * @param array  $addresses
     * @param string $now
     */
    private function insertAddresses($contactId, array $addresses, $now)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO addresses (contact_id, address_line_1, address_line_2, city, state, postal_code, country, is_primary, created_at, updated_at)
             VALUES (:contact_id, :address_line_1, :address_line_2, :city, :state, :postal_code, :country, :is_primary, :created_at, :updated_at)'
        );

        foreach ($addresses as $addr) {
            $stmt->execute([
                'contact_id'     => $contactId,
                'address_line_1' => $addr['address_line_1'],
                'address_line_2' => isset($addr['address_line_2']) ? $addr['address_line_2'] : null,
                'city'           => $addr['city'],
                'state'          => isset($addr['state']) ? $addr['state'] : null,
                'postal_code'    => isset($addr['postal_code']) ? $addr['postal_code'] : null,
                'country'        => $addr['country'],
                'is_primary'     => !empty($addr['is_primary']) ? 1 : 0,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }
    }

    /**
     * Insert contact persons for a contact.
     *
     * @param int    $contactId
     * @param array  $contactPersons
     * @param string $now
     */
    private function insertContactPersons($contactId, array $contactPersons, $now)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO contact_persons (contact_id, name, designation, email, phone, created_at, updated_at)
             VALUES (:contact_id, :name, :designation, :email, :phone, :created_at, :updated_at)'
        );

        foreach ($contactPersons as $cp) {
            $stmt->execute([
                'contact_id'  => $contactId,
                'name'        => $cp['name'],
                'designation' => isset($cp['designation']) ? $cp['designation'] : null,
                'email'       => isset($cp['email']) ? $cp['email'] : null,
                'phone'       => isset($cp['phone']) ? $cp['phone'] : null,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }

    /**
     * Hydrate a Contact model from a database row.
     *
     * @param array $row
     * @return Contact
     */
    private function hydrateContact(array $row)
    {
        $contact = new Contact();
        $contact->id                = (int) $row['id'];
        $contact->type              = $row['type'];
        $contact->first_name        = $row['first_name'];
        $contact->last_name         = $row['last_name'];
        $contact->name              = $row['name'];
        $contact->display_name      = $row['display_name'];
        $contact->email             = $row['email'];
        $contact->phone             = $row['phone'];
        $contact->mobile            = isset($row['mobile']) ? $row['mobile'] : null;
        $contact->fax               = isset($row['fax']) ? $row['fax'] : null;
        $contact->website           = $row['website'];
        $contact->title             = isset($row['title']) ? $row['title'] : null;
        $contact->department        = isset($row['department']) ? $row['department'] : null;
        $contact->industry          = isset($row['industry']) ? $row['industry'] : null;
        $contact->tax_number        = isset($row['tax_number']) ? $row['tax_number'] : null;
        $contact->registration_number = isset($row['registration_number']) ? $row['registration_number'] : null;
        $contact->currency          = isset($row['currency']) ? $row['currency'] : null;
        $contact->payment_terms     = isset($row['payment_terms']) ? $row['payment_terms'] : null;
        $contact->credit_limit      = isset($row['credit_limit']) ? (float) $row['credit_limit'] : null;
        $contact->account_code      = isset($row['account_code']) ? $row['account_code'] : null;
        $contact->is_customer       = (bool) $row['is_customer'];
        $contact->is_supplier       = (bool) $row['is_supplier'];
        $contact->send_e_transaction = (bool) $row['send_e_transaction'];
        $contact->is_active         = (bool) $row['is_active'];
        $contact->connect_status    = $row['connect_status'];
        $contact->notes             = isset($row['notes']) ? $row['notes'] : null;
        $contact->bank_name         = isset($row['bank_name']) ? $row['bank_name'] : null;
        $contact->bank_account_name = isset($row['bank_account_name']) ? $row['bank_account_name'] : null;
        $contact->bank_account_number = isset($row['bank_account_number']) ? $row['bank_account_number'] : null;
        $contact->created_at        = $row['created_at'];
        $contact->updated_at        = $row['updated_at'];

        return $contact;
    }

    /**
     * Hydrate an Address model from a database row.
     *
     * @param array $row
     * @return Address
     */
    private function hydrateAddress(array $row)
    {
        $address = new Address();
        $address->id             = (int) $row['id'];
        $address->contact_id     = (int) $row['contact_id'];
        $address->address_line_1 = $row['address_line_1'];
        $address->address_line_2 = $row['address_line_2'];
        $address->city           = $row['city'];
        $address->state          = $row['state'];
        $address->postal_code    = $row['postal_code'];
        $address->country        = $row['country'];
        $address->is_primary     = (bool) $row['is_primary'];
        $address->created_at     = $row['created_at'];
        $address->updated_at     = $row['updated_at'];

        return $address;
    }

    /**
     * Hydrate a ContactPerson model from a database row.
     *
     * @param array $row
     * @return ContactPerson
     */
    private function hydrateContactPerson(array $row)
    {
        $contactPerson = new ContactPerson();
        $contactPerson->id          = (int) $row['id'];
        $contactPerson->contact_id  = (int) $row['contact_id'];
        $contactPerson->name        = $row['name'];
        $contactPerson->designation = $row['designation'];
        $contactPerson->email       = $row['email'];
        $contactPerson->phone       = $row['phone'];
        $contactPerson->created_at  = $row['created_at'];
        $contactPerson->updated_at  = $row['updated_at'];

        return $contactPerson;
    }
}
