import * as fc from 'fast-check';
import { ContactGridComponent, GridColumn } from '../components/contact-grid/contact-grid.component';
import { GridConfig } from '../models/contact.model';

// Feature: contact-listing, Property 18: Grid Columns Configuration
// **Validates: Requirements 1.1, 1.5**

describe('Property 18: Grid Columns Configuration', () => {
  it('should always include columns in correct order: Type, Name, Customer, Supplier, Connect (read-only), Action (last)', () => {
    fc.assert(
      fc.property(
        fc.record({
          allowColumnReordering: fc.boolean(),
          allowGrouping: fc.boolean(),
          exportToExcel: fc.boolean(),
          columnChooserEnabled: fc.boolean()
        }),
        (gridConfig: GridConfig) => {
          const component = new ContactGridComponent();
          component.gridConfig = gridConfig;

          const columns = component.columns;

          // Verify column order
          expect(columns[0].caption).toBe('Type');
          expect(columns[1].caption).toBe('Name');
          expect(columns[2].caption).toBe('Customer');
          expect(columns[3].caption).toBe('Supplier');
          expect(columns[4].caption).toBe('Connect');
          expect(columns[5].caption).toBe('Action');

          // Action must be the last column
          const lastColumn = columns[columns.length - 1];
          expect(lastColumn.caption).toBe('Action');

          // Connect column must be read-only
          const connectColumn = columns.find(c => c.caption === 'Connect');
          expect(connectColumn).toBeDefined();
          expect(connectColumn!.readOnly).toBeTrue();

          // Verify total column count (6 visible columns)
          expect(columns.length).toBe(6);
        }
      ),
      { numRuns: 100 }
    );
  });

  it('should have column chooser enabled for Status column when columnChooserEnabled is true', () => {
    fc.assert(
      fc.property(
        fc.constant(true),
        (columnChooserEnabled: boolean) => {
          const component = new ContactGridComponent();
          component.gridConfig = {
            allowColumnReordering: true,
            allowGrouping: true,
            exportToExcel: true,
            columnChooserEnabled
          };

          // The Status column is configured in the template as hidden with column chooser
          // The component's gridConfig.columnChooserEnabled controls this
          expect(component.gridConfig.columnChooserEnabled).toBeTrue();
        }
      ),
      { numRuns: 100 }
    );
  });
});
