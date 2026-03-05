# Requirements Document — Contact Listing

## Introduction

The Contact Listing module provides a centralized interface for managing contacts (Individual and Business types) within the Financio Accounting system. Users can list, search, filter, create, edit, view, soft-delete, and export contacts to PDF. The module is built with Angular 10.2.3 (front-end), PHP 7.3 (back-end), AWS MySQL (database), and DevExtreme UI components.

## Glossary

- **Contact_Listing_Screen**: The main screen displaying a paginated grid of contact records with filter controls, search, and action options.
- **Contact_Details_Screen**: The form screen for creating, viewing, and editing a contact record. Adapts fields based on the selected Contact_Type.
- **Contact_Type**: A classification of a contact record — either "Individual" or "Business".
- **Individual_Contact**: A contact of type Individual with fields such as First Name, Last Name, Display Name, email, phone, and addresses.
- **Business_Contact**: A contact of type Business with fields such as Name, Display Name, email, phone, addresses, and Contact Persons.
- **Contact_Person**: A person associated with a Business_Contact, including name, designation, email, and phone.
- **Address**: A postal address associated with a contact, including fields such as Address Line 1, Address Line 2, City, State, Postal Code, and Country.
- **Primary_Address**: The single address marked as the default/primary address for a contact. Exactly one address per contact must be primary.
- **Include_Inactive_Toggle**: A toggle switch on the Contact_Listing_Screen that, when turned on, includes inactive (soft-deleted) contacts in the listing. Provides a more modern and user-friendly UI pattern than a standard checkbox.
- **Connect_Column**: A read-only indicator column in the Grid_View that displays the external connection/integration status of a contact (e.g., linked to an external accounting platform). Displays a dash ("-") when no connection exists.
- **Customer_Supplier_Filter**: A dropdown on the Contact_Listing_Screen for filtering contacts by role: All, Customer, or Supplier.
- **Name_Search_Box**: A text input on the Contact_Listing_Screen for searching contacts by name.
- **Action_Column**: The last column in the grid view containing View/Edit and Delete options for each contact row.
- **Soft_Delete**: The process of marking a contact as inactive without permanently removing the record from the database.
- **PDF_Export**: The functionality to export contact data to a PDF file.
- **Display_Name**: A derived or user-overridden name field shown in the grid and details screen.
- **Grid_View**: The DevExtreme data grid component displaying contact records with pagination.
- **Column_Chooser**: A DevExtreme feature allowing users to show or hide columns (e.g., Status) in the Grid_View.
- **Send_eTransaction**: A toggle field on the Contact_Details_Screen indicating whether electronic transactions should be sent to the contact.

## Requirements

### Requirement 1: Contact Listing Display

**User Story:** As a user, I want to see a paginated list of contacts with relevant columns, so that I can quickly browse and locate contact records.

#### Acceptance Criteria

1. THE Contact_Listing_Screen SHALL display a Grid_View with the following columns: Type, Name, Customer, Supplier, Connect_Column, and an Action_Column as the last column. The Connect_Column SHALL display the external connection status of each contact as a read-only indicator.
2. THE Grid_View SHALL display 15 records per page by default.
3. WHEN the total number of contact records exceeds the page limit, THE Grid_View SHALL display pagination controls allowing the user to navigate between pages.
4. THE Contact_Listing_Screen SHALL load and display the Grid_View within 2 seconds.
5. THE Grid_View SHALL include a Column_Chooser icon that allows the user to show or hide the "Status" column.

---

### Requirement 2: Contact Listing Filters and Search

**User Story:** As a user, I want to filter and search contacts by name, type, and active status, so that I can find specific contacts efficiently.

#### Acceptance Criteria

1. THE Contact_Listing_Screen SHALL display an Include_Inactive_Toggle (toggle switch) that is off by default.
2. WHILE the Include_Inactive_Toggle is off, THE Grid_View SHALL display only active contacts.
3. WHILE the Include_Inactive_Toggle is on, THE Grid_View SHALL display all contacts regardless of active status.
4. THE Contact_Listing_Screen SHALL display a Customer_Supplier_Filter dropdown with the options: All, Customer, and Supplier, with "All" selected by default.
5. WHEN the user selects a value from the Customer_Supplier_Filter, THE Grid_View SHALL filter contacts to show only records matching the selected role after the user triggers a search.
6. THE Contact_Listing_Screen SHALL display a Name_Search_Box for text-based contact search.
7. WHEN the user types a value in the Name_Search_Box and presses the Enter key, THE Contact_Listing_Screen SHALL filter the Grid_View to display only contacts whose name matches the search text.
8. WHEN the user clicks the Refresh icon, THE Contact_Listing_Screen SHALL apply all current filter and search values and refresh the Grid_View accordingly.
9. THE Contact_Listing_Screen SHALL apply filter and search operations and update the Grid_View within 1 second.

---

### Requirement 3: Add New Contact

**User Story:** As a user, I want to create a new contact record, so that I can add Individual or Business contacts to the system.

#### Acceptance Criteria

1. THE Contact_Listing_Screen SHALL display an "Add New" button.
2. WHEN the user clicks the "Add New" button, THE Contact_Listing_Screen SHALL open the Contact_Details_Screen in create mode.
3. THE Contact_Details_Screen SHALL display a Contact_Type selector with options: Individual and Business.
4. WHEN the user selects "Individual" as the Contact_Type, THE Contact_Details_Screen SHALL display fields for First Name, Last Name, Display_Name, email, phone, and the Addresses section.
5. WHEN the user selects "Business" as the Contact_Type, THE Contact_Details_Screen SHALL display fields for Name, Display_Name, email, phone, the Addresses section, and the Contact Persons section.
6. WHEN the user fills in the required fields and submits the form, THE Contact_Details_Screen SHALL save the new contact record to the database and return to the Contact_Listing_Screen.

---

### Requirement 4: View and Edit Contact

**User Story:** As a user, I want to view and edit an existing contact, so that I can review or update contact information.

#### Acceptance Criteria

1. WHEN the user clicks "View/Edit" in the Action_Column for a contact row, THE Contact_Listing_Screen SHALL open the Contact_Details_Screen populated with the selected contact's data.
2. THE Contact_Details_Screen SHALL display all fields appropriate to the contact's Contact_Type (Individual or Business).
3. WHEN the user modifies fields and submits the form, THE Contact_Details_Screen SHALL save the updated contact record to the database and return to the Contact_Listing_Screen.

---

### Requirement 5: Delete Contact (Soft Delete)

**User Story:** As a user, I want to delete a contact, so that I can remove contacts that are no longer needed while retaining the record for audit purposes.

#### Acceptance Criteria

1. WHEN the user clicks "Delete" in the Action_Column for a contact row, THE Contact_Listing_Screen SHALL display a confirmation dialog asking the user to confirm the deletion.
2. WHEN the user confirms the deletion and the contact is not linked to any transactions, THE Contact_Listing_Screen SHALL perform a Soft_Delete by marking the contact as inactive in the database.
3. WHEN the user confirms the deletion and the contact is linked to existing transactions, THE Contact_Listing_Screen SHALL display an error message indicating that the contact cannot be deleted because it is linked to transactions.
4. WHEN the user cancels the deletion in the confirmation dialog, THE Contact_Listing_Screen SHALL close the dialog and take no action on the contact record.
5. WHEN a Soft_Delete is performed successfully, THE Grid_View SHALL refresh and remove the contact from the visible list (unless Include_Inactive_Toggle is on).

---

### Requirement 6: Display Name Auto-Generation

**User Story:** As a user, I want the Display Name to be automatically generated from the contact's name fields, so that I can save time while still being able to override it manually.

#### Acceptance Criteria

1. WHEN the user enters a First Name and Last Name for an Individual_Contact, THE Contact_Details_Screen SHALL auto-generate the Display_Name by concatenating First Name and Last Name separated by a space.
2. WHEN the Display_Name has been auto-generated, THE Contact_Details_Screen SHALL allow the user to manually override the Display_Name value.
3. WHEN the user manually overrides the Display_Name, THE Contact_Details_Screen SHALL retain the user-entered value and stop auto-generating from First Name and Last Name.

---

### Requirement 7: Address Management

**User Story:** As a user, I want to manage multiple addresses for a contact with one designated as primary, so that I can maintain accurate address records.

#### Acceptance Criteria

1. THE Contact_Details_Screen SHALL allow the user to add an unlimited number of addresses for a contact.
2. WHEN the user adds the first address, THE Contact_Details_Screen SHALL automatically mark that address as the Primary_Address.
3. THE Contact_Details_Screen SHALL enforce that exactly one address is marked as Primary_Address at all times when at least one address exists.
4. WHEN the user marks a different address as Primary_Address, THE Contact_Details_Screen SHALL unmark the previously designated Primary_Address.
5. THE Contact_Details_Screen SHALL display address fields including Address Line 1, Address Line 2, City, State, Postal Code, and Country for each address entry.

---

### Requirement 8: Contact Persons (Business Type)

**User Story:** As a user, I want to manage contact persons for Business contacts, so that I can track the people associated with a business entity.

#### Acceptance Criteria

1. WHILE the Contact_Type is "Business", THE Contact_Details_Screen SHALL display a Contact Persons section.
2. THE Contact_Details_Screen SHALL allow the user to add an unlimited number of contact persons for a Business_Contact.
3. THE Contact_Details_Screen SHALL display fields for each Contact_Person including name, designation, email, and phone number.
4. WHILE the Contact_Type is "Individual", THE Contact_Details_Screen SHALL hide the Contact Persons section.

---

### Requirement 9: Form Validation

**User Story:** As a user, I want the system to validate my input comprehensively, so that I can be confident the data I enter is correct and complete.

#### Acceptance Criteria

1. THE Contact_Details_Screen SHALL validate that all required fields are filled before allowing form submission: First Name and Last Name for Individual_Contact; Name for Business_Contact.
2. THE Contact_Details_Screen SHALL validate email fields to conform to a valid email address format.
3. THE Contact_Details_Screen SHALL validate phone number fields to conform to a valid phone number format.
4. THE Contact_Details_Screen SHALL validate URL fields to conform to a valid URL format.
5. WHEN the Send_eTransaction toggle is enabled and the email field is empty, THE Contact_Details_Screen SHALL display a validation error indicating that an email address is required for electronic transactions.
6. IF the user submits the form with validation errors, THEN THE Contact_Details_Screen SHALL display all validation error messages and prevent form submission.

---

### Requirement 10: PDF Export

**User Story:** As a user, I want to export contact data to PDF, so that I can share or print contact information offline.

#### Acceptance Criteria

1. THE Contact_Listing_Screen SHALL provide a PDF export option.
2. WHEN the user initiates a PDF export, THE Contact_Listing_Screen SHALL prompt the user to choose between exporting the current filtered results or all contacts.
3. WHEN the user selects the export scope, THE Contact_Listing_Screen SHALL prompt the user to choose the export content: grid columns only, or grid columns with contact details (email, phone, address).
4. WHEN the user confirms the export options, THE PDF_Export SHALL generate a PDF file containing the selected data in the chosen scope.
5. THE PDF_Export SHALL format the exported data in a readable tabular layout.

---

### Requirement 11: Non-Functional — Performance

**User Story:** As a user, I want the contact listing to be responsive, so that I can work efficiently without waiting for slow page loads.

#### Acceptance Criteria

1. THE Contact_Listing_Screen SHALL load and render the initial Grid_View within 2 seconds under standard network conditions.
2. WHEN the user applies filters or performs a search, THE Contact_Listing_Screen SHALL update the Grid_View within 1 second.
3. WHEN the user navigates between pages in the Grid_View, THE Contact_Listing_Screen SHALL load the next page of results within 1 second.
