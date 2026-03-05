<?php

namespace App\Models;

/**
 * Contact model — Single Table Inheritance (Individual / Business).
 */
class Contact
{
    protected $table = 'contacts';

    protected $fillable = [
        'type',
        'first_name',
        'last_name',
        'name',
        'display_name',
        'email',
        'phone',
        'website',
        'is_customer',
        'is_supplier',
        'send_e_transaction',
        'is_active',
        'connect_status',
    ];

    protected $casts = [
        'is_customer'       => 'boolean',
        'is_supplier'       => 'boolean',
        'send_e_transaction' => 'boolean',
        'is_active'         => 'boolean',
    ];

    /** @var int */
    public $id;

    /** @var string "individual" or "business" */
    public $type;

    /** @var string|null Individual only */
    public $first_name;

    /** @var string|null Individual only */
    public $last_name;

    /** @var string|null Business only */
    public $name;

    /** @var string */
    public $display_name;

    /** @var string|null */
    public $email;

    /** @var string|null */
    public $phone;

    /** @var string|null */
    public $mobile;

    /** @var string|null */
    public $fax;

    /** @var string|null */
    public $website;

    /** @var string|null */
    public $title;

    /** @var string|null */
    public $department;

    /** @var string|null */
    public $industry;

    /** @var string|null */
    public $tax_number;

    /** @var string|null */
    public $registration_number;

    /** @var string|null */
    public $currency;

    /** @var string|null */
    public $payment_terms;

    /** @var float|null */
    public $credit_limit;

    /** @var string|null */
    public $account_code;

    /** @var bool */
    public $is_customer = false;

    /** @var bool */
    public $is_supplier = false;

    /** @var bool */
    public $send_e_transaction = false;

    /** @var bool */
    public $is_active = true;

    /** @var string|null */
    public $connect_status;

    /** @var string|null */
    public $notes;

    /** @var string|null */
    public $bank_name;

    /** @var string|null */
    public $bank_account_name;

    /** @var string|null */
    public $bank_account_number;

    /** @var string */
    public $created_at;

    /** @var string */
    public $updated_at;

    /** @var Address[] */
    public $addresses = [];

    /** @var ContactPerson[] */
    public $contactPersons = [];

    /**
     * One-to-many relationship with addresses.
     *
     * @return Address[]
     */
    public function addresses()
    {
        return $this->addresses;
    }

    /**
     * One-to-many relationship with contact persons (Business only).
     *
     * @return ContactPerson[]
     */
    public function contactPersons()
    {
        return $this->contactPersons;
    }
}
