import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ReactiveFormsModule } from '@angular/forms';
import { NO_ERRORS_SCHEMA } from '@angular/core';
import { ContactFormComponent, FIELD_CONFIG } from './contact-form.component';
import { Contact } from '../../models/contact.model';

describe('ContactFormComponent', () => {
  let component: ContactFormComponent;
  let fixture: ComponentFixture<ContactFormComponent>;

  beforeEach(() => {
    TestBed.configureTestingModule({
      declarations: [ContactFormComponent],
      imports: [ReactiveFormsModule],
      schemas: [NO_ERRORS_SCHEMA]
    });

    fixture = TestBed.createComponent(ContactFormComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should initialize form', () => {
    expect(component.form).toBeTruthy();
  });

  describe('field visibility', () => {
    it('should show individual fields for individual type', () => {
      component.contactType = 'individual';
      expect(component.isFieldVisible('firstName')).toBeTrue();
      expect(component.isFieldVisible('lastName')).toBeTrue();
      expect(component.isFieldVisible('displayName')).toBeTrue();
      expect(component.isFieldVisible('email')).toBeTrue();
      expect(component.isFieldVisible('phone')).toBeTrue();
      expect(component.isFieldVisible('name')).toBeFalse();
    });

    it('should show business fields for business type', () => {
      component.contactType = 'business';
      expect(component.isFieldVisible('name')).toBeTrue();
      expect(component.isFieldVisible('displayName')).toBeTrue();
      expect(component.isFieldVisible('email')).toBeTrue();
      expect(component.isFieldVisible('phone')).toBeTrue();
      expect(component.isFieldVisible('firstName')).toBeFalse();
      expect(component.isFieldVisible('lastName')).toBeFalse();
    });
  });

  describe('display name auto-generation', () => {
    it('should auto-generate display name from first and last name', () => {
      component.contactType = 'individual';
      component.form.get('firstName')?.setValue('John');
      component.form.get('lastName')?.setValue('Doe');
      component.onNameFieldChange();
      expect(component.form.get('displayName')?.value).toBe('John Doe');
    });

    it('should not auto-generate when display name is overridden', () => {
      component.contactType = 'individual';
      component.form.get('firstName')?.setValue('John');
      component.form.get('lastName')?.setValue('Doe');
      component.onNameFieldChange();
      component.handleDisplayNameInput();
      component.form.get('displayName')?.setValue('Custom Name');
      component.form.get('firstName')?.setValue('Jane');
      component.onNameFieldChange();
      expect(component.form.get('displayName')?.value).toBe('Custom Name');
    });

    it('should not auto-generate for business type', () => {
      component.contactType = 'business';
      component.form.get('firstName')?.setValue('John');
      component.form.get('lastName')?.setValue('Doe');
      component.onNameFieldChange();
      expect(component.form.get('displayName')?.value).toBe('');
    });

    it('should reset override flag on type change', () => {
      component.handleDisplayNameInput();
      expect(component.displayNameOverridden).toBeTrue();
      component.handleTypeChange('business');
      expect(component.displayNameOverridden).toBeFalse();
    });
  });

  describe('form submission', () => {
    it('should emit onSubmit with payload when form is valid', () => {
      spyOn(component.onSubmit, 'emit');
      component.contactType = 'individual';
      component.form.patchValue({
        firstName: 'John', lastName: 'Doe', displayName: 'John Doe',
        email: 'john@test.com', phone: '+1234567890'
      });
      component.submit();
      expect(component.onSubmit.emit).toHaveBeenCalled();
      const payload = (component.onSubmit.emit as jasmine.Spy).calls.first().args[0];
      expect(payload.type).toBe('individual');
      expect(payload.firstName).toBe('John');
      expect(payload.displayName).toBe('John Doe');
    });

    it('should not emit onSubmit when form is invalid', () => {
      spyOn(component.onSubmit, 'emit');
      component.contactType = 'individual';
      component.form.patchValue({ firstName: '', lastName: '', displayName: '' });
      component.submit();
      expect(component.onSubmit.emit).not.toHaveBeenCalled();
    });

    it('should set submitted flag on submit attempt', () => {
      expect(component.submitted).toBeFalse();
      component.submit();
      expect(component.submitted).toBeTrue();
    });

    it('should emit onCancel when cancel is called', () => {
      spyOn(component.onCancel, 'emit');
      component.cancel();
      expect(component.onCancel.emit).toHaveBeenCalled();
    });
  });

  describe('type change', () => {
    it('should emit onTypeChange', () => {
      spyOn(component.onTypeChange, 'emit');
      component.handleTypeChange('business');
      expect(component.onTypeChange.emit).toHaveBeenCalledWith('business');
    });

    it('should clear individual fields when switching to business', () => {
      component.form.patchValue({ firstName: 'John', lastName: 'Doe' });
      component.handleTypeChange('business');
      expect(component.form.get('firstName')?.value).toBe('');
      expect(component.form.get('lastName')?.value).toBe('');
    });

    it('should clear business fields when switching to individual', () => {
      component.contactType = 'business';
      component.form.patchValue({ name: 'Acme Corp' });
      component.handleTypeChange('individual');
      expect(component.form.get('name')?.value).toBe('');
    });

    it('should reset submitted flag on type change', () => {
      component.submitted = true;
      component.handleTypeChange('business');
      expect(component.submitted).toBeFalse();
    });
  });

  describe('read-only mode', () => {
    it('should be read-only in view mode', () => {
      component.mode = 'view';
      expect(component.isReadOnly).toBeTrue();
    });

    it('should not be read-only in create mode', () => {
      component.mode = 'create';
      expect(component.isReadOnly).toBeFalse();
    });

    it('should not be read-only in edit mode', () => {
      component.mode = 'edit';
      expect(component.isReadOnly).toBeFalse();
    });
  });

  describe('FIELD_CONFIG', () => {
    it('should have correct individual fields', () => {
      expect(FIELD_CONFIG.individual).toEqual(['firstName', 'lastName', 'displayName', 'email', 'phone', 'website']);
    });

    it('should have correct business fields', () => {
      expect(FIELD_CONFIG.business).toEqual(['name', 'displayName', 'email', 'phone', 'website']);
    });
  });

  describe('validation - required fields', () => {
    it('should require firstName and lastName for individual type', () => {
      component.contactType = 'individual';
      component.ngOnInit();
      component.form.patchValue({ firstName: '', lastName: '', displayName: 'Test' });
      component.submit();
      expect(component.getFieldError('firstName')).toBe('First Name is required.');
      expect(component.getFieldError('lastName')).toBe('Last Name is required.');
    });

    it('should require name for business type', () => {
      component.handleTypeChange('business');
      component.form.patchValue({ name: '', displayName: 'Test' });
      component.submit();
      expect(component.getFieldError('name')).toBe('Name is required.');
    });

    it('should require displayName for both types', () => {
      component.form.patchValue({ firstName: 'A', lastName: 'B', displayName: '' });
      component.submit();
      expect(component.getFieldError('displayName')).toBe('Display Name is required.');
    });

    it('should not show errors before submission', () => {
      component.form.patchValue({ firstName: '' });
      expect(component.getFieldError('firstName')).toBeNull();
    });
  });

  describe('validation - format validators', () => {
    it('should reject invalid email format', () => {
      component.form.patchValue({ firstName: 'A', lastName: 'B', displayName: 'AB', email: 'not-an-email' });
      component.submit();
      expect(component.getFieldError('email')).toBe('Invalid email format.');
    });

    it('should accept valid email format', () => {
      component.form.patchValue({ email: 'test@example.com' });
      component.submit();
      expect(component.getFieldError('email')).toBeNull();
    });

    it('should reject invalid phone format', () => {
      component.form.patchValue({ firstName: 'A', lastName: 'B', displayName: 'AB', phone: 'abc' });
      component.submit();
      expect(component.getFieldError('phone')).toBe('Invalid phone format.');
    });

    it('should accept valid phone format', () => {
      component.form.patchValue({ phone: '+1 (555) 123-4567' });
      component.submit();
      expect(component.getFieldError('phone')).toBeNull();
    });

    it('should reject invalid URL format', () => {
      component.form.patchValue({ firstName: 'A', lastName: 'B', displayName: 'AB', website: 'not-a-url' });
      component.submit();
      expect(component.getFieldError('website')).toBe('Invalid URL format.');
    });

    it('should accept valid URL format', () => {
      component.form.patchValue({ website: 'https://example.com' });
      component.submit();
      expect(component.getFieldError('website')).toBeNull();
    });
  });

  describe('validation - cross-field (sendETransaction + email)', () => {
    it('should show error when sendETransaction is true and email is empty', () => {
      component.form.patchValue({
        firstName: 'A', lastName: 'B', displayName: 'AB',
        sendETransaction: true, email: ''
      });
      component.submit();
      expect(component.getCrossFieldError()).toBe('Email is required when Send eTransaction is enabled.');
    });

    it('should not show error when sendETransaction is true and email is provided', () => {
      component.form.patchValue({
        firstName: 'A', lastName: 'B', displayName: 'AB',
        sendETransaction: true, email: 'test@example.com'
      });
      component.submit();
      expect(component.getCrossFieldError()).toBeNull();
    });

    it('should not show error when sendETransaction is false', () => {
      component.form.patchValue({
        firstName: 'A', lastName: 'B', displayName: 'AB',
        sendETransaction: false, email: ''
      });
      component.submit();
      expect(component.getCrossFieldError()).toBeNull();
    });
  });

  describe('validation - submission blocking', () => {
    it('should block submission when required fields are missing', () => {
      spyOn(component.onSubmit, 'emit');
      component.form.patchValue({ firstName: '', lastName: '', displayName: '' });
      component.submit();
      expect(component.onSubmit.emit).not.toHaveBeenCalled();
    });

    it('should block submission when format validation fails', () => {
      spyOn(component.onSubmit, 'emit');
      component.form.patchValue({
        firstName: 'A', lastName: 'B', displayName: 'AB', email: 'bad-email'
      });
      component.submit();
      expect(component.onSubmit.emit).not.toHaveBeenCalled();
    });

    it('should block submission when cross-field validation fails', () => {
      spyOn(component.onSubmit, 'emit');
      component.form.patchValue({
        firstName: 'A', lastName: 'B', displayName: 'AB',
        sendETransaction: true, email: ''
      });
      component.submit();
      expect(component.onSubmit.emit).not.toHaveBeenCalled();
    });

    it('should allow submission when all validations pass', () => {
      spyOn(component.onSubmit, 'emit');
      component.form.patchValue({
        firstName: 'John', lastName: 'Doe', displayName: 'John Doe',
        email: 'john@test.com', phone: '+1234567890', website: 'https://example.com'
      });
      component.submit();
      expect(component.onSubmit.emit).toHaveBeenCalled();
    });
  });
});
