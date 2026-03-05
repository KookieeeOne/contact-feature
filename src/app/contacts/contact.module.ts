import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { HttpClientModule } from '@angular/common/http';
import { FormsModule, ReactiveFormsModule } from '@angular/forms';
import { DxDataGridModule } from 'devextreme-angular/ui/data-grid';
import { DxButtonModule } from 'devextreme-angular/ui/button';
import { DxSelectBoxModule } from 'devextreme-angular/ui/select-box';
import { DxSwitchModule } from 'devextreme-angular/ui/switch';
import { DxTextBoxModule } from 'devextreme-angular/ui/text-box';
import { ContactRoutingModule } from './contact-routing.module';
import { ContactListingPage } from './pages/contact-listing/contact-listing.page';
import { ContactDetailsPage } from './pages/contact-details/contact-details.page';
import { ContactGridComponent } from './components/contact-grid/contact-grid.component';
import { ContactFiltersComponent } from './components/contact-filters/contact-filters.component';
import { ContactFormComponent } from './components/contact-form/contact-form.component';
import { AddressListComponent } from './components/address-list/address-list.component';
import { ContactPersonListComponent } from './components/contact-person-list/contact-person-list.component';
import { ContactApiService } from './services/contact-api.service';
import { ContactService } from './services/contact.service';
import { ErrorInterceptorService } from './services/error-interceptor.service';
import { NotificationService } from './services/notification.service';
import { HTTP_INTERCEPTORS } from '@angular/common/http';

@NgModule({
  declarations: [
    ContactListingPage,
    ContactDetailsPage,
    ContactGridComponent,
    ContactFiltersComponent,
    ContactFormComponent,
    AddressListComponent,
    ContactPersonListComponent
  ],
  imports: [
    CommonModule,
    HttpClientModule,
    FormsModule,
    ReactiveFormsModule,
    DxDataGridModule,
    DxButtonModule,
    DxSelectBoxModule,
    DxSwitchModule,
    DxTextBoxModule,
    ContactRoutingModule
  ],
  providers: [
    ContactApiService,
    ContactService,
    NotificationService,
    { provide: HTTP_INTERCEPTORS, useClass: ErrorInterceptorService, multi: true }
  ]
})
export class ContactModule {}
