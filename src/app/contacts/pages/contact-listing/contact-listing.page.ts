import { Component, OnInit, OnDestroy, HostListener } from '@angular/core';
import { Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { ContactService } from '../../services/contact.service';
import { ContactApiService } from '../../services/contact-api.service';
import { ThemeService, ThemeName, THEMES, ThemeOption } from '../../../theme.service';
import {
  Contact,
  FilterState,
  PaginationState,
  GridConfig,
  PdfExportOptions
} from '../../models/contact.model';

export type ExportFormat = 'pdf' | 'excel' | 'csv';

interface DashStats {
  total: number;
  active: number;
  inactive: number;
  customers: number;
  suppliers: number;
  individuals: number;
  businesses: number;
}

@Component({
  selector: 'app-contact-listing-page',
  templateUrl: './contact-listing.page.html',
  styleUrls: ['./contact-listing.page.css']
})
export class ContactListingPage implements OnInit, OnDestroy {
  contacts: Contact[] = [];
  selectedContacts: Contact[] = [];
  filters: FilterState = { includeInactive: false, role: 'all', search: '', contactType: 'all' };
  pagination: PaginationState = { page: 1, perPage: 15, total: 0, totalPages: 0 };
  gridConfig: GridConfig = {
    allowColumnReordering: true,
    allowGrouping: true,
    exportToExcel: true,
    columnChooserEnabled: true
  };

  // Theme switcher
  themeOptions: ThemeOption[] = THEMES;
  showThemeMenu = false;

  // Dashboard
  dashStats: DashStats = {
    total: 0, active: 0, inactive: 0, customers: 0, suppliers: 0,
    individuals: 0, businesses: 0
  };

  // Export
  showExportMenu = false;
  showExportDialog = false;
  exportFormat: ExportFormat = 'excel';
  exportScope: 'selected' | 'filtered' | 'all' = 'filtered';
  exportContent: 'grid-only' | 'grid-with-details' = 'grid-only';
  exportError: string | null = null;
  exporting = false;

  // Delete
  showDeleteDialog = false;
  deleteError: string | null = null;
  deleteCount = 1;
  private contactsToDelete: Contact[] = [];
  private subscriptions = new Subscription();

  constructor(
    private contactService: ContactService,
    private contactApi: ContactApiService,
    private router: Router,
    public themeService: ThemeService
  ) {}

  ngOnInit(): void {
    this.subscriptions.add(
      this.contactService.contacts$.subscribe(contacts => this.contacts = contacts)
    );
    this.subscriptions.add(
      this.contactService.filters$.subscribe(filters => this.filters = filters)
    );
    this.subscriptions.add(
      this.contactService.pagination$.subscribe(pagination => this.pagination = pagination)
    );
    this.contactService.loadContacts(this.filters, this.pagination.page);
    this.loadDashboardStats();
  }

  ngOnDestroy(): void {
    this.subscriptions.unsubscribe();
  }

  // ─── Dashboard ────────────────────────────────────────────────
  private loadDashboardStats(): void {
      this.contactApi.getContacts({ page: 1, perPage: 9999, includeInactive: true }).subscribe(
        result => {
          const all = result.data;
          this.dashStats = {
            total: all.length,
            active: all.filter(c => c.isActive).length,
            inactive: all.filter(c => !c.isActive).length,
            customers: all.filter(c => c.isCustomer).length,
            suppliers: all.filter(c => c.isSupplier).length,
            individuals: all.filter(c => c.type === 'individual').length,
            businesses: all.filter(c => c.type === 'business').length,
          };
        }
      );
    }







  // ─── Theme Switcher ──────────────────────────────────────────
  get currentThemeIcon(): string {
    return this.themeOptions.find(t => t.id === this.themeService.currentTheme)?.icon || '🌈';
  }

  get currentThemeLabel(): string {
    return this.themeOptions.find(t => t.id === this.themeService.currentTheme)?.label || 'Pastel';
  }

  toggleThemeMenu(): void {
    this.showThemeMenu = !this.showThemeMenu;
  }

  selectTheme(theme: ThemeName): void {
    this.themeService.setTheme(theme);
    this.showThemeMenu = false;
  }

  @HostListener('document:click', ['$event'])
  onDocumentClick(event: MouseEvent): void {
    const target = event.target as HTMLElement;
    if (!target.closest('.theme-dropdown')) {
      this.showThemeMenu = false;
    }
    if (!target.closest('.export-btn-dropdown')) {
      this.showExportMenu = false;
    }
  }

  onAddNew(): void {
    this.router.navigate(['/contacts/new']);
  }

  handleFilterChange(filters: FilterState): void {
    this.filters = filters;
  }

  handleSearch(): void {
    this.contactService.loadContacts(this.filters, 1);
  }

  handleRefresh(): void {
    this.contactService.loadContacts(this.filters, this.pagination.page);
    this.loadDashboardStats();
  }

  handlePageChange(page: number): void {
    this.contactService.loadContacts(this.filters, page);
  }

  handleViewEdit(contact: Contact): void {
    this.router.navigate(['/contacts', contact.id]);
  }

  handleSelectionChange(contacts: Contact[]): void {
    this.selectedContacts = contacts;
  }

  // ─── Bulk Actions ─────────────────────────────────────────────
  setSelectedActive(active: boolean): void {
    let completed = 0;
    const total = this.selectedContacts.length;
    this.selectedContacts.forEach(contact => {
      const payload: any = { ...contact, isActive: active };
      this.contactApi.updateContact(contact.id, payload).subscribe(
        () => {
          completed++;
          if (completed === total) {
            this.selectedContacts = [];
            this.contactService.loadContacts(this.filters, this.pagination.page);
            this.loadDashboardStats();
          }
        },
        () => { completed++; }
      );
    });
  }

  exportSelected(): void {
    this.exportFormat = 'excel';
    this.exportScope = 'selected';
    this.exportContent = 'grid-only';
    this.exportError = null;
    this.exporting = false;
    this.showExportDialog = true;
  }

  // ─── Delete ──────────────────────────────────────────────────────
  handleDelete(contact: Contact): void {
    this.contactsToDelete = [contact];
    this.deleteCount = 1;
    this.deleteError = null;
    this.showDeleteDialog = true;
  }

  deleteSelected(): void {
    this.contactsToDelete = [...this.selectedContacts];
    this.deleteCount = this.contactsToDelete.length;
    this.deleteError = null;
    this.showDeleteDialog = true;
  }

  confirmDelete(): void {
    if (this.contactsToDelete.length === 0) { return; }

    if (this.contactsToDelete.length === 1) {
      const contact = this.contactsToDelete[0];
      this.contactApi.checkTransactionLinks(contact.id).subscribe(result => {
        if (result.linked) {
          this.deleteError = 'Cannot delete contact because it is linked to existing transactions.';
        } else {
          this.contactService.deleteContact(contact.id).subscribe(
            () => { this.closeDeleteDialog(); this.loadDashboardStats(); },
            () => { this.deleteError = 'An error occurred while deleting the contact.'; }
          );
        }
      });
    } else {
      let completed = 0;
      let errors = 0;
      this.contactsToDelete.forEach(contact => {
        this.contactService.deleteContact(contact.id).subscribe(
          () => {
            completed++;
            if (completed + errors === this.contactsToDelete.length) {
              if (errors > 0) {
                this.deleteError = `${errors} contact(s) could not be deleted.`;
              } else {
                this.closeDeleteDialog();
                this.loadDashboardStats();
              }
            }
          },
          () => {
            errors++;
            if (completed + errors === this.contactsToDelete.length) {
              this.deleteError = `${errors} contact(s) could not be deleted.`;
            }
          }
        );
      });
    }
  }

  cancelDelete(): void {
    this.closeDeleteDialog();
  }

  private closeDeleteDialog(): void {
    this.showDeleteDialog = false;
    this.contactsToDelete = [];
    this.deleteError = null;
    this.selectedContacts = [];
  }

  // ─── Export ──────────────────────────────────────────────────────
  toggleExportMenu(): void {
    this.showExportMenu = !this.showExportMenu;
  }

  onExport(format: ExportFormat): void {
    this.showExportMenu = false;
    this.exportFormat = format;
    this.exportScope = this.selectedContacts.length > 0 ? 'selected' : 'filtered';
    this.exportContent = 'grid-only';
    this.exportError = null;
    this.exporting = false;
    this.showExportDialog = true;
  }

  confirmExport(): void {
    this.exporting = true;
    this.exportError = null;

    if (this.exportFormat === 'pdf') {
      const options: PdfExportOptions = {
        scope: this.exportScope === 'selected' ? 'filtered' : this.exportScope,
        content: this.exportContent,
        filters: this.exportScope === 'all' ? undefined : this.filters
      };
      this.contactService.exportPdf(options).subscribe(
        blob => this.downloadBlob(blob, 'contacts.pdf'),
        () => { this.exportError = 'Failed to generate PDF.'; this.exporting = false; }
      );
    } else {
      const data = this.getExportData();
      if (this.exportFormat === 'csv') {
        const csv = this.generateCsv(data);
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        this.downloadBlob(blob, 'contacts.csv');
      } else {
        const csv = this.generateCsv(data);
        const blob = new Blob([csv], { type: 'application/vnd.ms-excel' });
        this.downloadBlob(blob, 'contacts.xlsx');
      }
    }
  }

  cancelExport(): void {
    this.showExportDialog = false;
    this.exportError = null;
  }

  private getExportData(): Contact[] {
    if (this.exportScope === 'selected') {
      return this.selectedContacts;
    }
    return this.contacts;
  }

  private generateCsv(data: Contact[]): string {
    const headers = ['Type', 'Name', 'Email', 'Phone', 'Customer', 'Supplier', 'Status'];
    const rows = data.map(c => [
      c.type,
      c.displayName,
      c.email || '',
      c.phone || '',
      c.isCustomer ? 'Yes' : 'No',
      c.isSupplier ? 'Yes' : 'No',
      c.isActive ? 'Active' : 'Inactive'
    ]);
    const escape = (v: string) => `"${v.replace(/"/g, '""')}"`;
    return [headers.map(escape).join(','), ...rows.map(r => r.map(escape).join(','))].join('\n');
  }

  private downloadBlob(blob: Blob, filename: string): void {
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.URL.revokeObjectURL(url);
    this.showExportDialog = false;
    this.exporting = false;
  }

  handleColumnReorder(_event: any): void {}
  handleGroupChange(_event: any): void {}
}
