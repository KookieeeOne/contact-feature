import { Component, Input, Output, EventEmitter } from '@angular/core';
import { FilterState } from '../../models/contact.model';

@Component({
  selector: 'app-contact-filters',
  templateUrl: './contact-filters.component.html',
  styleUrls: ['./contact-filters.component.css']
})
export class ContactFiltersComponent {
  @Input() filters: FilterState = { includeInactive: false, role: 'all', search: '' };

  @Output() onFilterChange = new EventEmitter<FilterState>();
  @Output() onSearch = new EventEmitter<void>();
  @Output() onRefresh = new EventEmitter<void>();

  readonly roleOptions = [
    { value: 'all', label: 'All' },
    { value: 'customer', label: 'Customer' },
    { value: 'supplier', label: 'Supplier' }
  ];

  readonly typeOptions = [
    { value: 'all', label: 'All Types' },
    { value: 'individual', label: 'Individual' },
    { value: 'business', label: 'Business' }
  ];

  onInactiveToggle(value: boolean): void {
    this.filters = { ...this.filters, includeInactive: value };
    this.onFilterChange.emit(this.filters);
    this.onSearch.emit();
  }

  onRoleChange(value: string): void {
    this.filters = { ...this.filters, role: value as FilterState['role'] };
    this.onFilterChange.emit(this.filters);
    this.onSearch.emit();
  }

  onTypeChange(value: string): void {
    this.filters = { ...this.filters, contactType: value as any };
    this.onFilterChange.emit(this.filters);
    this.onSearch.emit();
  }

  onSearchInput(value: string): void {
    this.filters = { ...this.filters, search: value };
    this.onFilterChange.emit(this.filters);
  }

  onSearchKeyDown(event: KeyboardEvent): void {
    if (event.key === 'Enter') {
      this.onSearch.emit();
    }
  }

  search(): void {
    this.onSearch.emit();
  }

  refresh(): void {
    this.onRefresh.emit();
  }
}
