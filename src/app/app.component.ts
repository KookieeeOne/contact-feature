import { Component, OnInit, HostListener } from '@angular/core';
import { ThemeService, ThemeName, THEMES, ThemeOption } from './theme.service';

@Component({
  selector: 'app-root',
  template: `
    <div class="theme-bg-decor" [attr.data-active-theme]="currentTheme">
      <span class="decor decor-1">{{ decorEmojis[0] }}</span>
      <span class="decor decor-2">{{ decorEmojis[1] }}</span>
      <span class="decor decor-3">{{ decorEmojis[2] }}</span>
      <span class="decor decor-4">{{ decorEmojis[3] }}</span>
      <span class="decor decor-5">{{ decorEmojis[4] }}</span>
      <span class="decor decor-6">{{ decorEmojis[5] }}</span>
    </div>
    <router-outlet></router-outlet>
  `,
  styles: [`
    .theme-bg-decor {
      position: fixed;
      top: 0; left: 0; right: 0; bottom: 0;
      pointer-events: none;
      z-index: 0;
      overflow: hidden;
    }
    .decor {
      position: absolute;
      opacity: 0.07;
      font-size: 120px;
      user-select: none;
      transition: opacity 0.5s ease;
    }
    .decor-1 { top: 5%; left: 3%; font-size: 140px; transform: rotate(-15deg); }
    .decor-2 { top: 60%; right: 4%; font-size: 110px; transform: rotate(20deg); }
    .decor-3 { bottom: 8%; left: 15%; font-size: 100px; transform: rotate(-8deg); }
    .decor-4 { top: 30%; right: 18%; font-size: 90px; transform: rotate(12deg); }
    .decor-5 { bottom: 30%; left: 60%; font-size: 130px; transform: rotate(-25deg); }
    .decor-6 { top: 12%; left: 50%; font-size: 80px; transform: rotate(30deg); }
  `]
})
export class AppComponent implements OnInit {
  themes: ThemeOption[] = THEMES;
  currentTheme: ThemeName = 'pastel';

  private themeDecorations: Record<ThemeName, string[]> = {
    pastel:    ['🌈', '⭐', '🦄', '🎀', '☁️', '🍭'],
    royal:     ['👑', '🏰', '💎', '🦢', '✨', '🪞'],
    food:      ['🍕', '🍔', '🧁', '🍩', '🍣', '🍰'],
    nature:    ['🌿', '🌻', '🦋', '🌳', '🍃', '🐝'],
    zoo:       ['🦁', '🐘', '🦒', '🐼', '🦜', '🐒'],
    dino:      ['🦕', '🌋', '🦖', '🥚', '🌴', '🦴']
  };

  constructor(private themeService: ThemeService) {}

  ngOnInit(): void {
    this.themeService.init();
    this.themeService.theme$.subscribe(t => this.currentTheme = t);
  }

  get decorEmojis(): string[] {
    return this.themeDecorations[this.currentTheme] || this.themeDecorations['pastel'];
  }
}
