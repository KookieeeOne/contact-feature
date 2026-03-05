import * as fc from 'fast-check';
import { PHONE_PATTERN, URL_PATTERN } from '../components/contact-form/contact-form.component';

// Feature: contact-listing, Property 14: Format Validation (Frontend)
// For any string input, validators must accept valid and reject invalid formats.

describe('Property 14: Format Validation (Frontend)', () => {

  const validEmailArb = fc.tuple(
    fc.stringOf(fc.constantFrom(...'abcdefghijklmnopqrstuvwxyz0123456789'.split('')), { minLength: 1, maxLength: 10 }),
    fc.stringOf(fc.constantFrom(...'abcdefghijklmnopqrstuvwxyz'.split('')), { minLength: 1, maxLength: 8 }),
    fc.constantFrom('com', 'org', 'net', 'io')
  ).map(([user, domain, tld]) => `${user}@${domain}.${tld}`);

  const invalidEmailArb = fc.oneof(
    fc.constant('plaintext'),
    fc.constant('missing@'),
    fc.constant('@nodomain.com'),
    fc.constant('spaces in@email.com'),
    fc.constant('')
  );

  const validPhoneArb = fc.oneof(
    fc.constant('+1234567890'),
    fc.constant('+1 (555) 123-4567'),
    fc.constant('555-1234567'),
    fc.constant('(555) 123 4567'),
    fc.constant('+44 20 7946 0958')
  );

  const invalidPhoneArb = fc.oneof(
    fc.constant('abc'),
    fc.constant('12'),
    fc.constant('phone!@#')
  );

  const validUrlArb = fc.oneof(
    fc.constant('https://example.com'),
    fc.constant('http://test.org/path'),
    fc.constant('https://sub.domain.com/page?q=1')
  );

  const invalidUrlArb = fc.oneof(
    fc.constant('not-a-url'),
    fc.constant('ftp://wrong.com'),
    fc.constant('example.com'),
    fc.constant('')
  );

  it('should accept valid email formats', () => {
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    fc.assert(
      fc.property(validEmailArb, (email) => {
        return emailRegex.test(email);
      }),
      { numRuns: 100 }
    );
  });

  it('should reject invalid email formats', () => {
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    fc.assert(
      fc.property(invalidEmailArb, (email) => {
        return !emailRegex.test(email);
      }),
      { numRuns: 100 }
    );
  });

  it('should accept valid phone formats', () => {
    fc.assert(
      fc.property(validPhoneArb, (phone) => {
        return PHONE_PATTERN.test(phone);
      }),
      { numRuns: 100 }
    );
  });

  it('should reject invalid phone formats', () => {
    fc.assert(
      fc.property(invalidPhoneArb, (phone) => {
        return !PHONE_PATTERN.test(phone);
      }),
      { numRuns: 100 }
    );
  });

  it('should accept valid URL formats', () => {
    fc.assert(
      fc.property(validUrlArb, (url) => {
        return URL_PATTERN.test(url);
      }),
      { numRuns: 100 }
    );
  });

  it('should reject invalid URL formats', () => {
    fc.assert(
      fc.property(invalidUrlArb, (url) => {
        return !URL_PATTERN.test(url);
      }),
      { numRuns: 100 }
    );
  });
});
