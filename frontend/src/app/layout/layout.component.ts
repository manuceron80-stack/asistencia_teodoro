import { Component, inject, signal } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from '../core/auth.service';

interface Enlace { ruta: string; texto: string; icono: string }

@Component({
  selector: 'app-layout',
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <div class="d-flex min-vh-100">
      <nav class="sidebar bg-dark text-white p-3" [class.abierto]="menu()">
        <div class="fw-bold mb-3 border-bottom pb-3">🏫 Teodoro R. Guerrero</div>
        <ul class="nav nav-pills flex-column gap-1">
          @for (e of enlaces(); track e.ruta) {
            <li class="nav-item">
              <a class="nav-link text-white" [routerLink]="e.ruta" routerLinkActive="active" (click)="menu.set(false)">{{ e.icono }} {{ e.texto }}</a>
            </li>
          }
        </ul>
      </nav>
      <div class="flex-grow-1 d-flex flex-column" style="min-width:0">
        <header class="bg-white border-bottom px-3 py-2 d-flex align-items-center gap-3">
          <button class="btn btn-outline-secondary d-md-none" (click)="menu.set(!menu())" aria-label="Menú">☰</button>
          <div class="ms-auto text-end">
            <div class="fw-semibold">{{ auth.usuario()?.nombre }}</div>
            <span class="badge" [class.bg-primary]="auth.esAdmin()" [class.bg-success]="!auth.esAdmin()">{{ auth.usuario()?.rol }}</span>
          </div>
          <button class="btn btn-outline-danger btn-sm" (click)="auth.logout()">Cerrar sesión</button>
        </header>
        <main class="p-3 p-md-4 bg-light flex-grow-1"><router-outlet /></main>
      </div>
    </div>
  `,
  styles: `
    .sidebar{width:240px;flex:none}
    @media (max-width:767px){.sidebar{display:none;position:fixed;z-index:1000;height:100%}.sidebar.abierto{display:block}}
  `,
})
export class LayoutComponent {
  auth = inject(AuthService);
  menu = signal(false);

  enlaces(): Enlace[] {
    const comunes: Enlace[] = [
      { ruta: '/panel', texto: 'Panel', icono: '📊' },
      { ruta: '/pase-lista', texto: 'Pase de lista', icono: '✅' },
      { ruta: '/historial', texto: 'Historial', icono: '📅' },
      { ruta: '/justificaciones', texto: 'Justificaciones', icono: '📝' },
      { ruta: '/reportes', texto: 'Reportes', icono: '📈' },
      { ruta: '/mi-grupo', texto: 'Mi grupo', icono: '👩‍🏫' },
    ];
    if (!this.auth.esAdmin()) return comunes;
    return [
      ...comunes.filter(c => c.ruta !== '/mi-grupo'),
      { ruta: '/admin/usuarios', texto: 'Cuentas', icono: '🔑' },
      { ruta: '/admin/maestros', texto: 'Maestros', icono: '👩‍🏫' },
      { ruta: '/admin/ciclos', texto: 'Ciclos escolares', icono: '🗓️' },
      { ruta: '/admin/grados', texto: 'Grados', icono: '🎓' },
      { ruta: '/admin/turnos', texto: 'Turnos', icono: '⏰' },
      { ruta: '/admin/aulas', texto: 'Aulas', icono: '🚪' },
      { ruta: '/admin/grupos', texto: 'Grupos', icono: '👥' },
      { ruta: '/admin/tutores', texto: 'Tutores', icono: '🧑‍🤝‍🧑' },
      { ruta: '/admin/alumnos', texto: 'Alumnos', icono: '🧒' },
      { ruta: '/admin/inscripciones', texto: 'Inscripciones', icono: '📋' },
      { ruta: '/admin/dias-no-laborables', texto: 'Calendario', icono: '🚫' },
      { ruta: '/admin/motivos-justificacion', texto: 'Motivos', icono: '💬' },
    ];
  }
}
