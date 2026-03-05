import { Component, Input, Output, EventEmitter, OnInit, OnChanges, SimpleChanges } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { Contact, ContactType, ContactPayload } from '../../models/contact.model';

export type FormMode = 'create' | 'edit' | 'view';

export interface ContactFormFieldConfig {
  individual: string[];
  business: string[];
}

export const FIELD_CONFIG: ContactFormFieldConfig = {
  individual: ['firstName', 'lastName', 'displayName', 'email', 'phone', 'website'],
  business: ['name', 'displayName', 'email', 'phone', 'website']
};

export const PHONE_PATTERN = /^\+?[\d\s\-().]{7,20}$/;
export const URL_PATTERN = /^https?:\/\/.+/;

@Component({
  selector: 'app-contact-form',
  templateUrl: './contact-form.component.html',
  styleUrls: ['./contact-form.component.css']
})
export class ContactFormComponent implements OnInit, OnChanges {
  @Input() contact: Contact | null = null;
  @Input() mode: FormMode = 'create';
  @Input() contactType: ContactType = 'individual';

  @Output() onSubmit = new EventEmitter<ContactPayload>();
  @Output() onCancel = new EventEmitter<void>();
  @Output() onTypeChange = new EventEmitter<ContactType>();

  form!: FormGroup;
  displayNameOverridden = false;
  submitted = false;
  private lastContactType: ContactType | null = null;

  readonly typeOptions: ContactType[] = ['individual', 'business'];

  constructor(private fb: FormBuilder) {}

  ngOnInit(): void {
    this.lastContactType = this.contactType;
    this.buildForm();
    this.applyTypeValidators();
    if (this.contact) {
      this.patchForm(this.contact);
    }
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (changes.contact && this.form && this.contact) {
      this.patchForm(this.contact);
    }
    // Only react to contactType changes from the parent that differ from what we already have
    if (changes.contactType && this.form && !changes.contactType.firstChange) {
      if (this.contactType !== this.lastContactType) {
        this.lastContactType = this.contactType;
        this.updateFieldVisibility();
        this.applyTypeValidators();
      }
    }
  }

  get visibleFields(): string[] {
    return FIELD_CONFIG[this.contactType] || [];
  }

  isFieldVisible(field: string): boolean {
    return this.visibleFields.includes(field);
  }

  get isReadOnly(): boolean {
    return this.mode === 'view';
  }

  getFieldError(field: string): string | null {
    const control = this.form.get(field);
    if (!control || !this.submitted || !control.errors) { return null; }
    if (control.errors.required) { return `${this.getFieldLabel(field)} is required.`; }
    if (control.errors.email) { return 'Invalid email format.'; }
    if (control.errors.pattern) {
      if (field === 'phone') { return 'Invalid phone format.'; }
      if (field === 'website') { return 'Invalid URL format.'; }
    }
    return null;
  }

  handleTypeChange(type: ContactType): void {
    const previousType = this.contactType;
    this.contactType = type;
    this.lastContactType = type;
    this.displayNameOverridden = false;
    this.submitted = false;
    this.onTypeChange.emit(type);
    // Only clear fields that belong to the OTHER type
    if (type === 'individual' && previousType === 'business') {
      this.form.get('name')?.setValue('');
    } else if (type === 'business' && previousType === 'individual') {
      this.form.get('firstName')?.setValue('');
      this.form.get('lastName')?.setValue('');
    }
    this.applyTypeValidators();
  }

  handleDisplayNameInput(): void {
    this.displayNameOverridden = true;
  }

  onNameFieldChange(): void {
    if (!this.displayNameOverridden && this.contactType === 'individual') {
      const firstName = this.form.get('firstName')?.value || '';
      const lastName = this.form.get('lastName')?.value || '';
      const generated = `${firstName} ${lastName}`.trim();
      this.form.get('displayName')?.setValue(generated, { emitEvent: false });
    }
  }

  submit(): void {
    this.submitted = true;
    this.form.updateValueAndValidity();
    if (this.form.invalid) { return; }

    const formValue = this.form.value;
    const addresses = (this.contact?.addresses || []).map(a => ({
      addressLine1: a.addressLine1,
      addressLine2: a.addressLine2,
      city: a.city,
      state: a.state,
      postalCode: a.postalCode,
      country: a.country,
      isPrimary: a.isPrimary
    }));
    const contactPersons = (this.contact?.contactPersons || []).map(cp => ({
      name: cp.name,
      designation: cp.designation,
      email: cp.email,
      phone: cp.phone
    }));
    const payload: ContactPayload = {
      type: this.contactType,
      firstName: formValue.firstName,
      lastName: formValue.lastName,
      name: formValue.name,
      displayName: formValue.displayName,
      title: formValue.title || '',
      department: formValue.department || '',
      industry: formValue.industry || '',
      email: formValue.email,
      phone: formValue.phone,
      mobile: formValue.mobile || '',
      fax: formValue.fax || '',
      website: formValue.website,
      taxNumber: formValue.taxNumber || '',
      registrationNumber: formValue.registrationNumber || '',
      currency: formValue.currency || '',
      paymentTerms: formValue.paymentTerms || '',
      creditLimit: formValue.creditLimit || null,
      accountCode: formValue.accountCode || '',
      isCustomer: formValue.isCustomer || false,
      isSupplier: formValue.isSupplier || false,
      sendETransaction: formValue.sendETransaction || false,
      notes: formValue.notes || '',
      bankName: formValue.bankName || '',
      bankAccountName: formValue.bankAccountName || '',
      bankAccountNumber: formValue.bankAccountNumber || '',
      addresses,
      contactPersons
    };
    this.onSubmit.emit(payload);
  }

  cancel(): void {
    this.onCancel.emit();
  }

  private buildForm(): void {
    this.form = this.fb.group({
      firstName: [''],
      lastName: [''],
      name: [''],
      displayName: ['', Validators.required],
      title: [''],
      department: [''],
      industry: [''],
      email: ['', Validators.email],
      phone: ['', Validators.pattern(PHONE_PATTERN)],
      mobile: ['', Validators.pattern(PHONE_PATTERN)],
      fax: ['', Validators.pattern(PHONE_PATTERN)],
      website: ['', Validators.pattern(URL_PATTERN)],
      taxNumber: [''],
      registrationNumber: [''],
      currency: [''],
      paymentTerms: [''],
      creditLimit: [null],
      accountCode: [''],
      isCustomer: [false],
      isSupplier: [false],
      sendETransaction: [false],
      notes: [''],
      bankName: [''],
      bankAccountName: [''],
      bankAccountNumber: ['']
    });
  }

  private applyTypeValidators(): void {
    if (!this.form) { return; }
    const firstName = this.form.get('firstName');
    const lastName = this.form.get('lastName');
    const name = this.form.get('name');

    if (this.contactType === 'individual') {
      firstName?.setValidators([Validators.required]);
      lastName?.setValidators([Validators.required]);
      name?.clearValidators();
    } else {
      firstName?.clearValidators();
      lastName?.clearValidators();
      name?.setValidators([Validators.required]);
    }
    firstName?.updateValueAndValidity({ emitEvent: false });
    lastName?.updateValueAndValidity({ emitEvent: false });
    name?.updateValueAndValidity({ emitEvent: false });
  }

  private patchForm(contact: Contact): void {
    this.form.patchValue({
      firstName: contact.firstName || '',
      lastName: contact.lastName || '',
      name: contact.name || '',
      displayName: contact.displayName || '',
      title: contact.title || '',
      department: contact.department || '',
      industry: contact.industry || '',
      email: contact.email || '',
      phone: contact.phone || '',
      mobile: contact.mobile || '',
      fax: contact.fax || '',
      website: contact.website || '',
      taxNumber: contact.taxNumber || '',
      registrationNumber: contact.registrationNumber || '',
      currency: contact.currency || '',
      paymentTerms: contact.paymentTerms || '',
      creditLimit: contact.creditLimit || null,
      accountCode: contact.accountCode || '',
      isCustomer: contact.isCustomer,
      isSupplier: contact.isSupplier,
      sendETransaction: contact.sendETransaction || false,
      notes: contact.notes || '',
      bankName: contact.bankName || '',
      bankAccountName: contact.bankAccountName || '',
      bankAccountNumber: contact.bankAccountNumber || ''
    });
  }

  private updateFieldVisibility(): void {
    if (this.contactType === 'individual') {
      this.form.get('name')?.setValue('');
    } else {
      this.form.get('firstName')?.setValue('');
      this.form.get('lastName')?.setValue('');
    }
  }

  private getFieldLabel(field: string): string {
    const labels: { [key: string]: string } = {
      firstName: 'First Name', lastName: 'Last Name', name: 'Name',
      displayName: 'Display Name', email: 'Email', phone: 'Phone', website: 'Website'
    };
    return labels[field] || field;
  }
}
