import { Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { ContactApiService } from '../../services/contact-api.service';
import { ThemeService } from '../../../theme.service';
import { Contact } from '../../models/contact.model';

@Component({
  selector: 'app-dashboard-page',
  templateUrl: './dashboard.page.html',
  styleUrls: ['./dashboard.page.css']
})
export class DashboardPage implements OnInit {
  totalContacts = 0;
  activeContacts = 0;
  inactiveContacts = 0;
  customers = 0;
  suppliers = 0;
  individuals = 0;
  businesses = 0;
  loading = true;

  constructor(
    private contactApi: ContactApiService,
    private router: Router,
    public themeService: ThemeService
  ) {}

  ngOnInit(): void {
    this.contactApi.getContacts({ page: 1, perPage: 9999, includeInactive: true }).subscribe(
      result => {
        const all = result.data;
        this.totalContacts = all.length;
        this.activeContacts = all.filter(c => c.isActive).length;
        this.inactiveContacts = all.filter(c => !c.isActive).length;
        this.customers = all.filter(c => c.isCustomer).length;
        this.suppliers = all.filter(c => c.isSupplier).length;
        this.individuals = all.filter(c => c.type === 'individual').length;
        this.businesses = all.filter(c => c.type === 'business').length;
        this.loading = false;
      },
      () => { this.loading = false; }
    );
  }

  goToContacts(): void {
    this.router.navigate(['/contacts']);
  }
}
