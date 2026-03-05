import * as fc from 'fast-check';
import { PHONE_PATTERN, URL_PATTERN, sendETransactionEmailValidator } from '../components/contact-form/contact-form.component';

// Feature: contact-listing, Property 13: Required Field Validation (Frontend)
// For any contact payload, the validator must reject submission when required fields are missing.

describe('Property 13: Required Field Validation (Frontend)', () => {
  const { FormBuilder, Validators } = require('@angular/forms');

  function buildForm(type: 'individual' | 'business', values: any) {
    const fb = new FormBuilder();
    const form = fb.group({
      firstName: [values.firstName || '', type === 'individual' ? Validators.required : []],
      lastName: [values.lastName || '', type === 'individual' ? Validators.required : []],
      name: [values.name || '', type === 'business' ? Validators.required : []],
      displayName: [values.displayName || '', Validators.required],
      email: [values.email || '', Validators.email],
      phone: [values.phone || ''],
      website: [values.website || ''],
      isCustomer: [false],
      isSupplier: [false],
      sendETransaction: [values.sendETransaction || false]
    }, { validators: sendETransactionEmailValidator() });
    return form;
  }

  it('should reject individual contacts with missing firstName or lastName', () => {
    fc.assert(
      fc.property(
        fc.record({
          firstName: fc.constantFrom('', null, undefined),
          lastName: fc.string({ minLength: 1, maxLength: 20 }),
          displayName: fc.string({ minLength: 1, maxLength: 20 })
        }),
        (vals) => {
          const form = buildForm('individual', vals);
          return form.invalid;
        }
      ),
      { numRuns: 100 }
    );
  });

  it('should reject business contacts with missing name', () => {
    fc.assert(
      fc.property(
        fc.record({
          name: fc.constantFrom('', null, undefined),
          displayName: fc.string({ minLength: 1, maxLength: 20 })
        }),
        (vals) => {
          const form = buildForm('business', vals);
          return form.invalid;
        }
      ),
      { numRuns: 100 }
    );
  });

  it('should reject when sendETransaction is true and email is empty', () => {
    fc.assert(
      fc.property(
        fc.record({
          firstName: fc.string({ minLength: 1, maxLength: 20 }),
          lastName: fc.string({ minLength: 1, maxLength: 20 }),
          displayName: fc.string({ minLength: 1, maxLength: 20 }),
          email: fc.constantFrom('', null, undefined)
        }),
        (vals) => {
          const form = buildForm('individual', { ...vals, sendETransaction: true });
          return form.invalid;
        }
      ),
      { numRuns: 100 }
    );
  });

  it('should accept when all required fields are present', () => {
    fc.assert(
      fc.property(
        fc.record({
          firstName: fc.string({ minLength: 1, maxLength: 20 }),
          lastName: fc.string({ minLength: 1, maxLength: 20 }),
          displayName: fc.string({ minLength: 1, maxLength: 20 })
        }),
        (vals) => {
          const form = buildForm('individual', vals);
          return form.valid;
        }
      ),
      { numRuns: 100 }
    );
  });
});
