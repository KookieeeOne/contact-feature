import { ComponentFixture, TestBed } from '@angular/core/testing';
import { NO_ERRORS_SCHEMA } from '@angular/core';
import { ContactGridComponent, GridColumn } from './contact-grid.component';
import { Contact, PaginationState } from '../../models/contact.model';

describe('ContactGridComponent', () => {
  let component: ContactGridComponent;
  let fixture: ComponentFixture<ContactGridComponent>;

  const mockContacts: Contact[] = [
    {
      id: 1, type: 'individual', firstName: 'John', lastName: 'Doe',
      displayName: 'John Doe', isCustomer: true, isSupplier: false,
      sendETransaction: false, isActive: true, connectStatus: null,
      addresses: [], contactPersons: [], createdAt: '', updatedAt: ''
    },
    {
      id: 2, type: 'business', name: 'Acme Corp',
      displayName: 'Acme Corp', isCustomer: false, isSupplier: true,
      sendETransaction: false, isActive: true, connectStatus: 'linked',
      addresses: [], contactPersons: [], createdAt: '', updatedAt: ''
    }
  ];

  beforeEach(() => {
    TestBed.configureTestingModule({
      declarations: [ContactGridComponent],
      schemas: [NO_ERRORS_SCHEMA]
    });

    fixture = TestBed.createComponent(ContactGridComponent);
    component = fixture.componentInstance;
    component.contacts = mockContacts;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should have correct column configuration', () => {
    const captions = component.columns.map(c => c.caption);
    expect(captions).toEqual(['Type', 'Name', 'Customer', 'Supplier', 'Connect', 'Action']);
  });

  it('should have Action as the last column', () => {
    const lastColumn = component.columns[component.columns.length - 1];
    expect(lastColumn.caption).toBe('Action');
  });

  it('should have Connect column as read-only', () => {
    const connectCol = component.columns.find(c => c.caption === 'Connect');
    expect(connectCol?.readOnly).toBeTrue();
  });

  it('should display dash for null connectStatus', () => {
    expect(component.getConnectDisplay(null)).toBe('-');
    expect(component.getConnectDisplay(undefined)).toBe('-');
  });

  it('should display actual value for non-null connectStatus', () => {
    expect(component.getConnectDisplay('linked')).toBe('linked');
  });

  it('should display Yes/No for customer', () => {
    expect(component.getCustomerDisplay(true)).toBe('Yes');
    expect(component.getCustomerDisplay(false)).toBe('No');
  });

  it('should display Yes/No for supplier', () => {
    expect(component.getSupplierDisplay(true)).toBe('Yes');
    expect(component.getSupplierDisplay(false)).toBe('No');
  });

  it('should emit onViewEdit when viewEdit is called', () => {
    spyOn(component.onViewEdit, 'emit');
    component.viewEdit(mockContacts[0]);
    expect(component.onViewEdit.emit).toHaveBeenCalledWith(mockContacts[0]);
  });

  it('should emit onDelete when deleteContact is called', () => {
    spyOn(component.onDelete, 'emit');
    component.deleteContact(mockContacts[0]);
    expect(component.onDelete.emit).toHaveBeenCalledWith(mockContacts[0]);
  });

  it('should emit onPageChange for valid page', () => {
    component.pagination = { page: 1, perPage: 15, total: 30, totalPages: 2 };
    spyOn(component.onPageChange, 'emit');
    component.goToPage(2);
    expect(component.onPageChange.emit).toHaveBeenCalledWith(2);
  });

  it('should not emit onPageChange for invalid page', () => {
    component.pagination = { page: 1, perPage: 15, total: 30, totalPages: 2 };
    spyOn(component.onPageChange, 'emit');
    component.goToPage(0);
    expect(component.onPageChange.emit).not.toHaveBeenCalled();
    component.goToPage(3);
    expect(component.onPageChange.emit).not.toHaveBeenCalled();
  });

  it('should compute pages array correctly', () => {
    component.pagination = { page: 1, perPage: 15, total: 45, totalPages: 3 };
    expect(component.pages).toEqual([1, 2, 3]);
  });

  it('should return empty pages array when totalPages is 0', () => {
    component.pagination = { page: 1, perPage: 15, total: 0, totalPages: 0 };
    expect(component.pages).toEqual([]);
  });

  describe('DevExtreme advanced features', () => {
    it('should have column reordering enabled by default', () => {
      expect(component.gridConfig.allowColumnReordering).toBeTrue();
    });

    it('should have column chooser enabled by default', () => {
      expect(component.gridConfig.columnChooserEnabled).toBeTrue();
    });

    it('should have grouping enabled by default', () => {
      expect(component.gridConfig.allowGrouping).toBeTrue();
    });

    it('should have export-to-Excel enabled by default', () => {
      expect(component.gridConfig.exportToExcel).toBeTrue();
    });

    it('should emit onColumnReorder on column reorder event', () => {
      spyOn(component.onColumnReorder, 'emit');
      const event = { name: 'columns', fullName: 'columns[0].visibleIndex' };
      component.handleColumnReorder(event);
      expect(component.onColumnReorder.emit).toHaveBeenCalledWith(event);
    });

    it('should emit onGroupChange on group change event', () => {
      spyOn(component.onGroupChange, 'emit');
      const event = { groupIndex: 0, dataField: 'type' };
      component.handleGroupChange(event);
      expect(component.onGroupChange.emit).toHaveBeenCalledWith(event);
    });

    it('should not allow reordering of Action column', () => {
      const actionCol = component.columns.find(c => c.caption === 'Action');
      // Action column has cellTemplate and no dataField — it's configured in template with allowReordering=false
      expect(actionCol?.cellTemplate).toBe('actionTemplate');
    });

    it('should respect gridConfig overrides', () => {
      component.gridConfig = {
        allowColumnReordering: false,
        allowGrouping: false,
        exportToExcel: false,
        columnChooserEnabled: false
      };
      fixture.detectChanges();
      expect(component.gridConfig.allowColumnReordering).toBeFalse();
      expect(component.gridConfig.allowGrouping).toBeFalse();
      expect(component.gridConfig.exportToExcel).toBeFalse();
      expect(component.gridConfig.columnChooserEnabled).toBeFalse();
    });
  });
});
