import { Injectable } from '@angular/core';
import { BehaviorSubject, Observable } from 'rxjs';
import { tap } from 'rxjs/operators';
import { ContactApiService } from './contact-api.service';
import {
  Contact,
  ContactPayload,
  FilterState,
  PaginationState,
  PdfExportOptions
} from '../models/contact.model';

const DEFAULT_FILTERS: FilterState = {
  includeInactive: false,
  role: 'all',
  search: ''
};

const DEFAULT_PAGINATION: PaginationState = {
  page: 1,
  perPage: 15,
  total: 0,
  totalPages: 0
};

@Injectable()
export class ContactService {
  private contactsSubject = new BehaviorSubject<Contact[]>([]);
  private filtersSubject = new BehaviorSubject<FilterState>(DEFAULT_FILTERS);
  private paginationSubject = new BehaviorSubject<PaginationState>(DEFAULT_PAGINATION);

  readonly contacts$: Observable<Contact[]> = this.contactsSubject.asObservable();
  readonly filters$: Observable<FilterState> = this.filtersSubject.asObservable();
  readonly pagination$: Observable<PaginationState> = this.paginationSubject.asObservable();

  constructor(private contactApi: ContactApiService) {}

  loadContacts(filters: FilterState, page: number): void {
    this.filtersSubject.next(filters);
    this.contactApi.getContacts({
      page,
      perPage: this.paginationSubject.value.perPage,
      includeInactive: filters.includeInactive,
      role: filters.role,
      contactType: filters.contactType,
      search: filters.search
    }).subscribe(response => {
      this.contactsSubject.next(response.data);
      this.paginationSubject.next(response.pagination);
    });
  }

  getContactById(id: number): Observable<Contact> {
    return this.contactApi.getContact(id);
  }

  createContact(contact: ContactPayload): Observable<Contact> {
    return this.contactApi.createContact(contact).pipe(
      tap(() => {
        const filters = this.filtersSubject.value;
        const page = this.paginationSubject.value.page;
        this.loadContacts(filters, page);
      })
    );
  }

  updateContact(id: number, contact: ContactPayload): Observable<Contact> {
    return this.contactApi.updateContact(id, contact).pipe(
      tap(() => {
        const filters = this.filtersSubject.value;
        const page = this.paginationSubject.value.page;
        this.loadContacts(filters, page);
      })
    );
  }

  deleteContact(id: number): Observable<void> {
    return this.contactApi.deleteContact(id).pipe(
      tap(() => {
        const filters = this.filtersSubject.value;
        const page = this.paginationSubject.value.page;
        this.loadContacts(filters, page);
      })
    );
  }

  exportPdf(options: PdfExportOptions): Observable<Blob> {
    return this.contactApi.exportPdf(options);
  }
}
