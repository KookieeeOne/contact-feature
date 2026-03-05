import { Component, Input, Output, EventEmitter } from '@angular/core';
import { ContactPerson } from '../../models/contact.model';

@Component({
  selector: 'app-contact-person-list',
  templateUrl: './contact-person-list.component.html',
  styleUrls: ['./contact-person-list.component.css']
})
export class ContactPersonListComponent {
  @Input() contactPersons: ContactPerson[] = [];
  @Input() readonly = false;

  @Output() onAdd = new EventEmitter<ContactPerson>();
  @Output() onRemove = new EventEmitter<number>();
  @Output() onUpdate = new EventEmitter<{ index: number; person: ContactPerson }>();

  expandedIndex: number | null = null;

  toggleExpand(index: number): void {
    this.expandedIndex = this.expandedIndex === index ? null : index;
  }

  addPerson(): void {
    const newPerson: ContactPerson = { name: '', designation: '', email: '', phone: '' };
    this.onAdd.emit(newPerson);
    this.expandedIndex = this.contactPersons.length;
  }

  removePerson(index: number): void {
    this.onRemove.emit(index);
    if (this.expandedIndex === index) {
      this.expandedIndex = null;
    }
  }

  updateField(index: number, field: keyof ContactPerson, value: string): void {
    const updated = { ...this.contactPersons[index], [field]: value };
    this.onUpdate.emit({ index, person: updated });
  }

  getPersonLabel(person: ContactPerson, index: number): string {
    const parts = [person.name, person.designation].filter(Boolean);
    return parts.length > 0 ? parts.join(' — ') : `Contact Person ${index + 1}`;
  }
}
