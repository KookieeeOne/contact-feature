import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ActivatedRoute, Router } from '@angular/router';
import { of } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';
import { ContactDetailsPage } from './contact-details.page';
import { ContactService } from '../../services/contact.service';
import { Contact } from '../../models/contact.model';

describe('ContactDetailsPage', () => {
  let component: ContactDetailsPage;
  let fixture: ComponentFixture<ContactDetailsPage>;
  let mockContactService: any;
  let mockRouter: any;

  const mockContact: Contact = {
    id: 1, type: 'individual', firstName: 'John', lastName: 'Doe',
    displayName: 'John Doe', email: 'john@test.com', isCustomer: true,
    isSupplier: false, sendETransaction: false, isActive: true,
    addresses: [], contactPersons: [], createdAt: '', updatedAt: ''
  };

  function createComponent(idParam: string | null) {
    mockContactService = {
      getContactById: jasmine.createSpy('getContactById').and.returnValue(of(mockContact)),
      createContact: jasmine.createSpy('createContact').and.returnValue(of(mockContact)),
      updateContact: jasmine.createSpy('updateContact').and.returnValue(of(mockContact))
    };
    mockRouter = { navigate: jasmine.createSpy('navigate') };

    TestBed.configureTestingModule({
      declarations: [ContactDetailsPage],
      providers: [
        { provide: ContactService, useValue: mockContactService },
        { provide: Router, useValue: mockRouter },
        {
          provide: ActivatedRoute,
          useValue: { snapshot: { paramMap: { get: () => idParam } } }
        }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    });

    fixture = TestBed.createComponent(ContactDetailsPage);
    component = fixture.componentInstance;
    fixture.detectChanges();
  }

  describe('create mode', () => {
    beforeEach(() => createComponent(null));

    it('should create', () => {
      expect(component).toBeTruthy();
    });

    it('should be in create mode when no id param', () => {
      expect(component.mode).toBe('create');
    });

    it('should have default contact type as individual', () => {
      expect(component.contactType).toBe('individual');
    });

    it('should have page title "Add New Contact"', () => {
      expect(component.pageTitle).toBe('Add New Contact');
    });

    it('should create empty contact', () => {
      expect(component.contact).toBeTruthy();
      expect(component.contact!.id).toBe(0);
    });

    it('should navigate to contacts on cancel', () => {
      component.handleCancel();
      expect(mockRouter.navigate).toHaveBeenCalledWith(['/contacts']);
    });

    it('should handle type change', () => {
      component.handleTypeChange('business');
      expect(component.contactType).toBe('business');
      expect(component.contact!.type).toBe('business');
    });
  });

  describe('edit mode', () => {
    beforeEach(() => createComponent('1'));

    it('should be in edit mode when id param exists', () => {
      expect(component.mode).toBe('edit');
    });

    it('should have page title "Edit Contact"', () => {
      expect(component.pageTitle).toBe('Edit Contact');
    });

    it('should load contact by id', () => {
      expect(mockContactService.getContactById).toHaveBeenCalledWith(1);
    });

    it('should set contact from service', () => {
      expect(component.contact).toEqual(mockContact);
    });

    it('should set contactType from loaded contact', () => {
      expect(component.contactType).toBe('individual');
    });
  });

  describe('display name generation', () => {
    beforeEach(() => createComponent(null));

    it('should generate display name from first and last name', () => {
      expect(component.generateDisplayName('John', 'Doe')).toBe('John Doe');
    });

    it('should trim display name', () => {
      expect(component.generateDisplayName('John', '')).toBe('John');
    });

    it('should handle empty names', () => {
      expect(component.generateDisplayName('', '')).toBe('');
    });

    it('should track display name override state', () => {
      expect(component.displayNameOverridden).toBeFalse();
      component.setDisplayNameOverridden(true);
      expect(component.displayNameOverridden).toBeTrue();
    });

    it('should reset override on type change', () => {
      component.setDisplayNameOverridden(true);
      component.handleTypeChange('business');
      expect(component.displayNameOverridden).toBeFalse();
    });
  });
});
