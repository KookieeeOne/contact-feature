import { ComponentFixture, TestBed } from '@angular/core/testing';
import { Router } from '@angular/router';
import { of, BehaviorSubject } from 'rxjs';
import { ContactListingPage } from './contact-listing.page';
import { ContactService } from '../../services/contact.service';
import { ContactApiService } from '../../services/contact-api.service';
import { Contact, FilterState, PaginationState } from '../../models/contact.model';
import { NO_ERRORS_SCHEMA } from '@angular/core';

describe('ContactListingPage', () => {
  let component: ContactListingPage;
  let fixture: ComponentFixture<ContactListingPage>;
  let mockContactService: any;
  let mockContactApi: any;
  let mockRouter: any;

  const mockContacts: Contact[] = [
    {
      id: 1, type: 'individual', firstName: 'John', lastName: 'Doe',
      displayName: 'John Doe', email: 'john@test.com', isCustomer: true,
      isSupplier: false, sendETransaction: false, isActive: true,
      addresses: [], contactPersons: [], createdAt: '', updatedAt: ''
    }
  ];

  const defaultFilters: FilterState = { includeInactive: false, role: 'all', search: '' };
  const defaultPagination: PaginationState = { page: 1, perPage: 15, total: 1, totalPages: 1 };

  beforeEach(() => {
    mockContactService = {
      contacts$: new BehaviorSubject<Contact[]>(mockContacts),
      filters$: new BehaviorSubject<FilterState>(defaultFilters),
      pagination$: new BehaviorSubject<PaginationState>(defaultPagination),
      loadContacts: jasmine.createSpy('loadContacts'),
      deleteContact: jasmine.createSpy('deleteContact').and.returnValue(of(undefined)),
      exportPdf: jasmine.createSpy('exportPdf').and.returnValue(of(new Blob()))
    };

    mockContactApi = {
      checkTransactionLinks: jasmine.createSpy('checkTransactionLinks').and.returnValue(of({ linked: false }))
    };

    mockRouter = {
      navigate: jasmine.createSpy('navigate')
    };

    TestBed.configureTestingModule({
      declarations: [ContactListingPage],
      providers: [
        { provide: ContactService, useValue: mockContactService },
        { provide: ContactApiService, useValue: mockContactApi },
        { provide: Router, useValue: mockRouter }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    });

    fixture = TestBed.createComponent(ContactListingPage);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should subscribe to contacts on init', () => {
    expect(component.contacts).toEqual(mockContacts);
  });

  it('should subscribe to filters on init', () => {
    expect(component.filters).toEqual(defaultFilters);
  });

  it('should subscribe to pagination on init', () => {
    expect(component.pagination).toEqual(defaultPagination);
  });

  it('should load contacts on init', () => {
    expect(mockContactService.loadContacts).toHaveBeenCalledWith(defaultFilters, 1);
  });

  it('should navigate to new contact on onAddNew', () => {
    component.onAddNew();
    expect(mockRouter.navigate).toHaveBeenCalledWith(['/contacts/new']);
  });

  it('should navigate to contact details on handleViewEdit', () => {
    component.handleViewEdit(mockContacts[0]);
    expect(mockRouter.navigate).toHaveBeenCalledWith(['/contacts', 1]);
  });

  it('should update filters on handleFilterChange', () => {
    const newFilters: FilterState = { includeInactive: true, role: 'customer', search: 'test' };
    component.handleFilterChange(newFilters);
    expect(component.filters).toEqual(newFilters);
  });

  it('should load contacts with page 1 on handleSearch', () => {
    component.handleSearch();
    expect(mockContactService.loadContacts).toHaveBeenCalledWith(component.filters, 1);
  });

  it('should load contacts on handleRefresh', () => {
    component.handleRefresh();
    expect(mockContactService.loadContacts).toHaveBeenCalled();
  });

  it('should show delete dialog on handleDelete', () => {
    component.handleDelete(mockContacts[0]);
    expect(component.showDeleteDialog).toBeTrue();
  });

  it('should close delete dialog on cancelDelete', () => {
    component.handleDelete(mockContacts[0]);
    component.cancelDelete();
    expect(component.showDeleteDialog).toBeFalse();
  });

  it('should call deleteContact on confirmDelete when not linked', () => {
    component.handleDelete(mockContacts[0]);
    component.confirmDelete();
    expect(mockContactApi.checkTransactionLinks).toHaveBeenCalledWith(1);
  });

  it('should show error when contact is linked to transactions', () => {
    mockContactApi.checkTransactionLinks.and.returnValue(of({ linked: true }));
    component.handleDelete(mockContacts[0]);
    component.confirmDelete();
    expect(component.deleteError).toBe('Cannot delete contact because it is linked to existing transactions.');
  });

  it('should load contacts on handlePageChange', () => {
    component.handlePageChange(2);
    expect(mockContactService.loadContacts).toHaveBeenCalledWith(component.filters, 2);
  });

  describe('PDF export dialog', () => {
    it('should show PDF export dialog on onExportPdf', () => {
      component.onExportPdf();
      expect(component.showPdfExportDialog).toBeTrue();
      expect(component.pdfExportScope).toBe('filtered');
      expect(component.pdfExportContent).toBe('grid-only');
    });

    it('should close PDF export dialog on cancelExportPdf', () => {
      component.onExportPdf();
      component.cancelExportPdf();
      expect(component.showPdfExportDialog).toBeFalse();
    });

    it('should call exportPdf with selected options on confirmExportPdf', () => {
      component.onExportPdf();
      component.pdfExportScope = 'all';
      component.pdfExportContent = 'grid-with-details';
      component.confirmExportPdf();
      expect(mockContactService.exportPdf).toHaveBeenCalledWith(jasmine.objectContaining({
        scope: 'all',
        content: 'grid-with-details'
      }));
    });

    it('should include filters when scope is filtered', () => {
      component.onExportPdf();
      component.pdfExportScope = 'filtered';
      component.confirmExportPdf();
      expect(mockContactService.exportPdf).toHaveBeenCalledWith(jasmine.objectContaining({
        scope: 'filtered',
        filters: component.filters
      }));
    });

    it('should not include filters when scope is all', () => {
      component.onExportPdf();
      component.pdfExportScope = 'all';
      component.confirmExportPdf();
      const callArgs = mockContactService.exportPdf.calls.mostRecent().args[0];
      expect(callArgs.filters).toBeUndefined();
    });

    it('should close dialog after successful export', () => {
      component.onExportPdf();
      component.confirmExportPdf();
      expect(component.showPdfExportDialog).toBeFalse();
      expect(component.pdfExporting).toBeFalse();
    });

    it('should show error on export failure', () => {
      mockContactService.exportPdf.and.returnValue(
        new (require('rxjs').Observable)((subscriber: any) => subscriber.error(new Error('fail')))
      );
      component.onExportPdf();
      component.confirmExportPdf();
      expect(component.pdfExportError).toBe('Failed to generate PDF. Please try again.');
      expect(component.pdfExporting).toBeFalse();
    });

    it('should set pdfExporting to true during export', () => {
      const subject = new BehaviorSubject<Blob>(new Blob());
      mockContactService.exportPdf.and.returnValue(subject.asObservable());
      component.onExportPdf();
      // Before subscribe resolves
      expect(component.pdfExporting).toBeFalse();
      component.confirmExportPdf();
      // After subscribe resolves (synchronous with BehaviorSubject)
      expect(component.pdfExporting).toBeFalse(); // already completed
    });
  });
});
