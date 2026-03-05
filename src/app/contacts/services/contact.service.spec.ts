import { TestBed } from '@angular/core/testing';
import { of } from 'rxjs';
import { ContactService } from './contact.service';
import { ContactApiService } from './contact-api.service';
import {
  Contact,
  ContactPayload,
  FilterState,
  PaginatedResponse,
  PaginationState,
  PdfExportOptions
} from '../models/contact.model';

describe('ContactService', () => {
  let service: ContactService;
  let apiSpy: jasmine.SpyObj<ContactApiService>;

  const mockContact: Contact = {
    id: 1,
    type: 'individual',
    firstName: 'John',
    lastName: 'Doe',
    displayName: 'John Doe',
    email: 'john@test.com',
    isCustomer: true,
    isSupplier: false,
    sendETransaction: false,
    isActive: true,
    addresses: [],
    contactPersons: [],
    createdAt: '2024-01-01T00:00:00Z',
    updatedAt: '2024-01-01T00:00:00Z'
  };

  const mockPaginatedResponse: PaginatedResponse<Contact> = {
    data: [mockContact],
    pagination: { page: 1, perPage: 15, total: 1, totalPages: 1 }
  };

  beforeEach(() => {
    apiSpy = jasmine.createSpyObj('ContactApiService', [
      'getContacts', 'getContact', 'createContact', 'updateContact',
      'deleteContact', 'exportPdf'
    ]);
    apiSpy.getContacts.and.returnValue(of(mockPaginatedResponse));
    apiSpy.getContact.and.returnValue(of(mockContact));
    apiSpy.createContact.and.returnValue(of(mockContact));
    apiSpy.updateContact.and.returnValue(of(mockContact));
    apiSpy.deleteContact.and.returnValue(of(undefined as any));
    apiSpy.exportPdf.and.returnValue(of(new Blob()));

    TestBed.configureTestingModule({
      providers: [
        ContactService,
        { provide: ContactApiService, useValue: apiSpy }
      ]
    });
    service = TestBed.inject(ContactService);
  });

  describe('initial state', () => {
    it('should emit empty contacts array initially', (done) => {
      service.contacts$.subscribe(contacts => {
        expect(contacts).toEqual([]);
        done();
      });
    });

    it('should emit default filters initially', (done) => {
      service.filters$.subscribe(filters => {
        expect(filters.includeInactive).toBe(false);
        expect(filters.role).toBe('all');
        expect(filters.search).toBe('');
        done();
      });
    });

    it('should emit default pagination initially', (done) => {
      service.pagination$.subscribe(pagination => {
        expect(pagination.page).toBe(1);
        expect(pagination.perPage).toBe(15);
        expect(pagination.total).toBe(0);
        expect(pagination.totalPages).toBe(0);
        done();
      });
    });
  });

  describe('loadContacts', () => {
    it('should call API with correct params and update subjects', () => {
      const filters: FilterState = { includeInactive: true, role: 'customer', search: 'John' };
      service.loadContacts(filters, 2);

      expect(apiSpy.getContacts).toHaveBeenCalledWith({
        page: 2,
        perPage: 15,
        includeInactive: true,
        role: 'customer',
        search: 'John'
      });
    });

    it('should update contacts$ after loading', (done) => {
      const filters: FilterState = { includeInactive: false, role: 'all', search: '' };
      service.loadContacts(filters, 1);

      // BehaviorSubject emits synchronously after subscribe call in loadContacts
      service.contacts$.subscribe(contacts => {
        if (contacts.length > 0) {
          expect(contacts[0].displayName).toBe('John Doe');
          done();
        }
      });
    });

    it('should update filters$ after loading', (done) => {
      const filters: FilterState = { includeInactive: true, role: 'supplier', search: 'test' };
      service.loadContacts(filters, 1);

      service.filters$.subscribe(f => {
        if (f.role === 'supplier') {
          expect(f.includeInactive).toBe(true);
          expect(f.search).toBe('test');
          done();
        }
      });
    });

    it('should update pagination$ after loading', (done) => {
      const filters: FilterState = { includeInactive: false, role: 'all', search: '' };
      service.loadContacts(filters, 1);

      service.pagination$.subscribe(p => {
        if (p.total > 0) {
          expect(p.page).toBe(1);
          expect(p.perPage).toBe(15);
          expect(p.total).toBe(1);
          expect(p.totalPages).toBe(1);
          done();
        }
      });
    });
  });

  describe('getContactById', () => {
    it('should delegate to API and return contact', (done) => {
      service.getContactById(1).subscribe(contact => {
        expect(contact.id).toBe(1);
        expect(contact.displayName).toBe('John Doe');
        expect(apiSpy.getContact).toHaveBeenCalledWith(1);
        done();
      });
    });
  });

  describe('createContact', () => {
    it('should delegate to API and reload contacts', (done) => {
      const payload: ContactPayload = {
        type: 'individual',
        firstName: 'Alice',
        lastName: 'Smith',
        displayName: 'Alice Smith',
        isCustomer: true,
        isSupplier: false,
        sendETransaction: false,
        addresses: [],
        contactPersons: []
      };

      service.createContact(payload).subscribe(contact => {
        expect(apiSpy.createContact).toHaveBeenCalledWith(payload);
        expect(apiSpy.getContacts).toHaveBeenCalled();
        done();
      });
    });
  });

  describe('updateContact', () => {
    it('should delegate to API and reload contacts', (done) => {
      const payload: ContactPayload = {
        type: 'individual',
        firstName: 'Updated',
        lastName: 'Name',
        displayName: 'Updated Name',
        isCustomer: true,
        isSupplier: false,
        sendETransaction: false,
        addresses: [],
        contactPersons: []
      };

      service.updateContact(1, payload).subscribe(contact => {
        expect(apiSpy.updateContact).toHaveBeenCalledWith(1, payload);
        expect(apiSpy.getContacts).toHaveBeenCalled();
        done();
      });
    });
  });

  describe('deleteContact', () => {
    it('should delegate to API and reload contacts', (done) => {
      service.deleteContact(1).subscribe(() => {
        expect(apiSpy.deleteContact).toHaveBeenCalledWith(1);
        expect(apiSpy.getContacts).toHaveBeenCalled();
        done();
      });
    });
  });

  describe('exportPdf', () => {
    it('should delegate to API and return blob', (done) => {
      const options: PdfExportOptions = { scope: 'all', content: 'grid-only' };
      service.exportPdf(options).subscribe(blob => {
        expect(blob).toBeTruthy();
        expect(apiSpy.exportPdf).toHaveBeenCalledWith(options);
        done();
      });
    });
  });
});
