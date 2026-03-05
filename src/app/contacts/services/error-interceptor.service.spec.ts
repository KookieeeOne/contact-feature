import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { HTTP_INTERCEPTORS, HttpClient, HttpErrorResponse } from '@angular/common/http';
import { ErrorInterceptorService } from './error-interceptor.service';
import { NotificationService } from './notification.service';

describe('ErrorInterceptorService', () => {
  let httpClient: HttpClient;
  let httpMock: HttpTestingController;
  let notificationService: NotificationService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule],
      providers: [
        NotificationService,
        { provide: HTTP_INTERCEPTORS, useClass: ErrorInterceptorService, multi: true }
      ]
    });
    httpClient = TestBed.inject(HttpClient);
    httpMock = TestBed.inject(HttpTestingController);
    notificationService = TestBed.inject(NotificationService);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should show network error for status 0', () => {
    spyOn(notificationService, 'showError');
    httpClient.get('/api/test').subscribe({ error: () => {} });
    httpMock.expectOne('/api/test').error(new ErrorEvent('Network error'), { status: 0 });
    expect(notificationService.showError).toHaveBeenCalledWith(
      'Network error. Please check your connection and try again.', true
    );
  });

  it('should show server error for status 500', () => {
    spyOn(notificationService, 'showError');
    httpClient.get('/api/test').subscribe({ error: () => {} });
    httpMock.expectOne('/api/test').flush({ message: 'Server error' }, { status: 500, statusText: 'Internal Server Error' });
    expect(notificationService.showError).toHaveBeenCalledWith('Server error', true);
  });

  it('should not show notification for 409 (let component handle)', () => {
    spyOn(notificationService, 'showError');
    httpClient.get('/api/test').subscribe({ error: () => {} });
    httpMock.expectOne('/api/test').flush(
      { error: 'CONFLICT', message: 'Linked' },
      { status: 409, statusText: 'Conflict' }
    );
    expect(notificationService.showError).not.toHaveBeenCalled();
  });

  it('should not show notification for 422 (let component handle)', () => {
    spyOn(notificationService, 'showError');
    httpClient.get('/api/test').subscribe({ error: () => {} });
    httpMock.expectOne('/api/test').flush(
      { error: 'VALIDATION_ERROR', message: 'Validation failed' },
      { status: 422, statusText: 'Unprocessable Entity' }
    );
    expect(notificationService.showError).not.toHaveBeenCalled();
  });

  it('should propagate error to subscriber', (done) => {
    httpClient.get('/api/test').subscribe({
      error: (err: HttpErrorResponse) => {
        expect(err.status).toBe(404);
        done();
      }
    });
    httpMock.expectOne('/api/test').flush(
      { message: 'Not found' },
      { status: 404, statusText: 'Not Found' }
    );
  });
});

describe('ErrorInterceptorService - mapErrorMessage', () => {
  let interceptor: ErrorInterceptorService;

  beforeEach(() => {
    const mockNotification = { showError: () => {} } as any;
    interceptor = new ErrorInterceptorService(mockNotification);
  });

  it('should map status 0 to network error', () => {
    const error = { status: 0, error: {} } as HttpErrorResponse;
    expect(interceptor.mapErrorMessage(error)).toBe('Network error. Please check your connection and try again.');
  });

  it('should use error.message when available', () => {
    const error = { status: 500, error: { message: 'Custom error' } } as any;
    expect(interceptor.mapErrorMessage(error)).toBe('Custom error');
  });

  it('should map 404 to not found', () => {
    const error = { status: 404, error: {} } as HttpErrorResponse;
    expect(interceptor.mapErrorMessage(error)).toBe('The requested resource was not found.');
  });

  it('should map 500 to generic server error', () => {
    const error = { status: 500, error: {} } as HttpErrorResponse;
    expect(interceptor.mapErrorMessage(error)).toBe('An unexpected error occurred. Please try again.');
  });
});
