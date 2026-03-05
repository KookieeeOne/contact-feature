# Implementation Plan: Contact Listing

## Overview

Layer-based implementation: full PHP backend first (database → repository → service → controller), then Angular frontend. Three milestones: (1) Backend complete, (2) Frontend core, (3) Frontend polish. Property-based tests and unit tests are interleaved as required sub-tasks after each related feature. All DevExtreme advanced features are mandatory. At each checkpoint, run all unit tests and end-to-end tests — fix any errors before proceeding to the next milestone.

## Tasks

### Milestone 1: Backend Complete

- [x] 1. Create database schema and migration
  - [x] 1.1 Create the `contacts` table with Single Table Inheritance (`type` discriminator), all fields per design (first_name, last_name, name, display_name, email, phone, website, is_customer, is_supplier, send_e_transaction, is_active, connect_status, timestamps)
    - _Requirements: 1.1, 3.4, 3.5_
  - [x] 1.2 Create the `addresses` table with foreign key to `contacts`, fields: address_line_1, address_line_2, city, state, postal_code, country, is_primary, timestamps
    - _Requirements: 7.5_
  - [x] 1.3 Create the `contact_persons` table with foreign key to `contacts`, fields: name, designation, email, phone, timestamps
    - _Requirements: 8.3_

- [x] 2. Implement ContactRepository
  - [x] 2.1 Implement `findFiltered(criteria, page, perPage)` with support for `include_inactive`, `role`, and `search` query parameters, returning a `PaginatedResult`
    - Build WHERE clauses: `is_active` filter, `is_customer`/`is_supplier` role filter, LIKE-based name search
    - Implement LIMIT/OFFSET pagination with total count
    - _Requirements: 1.2, 1.3, 2.2, 2.3, 2.5, 2.7_
  - [x] 2.2 Implement `findById(id)` returning contact with eager-loaded addresses and contact persons
    - _Requirements: 4.1_
  - [x] 2.3 Implement `create(data)` to insert contact, addresses, and contact persons in a single transaction
    - _Requirements: 3.6_
  - [x] 2.4 Implement `update(id, data)` to update contact fields, sync addresses and contact persons in a transaction
    - _Requirements: 4.3_
  - [x] 2.5 Implement `softDelete(id)` to set `is_active = false`
    - _Requirements: 5.2_
  - [x] 2.6 Implement `hasLinkedTransactions(id)` to check if a contact is linked to existing transactions
    - _Requirements: 5.3_
  - [x] 2.7 Write unit tests for ContactRepository — test all repository methods with mock database, verify SQL query building, pagination logic, and transaction handling
    - _Requirements: 1.2, 1.3, 2.2, 2.3, 2.5, 2.7, 3.6, 4.3, 5.2, 5.3_

- [x] 3. Implement ContactService (PHP business logic)
  - [x] 3.1 Implement `getFilteredContacts(filters, page, perPage)` delegating to repository with filter mapping
    - _Requirements: 2.5, 2.7, 2.9_
  - [x] 3.2 Implement `getContactById(id)` with not-found error handling
    - _Requirements: 4.1_
  - [x] 3.3 Implement `createContact(data)` with validation, display name generation, and primary address enforcement (first address auto-marked primary)
    - _Requirements: 3.6, 6.1, 7.2_
  - [x] 3.4 Implement `updateContact(id, data)` with validation and primary address invariant enforcement
    - _Requirements: 4.3, 7.3, 7.4_
  - [x] 3.5 Implement `softDeleteContact(id)` with transaction-link guard (throw error if linked)
    - _Requirements: 5.2, 5.3_
  - [x] 3.6 Implement `generateDisplayName(type, data)` — concatenate first_name + " " + last_name for Individual; use name for Business
    - _Requirements: 6.1_
  - [x] 3.7 Implement backend validation: required fields per type, email/phone/URL format validation, send_e_transaction email requirement
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5_
  - [x] 3.8 Write unit tests for ContactService — test all service methods with mocked repository, verify business logic, validation, display name generation, soft delete guard, and primary address enforcement
    - _Requirements: 2.5, 2.7, 3.6, 4.3, 5.2, 5.3, 6.1, 7.2, 7.3, 7.4, 9.1, 9.2, 9.3, 9.4, 9.5_

- [x] 3.9 Write property test for Active Filter Partitioning
  - **Property 1: Active Filter Partitioning**
  - Generate random contacts with mixed `is_active`, verify `include_inactive=false` returns only active, `include_inactive=true` returns all
  - **Validates: Requirements 2.2, 2.3, 5.5**

- [x] 3.10 Write property test for Role Filter Correctness
  - **Property 2: Role Filter Correctness**
  - Generate random contacts with mixed roles, verify role filter returns only matching contacts
  - **Validates: Requirements 2.5**

- [x] 3.11 Write property test for Name Search Filter Correctness
  - **Property 3: Name Search Filter Correctness**
  - Generate random contacts and search strings, verify case-insensitive name matching
  - **Validates: Requirements 2.7**

- [x] 3.12 Write property test for Contact Create Round-Trip
  - **Property 5: Contact Create Round-Trip**
  - Generate random valid payloads, create via service, fetch by ID, compare all fields
  - **Validates: Requirements 3.6, 4.1**

- [x] 3.13 Write property test for Contact Update Round-Trip
  - **Property 6: Contact Update Round-Trip**
  - Generate random updates on existing contacts, update via service, fetch, verify changes
  - **Validates: Requirements 4.3**

- [x] 3.14 Write property test for Soft Delete Sets Inactive
  - **Property 7: Soft Delete Sets Inactive**
  - Generate random unlinked contacts, soft delete, verify `is_active = false` and record still exists
  - **Validates: Requirements 5.2**

- [x] 3.15 Write property test for Transaction-Linked Delete Guard
  - **Property 8: Transaction-Linked Contacts Cannot Be Deleted**
  - Generate random linked contacts, attempt delete, verify rejection and `is_active` unchanged
  - **Validates: Requirements 5.3**

- [x] 3.16 Write property test for Display Name Auto-Generation (backend)
  - **Property 9: Display Name Auto-Generation**
  - Generate random first/last name strings, verify display name equals "first_name last_name"
  - **Validates: Requirements 6.1**

- [x] 3.17 Write property test for Primary Address Invariant (backend)
  - **Property 11: Primary Address Invariant**
  - Generate random address operation sequences, verify exactly one address is primary at all times
  - **Validates: Requirements 7.2, 7.3, 7.4**

- [x] 3.18 Write property test for Unlimited Sub-Entities
  - **Property 12: Unlimited Sub-Entities**
  - Generate random N, create N addresses and contact persons, verify all persisted and retrievable
  - **Validates: Requirements 7.1, 8.2**

- [x] 3.19 Write property test for Required Field Validation (backend)
  - **Property 13: Required Field Validation**
  - Generate random payloads with missing required fields, verify rejection; test send_e_transaction + empty email
  - **Validates: Requirements 9.1, 9.5**

- [x] 3.20 Write property test for Format Validation (backend)
  - **Property 14: Format Validation**
  - Generate random strings, verify email/phone/URL validators accept valid and reject invalid formats
  - **Validates: Requirements 9.2, 9.3, 9.4**

- [x] 3.21 Write property test for Pagination Computation
  - **Property 17: Pagination Computation**
  - Generate random total counts, verify `total_pages = ceil(total / 15)` and page sizes
  - **Validates: Requirements 1.3**

- [x] 4. Implement ContactController (REST API)
  - [x] 4.1 Implement `index` action (GET /api/contacts) — parse query params, delegate to service, return paginated JSON response
    - _Requirements: 1.1, 1.2, 1.3, 2.2, 2.3, 2.5, 2.7_
  - [x] 4.2 Implement `show` action (GET /api/contacts/{id}) — return contact with addresses and contact persons
    - _Requirements: 4.1_
  - [x] 4.3 Implement `store` action (POST /api/contacts) — validate request, delegate to service, return 201 with created contact
    - _Requirements: 3.6_
  - [x] 4.4 Implement `update` action (PUT /api/contacts/{id}) — validate request, delegate to service, return updated contact
    - _Requirements: 4.3_
  - [x] 4.5 Implement `destroy` action (DELETE /api/contacts/{id}) — delegate to service, handle transaction-link error with 409 response
    - _Requirements: 5.2, 5.3_
  - [x] 4.6 Implement `checkTransactionLinks` action (GET /api/contacts/{id}/transaction-links) — return `{ linked: boolean }`
    - _Requirements: 5.3_
  - [x] 4.7 Write unit tests for ContactController — test all controller actions with mocked service, verify HTTP status codes, request validation, response formats, and error handling
    - _Requirements: 1.1, 1.2, 1.3, 2.2, 2.3, 2.5, 2.7, 3.6, 4.1, 4.3, 5.2, 5.3_

- [x] 5. Implement PdfExportService and export endpoint
  - [x] 5.1 Implement `PdfExportService::generateContactsPdf(contacts, options)` using TCPDF — tabular layout, scope filtering (filtered/all), content selection (grid-only/grid-with-details)
    - _Requirements: 10.4, 10.5_
  - [x] 5.2 Implement `exportPdf` action on ContactController (GET /api/contacts/export/pdf) — parse export options, fetch contacts, generate PDF, return binary response
    - _Requirements: 10.1, 10.2, 10.3_
  - [x] 5.3 Write unit tests for PdfExportService — test PDF generation with various scope/content options, verify output structure
    - _Requirements: 10.4, 10.5_

- [x] 5.4 Write property test for PDF Export Content Completeness
  - **Property 16: PDF Export Content Completeness**
  - Generate random contacts and export options, verify PDF contains exactly the matching contacts and fields
  - **Validates: Requirements 10.4**

- [x] 6. Checkpoint — Backend complete
  - Run ALL backend unit tests and property-based tests. If any test fails, fix the error and re-run until all tests pass.
  - Run end-to-end tests for all backend API endpoints (CRUD, filters, pagination, soft delete, PDF export). Fix any errors found.
  - Only proceed to Milestone 2 when all backend tests pass with zero errors.

### Milestone 2: Frontend Core

- [x] 7. Set up ContactModule and routing
  - [x] 7.1 Create `ContactModule` as a lazy-loaded feature module with routing for listing and details screens
    - _Requirements: 1.1, 3.2, 4.1_
  - [x] 7.2 Create `ContactApiService` with HTTP methods for all backend endpoints (getContacts, getContact, createContact, updateContact, deleteContact, checkTransactionLinks, exportPdf)
    - _Requirements: 1.1, 3.6, 4.3, 5.2, 10.1_
  - [x] 7.3 Create `ContactService` (state management) with BehaviorSubjects for contacts, filters, and pagination; expose observables and action methods
    - _Requirements: 1.1, 2.1, 2.4_
  - [x] 7.4 Write unit tests for ContactApiService and ContactService — test HTTP calls with HttpClientTestingModule, verify BehaviorSubject state management, observable emissions, and action methods
    - _Requirements: 1.1, 2.1, 2.4, 3.6, 4.3, 5.2, 10.1_

- [x] 8. Implement Contact Listing screen
  - [x] 8.1 Create `ContactListingPage` smart component — subscribe to ContactService observables, handle filter changes, pagination, navigation, delete confirmation dialog, and PDF export trigger
    - _Requirements: 1.1, 2.8, 3.1, 5.1, 5.4, 10.1_
  - [x] 8.2 Create `ContactGrid` dumb component — render DevExtreme `dx-data-grid` with columns (Type, Name, Customer, Supplier, Connect, Action), 15 rows per page, pagination controls
    - _Requirements: 1.1, 1.2, 1.3_
  - [x] 8.3 Create `ContactFilters` dumb component — Include Inactive toggle (off by default), Customer/Supplier dropdown (default "All"), Name search box with Enter key trigger, Refresh icon
    - _Requirements: 2.1, 2.4, 2.6, 2.7, 2.8_
  - [x] 8.4 Write unit tests for ContactListingPage, ContactGrid, and ContactFilters — test component rendering, event emissions, filter defaults, pagination controls, and grid column configuration
    - _Requirements: 1.1, 1.2, 1.3, 2.1, 2.4, 2.6, 2.7, 2.8_

- [x] 8.5 Write property test for Grid Columns Configuration
  - **Property 18: Grid Columns Configuration**
  - Verify grid always includes columns in order: Type, Name, Customer, Supplier, Connect (read-only), Action (last); column chooser enabled for Status
  - **Validates: Requirements 1.1, 1.5**

- [x] 9. Implement Contact Details screen — CRUD forms
  - [x] 9.1 Create `ContactDetailsPage` smart component — manage form state for create/edit/view modes, coordinate type switching, handle form submission
    - _Requirements: 3.2, 4.1, 4.3_
  - [x] 9.2 Create `ContactForm` dumb component — render fields based on Contact Type (Individual: First Name, Last Name, Display Name, email, phone; Business: Name, Display Name, email, phone), emit submit/cancel/typeChange
    - _Requirements: 3.3, 3.4, 3.5, 4.2_
  - [x] 9.3 Implement Display Name auto-generation logic in ContactDetailsPage — auto-concatenate first + last name for Individual, allow manual override, stop auto-generation after override
    - _Requirements: 6.1, 6.2, 6.3_
  - [x] 9.4 Write unit tests for ContactDetailsPage, ContactForm, and Display Name logic — test form rendering per type, field visibility, submit/cancel events, display name auto-generation and override behavior
    - _Requirements: 3.2, 3.3, 3.4, 3.5, 4.1, 4.2, 4.3, 6.1, 6.2, 6.3_

- [x] 9.5 Write property test for Type-Dependent Form Fields
  - **Property 4: Type-Dependent Form Fields**
  - Generate random contact types, verify correct field configuration per type
  - **Validates: Requirements 3.4, 3.5, 4.2, 8.1, 8.4**

- [x] 9.6 Write property test for Display Name Auto-Generation (frontend)
  - **Property 9: Display Name Auto-Generation**
  - Generate random first/last name strings, verify display name equals "first_name last_name"
  - **Validates: Requirements 6.1**

- [x] 9.7 Write property test for Display Name Override Persistence
  - **Property 10: Display Name Override Persistence**
  - Generate random overrides then name changes, verify manually entered display name is retained
  - **Validates: Requirements 6.3**

- [x] 10. Implement Address and Contact Person management
  - [x] 10.1 Create `AddressList` dumb component — inline accordion sections for addresses, add/remove/update/set-primary actions, auto-mark first address as primary, enforce exactly-one-primary invariant
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5_
  - [x] 10.2 Create `ContactPersonList` dumb component — expandable sections for contact persons (name, designation, email, phone), add/remove/update actions, visible only for Business type
    - _Requirements: 8.1, 8.2, 8.3, 8.4_
  - [x] 10.3 Write unit tests for AddressList and ContactPersonList — test add/remove/update actions, primary address enforcement, accordion expand/collapse, visibility based on contact type
    - _Requirements: 7.1, 7.2, 7.3, 7.4, 7.5, 8.1, 8.2, 8.3, 8.4_

- [x] 10.4 Write property test for Primary Address Invariant (frontend)
  - **Property 11: Primary Address Invariant**
  - Generate random address operation sequences, verify exactly one address is primary at all times
  - **Validates: Requirements 7.2, 7.3, 7.4**

- [x] 11. Implement form validation (frontend)
  - [x] 11.1 Add Angular validators to ContactForm: required fields per type (First Name + Last Name for Individual, Name for Business), email format, phone format, URL format, send_e_transaction email requirement
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5_
  - [x] 11.2 Implement validation error display — show all errors inline on submit attempt, block form submission when errors exist
    - _Requirements: 9.6_
  - [x] 11.3 Write unit tests for form validation — test required field validation per type, format validators (email, phone, URL), cross-field validation (send_e_transaction + email), error display, and submission blocking
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 9.5, 9.6_

- [x] 11.4 Write property test for Required Field Validation (frontend)
  - **Property 13: Required Field Validation**
  - Generate random payloads with missing required fields, verify form rejects submission
  - **Validates: Requirements 9.1, 9.5**

- [x] 11.5 Write property test for Format Validation (frontend)
  - **Property 14: Format Validation**
  - Generate random strings, verify email/phone/URL validators accept valid and reject invalid formats
  - **Validates: Requirements 9.2, 9.3, 9.4**

- [x] 11.6 Write property test for Validation Blocks Submission
  - **Property 15: Validation Blocks Submission**
  - Generate random invalid form states, verify submission is blocked and all errors displayed
  - **Validates: Requirements 9.6**

- [-] 12. Checkpoint — Frontend core complete
  - Run ALL frontend unit tests and property-based tests. If any test fails, fix the error and re-run until all tests pass.
  - Run end-to-end tests for all frontend flows (listing, filters, CRUD, address management, contact persons, validation). Fix any errors found.
  - Only proceed to Milestone 3 when all frontend core tests pass with zero errors.

### Milestone 3: Frontend Polish

- [x] 13. Implement DevExtreme advanced grid features
  - [x] 13.1 Enable Column Chooser on the Grid_View — allow users to show/hide the "Status" column via the column chooser icon
    - _Requirements: 1.5_
  - [x] 13.2 Enable column reordering on the Grid_View — allow users to drag and reorder columns
    - _Requirements: Design — GridConfig.allowColumnReordering_
  - [x] 13.3 Enable grouping on the Grid_View — allow users to group contacts by column values
    - _Requirements: Design — GridConfig.allowGrouping_
  - [x] 13.4 Enable export-to-Excel on the Grid_View — allow users to export grid data to Excel
    - _Requirements: Design — GridConfig.exportToExcel_
  - [x] 13.5 Write unit tests for DevExtreme advanced features — test column chooser, column reordering, grouping, and export-to-Excel configuration and behavior
    - _Requirements: 1.5, Design — GridConfig_

- [x] 14. Implement PDF export UI flow
  - [x] 14.1 Add PDF export button to ContactListingPage, wire up scope selection dialog (filtered results vs all contacts) and content selection dialog (grid columns only vs grid columns with details)
    - _Requirements: 10.1, 10.2, 10.3_
  - [x] 14.2 Connect PDF export UI to ContactApiService.exportPdf, handle blob download and error display
    - _Requirements: 10.4, 10.5_
  - [x] 14.3 Write unit tests for PDF export UI — test export button rendering, dialog interactions, scope/content selection, blob download handling, and error display
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 10.5_

- [ ] 15. Implement error handling and UX polish
  - [x] 15.1 Add HTTP error interceptor in ContactApiService — map API errors to user-friendly messages, display toast/snackbar for network errors with retry option
    - _Requirements: 5.3, 11.1_
  - [x] 15.2 Wire delete confirmation dialog — show error message when contact is linked to transactions, dismiss on cancel
    - _Requirements: 5.1, 5.3, 5.4_
  - [x] 15.3 Write unit tests for error handling — test HTTP interceptor error mapping, toast/snackbar display, delete confirmation dialog behavior, and transaction-link error display
    - _Requirements: 5.1, 5.3, 5.4, 11.1_

- [ ] 16. Final checkpoint — All features complete
  - Run ALL unit tests (backend + frontend) and ALL property-based tests. If any test fails, fix the error and re-run until all tests pass.
  - Run full end-to-end tests covering all features: listing, filters, pagination, CRUD, soft delete, address management, contact persons, validation, DevExtreme features, PDF export, and error handling. Fix any errors found.
  - Only mark the feature as complete when all tests pass with zero errors.

## Notes

- All tasks are required — no optional tasks
- Unit tests are included as required sub-tasks for every implementation task
- Property-based tests are required for all 18 correctness properties from the design
- At each checkpoint: run all tests, fix errors, re-run until zero errors, then proceed
- Backend uses PHP 7.3 with PHPUnit + Eris for property-based tests; frontend uses Angular 10.2.3 / TypeScript with Jasmine/Karma + fast-check
- All DevExtreme advanced features (column chooser, column reordering, grouping, export-to-Excel) are mandatory tasks
- Checkpoints at milestones 1, 2, and 3 enforce zero-error gates before proceeding
