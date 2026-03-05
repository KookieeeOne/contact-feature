import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import {
  Contact,
  ContactPayload,
  ContactQueryParams,
  PaginatedResponse,
  PdfExportOptions,
  Address,
  ContactPerson,
  PaginationState
} from '../models/contact.model';

@Injectable()
export class ContactApiService {
  private readonly baseUrl = `${environment.apiBaseUrl}/contacts`;

  constructor(private http: HttpClient) {}

  getContacts(params: ContactQueryParams): Observable<PaginatedResponse<Contact>> {
    let httpParams = new HttpParams();
    if (params.page != null) {
      httpParams = httpParams.set('page', params.page.toString());
    }
    if (params.perPage != null) {
      httpParams = httpParams.set('per_page', params.perPage.toString());
    }
    if (params.includeInactive != null) {
      httpParams = httpParams.set('include_inactive', params.includeInactive.toString());
    }
    if (params.role != null) {
      httpParams = httpParams.set('role', params.role);
    }
    if (params.search != null && params.search !== '') {
      httpParams = httpParams.set('search', params.search);
    }
    if (params.contactType != null && params.contactType !== 'all') {
      httpParams = httpParams.set('contact_type', params.contactType);
    }
    return this.http.get<any>(this.baseUrl, { params: httpParams }).pipe(
      map(response => this.mapPaginatedResponse(response))
    );
  }

  getContact(id: number): Observable<Contact> {
    return this.http.get<any>(`${this.baseUrl}/${id}`).pipe(
      map(response => this.mapContact(response.data || response))
    );
  }

  createContact(payload: ContactPayload): Observable<Contact> {
    const body = this.mapPayloadToSnakeCase(payload);
    return this.http.post<any>(this.baseUrl, body).pipe(
      map(response => this.mapContact(response.data || response))
    );
  }

  updateContact(id: number, payload: ContactPayload): Observable<Contact> {
    const body = this.mapPayloadToSnakeCase(payload);
    return this.http.put<any>(`${this.baseUrl}/${id}`, body).pipe(
      map(response => this.mapContact(response.data || response))
    );
  }

  deleteContact(id: number): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/${id}`);
  }

  checkTransactionLinks(id: number): Observable<{ linked: boolean }> {
    return this.http.get<{ linked: boolean }>(`${this.baseUrl}/${id}/transaction-links`);
  }

  exportPdf(options: PdfExportOptions): Observable<Blob> {
    let httpParams = new HttpParams()
      .set('scope', options.scope)
      .set('content', options.content);
    if (options.filters) {
      httpParams = httpParams
        .set('include_inactive', options.filters.includeInactive.toString())
        .set('role', options.filters.role)
        .set('search', options.filters.search);
    }
    return this.http.get(`${this.baseUrl}/export/pdf`, {
      params: httpParams,
      responseType: 'blob'
    });
  }

  private mapPaginatedResponse(response: any): PaginatedResponse<Contact> {
    return {
      data: (response.data || []).map((c: any) => this.mapContact(c)),
      pagination: this.mapPagination(response.pagination)
    };
  }

  private mapPagination(p: any): PaginationState {
    return {
      page: p.page,
      perPage: p.per_page,
      total: p.total,
      totalPages: p.total_pages
    };
  }

  private mapContact(c: any): Contact {
    return {
      id: c.id,
      type: c.type,
      firstName: c.first_name,
      lastName: c.last_name,
      name: c.name,
      displayName: c.display_name,
      email: c.email,
      phone: c.phone,
      mobile: c.mobile,
      fax: c.fax,
      website: c.website,
      title: c.title,
      department: c.department,
      industry: c.industry,
      taxNumber: c.tax_number,
      registrationNumber: c.registration_number,
      currency: c.currency,
      paymentTerms: c.payment_terms,
      creditLimit: c.credit_limit,
      accountCode: c.account_code,
      isCustomer: c.is_customer,
      isSupplier: c.is_supplier,
      sendETransaction: c.send_e_transaction,
      isActive: c.is_active,
      connectStatus: c.connect_status,
      notes: c.notes,
      bankName: c.bank_name,
      bankAccountName: c.bank_account_name,
      bankAccountNumber: c.bank_account_number,
      addresses: (c.addresses || []).map((a: any) => this.mapAddress(a)),
      contactPersons: (c.contact_persons || []).map((cp: any) => this.mapContactPerson(cp)),
      createdAt: c.created_at,
      updatedAt: c.updated_at
    };
  }

  private mapAddress(a: any): Address {
    return {
      id: a.id,
      contactId: a.contact_id,
      addressLine1: a.address_line_1,
      addressLine2: a.address_line_2,
      city: a.city,
      state: a.state,
      postalCode: a.postal_code,
      country: a.country,
      isPrimary: a.is_primary
    };
  }

  private mapContactPerson(cp: any): ContactPerson {
    return {
      id: cp.id,
      contactId: cp.contact_id,
      name: cp.name,
      designation: cp.designation,
      email: cp.email,
      phone: cp.phone
    };
  }

  private mapPayloadToSnakeCase(payload: ContactPayload): any {
    return {
      type: payload.type,
      first_name: payload.firstName,
      last_name: payload.lastName,
      name: payload.name,
      display_name: payload.displayName,
      email: payload.email,
      phone: payload.phone,
      mobile: payload.mobile || '',
      fax: payload.fax || '',
      website: payload.website,
      title: payload.title || '',
      department: payload.department || '',
      industry: payload.industry || '',
      tax_number: payload.taxNumber || '',
      registration_number: payload.registrationNumber || '',
      currency: payload.currency || '',
      payment_terms: payload.paymentTerms || '',
      credit_limit: payload.creditLimit || null,
      account_code: payload.accountCode || '',
      is_customer: payload.isCustomer,
      is_supplier: payload.isSupplier,
      send_e_transaction: payload.sendETransaction,
      notes: payload.notes || '',
      bank_name: payload.bankName || '',
      bank_account_name: payload.bankAccountName || '',
      bank_account_number: payload.bankAccountNumber || '',
      addresses: (payload.addresses || []).map(a => ({
        address_line_1: a.addressLine1,
        address_line_2: a.addressLine2,
        city: a.city,
        state: a.state,
        postal_code: a.postalCode,
        country: a.country,
        is_primary: a.isPrimary
      })),
      contact_persons: (payload.contactPersons || []).map(cp => ({
        name: cp.name,
        designation: cp.designation,
        email: cp.email,
        phone: cp.phone
      }))
    };
  }
}
