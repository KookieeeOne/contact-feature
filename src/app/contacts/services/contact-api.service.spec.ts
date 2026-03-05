import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { ContactApiService } from './contact-api.service';
import { environment } from '../../../environments/environment';
import { ContactPayload, PdfExportOptions } from '../models/contact.model';

describe('ContactApiService', () => {
  let service: ContactApiService;
  let httpMock: HttpTestingController;
  const baseUrl = `${environment.apiBaseUrl}/contacts`;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [ContactApiService]
    });
    service = TestBed.inject(ContactApiService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  describe('getContacts', () => {
    it('should send GET request with query params and map snake_case response to camelCase', () => {
      const mockResponse = {
        data: [{
          id: 1,
          type: 'individual',
          first_name: 'John',
          last_name: 'Doe',
          display_name: 'John Doe',
          email: 'john@example.com',
          phone: '+123',
          website: null,
          is_customer: true,
          is_supplier: false,
          send_e_transaction: false,
          is_active: true,
          connect_status: null,
          addresses: [{
            id: 10,
            contact_id: 1,
            address_line_1: '123 Main St',
            address_line_2: null,
            city: 'Springfield',
            state: 'IL',
            postal_code: '62701',
            country: 'US',
            is_primary: true
          }],
          contact_persons: [],
          created_at: '2024-01-01T00:00:00Z',
          updated_at: '2024-01-01T00:00:00Z'
        }],
        pagination: { page: 1, per_page: 15, total: 1, total_pages: 1 }
      };

      service.getContacts({ page: 1, perPage: 15, includeInactive: false, role: 'customer', search: 'John' })
        .subscribe(result => {
          expect(result.data.length).toBe(1);
          const contact = result.data[0];
          expect(contact.firstName).toBe('John');
          expect(contact.lastName).toBe('Doe');
          expect(contact.displayName).toBe('John Doe');
          expect(contact.isCustomer).toBe(true);
          expect(contact.isSupplier).toBe(false);
          expect(contact.sendETransaction).toBe(false);
          expect(contact.isActive).toBe(true);
          expect(contact.addresses[0].addressLine1).toBe('123 Main St');
          expect(contact.addresses[0].postalCode).toBe('62701');
          expect(contact.addresses[0].isPrimary).toBe(true);
          expect(result.pagination.perPage).toBe(15);
          expect(result.pagination.totalPages).toBe(1);
        });

      const req = httpMock.expectOne(r =>
        r.url === baseUrl &&
        r.params.get('page') === '1' &&
        r.params.get('per_page') === '15' &&
        r.params.get('include_inactive') === 'false' &&
        r.params.get('role') === 'customer' &&
        r.params.get('search') === 'John'
      );
      expect(req.request.method).toBe('GET');
      req.flush(mockResponse);
    });

    it('should omit empty search param', () => {
      service.getContacts({ page: 1, search: '' }).subscribe();
      const req = httpMock.expectOne(r => r.url === baseUrl && !r.params.has('search'));
      expect(req.request.method).toBe('GET');
      req.flush({ data: [], pagination: { page: 1, per_page: 15, total: 0, total_pages: 0 } });
    });
  });

  describe('getContact', () => {
    it('should send GET request and map response', () => {
      const mockResponse = {
        id: 2,
        type: 'business',
        name: 'Acme Corp',
        display_name: 'Acme Corp',
        is_customer: true,
        is_supplier: true,
        send_e_transaction: true,
        is_active: true,
        connect_status: 'connected',
        addresses: [],
        contact_persons: [{
          id: 5,
          contact_id: 2,
          name: 'Jane',
          designation: 'Manager',
          email: 'jane@acme.com',
          phone: '+456'
        }],
        created_at: '2024-01-01T00:00:00Z',
        updated_at: '2024-01-01T00:00:00Z'
      };

      service.getContact(2).subscribe(contact => {
        expect(contact.id).toBe(2);
        expect(contact.type).toBe('business');
        expect(contact.displayName).toBe('Acme Corp');
        expect(contact.sendETransaction).toBe(true);
        expect(contact.connectStatus).toBe('connected');
        expect(contact.contactPersons.length).toBe(1);
        expect(contact.contactPersons[0].contactId).toBe(2);
      });

      const req = httpMock.expectOne(`${baseUrl}/2`);
      expect(req.request.method).toBe('GET');
      req.flush(mockResponse);
    });
  });

  describe('createContact', () => {
    it('should send POST request with snake_case body and map response', () => {
      const payload: ContactPayload = {
        type: 'individual',
        firstName: 'Alice',
        lastName: 'Smith',
        displayName: 'Alice Smith',
        email: 'alice@test.com',
        isCustomer: true,
        isSupplier: false,
        sendETransaction: false,
        addresses: [{
          addressLine1: '456 Oak Ave',
          city: 'Portland',
          country: 'US',
          isPrimary: true
        }],
        contactPersons: []
      };

      service.createContact(payload).subscribe(contact => {
        expect(contact.displayName).toBe('Alice Smith');
      });

      const req = httpMock.expectOne(baseUrl);
      expect(req.request.method).toBe('POST');
      expect(req.request.body.first_name).toBe('Alice');
      expect(req.request.body.last_name).toBe('Smith');
      expect(req.request.body.display_name).toBe('Alice Smith');
      expect(req.request.body.is_customer).toBe(true);
      expect(req.request.body.send_e_transaction).toBe(false);
      expect(req.request.body.addresses[0].address_line_1).toBe('456 Oak Ave');
      expect(req.request.body.addresses[0].is_primary).toBe(true);
      req.flush({
        id: 3, type: 'individual', first_name: 'Alice', last_name: 'Smith',
        display_name: 'Alice Smith', is_customer: true, is_supplier: false,
        send_e_transaction: false, is_active: true, addresses: [], contact_persons: [],
        created_at: '2024-01-01T00:00:00Z', updated_at: '2024-01-01T00:00:00Z'
      });
    });
  });

  describe('updateContact', () => {
    it('should send PUT request with snake_case body', () => {
      const payload: ContactPayload = {
        type: 'business',
        name: 'Updated Corp',
        displayName: 'Updated Corp',
        isCustomer: false,
        isSupplier: true,
        sendETransaction: true,
        addresses: [],
        contactPersons: [{ name: 'Bob', designation: 'CEO', email: 'bob@corp.com' }]
      };

      service.updateContact(5, payload).subscribe();

      const req = httpMock.expectOne(`${baseUrl}/5`);
      expect(req.request.method).toBe('PUT');
      expect(req.request.body.display_name).toBe('Updated Corp');
      expect(req.request.body.is_supplier).toBe(true);
      expect(req.request.body.contact_persons[0].name).toBe('Bob');
      req.flush({
        id: 5, type: 'business', name: 'Updated Corp', display_name: 'Updated Corp',
        is_customer: false, is_supplier: true, send_e_transaction: true, is_active: true,
        addresses: [], contact_persons: [],
        created_at: '2024-01-01T00:00:00Z', updated_at: '2024-01-01T00:00:00Z'
      });
    });
  });

  describe('deleteContact', () => {
    it('should send DELETE request', () => {
      service.deleteContact(7).subscribe();
      const req = httpMock.expectOne(`${baseUrl}/7`);
      expect(req.request.method).toBe('DELETE');
      req.flush(null);
    });
  });

  describe('checkTransactionLinks', () => {
    it('should send GET request and return linked status', () => {
      service.checkTransactionLinks(3).subscribe(result => {
        expect(result.linked).toBe(true);
      });
      const req = httpMock.expectOne(`${baseUrl}/3/transaction-links`);
      expect(req.request.method).toBe('GET');
      req.flush({ linked: true });
    });
  });

  describe('exportPdf', () => {
    it('should send GET request with export options and return blob', () => {
      const options: PdfExportOptions = {
        scope: 'filtered',
        content: 'grid-with-details',
        filters: { includeInactive: false, role: 'customer', search: 'test' }
      };

      service.exportPdf(options).subscribe(blob => {
        expect(blob).toBeTruthy();
      });

      const req = httpMock.expectOne(r =>
        r.url === `${baseUrl}/export/pdf` &&
        r.params.get('scope') === 'filtered' &&
        r.params.get('content') === 'grid-with-details' &&
        r.params.get('include_inactive') === 'false' &&
        r.params.get('role') === 'customer' &&
        r.params.get('search') === 'test'
      );
      expect(req.request.method).toBe('GET');
      expect(req.request.responseType).toBe('blob');
      req.flush(new Blob(['pdf-content'], { type: 'application/pdf' }));
    });

    it('should send GET request without filter params when no filters provided', () => {
      const options: PdfExportOptions = { scope: 'all', content: 'grid-only' };

      service.exportPdf(options).subscribe();

      const req = httpMock.expectOne(r =>
        r.url === `${baseUrl}/export/pdf` &&
        r.params.get('scope') === 'all' &&
        r.params.get('content') === 'grid-only' &&
        !r.params.has('include_inactive')
      );
      expect(req.request.method).toBe('GET');
      req.flush(new Blob());
    });
  });
});
