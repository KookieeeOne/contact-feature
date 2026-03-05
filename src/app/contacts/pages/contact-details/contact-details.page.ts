import { Component, OnInit, OnDestroy } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { ContactService } from '../../services/contact.service';
import { ThemeService } from '../../../theme.service';
import { Contact, ContactType, ContactPayload, Address, ContactPerson } from '../../models/contact.model';

export type FormMode = 'create' | 'edit' | 'view';

@Component({
  selector: 'app-contact-details-page',
  templateUrl: './contact-details.page.html',
  styleUrls: ['./contact-details.page.css']
})
export class ContactDetailsPage implements OnInit, OnDestroy {
  contact: Contact | null = null;
  mode: FormMode = 'create';
  contactType: ContactType = 'individual';
  displayNameOverridden = false;

  private contactId: number | null = null;
  private subscriptions = new Subscription();

  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private contactService: ContactService,
    public themeService: ThemeService
  ) {}

  ngOnInit(): void {
    const idParam = this.route.snapshot.paramMap.get('id');
    if (idParam) {
      this.contactId = Number(idParam);
      this.mode = 'edit';
      this.loadContact(this.contactId);
    } else {
      this.mode = 'create';
      this.contact = this.createEmptyContact();
    }
  }

  ngOnDestroy(): void {
    this.subscriptions.unsubscribe();
  }

  get pageTitle(): string {
    switch (this.mode) {
      case 'create': return 'Add New Contact';
      case 'edit': return 'Edit Contact';
      case 'view': return 'View Contact';
      default: return 'Contact';
    }
  }

  handleTypeChange(type: ContactType): void {
    this.contactType = type;
    if (this.contact) {
      this.contact = { ...this.contact, type };
      this.displayNameOverridden = false;
    }
  }

  handleSubmit(payload: ContactPayload): void {
    if (this.mode === 'create') {
      this.subscriptions.add(
        this.contactService.createContact(payload).subscribe(() => {
          this.router.navigate(['/contacts']);
        })
      );
    } else if (this.mode === 'edit' && this.contactId) {
      this.subscriptions.add(
        this.contactService.updateContact(this.contactId, payload).subscribe(() => {
          this.router.navigate(['/contacts']);
        })
      );
    }
  }

  handleCancel(): void {
    this.router.navigate(['/contacts']);
  }

  generateDisplayName(firstName: string, lastName: string): string {
    return `${firstName} ${lastName}`.trim();
  }

  setDisplayNameOverridden(overridden: boolean): void {
    this.displayNameOverridden = overridden;
  }

  handleAddAddress(address: Address): void {
    if (this.contact) {
      const addresses = [...this.contact.addresses, address];
      if (addresses.length === 1) {
        addresses[0] = { ...addresses[0], isPrimary: true };
      }
      this.contact = { ...this.contact, addresses };
    }
  }

  handleRemoveAddress(index: number): void {
    if (this.contact) {
      const addresses = this.contact.addresses.filter((_, i) => i !== index);
      if (addresses.length > 0 && !addresses.some(a => a.isPrimary)) {
        addresses[0] = { ...addresses[0], isPrimary: true };
      }
      this.contact = { ...this.contact, addresses };
    }
  }

  handleUpdateAddress(event: { index: number; address: Address }): void {
    if (this.contact) {
      const addresses = [...this.contact.addresses];
      addresses[event.index] = event.address;
      this.contact = { ...this.contact, addresses };
    }
  }

  handleSetPrimary(index: number): void {
    if (this.contact) {
      const addresses = this.contact.addresses.map((a, i) => ({
        ...a,
        isPrimary: i === index
      }));
      this.contact = { ...this.contact, addresses };
    }
  }

  handleAddContactPerson(person: ContactPerson): void {
    if (this.contact) {
      const contactPersons = [...this.contact.contactPersons, person];
      this.contact = { ...this.contact, contactPersons };
    }
  }

  handleRemoveContactPerson(index: number): void {
    if (this.contact) {
      const contactPersons = this.contact.contactPersons.filter((_, i) => i !== index);
      this.contact = { ...this.contact, contactPersons };
    }
  }

  handleUpdateContactPerson(event: { index: number; person: ContactPerson }): void {
    if (this.contact) {
      const contactPersons = [...this.contact.contactPersons];
      contactPersons[event.index] = event.person;
      this.contact = { ...this.contact, contactPersons };
    }
  }

  private loadContact(id: number): void {
    this.subscriptions.add(
      this.contactService.getContactById(id).subscribe(contact => {
        this.contact = contact;
        this.contactType = contact.type;
      })
    );
  }

  private createEmptyContact(): Contact {
    return {
      id: 0,
      type: this.contactType,
      displayName: '',
      isCustomer: false,
      isSupplier: false,
      sendETransaction: false,
      isActive: true,
      addresses: [],
      contactPersons: [],
      createdAt: '',
      updatedAt: ''
    };
  }
}
