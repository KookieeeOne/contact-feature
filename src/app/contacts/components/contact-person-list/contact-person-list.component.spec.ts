import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ContactPersonListComponent } from './contact-person-list.component';
import { ContactPerson } from '../../models/contact.model';

describe('ContactPersonListComponent', () => {
  let component: ContactPersonListComponent;
  let fixture: ComponentFixture<ContactPersonListComponent>;

  beforeEach(() => {
    TestBed.configureTestingModule({
      declarations: [ContactPersonListComponent]
    }).compileComponents();
    fixture = TestBed.createComponent(ContactPersonListComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should show empty message when no contact persons', () => {
    const el = fixture.nativeElement;
    expect(el.querySelector('.empty-message')).toBeTruthy();
  });

  it('should emit onAdd with empty person', () => {
    spyOn(component.onAdd, 'emit');
    component.addPerson();
    expect(component.onAdd.emit).toHaveBeenCalledWith(jasmine.objectContaining({ name: '' }));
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
    component.contactPersons = [{ name: 'John', designation: 'Manager' }];
    component.removePerson(0);
    expect(component.onRemove.emit).toHaveBeenCalledWith(0);
  });

  it('should collapse expanded item on remove', () => {
    component.expandedIndex = 0;
    spyOn(component.onRemove, 'emit');
    component.contactPersons = [{ name: 'John' }];
    component.removePerson(0);
    expect(component.expandedIndex).toBeNull();
  });

  it('should emit onUpdate with updated person', () => {
    spyOn(component.onUpdate, 'emit');
    component.contactPersons = [{ name: 'John', designation: 'Dev' }];
    component.updateField(0, 'name', 'Jane');
    expect(component.onUpdate.emit).toHaveBeenCalledWith({
      index: 0,
      person: jasmine.objectContaining({ name: 'Jane' })
    });
  });

  it('should generate person label from name and designation', () => {
    const person: ContactPerson = { name: 'John', designation: 'Manager' };
    expect(component.getPersonLabel(person, 0)).toBe('John — Manager');
  });

  it('should fallback to Contact Person N when empty', () => {
    const person: ContactPerson = { name: '' };
    expect(component.getPersonLabel(person, 1)).toBe('Contact Person 2');
  });

  it('should not show add button when readonly', () => {
    component.readonly = true;
    fixture.detectChanges();
    const addBtn = fixture.nativeElement.querySelector('.btn-add');
    expect(addBtn).toBeFalsy();
  });
});
