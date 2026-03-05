export type ContactType = 'individual' | 'business';

export interface Contact {
  id: number;
  type: ContactType;
  firstName?: string;
  lastName?: string;
  name?: string;
  displayName: string;
  title?: string;
  department?: string;
  industry?: string;
  email?: string;
  phone?: string;
  mobile?: string;
  fax?: string;
  website?: string;
  taxNumber?: string;
  registrationNumber?: string;
  currency?: string;
  paymentTerms?: string;
  creditLimit?: number;
  accountCode?: string;
  isCustomer: boolean;
  isSupplier: boolean;
  sendETransaction: boolean;
  isActive: boolean;
  connectStatus?: string;
  notes?: string;
  bankName?: string;
  bankAccountName?: string;
  bankAccountNumber?: string;
  addresses: Address[];
  contactPersons: ContactPerson[];
  createdAt: string;
  updatedAt: string;
}

export interface Address {
  id?: number;
  contactId?: number;
  addressLine1: string;
  addressLine2?: string;
  city: string;
  state?: string;
  postalCode?: string;
  country: string;
  isPrimary: boolean;
}

export interface ContactPerson {
  id?: number;
  contactId?: number;
  name: string;
  designation?: string;
  email?: string;
  phone?: string;
}

export interface FilterState {
  includeInactive: boolean;
  role: 'all' | 'customer' | 'supplier';
  search: string;
  contactType?: 'all' | 'individual' | 'business';
}

export interface PaginationState {
  page: number;
  perPage: number;
  total: number;
  totalPages: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  pagination: PaginationState;
}

export interface ContactPayload {
  type: ContactType;
  firstName?: string;
  lastName?: string;
  name?: string;
  displayName: string;
  title?: string;
  department?: string;
  industry?: string;
  email?: string;
  phone?: string;
  mobile?: string;
  fax?: string;
  website?: string;
  taxNumber?: string;
  registrationNumber?: string;
  currency?: string;
  paymentTerms?: string;
  creditLimit?: number;
  accountCode?: string;
  isCustomer: boolean;
  isSupplier: boolean;
  sendETransaction: boolean;
  notes?: string;
  bankName?: string;
  bankAccountName?: string;
  bankAccountNumber?: string;
  addresses: Omit<Address, 'id' | 'contactId'>[];
  contactPersons: Omit<ContactPerson, 'id' | 'contactId'>[];
}

export interface ContactQueryParams {
  page?: number;
  perPage?: number;
  includeInactive?: boolean;
  role?: 'all' | 'customer' | 'supplier';
  contactType?: 'all' | 'individual' | 'business';
  search?: string;
}

export interface PdfExportOptions {
  scope: 'filtered' | 'all';
  content: 'grid-only' | 'grid-with-details';
  filters?: FilterState;
}

export interface GridConfig {
  allowColumnReordering: boolean;
  allowGrouping: boolean;
  exportToExcel: boolean;
  columnChooserEnabled: boolean;
}
