import { Component, Input, Output, EventEmitter } from '@angular/core';
import { Address } from '../../models/contact.model';

@Component({
  selector: 'app-address-list',
  templateUrl: './address-list.component.html',
  styleUrls: ['./address-list.component.css']
})
export class AddressListComponent {
  @Input() addresses: Address[] = [];
  @Input() readonly = false;

  @Output() onAdd = new EventEmitter<Address>();
  @Output() onRemove = new EventEmitter<number>();
  @Output() onUpdate = new EventEmitter<{ index: number; address: Address }>();
  @Output() onSetPrimary = new EventEmitter<number>();

  expandedIndex: number | null = null;

  toggleExpand(index: number): void {
    this.expandedIndex = this.expandedIndex === index ? null : index;
  }

  addAddress(): void {
    const newAddress: Address = {
      addressLine1: '',
      city: '',
      country: '',
      isPrimary: this.addresses.length === 0
    };
    this.onAdd.emit(newAddress);
    this.expandedIndex = this.addresses.length;
  }

  removeAddress(index: number): void {
    const wasPrimary = this.addresses[index]?.isPrimary;
    this.onRemove.emit(index);
    if (wasPrimary && this.addresses.length > 1) {
      const newPrimaryIndex = index === 0 ? 1 : 0;
      this.onSetPrimary.emit(newPrimaryIndex > index ? newPrimaryIndex - 1 : newPrimaryIndex);
    }
    if (this.expandedIndex === index) {
      this.expandedIndex = null;
    }
  }

  setPrimary(index: number): void {
    this.onSetPrimary.emit(index);
  }

  updateField(index: number, field: keyof Address, value: string): void {
    const updated = { ...this.addresses[index], [field]: value };
    this.onUpdate.emit({ index, address: updated });
  }

  getAddressLabel(address: Address, index: number): string {
    const parts = [address.addressLine1, address.city, address.country].filter(Boolean);
    return parts.length > 0 ? parts.join(', ') : `Address ${index + 1}`;
  }
}
