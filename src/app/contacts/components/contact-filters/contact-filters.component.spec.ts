import { ComponentFixture, TestBed } from '@angular/core/testing';
import { NO_ERRORS_SCHEMA } from '@angular/core';
import { ContactFiltersComponent } from './contact-filters.component';
import { FilterState } from '../../models/contact.model';

describe('ContactFiltersComponent', () => {
  let component: ContactFiltersComponent;
  let fixture: ComponentFixture<ContactFiltersComponent>;

  beforeEach(() => {
    TestBed.configureTestingModule({
      declarations: [ContactFiltersComponent],
      schemas: [NO_ERRORS_SCHEMA]
    });

    fixture = TestBed.createComponent(ContactFiltersComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should have default filters with includeInactive off', () => {
    expect(component.filters.includeInactive).toBeFalse();
  });

  it('should have default role as all', () => {
    expect(component.filters.role).toBe('all');
  });

  it('should have empty search by default', () => {
    expect(component.filters.search).toBe('');
  });

  it('should have three role options', () => {
    expect(component.roleOptions.length).toBe(3);
    expect(component.roleOptions.map(o => o.value)).toEqual(['all', 'customer', 'supplier']);
  });

  it('should emit onFilterChange when inactive toggle changes', () => {
    spyOn(component.onFilterChange, 'emit');
    component.onInactiveToggle(true);
    expect(component.filters.includeInactive).toBeTrue();
    expect(component.onFilterChange.emit).toHaveBeenCalledWith(jasmine.objectContaining({ includeInactive: true }));
  });

  it('should emit onFilterChange when role changes', () => {
    spyOn(component.onFilterChange, 'emit');
    component.onRoleChange('customer');
    expect(component.filters.role).toBe('customer');
    expect(component.onFilterChange.emit).toHaveBeenCalledWith(jasmine.objectContaining({ role: 'customer' }));
  });

  it('should emit onFilterChange when search input changes', () => {
    spyOn(component.onFilterChange, 'emit');
    component.onSearchInput('test');
    expect(component.filters.search).toBe('test');
    expect(component.onFilterChange.emit).toHaveBeenCalledWith(jasmine.objectContaining({ search: 'test' }));
  });

  it('should emit onSearch when Enter key is pressed', () => {
    spyOn(component.onSearch, 'emit');
    const event = new KeyboardEvent('keydown', { key: 'Enter' });
    component.onSearchKeyDown(event);
    expect(component.onSearch.emit).toHaveBeenCalled();
  });

  it('should not emit onSearch for non-Enter keys', () => {
    spyOn(component.onSearch, 'emit');
    const event = new KeyboardEvent('keydown', { key: 'a' });
    component.onSearchKeyDown(event);
    expect(component.onSearch.emit).not.toHaveBeenCalled();
  });

  it('should emit onRefresh when refresh is called', () => {
    spyOn(component.onRefresh, 'emit');
    component.refresh();
    expect(component.onRefresh.emit).toHaveBeenCalled();
  });
});
