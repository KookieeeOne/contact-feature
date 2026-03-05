import * as fc from 'fast-check';
import { FormBuilder, Validators } from '@angular/forms';
import { sendETransactionEmailValidator, PHONE_PATTERN, URL_PATTERN } from '../components/contact-form/contact-form.component';

// Feature: contact-listing, Property 15: Validation Blocks Submission (Frontend)
// For any form state containing validation errors, submission must be blocked.

describe('Property 15: Validation Blocks Submission', () => {

  function buildForm(type: 'individual' | 'business', values: any) {
    const fb = new FormBuilder();
    const form = fb.group({
      firstName: [values.firstName || '', type === 'individual' ? Validators.required : []],
      lastName: [values.lastName || '', type === 'individual' ? Validators.required : []],
      name: [values.name || '', type === 'business' ? Validators.required : []],
      displayName: [values.displayName || '', Validators.required],
      email: [values.email || '', Validators.email],
      phone: [values.phone || '', Validators.pattern(PHONE_PATTERN)],
      website: [values.website || '', Validators.pattern(URL_PATTERN)],
      isCustomer: [false],
      isSupplier: [false],
      sendETransaction: [values.sendETransaction || false]
    }, { validators: sendETransactionEmailValidator() });
    return form;
  }

  const invalidFormArb = fc.oneof(
    // Missing required fields for individual
    fc.record({
      type: fc.constant('individual' as const),
      firstName: fc.constant(''),
      lastName: fc.constant(''),
      displayName: fc.constant(''),
    }),
    // Missing required fields for business
    fc.record({
      type: fc.constant('business' as const),
      name: fc.constant(''),
      displayName: fc.constant(''),
    }),
    // Invalid email
    fc.record({
      type: fc.constant('individual' as const),
      firstName: fc.string({ minLength: 1, maxLength: 10 }),
      lastName: fc.string({ minLength: 1, maxLength: 10 }),
      displayName: fc.string({ minLength: 1, maxLength: 10 }),
      email: fc.constant('not-valid-email'),
    }),
    // Invalid phone
    fc.record({
      type: fc.constant('individual' as const),
      firstName: fc.string({ minLength: 1, maxLength: 10 }),
      lastName: fc.string({ minLength: 1, maxLength: 10 }),
      displayName: fc.string({ minLength: 1, maxLength: 10 }),
      phone: fc.constant('abc'),
    }),
    // sendETransaction without email
    fc.record({
      type: fc.constant('individual' as const),
      firstName: fc.string({ minLength: 1, maxLength: 10 }),
      lastName: fc.string({ minLength: 1, maxLength: 10 }),
      displayName: fc.string({ minLength: 1, maxLength: 10 }),
      sendETransaction: fc.constant(true),
      email: fc.constant(''),
    })
  );

  it('should block submission for any invalid form state', () => {
    fc.assert(
      fc.property(invalidFormArb, (vals: any) => {
        const form = buildForm(vals.type || 'individual', vals);
        // Form must be invalid — submission would be blocked
        return form.invalid;
      }),
      { numRuns: 100 }
    );
  });

  it('should allow submission only when all validations pass', () => {
    fc.assert(
      fc.property(
        fc.record({
          firstName: fc.string({ minLength: 1, maxLength: 10 }),
          lastName: fc.string({ minLength: 1, maxLength: 10 }),
          displayName: fc.string({ minLength: 1, maxLength: 10 })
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
