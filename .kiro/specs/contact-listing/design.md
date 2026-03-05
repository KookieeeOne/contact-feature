# Design Document — Contact Listing

## Overview

The Contact Listing module is a full-stack feature within the Financio Accounting system that provides CRUD operations for Individual and Business contacts. It consists of an Angular 10.2.3 frontend using DevExtreme grid components, a PHP 7.3 backend following the Controller → Service → Repository pattern, and an AWS MySQL database using Single Table Inheritance for contacts.

The module delivers two primary screens:
- **Contact Listing Screen**: A paginated DevExtreme grid with filters (active/inactive toggle, customer/supplier dropdown, name search), column chooser, column reordering, grouping, export-to-Excel, and per-row actions (View/Edit, Delete).
- **Contact Details Screen**: A dynamic form that adapts fields based on Contact Type (Individual vs Business), with inline accordion sections for managing addresses and contact persons.

Key design decisions:
- Single `contacts` table with `type` discriminator column for both Individual and Business contacts
- Separate `addresses` and `contact_persons` tables with foreign keys
- Service-based state management using RxJS BehaviorSubject
- Smart/Dumb component pattern for Angular components
- TCPDF for server-side PDF generation
- Soft delete via `is_active` boolean with backend transaction-link checks

## Architecture

```mermaid
graph TB
    subgraph "Angular Frontend (10.2.3)"
        subgraph "ContactModule (Lazy Loaded)"
            CLP[ContactListingPage<br/>Smart Component]
            CDP[ContactDetailsPage<br/>Smart Component]
            CG[ContactGrid<br/>Dumb Component]
            CF[ContactFilters<br/>Dumb Component]
            CFM[ContactForm<br/>Dumb Component]
            AL[AddressList<br/>Dumb Component]
            CPL[ContactPersonList<br/>Dumb Component]
        end
        CS[ContactService<br/>BehaviorSubject State]
        CA[ContactApiService<br/>HTTP Client]
    end

    subgraph "PHP Backend (7.3)"
        CC[ContactController<br/>REST Endpoints]
        CSvc[ContactService<br/>Business Logic]
        CR[ContactRepository<br/>Database Queries]
        PDF[PdfExportService<br/>TCPDF]
    end

    subgraph "AWS MySQL"
        CT[(contacts)]
        AT[(addresses)]
        CPT[(contact_persons)]
    end

    CLP --> CG
    CLP --> CF
    CDP --> CFM
    CDP --> AL
    CDP --> CPL
    CLP --> CS
    CDP --> CS
    CS --> CA
    CA -->|HTTP REST| CC
    CC --> CSvc
    CSvc --> CR
    CSvc --> PDF
    CR --> CT
    CR --> AT
    CR --> CPT
```

### Request Flow

```mermaid
sequenceDiagram
    participant U as User
    participant CLP as ContactListingPage
    participant CS as ContactService
    participant API as ContactApiService
    participant CC as ContactController
    participant SVC as ContactService (PHP)
    participant REPO as ContactRepository
    participant DB as MySQL

    U->>CLP: Apply filters / Navigate page
    CLP->>CS: updateFilters(filters)
    CS->>API: GET /api/contacts?page=1&per_page=15&filters
    API->>CC: HTTP Request
    CC->>SVC: getContacts(params)
    SVC->>REPO: findFiltered(criteria, page, perPage)
    REPO->>DB: SELECT with WHERE, LIMIT, OFFSET
    DB-->>REPO: Result set
    REPO-->>SVC: Contact[]
    SVC-->>CC: PaginatedResponse
    CC-->>API: JSON Response
    API-->>CS: ContactListResponse
    CS-->>CLP: BehaviorSubject emission
    CLP-->>U: Grid updated
```


## Components and Interfaces

### Angular Components

#### ContactModule (Feature Module)
- Lazy-loaded via Angular Router
- Declares all contact-related components
- Provides `ContactService` and `ContactApiService`

#### Smart Components

**ContactListingPage**
- Manages grid state, filter state, pagination state via `ContactService`
- Handles navigation to Contact Details
- Triggers PDF export
- Handles delete confirmation dialog

**ContactDetailsPage**
- Manages form state for create/edit/view modes
- Coordinates Contact Type switching logic
- Handles Display Name auto-generation logic
- Manages address and contact person sub-collections
- Handles form submission and validation

#### Dumb Components

**ContactGrid**
- Inputs: `contacts: Contact[]`, `pagination: PaginationState`, `gridConfig: GridConfig`
- Outputs: `onPageChange`, `onViewEdit`, `onDelete`, `onColumnReorder`, `onGroupChange`
- Renders DevExtreme `dx-data-grid` with column chooser, reordering, grouping, export-to-Excel

**ContactFilters**
- Inputs: `filters: FilterState`
- Outputs: `onFilterChange`, `onSearch`, `onRefresh`
- Renders Include Inactive toggle, Customer/Supplier dropdown, Name search box

**ContactForm**
- Inputs: `contact: Contact`, `mode: 'create' | 'edit' | 'view'`, `contactType: ContactType`
- Outputs: `onSubmit`, `onCancel`, `onTypeChange`
- Renders form fields based on Contact Type

**AddressList**
- Inputs: `addresses: Address[]`
- Outputs: `onAdd`, `onRemove`, `onUpdate`, `onSetPrimary`
- Renders inline accordion/expandable sections for each address

**ContactPersonList**
- Inputs: `contactPersons: ContactPerson[]`
- Outputs: `onAdd`, `onRemove`, `onUpdate`
- Renders inline expandable sections for each contact person

### Angular Services

**ContactService (State Management)**
```typescript
class ContactService {
  private contactsSubject: BehaviorSubject<Contact[]>;
  private filtersSubject: BehaviorSubject<FilterState>;
  private paginationSubject: BehaviorSubject<PaginationState>;

  contacts$: Observable<Contact[]>;
  filters$: Observable<FilterState>;
  pagination$: Observable<PaginationState>;

  loadContacts(filters: FilterState, page: number): void;
  getContactById(id: number): Observable<Contact>;
  createContact(contact: ContactPayload): Observable<Contact>;
  updateContact(id: number, contact: ContactPayload): Observable<Contact>;
  deleteContact(id: number): Observable<void>;
  exportPdf(options: PdfExportOptions): Observable<Blob>;
}
```

**ContactApiService (HTTP Layer)**
```typescript
class ContactApiService {
  getContacts(params: ContactQueryParams): Observable<PaginatedResponse<Contact>>;
  getContact(id: number): Observable<Contact>;
  createContact(payload: ContactPayload): Observable<Contact>;
  updateContact(id: number, payload: ContactPayload): Observable<Contact>;
  deleteContact(id: number): Observable<void>;
  checkTransactionLinks(id: number): Observable<{ linked: boolean }>;
  exportPdf(options: PdfExportOptions): Observable<Blob>;
}
```

### PHP Backend

#### REST API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/contacts` | List contacts (paginated, filtered) |
| GET | `/api/contacts/{id}` | Get single contact with addresses and contact persons |
| POST | `/api/contacts` | Create new contact |
| PUT | `/api/contacts/{id}` | Update existing contact |
| DELETE | `/api/contacts/{id}` | Soft-delete contact |
| GET | `/api/contacts/{id}/transaction-links` | Check if contact has linked transactions |
| GET | `/api/contacts/export/pdf` | Export contacts to PDF |

#### Query Parameters for GET /api/contacts

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `page` | int | 1 | Page number |
| `per_page` | int | 15 | Records per page |
| `include_inactive` | bool | false | Include soft-deleted contacts |
| `role` | string | "all" | Filter: "all", "customer", "supplier" |
| `search` | string | null | Name search text |

#### ContactController
```php
class ContactController {
    public function index(Request $request): JsonResponse;   // GET /api/contacts
    public function show(int $id): JsonResponse;              // GET /api/contacts/{id}
    public function store(Request $request): JsonResponse;    // POST /api/contacts
    public function update(Request $request, int $id): JsonResponse; // PUT /api/contacts/{id}
    public function destroy(int $id): JsonResponse;           // DELETE /api/contacts/{id}
    public function checkTransactionLinks(int $id): JsonResponse;
    public function exportPdf(Request $request): Response;
}
```

#### ContactService (PHP Business Logic)
```php
class ContactService {
    public function getFilteredContacts(array $filters, int $page, int $perPage): PaginatedResult;
    public function getContactById(int $id): Contact;
    public function createContact(array $data): Contact;
    public function updateContact(int $id, array $data): Contact;
    public function softDeleteContact(int $id): void;  // throws if linked to transactions
    public function hasTransactionLinks(int $id): bool;
    public function generateDisplayName(string $type, array $data): string;
}
```

#### ContactRepository
```php
class ContactRepository {
    public function findFiltered(array $criteria, int $page, int $perPage): PaginatedResult;
    public function findById(int $id): ?Contact;
    public function create(array $data): Contact;
    public function update(int $id, array $data): Contact;
    public function softDelete(int $id): void;
    public function hasLinkedTransactions(int $id): bool;
}
```

#### PdfExportService
```php
class PdfExportService {
    public function generateContactsPdf(array $contacts, PdfExportOptions $options): string;
}
```

## Data Models

### Database Schema

```mermaid
erDiagram
    contacts {
        int id PK
        varchar type "individual | business"
        varchar first_name "nullable, Individual only"
        varchar last_name "nullable, Individual only"
        varchar name "nullable, Business only"
        varchar display_name
        varchar email "nullable"
        varchar phone "nullable"
        varchar website "nullable"
        boolean is_customer "default false"
        boolean is_supplier "default false"
        boolean send_e_transaction "default false"
        boolean is_active "default true"
        varchar connect_status "nullable, external integration"
        timestamp created_at
        timestamp updated_at
    }

    addresses {
        int id PK
        int contact_id FK
        varchar address_line_1
        varchar address_line_2 "nullable"
        varchar city
        varchar state "nullable"
        varchar postal_code "nullable"
        varchar country
        boolean is_primary "default false"
        timestamp created_at
        timestamp updated_at
    }

    contact_persons {
        int id PK
        int contact_id FK
        varchar name
        varchar designation "nullable"
        varchar email "nullable"
        varchar phone "nullable"
        timestamp created_at
        timestamp updated_at
    }

    contacts ||--o{ addresses : "has many"
    contacts ||--o{ contact_persons : "has many (Business only)"
```

### TypeScript Interfaces

```typescript
type ContactType = 'individual' | 'business';

interface Contact {
  id: number;
  type: ContactType;
  firstName?: string;       // Individual only
  lastName?: string;        // Individual only
  name?: string;            // Business only
  displayName: string;
  email?: string;
  phone?: string;
  website?: string;
  isCustomer: boolean;
  isSupplier: boolean;
  sendETransaction: boolean;
  isActive: boolean;
  connectStatus?: string;
  addresses: Address[];
  contactPersons: ContactPerson[];  // Business only
  createdAt: string;
  updatedAt: string;
}

interface Address {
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

interface ContactPerson {
  id?: number;
  contactId?: number;
  name: string;
  designation?: string;
  email?: string;
  phone?: string;
}

interface FilterState {
  includeInactive: boolean;
  role: 'all' | 'customer' | 'supplier';
  search: string;
}

interface PaginationState {
  page: number;
  perPage: number;
  total: number;
  totalPages: number;
}

interface PaginatedResponse<T> {
  data: T[];
  pagination: PaginationState;
}

interface ContactPayload {
  type: ContactType;
  firstName?: string;
  lastName?: string;
  name?: string;
  displayName: string;
  email?: string;
  phone?: string;
  website?: string;
  isCustomer: boolean;
  isSupplier: boolean;
  sendETransaction: boolean;
  addresses: Omit<Address, 'id' | 'contactId'>[];
  contactPersons: Omit<ContactPerson, 'id' | 'contactId'>[];
}

interface PdfExportOptions {
  scope: 'filtered' | 'all';
  content: 'grid-only' | 'grid-with-details';
  filters?: FilterState;
}

interface GridConfig {
  allowColumnReordering: boolean;
  allowGrouping: boolean;
  exportToExcel: boolean;
  columnChooserEnabled: boolean;
}
```

### API Response Formats

**GET /api/contacts Response:**
```json
{
  "data": [
    {
      "id": 1,
      "type": "individual",
      "first_name": "John",
      "last_name": "Doe",
      "display_name": "John Doe",
      "email": "john@example.com",
      "phone": "+1234567890",
      "is_customer": true,
      "is_supplier": false,
      "is_active": true,
      "connect_status": null
    }
  ],
  "pagination": {
    "page": 1,
    "per_page": 15,
    "total": 42,
    "total_pages": 3
  }
}
```

**POST /api/contacts Request:**
```json
{
  "type": "business",
  "name": "Acme Corp",
  "display_name": "Acme Corp",
  "email": "info@acme.com",
  "is_customer": true,
  "is_supplier": false,
  "send_e_transaction": true,
  "addresses": [
    {
      "address_line_1": "123 Main St",
      "city": "Springfield",
      "country": "US",
      "is_primary": true
    }
  ],
  "contact_persons": [
    {
      "name": "Jane Smith",
      "designation": "Manager",
      "email": "jane@acme.com"
    }
  ]
}
```

**DELETE /api/contacts/{id} Error Response (linked to transactions):**
```json
{
  "error": "CONTACT_LINKED_TO_TRANSACTIONS",
  "message": "Cannot delete contact because it is linked to existing transactions."
}
```

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Active Filter Partitioning

*For any* set of contacts with mixed `is_active` values, when `include_inactive` is `false` the returned list must contain only contacts where `is_active = true`, and when `include_inactive` is `true` the returned list must contain all contacts regardless of `is_active` status. Additionally, after a soft-delete operation, the deleted contact must not appear when `include_inactive` is `false` but must appear when `include_inactive` is `true`.

**Validates: Requirements 2.2, 2.3, 5.5**

### Property 2: Role Filter Correctness

*For any* set of contacts and any selected role filter value ("all", "customer", "supplier"), the filtered result set must contain only contacts matching the filter: when "customer" is selected every returned contact has `is_customer = true`, when "supplier" is selected every returned contact has `is_supplier = true`, and when "all" is selected no contacts are excluded by role.

**Validates: Requirements 2.5**

### Property 3: Name Search Filter Correctness

*For any* set of contacts and any non-empty search string, the filtered result set must contain only contacts whose display name contains the search string (case-insensitive). Conversely, no contact whose display name contains the search string should be excluded from the results.

**Validates: Requirements 2.7**

### Property 4: Type-Dependent Form Fields

*For any* contact type value ("individual" or "business"), the form field configuration must include exactly the correct set of fields and sections: Individual contacts show First Name, Last Name, Display Name, email, phone, and Addresses (but not Contact Persons); Business contacts show Name, Display Name, email, phone, Addresses, and Contact Persons.

**Validates: Requirements 3.4, 3.5, 4.2, 8.1, 8.4**

### Property 5: Contact Create Round-Trip

*For any* valid contact payload (Individual or Business), creating the contact via the API and then fetching it by the returned ID must yield a contact with equivalent field values, addresses, and contact persons.

**Validates: Requirements 3.6, 4.1**

### Property 6: Contact Update Round-Trip

*For any* existing contact and any valid update payload, updating the contact via the API and then fetching it must yield a contact reflecting all the updated field values.

**Validates: Requirements 4.3**

### Property 7: Soft Delete Sets Inactive

*For any* contact that is not linked to transactions, performing a soft delete must set `is_active` to `false` without removing the record from the database. The contact must still be retrievable by ID with `is_active = false`.

**Validates: Requirements 5.2**

### Property 8: Transaction-Linked Contacts Cannot Be Deleted

*For any* contact that is linked to existing transactions, attempting a soft delete must fail with an error and leave the contact's `is_active` status unchanged.

**Validates: Requirements 5.3**

### Property 9: Display Name Auto-Generation

*For any* first name and last name strings (both non-empty), the auto-generated display name for an Individual contact must equal the concatenation of first name, a space, and last name.

**Validates: Requirements 6.1**

### Property 10: Display Name Override Persistence

*For any* Individual contact where the user has manually overridden the display name, subsequent changes to first name or last name must not alter the manually entered display name value.

**Validates: Requirements 6.3**

### Property 11: Primary Address Invariant

*For any* contact with at least one address, exactly one address must have `is_primary = true` at all times. When the first address is added it must be automatically marked primary. When a different address is marked primary, the previously primary address must be unmarked.

**Validates: Requirements 7.2, 7.3, 7.4**

### Property 12: Unlimited Sub-Entities

*For any* positive integer N, the system must accept and correctly persist N addresses for any contact and N contact persons for any Business contact, with all entries retrievable after creation.

**Validates: Requirements 7.1, 8.2**

### Property 13: Required Field Validation

*For any* contact payload, the validator must reject submission when required fields are missing: First Name and Last Name for Individual contacts, Name for Business contacts. Additionally, when `send_e_transaction` is `true` and `email` is empty or null, the validator must reject submission.

**Validates: Requirements 9.1, 9.5**

### Property 14: Format Validation

*For any* string input, the email validator must accept only strings conforming to valid email format, the phone validator must accept only strings conforming to valid phone format, and the URL validator must accept only strings conforming to valid URL format. Invalid formats must be rejected with appropriate error messages.

**Validates: Requirements 9.2, 9.3, 9.4**

### Property 15: Validation Blocks Submission

*For any* form state containing one or more validation errors, the system must prevent form submission and display all validation error messages simultaneously.

**Validates: Requirements 9.6**

### Property 16: PDF Export Content Completeness

*For any* set of contacts and any export options (scope: filtered/all, content: grid-only/grid-with-details), the generated PDF must contain exactly the contacts matching the selected scope and include exactly the fields specified by the content option.

**Validates: Requirements 10.4**

### Property 17: Pagination Computation

*For any* total contact count and page size of 15, the pagination metadata must correctly compute `total_pages = ceil(total / per_page)`, and each page must contain at most `per_page` records. When total exceeds per_page, `total_pages` must be greater than 1.

**Validates: Requirements 1.3**

### Property 18: Grid Columns Configuration

*For any* grid initialization, the grid must include columns in this order: Type, Name, Customer, Supplier, Connect (read-only), and Action as the last column. The column chooser must be enabled for the Status column.

**Validates: Requirements 1.1, 1.5**

## Error Handling

### Backend Error Handling

| Scenario | HTTP Status | Error Code | Message |
|----------|-------------|------------|---------|
| Contact not found | 404 | `CONTACT_NOT_FOUND` | "Contact with ID {id} not found." |
| Delete linked contact | 409 | `CONTACT_LINKED_TO_TRANSACTIONS` | "Cannot delete contact because it is linked to existing transactions." |
| Validation failure | 422 | `VALIDATION_ERROR` | Object with field-level error messages |
| Duplicate contact | 409 | `DUPLICATE_CONTACT` | "A contact with this name already exists." |
| Database error | 500 | `INTERNAL_ERROR` | "An unexpected error occurred. Please try again." |
| PDF generation failure | 500 | `PDF_GENERATION_FAILED` | "Failed to generate PDF. Please try again." |

### Backend Error Response Format

```json
{
  "error": "VALIDATION_ERROR",
  "message": "Validation failed.",
  "details": {
    "first_name": ["First name is required."],
    "email": ["Invalid email format.", "Email is required when Send eTransaction is enabled."]
  }
}
```

### Frontend Error Handling

- **API errors**: `ContactApiService` catches HTTP errors and maps them to user-friendly messages via an error interceptor.
- **Validation errors**: `ContactForm` displays inline field-level errors from both client-side Angular validators and server-side 422 responses.
- **Network errors**: Display a toast/snackbar notification with retry option.
- **Delete errors**: The confirmation dialog shows the specific error message (e.g., transaction link) and allows the user to dismiss.
- **PDF export errors**: Display a toast notification indicating the export failed with a retry option.

### Validation Rules Summary

| Field | Type | Rules |
|-------|------|-------|
| `first_name` | Individual | Required, max 255 chars |
| `last_name` | Individual | Required, max 255 chars |
| `name` | Business | Required, max 255 chars |
| `display_name` | Both | Required, max 255 chars |
| `email` | Both | Optional (required if `send_e_transaction`), valid email format |
| `phone` | Both | Optional, valid phone format |
| `website` | Both | Optional, valid URL format |
| `address_line_1` | Address | Required, max 255 chars |
| `city` | Address | Required, max 100 chars |
| `country` | Address | Required, max 100 chars |
| `contact_person.name` | Contact Person | Required, max 255 chars |

## Testing Strategy

### Dual Testing Approach

This feature uses both unit tests and property-based tests for comprehensive coverage:

- **Unit tests**: Verify specific examples, edge cases, integration points, and UI behavior
- **Property-based tests**: Verify universal properties across randomly generated inputs

### Property-Based Testing Configuration

- **Library**: [PHPUnit](https://phpunit.de/) with [Eris](https://github.com/giorgiosironi/eris) for PHP backend property tests; [fast-check](https://github.com/dubzzz/fast-check) for Angular/TypeScript frontend property tests
- **Minimum iterations**: 100 per property test
- **Tag format**: Each test must include a comment referencing the design property:
  ```
  // Feature: contact-listing, Property {number}: {property_text}
  ```
- Each correctness property must be implemented by a single property-based test

### Unit Test Coverage

| Area | Focus |
|------|-------|
| ContactController | Request validation, response format, HTTP status codes |
| ContactService (PHP) | Business logic: display name generation, soft delete guard, primary address enforcement |
| ContactRepository | Query building, pagination, filter application |
| PdfExportService | PDF output structure, content inclusion based on options |
| ContactForm (Angular) | Field visibility by type, validation error display, form submission blocking |
| ContactFilters (Angular) | Default filter values, filter change emissions |
| ContactGrid (Angular) | Column configuration, pagination control rendering |
| ContactService (Angular) | State management, BehaviorSubject emissions, API call orchestration |

### Property-Based Test Mapping

| Property | Backend/Frontend | Test Description |
|----------|-----------------|------------------|
| P1: Active Filter Partitioning | Backend | Generate random contacts with mixed `is_active`, verify filter output |
| P2: Role Filter Correctness | Backend | Generate random contacts with mixed roles, verify role filter |
| P3: Name Search Filter Correctness | Backend | Generate random contacts and search strings, verify search results |
| P4: Type-Dependent Form Fields | Frontend | Generate random contact types, verify field configuration |
| P5: Contact Create Round-Trip | Backend | Generate random valid payloads, create then fetch, compare |
| P6: Contact Update Round-Trip | Backend | Generate random updates on existing contacts, update then fetch |
| P7: Soft Delete Sets Inactive | Backend | Generate random unlinked contacts, soft delete, verify is_active |
| P8: Transaction-Linked Delete Guard | Backend | Generate random linked contacts, attempt delete, verify rejection |
| P9: Display Name Auto-Generation | Frontend + Backend | Generate random first/last names, verify concatenation |
| P10: Display Name Override | Frontend | Generate random overrides then name changes, verify persistence |
| P11: Primary Address Invariant | Backend + Frontend | Generate random address operation sequences, verify exactly-one-primary |
| P12: Unlimited Sub-Entities | Backend | Generate random N, create N addresses/contact persons, verify persistence |
| P13: Required Field Validation | Backend + Frontend | Generate random payloads with missing required fields, verify rejection |
| P14: Format Validation | Backend + Frontend | Generate random strings, verify email/phone/URL validators |
| P15: Validation Blocks Submission | Frontend | Generate random invalid form states, verify submission blocked |
| P16: PDF Export Content Completeness | Backend | Generate random contacts and export options, verify PDF content |
| P17: Pagination Computation | Backend | Generate random total counts, verify pagination metadata |
| P18: Grid Columns Configuration | Frontend | Verify grid always includes required columns in correct order |

### Integration Tests

- End-to-end flow: Create contact → List contacts → Edit contact → Soft delete → Verify listing
- Filter combination: Apply multiple filters simultaneously and verify correct results
- PDF export: Generate PDF with various scope/content combinations and verify output
- Address management: Add multiple addresses, change primary, verify invariant maintained
