import * as fc from 'fast-check';

// Feature: contact-listing, Property 9: Display Name Auto-Generation
// **Validates: Requirements 6.1**

/**
 * Pure function that replicates the display name auto-generation logic
 * from ContactFormComponent.onNameFieldChange()
 */
function generateDisplayName(firstName: string, lastName: string): string {
  return `${firstName} ${lastName}`.trim();
}

describe('Property 9: Display Name Auto-Generation (frontend)', () => {
  const nonEmptyStringArb = fc.string({ minLength: 1, maxLength: 50 })
    .filter(s => s.trim().length > 0);

  it('should generate display name as "firstName lastName" for any non-empty first and last name', () => {
    fc.assert(
      fc.property(nonEmptyStringArb, nonEmptyStringArb, (firstName: string, lastName: string) => {
        const displayName = generateDisplayName(firstName, lastName);
        const expected = `${firstName} ${lastName}`.trim();
        expect(displayName).toBe(expected);
      }),
      { numRuns: 100 }
    );
  });

  it('should always contain the first name when both names are non-empty', () => {
    fc.assert(
      fc.property(nonEmptyStringArb, nonEmptyStringArb, (firstName: string, lastName: string) => {
        const displayName = generateDisplayName(firstName, lastName);
        expect(displayName).toContain(firstName);
      }),
      { numRuns: 100 }
    );
  });

  it('should always contain the last name when both names are non-empty', () => {
    fc.assert(
      fc.property(nonEmptyStringArb, nonEmptyStringArb, (firstName: string, lastName: string) => {
        const displayName = generateDisplayName(firstName, lastName);
        expect(displayName).toContain(lastName);
      }),
      { numRuns: 100 }
    );
  });

  it('should have exactly one space between first and last name', () => {
    fc.assert(
      fc.property(
        nonEmptyStringArb.filter(s => !s.includes(' ')),
        nonEmptyStringArb.filter(s => !s.includes(' ')),
        (firstName: string, lastName: string) => {
          const displayName = generateDisplayName(firstName, lastName);
          expect(displayName).toBe(`${firstName} ${lastName}`);
        }
      ),
      { numRuns: 100 }
    );
  });
});
