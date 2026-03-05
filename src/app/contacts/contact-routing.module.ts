import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';
import { ContactListingPage } from './pages/contact-listing/contact-listing.page';
import { ContactDetailsPage } from './pages/contact-details/contact-details.page';

const routes: Routes = [
  { path: '', component: ContactListingPage },
  { path: 'new', component: ContactDetailsPage },
  { path: ':id', component: ContactDetailsPage }
];

@NgModule({
  imports: [RouterModule.forChild(routes)],
  exports: [RouterModule]
})
export class ContactRoutingModule {}
