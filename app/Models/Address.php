<?php

namespace App\Models;

/**
 * Address model — belongs to a Contact.
 */
class Address
{
    protected $table = 'addresses';

    protected $fillable = [
        'contact_id',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    /** @var int */
    public $id;

    /** @var int */
    public $contact_id;

    /** @var string */
    public $address_line_1;

    /** @var string|null */
    public $address_line_2;

    /** @var string */
    public $city;

    /** @var string|null */
    public $state;

    /** @var string|null */
    public $postal_code;

    /** @var string */
    public $country;

    /** @var bool */
    public $is_primary = false;

    /** @var string */
    public $created_at;

    /** @var string */
    public $updated_at;

    /**
     * Belongs-to relationship with Contact.
     *
     * @return Contact
     */
    public function contact()
    {
        // Returns parent contact
        return null;
    }
}
