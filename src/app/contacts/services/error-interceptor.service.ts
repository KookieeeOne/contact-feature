import { Injectable } from '@angular/core';
import { HttpInterceptor, HttpRequest, HttpHandler, HttpEvent, HttpErrorResponse } from '@angular/common/http';
import { Observable, throwError } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { NotificationService } from './notification.service';

export interface ApiError {
  error: string;
  message: string;
  details?: { [key: string]: string[] };
}

@Injectable()
export class ErrorInterceptorService implements HttpInterceptor {

  constructor(private notificationService: NotificationService) {}

  intercept(req: HttpRequest<any>, next: HttpHandler): Observable<HttpEvent<any>> {
    return next.handle(req).pipe(
      catchError((error: HttpErrorResponse) => {
        const message = this.mapErrorMessage(error);
        if (error.status === 0) {
          this.notificationService.showError(message, true);
        } else if (error.status >= 500) {
          this.notificationService.showError(message, true);
        } else if (error.status === 409 || error.status === 404) {
          // Let the component handle these specifically
        } else if (error.status === 422) {
          // Validation errors — let the component handle field-level display
        } else {
          this.notificationService.showError(message, false);
        }
        return throwError(error);
      })
    );
  }

  mapErrorMessage(error: HttpErrorResponse): string {
    if (error.status === 0) {
      return 'Network error. Please check your connection and try again.';
    }
    if (error.error && error.error.message) {
      return error.error.message;
    }
    switch (error.status) {
      case 404: return 'The requested resource was not found.';
      case 409: return 'A conflict occurred. The resource may be linked to other data.';
      case 422: return 'Validation failed. Please check your input.';
      case 500: return 'An unexpected error occurred. Please try again.';
      default: return `An error occurred (${error.status}). Please try again.`;
    }
  }
}
