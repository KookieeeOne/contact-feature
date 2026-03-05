# Decisions: Requirements — Contact Listing

> **Instructions:** Review each decision point below. Kiro recommendations are provided for guidance. Fill in your decisions in the "Answer" sections, then confirm when ready to proceed.

---

## Scope Decisions

### Core Features for MVP

**Question:** Which features should be included in the initial scope?

**Options:**
1. Full scope (Kiro Recommended): Contact listing with filters/pagination, contact details (Individual + Business), CRUD operations, delete confirmation, and PDF export — covers all described functionality
2. Listing only: Build the contact listing screen with filters, pagination, and actions — defer contact details to a later phase
3. Listing + View only: Build listing and read-only contact details — defer create/edit/delete to a later phase
4. Other (please specify): _______________________

**Answer:** 1

---

### Contact Type Handling

**Question:** Should Individual and Business contact types share a single form with conditional sections, or be treated as two separate screens?

**Options:**
1. Single form with conditional sections (Kiro Recommended): One contact details screen that adapts fields based on the selected type — reduces code duplication and aligns with the screenshots
2. Two separate screens: Dedicated screens for Individual and Business contacts — clearer separation but more maintenance
3. Other (please specify): _______________________

**Answer:** 1

---

## Filter & Search Behavior

### "Include Inactive" Default Behavior

**Question:** What should the default state of the "Include Inactive" checkbox be?

**Options:**
1. Unchecked by default (Kiro Recommended): Only active contacts are shown initially — users opt in to see inactive records
2. Checked by default: All contacts (active + inactive) shown initially
3. Other (please specify): _______________________

**Answer:** 1

---

### "Customer or Supplier" Filter Options

**Question:** What values should the "Customer or Supplier" dropdown contain?

**Options:**
1. All / Customer / Supplier (Kiro Recommended): "All" as default, plus "Customer" and "Supplier" as filter options
2. All / Customer / Supplier / Both: Add a "Both" option for contacts that are both customer and supplier
3. Other (please specify): _______________________

**Answer:** 1

---

### Search Behavior

**Question:** How should the "Name" text search work?

**Options:**
1. Search on Enter key or Refresh click (Kiro Recommended): User types a name and presses Enter or clicks the Refresh icon to trigger the search — reduces unnecessary API calls
2. Real-time search with debounce: Search triggers automatically as the user types (with a delay) — more responsive but heavier on the server
3. Search on Refresh click only: Search only triggers when the Refresh icon is clicked
4. Other (please specify): _______________________

**Answer:** 1

---

## Delete Behavior

### Delete Confirmation

**Question:** What should happen when a user confirms deletion of a contact?

**Options:**
1. Soft delete (Kiro Recommended): Mark the contact as inactive/deleted in the database but retain the record — allows recovery and audit trail
2. Hard delete: Permanently remove the contact record from the database
3. Soft delete with archive: Move to an archived state with a separate archive view
4. Other (please specify): _______________________

**Answer:** 1

---

### Delete Restrictions

**Question:** Should there be restrictions on which contacts can be deleted?

**Options:**
1. Allow delete for all contacts (Kiro Recommended for training scope): Any contact can be deleted regardless of associations
2. Restrict if linked to transactions: Prevent deletion if the contact is linked to invoices, bills, or other transactions — show an error message instead
3. Other (please specify): _______________________

**Answer:** 2

---

## Address & Contact Persons

### Multiple Addresses

**Question:** Is there a limit on the number of addresses a contact can have?

**Options:**
1. No limit (Kiro Recommended): Users can add as many addresses as needed
2. Maximum of 5 addresses: Cap at 5 addresses per contact
3. Other (please specify): _______________________

**Answer:** 1

---

### Primary Address Enforcement

**Question:** Should the system enforce that exactly one address is marked as Primary?

**Options:**
1. Yes, enforce one primary (Kiro Recommended): The first address is automatically primary; changing primary unsets the previous one
2. Optional primary: Users can optionally mark an address as primary, or have none
3. Other (please specify): _______________________

**Answer:** 1

---

### Contact Persons (Business Type)

**Question:** Is there a limit on the number of contact persons for a Business contact?

**Options:**
1. No limit (Kiro Recommended): Users can add as many contact persons as needed
2. Maximum of 10 contact persons
3. Other (please specify): _______________________

**Answer:** 1

---

## PDF Export

### Export Scope

**Question:** What data should the PDF export include?

**Options:**
1. Current filtered view (Kiro Recommended): Export only the contacts currently visible based on active filters — what you see is what you export
2. All contacts: Export all contacts regardless of current filters
3. User choice: Prompt the user to choose between exporting filtered results or all contacts
4. Other (please specify): _______________________

**Answer:** 3

---

### Export Content

**Question:** What columns/data should appear in the exported PDF?

**Options:**
1. Grid columns only (Kiro Recommended): Export the same columns visible in the grid (Type, Name, Customer, Supplier, Connect, Status if shown)
2. Grid columns + contact details: Include additional detail fields (email, phone, address) in the export
3. Other (please specify): _______________________

**Answer:** 3, based on user choice, user can select which columns they want to export, either grid columns only or also with contact details.

---

## Non-Functional Requirements

### Performance

**Question:** Are there specific performance expectations for the contact listing?

**Options:**
1. Standard web performance (Kiro Recommended): Listing loads within 2 seconds, search/filter responds within 1 second — reasonable for a training project
2. High performance: Sub-second listing load, real-time search — requires caching and optimization
3. No specific requirements: No performance constraints for this training project
4. Other (please specify): _______________________

**Answer:** 1

---

### Validation Rules

**Question:** How strict should field validation be on the contact details form?

**Options:**
1. Required fields only (Kiro Recommended): Validate only fields marked with asterisk (*) — First Name, Last Name for Individual; Name for Business
2. Required fields + format validation: Also validate email format, phone number format, URL format, etc.
3. Comprehensive validation: Include cross-field validation (e.g., if "Send eTransaction" is on, email is required)
4. Other (please specify): _______________________

**Answer:** 3

---

### Data Constraints

**Question:** Should the Display Name be auto-generated or manually entered?

**Options:**
1. Auto-generated from First + Last Name with manual override (Kiro Recommended): System pre-fills Display Name but allows the user to change it
2. Fully manual: User must type the Display Name themselves
3. Auto-generated, read-only: System generates it and the user cannot change it
4. Other (please specify): _______________________

**Answer:** 1

---
