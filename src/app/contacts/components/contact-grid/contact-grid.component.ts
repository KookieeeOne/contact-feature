import { Component, Input, Output, EventEmitter } from '@angular/core';
import { Contact, PaginationState, GridConfig } from '../../models/contact.model';

export interface GridColumn {
  dataField?: string;
  caption: string;
  allowReordering?: boolean;
  allowHiding?: boolean;
  cellTemplate?: string;
  readOnly?: boolean;
}

@Component({
  selector: 'app-contact-grid',
  templateUrl: './contact-grid.component.html',
  styleUrls: ['./contact-grid.component.css']
})
export class ContactGridComponent {
  @Input() contacts: Contact[] = [];
  @Input() pagination: PaginationState = { page: 1, perPage: 15, total: 0, totalPages: 0 };
  @Input() gridConfig: GridConfig = {
    allowColumnReordering: true,
    allowGrouping: true,
    exportToExcel: true,
    columnChooserEnabled: true
  };

  @Output() onPageChange = new EventEmitter<number>();
  @Output() onViewEdit = new EventEmitter<Contact>();
  @Output() onDelete = new EventEmitter<Contact>();
  @Output() onSelectionChange = new EventEmitter<Contact[]>();
  @Output() onColumnReorder = new EventEmitter<any>();
  @Output() onGroupChange = new EventEmitter<any>();

  readonly typeFilterData = [
    { text: 'Individual', value: 'individual' },
    { text: 'Business', value: 'business' }
  ];

  readonly statusFilterData = [
    { text: 'Active', value: true },
    { text: 'Inactive', value: false }
  ];

  readonly columns: GridColumn[] = [
    { dataField: 'type', caption: 'Type' },
    { dataField: 'displayName', caption: 'Name' },
    { dataField: 'isCustomer', caption: 'Customer' },
    { dataField: 'isSupplier', caption: 'Supplier' },
    { dataField: 'connectStatus', caption: 'Connect', readOnly: true },
    { caption: 'Action', cellTemplate: 'actionTemplate' }
  ];

  getConnectDisplay(value: string | undefined | null): string {
    return value || '-';
  }

  getCustomerDisplay(value: boolean): string {
    return value ? 'Yes' : 'No';
  }

  getSupplierDisplay(value: boolean): string {
    return value ? 'Yes' : 'No';
  }

  viewEdit(contact: Contact): void {
    this.onViewEdit.emit(contact);
  }

  deleteContact(contact: Contact): void {
    this.onDelete.emit(contact);
  }

  handleSelectionChanged(event: any): void {
    this.onSelectionChange.emit(event.selectedRowsData || []);
  }

  goToPage(page: number): void {
    if (page >= 1 && page <= this.pagination.totalPages) {
      this.onPageChange.emit(page);
    }
  }

  handleColumnReorder(event: any): void {
    this.onColumnReorder.emit(event);
  }

  handleGroupChange(event: any): void {
    this.onGroupChange.emit(event);
  }

  get pages(): number[] {
    const result: number[] = [];
    for (let i = 1; i <= this.pagination.totalPages; i++) {
      result.push(i);
    }
    return result;
  }
}
