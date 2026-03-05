import { NotificationService, Notification } from './notification.service';

describe('NotificationService', () => {
  let service: NotificationService;

  beforeEach(() => {
    service = new NotificationService();
  });

  it('should start with empty notifications', (done) => {
    service.notifications$.subscribe(notifications => {
      expect(notifications).toEqual([]);
      done();
    });
  });

  it('should add error notification', (done) => {
    service.showError('Test error', false);
    service.notifications$.subscribe(notifications => {
      expect(notifications.length).toBe(1);
      expect(notifications[0].message).toBe('Test error');
      expect(notifications[0].type).toBe('error');
      done();
    });
  });

  it('should add success notification', (done) => {
    service.showSuccess('Test success');
    service.notifications$.subscribe(notifications => {
      expect(notifications.length).toBe(1);
      expect(notifications[0].message).toBe('Test success');
      expect(notifications[0].type).toBe('success');
      done();
    });
  });

  it('should set showRetry flag for error notifications', (done) => {
    service.showError('Retry error', true);
    service.notifications$.subscribe(notifications => {
      expect(notifications[0].showRetry).toBeTrue();
      done();
    });
  });

  it('should dismiss notification by id', () => {
    service.showError('Error 1', true);
    service.showError('Error 2', true);
    let notifications: Notification[] = [];
    service.notifications$.subscribe(n => notifications = n);
    expect(notifications.length).toBe(2);
    service.dismiss(notifications[0].id);
    expect(notifications.length).toBe(1);
    expect(notifications[0].message).toBe('Error 2');
  });

  it('should dismiss all notifications', () => {
    service.showError('Error 1', true);
    service.showError('Error 2', true);
    let notifications: Notification[] = [];
    service.notifications$.subscribe(n => notifications = n);
    expect(notifications.length).toBe(2);
    service.dismissAll();
    expect(notifications.length).toBe(0);
  });

  it('should assign unique ids', () => {
    service.showError('Error 1', true);
    service.showError('Error 2', true);
    let notifications: Notification[] = [];
    service.notifications$.subscribe(n => notifications = n);
    expect(notifications[0].id).not.toBe(notifications[1].id);
  });
});
