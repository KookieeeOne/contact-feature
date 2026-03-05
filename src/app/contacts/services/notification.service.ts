import { Injectable } from '@angular/core';
import { BehaviorSubject, Observable } from 'rxjs';

export interface Notification {
  message: string;
  type: 'error' | 'success' | 'info';
  showRetry: boolean;
  id: number;
}

@Injectable({ providedIn: 'root' })
export class NotificationService {
  private notificationsSubject = new BehaviorSubject<Notification[]>([]);
  private nextId = 1;

  notifications$: Observable<Notification[]> = this.notificationsSubject.asObservable();

  showError(message: string, showRetry: boolean = false): void {
    this.addNotification({ message, type: 'error', showRetry, id: this.nextId++ });
  }

  showSuccess(message: string): void {
    this.addNotification({ message, type: 'success', showRetry: false, id: this.nextId++ });
  }

  dismiss(id: number): void {
    const current = this.notificationsSubject.value;
    this.notificationsSubject.next(current.filter(n => n.id !== id));
  }

  dismissAll(): void {
    this.notificationsSubject.next([]);
  }

  private addNotification(notification: Notification): void {
    const current = this.notificationsSubject.value;
    this.notificationsSubject.next([...current, notification]);
    // Auto-dismiss after 5 seconds for non-retry notifications
    if (!notification.showRetry) {
      setTimeout(() => this.dismiss(notification.id), 5000);
    }
  }
}
