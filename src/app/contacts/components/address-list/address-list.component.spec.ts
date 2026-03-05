import { ComponentFixture, TestBed } from '@angular/core/testing';
import { AddressListComponent } from './address-list.component';
import { Address } from '../../models/contact.model';

describe('AddressListComponent', () => {
  let component: AddressListComponent;
  let fixture: ComponentFixture<AddressListComponent>;

  beforeEach(() => {
    TestBed.configureTestingModule({
      declarations: [AddressListComponent]
    }).compileComponents();
    fixture = TestBed.createComponent(AddressListComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should show empty message when no addresses', () => {
    const el = fixture.nativeElement;
    expect(el.querySelector('.empty-message')).toBeTruthy();
  });

  it('should emit onAdd with isPrimary true for first address', () => {
    spyOn(component.onAdd, 'emit');
    component.addresses = [];
    component.addAddress();
    expect(component.onAdd.emit).toHaveBeenCalledWith(jasmine.objectContaining({ isPrimary: true }));
  });

  it('should emit onAdd with isPrimary false for subsequent addresses', () => {
    spyOn(component.onAdd, 'emit');
    component.addresses = [{ addressLine1: '123', city: 'A', country: 'US', isPrimary: true }];
    component.addAddress();
    expect(component.onAdd.emit).toHaveBeenCalledWith(jasmine.objectContaining({ isPrimary: false }));
  });

  it('should toggle expand on click', () => {
    expect(component.expandedIndex).toBeNull();
    component.toggleExpand(0);
    expect(component.expandedIndex).toBe(0);
    component.toggleExpand(0);
    expect(component.expandedIndex).toBeNull();
  });

  it('should emit onRemove with index', () => {
    spyOn(component.onRemove, 'emit');
    component.addresses = [
      { addressLine1: '1', city: 'A', country: 'US', isPrimary: true },
      { addressLine1: '2', city: 'B', country: 'US', isPrimary: false }
    ];
    component.removeAddress(1);
    expect(component.onRemove.emit).toHaveBeenCalledWith(1);
  });

  it('should emit onSetPrimary when removing primary address', () => {
    spyOn(component.onRemove, 'emit');
    spyOn(component.onSetPrimary, 'emit');
    component.addresses = [
      { addressLine1: '1', city: 'A', country: 'US', isPrimary: true },
      { addressLine1: '2', city: 'B', country: 'US', isPrimary: false }
    ];
    component.removeAddress(0);
    expect(component.onSetPrimary.emit).toHaveBeenCalled();
  });

  it('should emit onSetPrimary with index', () => {
    spyOn(component.onSetPrimary, 'emit');
    component.setPrimary(2);
    expect(component.onSetPrimary.emit).toHaveBeenCalledWith(2);
  });

  it('should emit onUpdate with updated address', () => {
    spyOn(component.onUpdate, 'emit');
    component.addresses = [{ addressLine1: '1', city: 'A', country: 'US', isPrimary: true }];
    component.updateField(0, 'city', 'NewCity');
    expect(component.onUpdate.emit).toHaveBeenCalledWith({
      index: 0,
      address: jasmine.objectContaining({ city: 'NewCity' })
    });
  });

  it('should generate address label from parts', () => {
    const addr: Address = { addressLine1: '123 Main', city: 'Springfield', country: 'US', isPrimary: false };
    expect(component.getAddressLabel(addr, 0)).toBe('123 Main, Springfield, US');
  });

  it('should fallback to Address N when empty', () => {
    const addr: Address = { addressLine1: '', city: '', country: '', isPrimary: false };
    expect(component.getAddressLabel(addr, 2)).toBe('Address 3');
  });

  it('should not show add button when readonly', () => {
    component.readonly = true;
    fixture.detectChanges();
    const addBtn = fixture.nativeElement.querySelector('.btn-add');
    expect(addBtn).toBeFalsy();
  });
});
