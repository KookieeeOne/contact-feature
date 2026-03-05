<?php

namespace App\Models;

/**
 * ContactPerson model — belongs to a Business Contact.
 */
class ContactPerson
{
    protected $table = 'contact_persons';

    protected $fillable = [
        'contact_id',
        'name',
        'designation',
        'email',
        'phone',
    ];

    /** @var int */
    public $id;

    /** @var int */
    public $contact_id;

    /** @var string */
    public $name;

    /** @var string|null */
    public $designation;

    /** @var string|null */
    public $email;

    /** @var string|null */
    public $phone;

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
