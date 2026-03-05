import * as fc from 'fast-check';
import { FIELD_CONFIG } from '../components/contact-form/contact-form.component';
import { ContactType } from '../models/contact.model';

// Feature: contact-listing, Property 4: Type-Dependent Form Fields
// **Validates: Requirements 3.4, 3.5, 4.2, 8.1, 8.4**

describe('Property 4: Type-Dependent Form Fields', () => {
  const contactTypeArb = fc.constantFrom<ContactType>('individual', 'business');

  it('should always show correct fields for any contact type', () => {
    fc.assert(
      fc.property(contactTypeArb, (type: ContactType) => {
        const fields = FIELD_CONFIG[type];

        // Both types must include displayName, email, phone
        expect(fields).toContain('displayName');
        expect(fields).toContain('email');
        expect(fields).toContain('phone');

        if (type === 'individual') {
          // Individual must have firstName and lastName
          expect(fields).toContain('firstName');
          expect(fields).toContain('lastName');
          // Individual must NOT have name (business name field)
          expect(fields).not.toContain('name');
        } else {
          // Business must have name
          expect(fields).toContain('name');
          // Business must NOT have firstName or lastName
          expect(fields).not.toContain('firstName');
          expect(fields).not.toContain('lastName');
        }
      }),
      { numRuns: 100 }
    );
  });

  it('should have individual fields exactly: firstName, lastName, displayName, email, phone', () => {
    fc.assert(
      fc.property(fc.constant('individual' as ContactType), (type: ContactType) => {
        const fields = FIELD_CONFIG[type];
        expect(fields).toEqual(['firstName', 'lastName', 'displayName', 'email', 'phone']);
      }),
      { numRuns: 100 }
    );
  });

  it('should have business fields exactly: name, displayName, email, phone', () => {
    fc.assert(
      fc.property(fc.constant('business' as ContactType), (type: ContactType) => {
        const fields = FIELD_CONFIG[type];
        expect(fields).toEqual(['name', 'displayName', 'email', 'phone']);
      }),
      { numRuns: 100 }
    );
  });
});
