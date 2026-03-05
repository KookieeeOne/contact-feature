import { Injectable } from '@angular/core';
import { BehaviorSubject } from 'rxjs';

export type ThemeName = 'pastel' | 'royal' | 'food' | 'nature' | 'zoo' | 'dino';

export interface ThemeOption {
  id: ThemeName;
  label: string;
  icon: string;
}

export const THEMES: ThemeOption[] = [
  { id: 'pastel', label: 'Pastel', icon: '🌈' },
  { id: 'royal', label: 'Royal', icon: '👑' },
  { id: 'food', label: 'Food', icon: '🍕' },
  { id: 'nature', label: 'Nature', icon: '🌿' },
  { id: 'zoo', label: 'Zoo', icon: '🦁' },
  { id: 'dino', label: 'Dinosaur', icon: '🦕' }
];

@Injectable({ providedIn: 'root' })
export class ThemeService {
  private themeSubject = new BehaviorSubject<ThemeName>(this.loadTheme());
  readonly theme$ = this.themeSubject.asObservable();

  get currentTheme(): ThemeName {
    return this.themeSubject.value;
  }

  setTheme(theme: ThemeName): void {
    document.body.setAttribute('data-theme', theme);
    localStorage.setItem('app-theme', theme);
    this.themeSubject.next(theme);
  }

  init(): void {
    document.body.setAttribute('data-theme', this.currentTheme);
  }

  private loadTheme(): ThemeName {
    const saved = localStorage.getItem('app-theme') as ThemeName;
    return saved && ['pastel', 'royal', 'food', 'nature', 'zoo', 'dino'].includes(saved) ? saved : 'pastel';
  }
}
