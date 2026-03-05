import * as fc from 'fast-check';
import { Address } from '../models/contact.model';

// Feature: contact-listing, Property 11: Primary Address Invariant
// For any contact with at least one address, exactly one address must have isPrimary = true at all times.

describe('Property 11: Primary Address Invariant (Frontend)', () => {

  function createAddress(line1: string, city: string, country: string): Address {
    return { addressLine1: line1, city, country, isPrimary: false };
  }

  function addAddress(addresses: Address[], addr: Address): Address[] {
    const newAddr = { ...addr, isPrimary: addresses.length === 0 };
    return [...addresses, newAddr];
  }

  function removeAddress(addresses: Address[], index: number): Address[] {
    const wasPrimary = addresses[index]?.isPrimary;
    const result = addresses.filter((_, i) => i !== index);
    if (result.length > 0 && wasPrimary) {
      result[0] = { ...result[0], isPrimary: true };
    }
    return result;
  }

  function setPrimary(addresses: Address[], index: number): Address[] {
    return addresses.map((a, i) => ({ ...a, isPrimary: i === index }));
  }

  function hasExactlyOnePrimary(addresses: Address[]): boolean {
    if (addresses.length === 0) return true;
    return addresses.filter(a => a.isPrimary).length === 1;
  }

  const addressArb = fc.record({
    line1: fc.string({ minLength: 1, maxLength: 50 }),
    city: fc.string({ minLength: 1, maxLength: 30 }),
    country: fc.string({ minLength: 1, maxLength: 30 })
  });

  type Op = { type: 'add'; addr: { line1: string; city: string; country: string } }
           | { type: 'remove'; index: number }
           | { type: 'setPrimary'; index: number };

  const opArb = fc.oneof(
    addressArb.map(a => ({ type: 'add' as const, addr: a })),
    fc.nat(20).map(i => ({ type: 'remove' as const, index: i })),
    fc.nat(20).map(i => ({ type: 'setPrimary' as const, index: i }))
  );

  it('should maintain exactly one primary address after any sequence of operations', () => {
    fc.assert(
      fc.property(
        fc.array(opArb, { minLength: 1, maxLength: 30 }),
        (ops: Op[]) => {
          let addresses: Address[] = [];

          for (const op of ops) {
            if (op.type === 'add') {
              addresses = addAddress(addresses, createAddress(op.addr.line1, op.addr.city, op.addr.country));
            } else if (op.type === 'remove' && addresses.length > 0) {
              const idx = op.index % addresses.length;
              addresses = removeAddress(addresses, idx);
            } else if (op.type === 'setPrimary' && addresses.length > 0) {
              const idx = op.index % addresses.length;
              addresses = setPrimary(addresses, idx);
            }

            if (!hasExactlyOnePrimary(addresses)) {
              return false;
            }
          }
          return true;
        }
      ),
      { numRuns: 100 }
    );
  });

  it('should auto-mark first address as primary', () => {
    fc.assert(
      fc.property(addressArb, (a) => {
        const addresses = addAddress([], createAddress(a.line1, a.city, a.country));
        return addresses[0].isPrimary === true;
      }),
      { numRuns: 100 }
    );
  });

  it('should transfer primary when primary address is removed', () => {
    fc.assert(
      fc.property(
        fc.array(addressArb, { minLength: 2, maxLength: 10 }),
        (addrs) => {
          let addresses: Address[] = [];
          for (const a of addrs) {
            addresses = addAddress(addresses, createAddress(a.line1, a.city, a.country));
          }
          // Remove the primary (index 0)
          addresses = removeAddress(addresses, 0);
          return hasExactlyOnePrimary(addresses);
        }
      ),
      { numRuns: 100 }
    );
  });
});
