Programming Language:
Front-end = Angular 10.2.3
Back-end = PHP 7.3
Database = AWS MySQL
For UI objects (such as grid view), we use = DevExtreme (https://js.devexpress.com/)

3 BitBucket repos = Training teams

To help everyone better understand how to use AI in product delivery, we will use the Contacts module in Financio Accounting as our example. In this practical session, we will split into few teams to complete the training project. Each team will consist of members from the PM/BA, QA, and Development teams.

Throughout this training session, we will learn how to use AI to complete the following tasks:

a) PM Team: Study the requirements and convert the information into a functional design document.
b) DEV Team: Develop the necessary code based on the functional design.
c) DEV Team: Prepare the corresponding technical design document.
d) DEV Team: Create unit test scripts for the developed code.
e) QA Team: Prepare the relevant test script document based on the functional design.
f) PM Team: Prepare the release notes according to the functional design.
 
![Screen 01: The Contact Listing screen](01_contact_listing.png)

We need to build the listing screen with specific controls positioned above the grid view, and ensure that the grid view includes a pagination feature.
•	“Add New” button that opens a new screen for users to create a new contact.
•	“Include Inactive” checkbox that displays all contacts, regardless of their active status.
•	“Name” text box that allows users to search for contact records by text.
•	“Customer or Supplier” drop-down list that allows users to filter contact records by type.
•	Refresh icon that updates the listing screen based on the selected filters.
•	Column chooser icon that allows users to display the “Status” field in the grid view.
•	Pagination: By default, 15 records are displayed per page. Users can navigate from page 1 to other pages when the total number of records exceeds the page limit.
•	The grid view shall display the relevant columns, with the Action column placed at the end. The Action column will include the following options: View/Edit and Delete.
 
Delete Record at Contacts Listing screen

When user clicks the Delete option at the Action column, system shall prompt the following message box and react accordingly.

![View/ Edit at Contacts Listing screen](02_contact_listing_actions.png)

When user clicks the View/ Edit option at the Action column, system will open a new screen to display the details of the selected contact.
 
![Screen 02: The Contact Details screen (Type = Business)](03_contact_details_type_business.png)
 
Trainees to discuss and build the requirements.

![Screen 03: The Contact Details screen (Type = Individual)](03_contact_details_type_individual.png)

Trainees to discuss and build the requirements.