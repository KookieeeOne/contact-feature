# Decisions: Design — Contact Listing

> **Instructions:** Review each decision point below. Kiro recommendations are provided for guidance. Fill in your decisions in the "Answer" sections, then confirm when ready to proceed.

---

## Correctness Properties Strategy

### Property-Based Testing

**Question:** Should the design document include formal correctness properties for property-based testing?

**Options:**
1. Skip correctness properties: Focus on architecture and implementation, defer formal testing to later phases — 60-80% faster generation
2. Essential properties only (Kiro Recommended): Include basic round-trip, invariant, and validation properties for core business logic (display name generation, primary address enforcement, filter logic, soft delete) — moderate generation time
3. Comprehensive properties: Full property-based testing approach with detailed analysis for all 11 requirements — slower but thorough
4. Other (please specify): _______________________

**Answer:** 3

---

## Database Schema Design

### Contact Table Strategy

**Question:** How should Individual and Business contacts be stored in the database?

**Options:**
1. Single Table Inheritance (Kiro Recommended): One `contacts` table with a `type` discriminator column and nullable type-specific fields — simpler queries, easier filtering, aligns with the shared listing grid
2. Separate tables: Dedicated `individual_contacts` and `business_contacts` tables — cleaner schema per type but requires UNION queries for the listing
3. Class Table Inheritance: A shared `contacts` base table with `individual_details` and `business_details` extension tables joined by foreign key — normalized but more complex joins
4. Other (please specify): _______________________

**Answer:** 1

---

### Address Storage

**Question:** How should addresses be stored relative to contacts?

**Options:**
1. Separate `addresses` table with foreign key to contacts (Kiro Recommended): One-to-many relationship, supports unlimited addresses, `is_primary` boolean column — clean relational design
2. JSON column on contacts table: Store addresses as a JSON array in the contacts table — simpler but harder to query/validate
3. Other (please specify): _______________________

**Answer:** 1

---

### Contact Persons Storage

**Question:** How should contact persons (for Business contacts) be stored?

**Options:**
1. Separate `contact_persons` table with foreign key to contacts (Kiro Recommended): One-to-many relationship, supports unlimited contact persons — consistent with address approach
2. JSON column on contacts table: Store contact persons as a JSON array — simpler but less queryable
3. Other (please specify): _______________________

**Answer:** 1

---

## PHP Backend Architecture

### API Structure

**Question:** How should the PHP backend API be organized?

**Options:**
1. Controller → Service → Repository pattern (Kiro Recommended): Controllers handle HTTP, services contain business logic, repositories handle database queries — clean separation of concerns
2. Controller → Model (thin): Controllers call Eloquent/ORM models directly — simpler but mixes concerns
3. Other (please specify): _______________________

**Answer:** 1

---

### API Endpoint Design

**Question:** How should the contact API endpoints be structured?

**Options:**
1. RESTful resource endpoints (Kiro Recommended): `GET /api/contacts`, `POST /api/contacts`, `GET /api/contacts/{id}`, `PUT /api/contacts/{id}`, `DELETE /api/contacts/{id}` — standard REST conventions
2. Action-based endpoints: `/api/contacts/list`, `/api/contacts/create`, `/api/contacts/update`, `/api/contacts/delete` — more explicit but non-standard
3. Other (please specify): _______________________

**Answer:** 1

---

### Pagination Strategy

**Question:** How should server-side pagination be implemented?

**Options:**
1. Offset-based pagination (Kiro Recommended): `?page=1&per_page=15` — simple, works well with DevExtreme grid, sufficient for the expected data volume
2. Cursor-based pagination: `?cursor=abc123&per_page=15` — better for large/real-time datasets but more complex
3. Other (please specify): _______________________

**Answer:** 1

---

### PDF Generation Library

**Question:** Which PHP library should be used for PDF generation?

**Options:**
1. TCPDF (Kiro Recommended): Mature, well-documented, supports tables and custom layouts, no external dependencies — good fit for tabular contact data export
2. Dompdf: HTML-to-PDF conversion — easier for complex layouts but heavier
3. FPDF: Lightweight and simple — good for basic PDFs but limited styling
4. mPDF: HTML/CSS to PDF — good balance of features and ease of use
5. Other (please specify): _______________________

**Answer:** 1

---

## Angular Frontend Architecture

### Module Organization

**Question:** How should the Angular module structure be organized for the contact listing feature?

**Options:**
1. Feature module with lazy loading (Kiro Recommended): A `ContactModule` with its own routing, components, and services — lazy loaded for performance, keeps the feature self-contained
2. Shared module approach: Add contact components to a shared module — simpler but less modular
3. Other (please specify): _______________________

**Answer:** 1

---

### State Management

**Question:** How should contact data state be managed in the Angular frontend?

**Options:**
1. Service-based state with BehaviorSubject (Kiro Recommended): A `ContactService` using RxJS BehaviorSubjects to hold and share contact list state, filter state, and pagination — lightweight, sufficient for this feature's complexity
2. NgRx store: Full Redux-style state management with actions, reducers, effects — powerful but heavy for a single feature module
3. Component-level state only: Each component manages its own state — simplest but harder to share state between listing and detail screens
4. Other (please specify): _______________________

**Answer:** 1

---

### Component Hierarchy

**Question:** How should the Angular components be structured?

**Options:**
1. Smart/Dumb component pattern (Kiro Recommended): Container (smart) components handle data/logic, presentational (dumb) components handle rendering — `ContactListingPage` (smart) → `ContactGrid`, `ContactFilters` (dumb); `ContactDetailsPage` (smart) → `ContactForm`, `AddressList`, `ContactPersonList` (dumb)
2. Flat component structure: All components at the same level, each managing its own data — simpler but less reusable
3. Other (please specify): _______________________

**Answer:** 1

---

## Sub-Entity Management

### Address Editing UX

**Question:** How should addresses be added/edited within the Contact Details screen?

**Options:**
1. Inline accordion/expandable sections (Kiro Recommended): Addresses displayed as expandable cards within the form — keeps the user on the same page, aligns with the screenshots showing addresses inline
2. Modal dialog: Open a separate modal to add/edit each address — cleaner form but more clicks
3. Inline table with row editing: DevExtreme grid with inline editing for addresses — compact but limited field space
4. Other (please specify): _______________________

**Answer:** 1

---

### Contact Person Editing UX

**Question:** How should contact persons be added/edited for Business contacts?

**Options:**
1. Inline expandable sections (Kiro Recommended): Similar to addresses — contact persons displayed as expandable cards within the form
2. Modal dialog: Open a separate modal for each contact person
3. Inline table with row editing: DevExtreme grid with inline editing
4. Other (please specify): _______________________

**Answer:** 1

---

## Soft Delete Implementation

### Soft Delete Mechanism

**Question:** How should soft delete be implemented at the database and API level?

**Options:**
1. `is_active` boolean column (Kiro Recommended): A boolean flag on the contacts table — `true` for active, `false` for soft-deleted. API filters by default on `is_active = true`
2. `deleted_at` timestamp column: Null means active, a timestamp means deleted — provides deletion audit trail
3. Both `is_active` and `deleted_at`: Boolean for quick filtering plus timestamp for audit — most information but slightly redundant
4. Other (please specify): _______________________

**Answer:** 1

---

### Transaction Link Check

**Question:** How should the system check if a contact is linked to transactions before deletion?

**Options:**
1. Backend service check (Kiro Recommended): The delete API endpoint checks for linked transactions in the service layer before performing the soft delete — returns a specific error code/message if linked
2. Database constraint/trigger: Use database-level triggers or constraints to prevent deletion — less flexible for custom error messages
3. Frontend pre-check: Call a separate API to check linkage before sending the delete request — extra round trip but clearer UX flow
4. Other (please specify): _______________________

**Answer:** 1

---

## DevExtreme Grid Configuration

### Grid Feature Usage

**Question:** Which DevExtreme grid features should be leveraged?

**Options:**
1. Standard features (Kiro Recommended): Built-in pagination, column chooser, and custom action column template — covers all requirements without over-engineering
2. Advanced features: Add column reordering, grouping, and export-to-Excel alongside the required features
3. Minimal: Only pagination — implement column chooser and actions manually
4. Other (please specify): _______________________

**Answer:** 2

---
