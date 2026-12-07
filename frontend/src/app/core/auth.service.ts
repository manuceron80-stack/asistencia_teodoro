import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { ApiService } from './api.service';
import { firstValueFrom } from 'rxjs';

export interface UsuarioSesion { idUsuarios: number; Usuario: string; rol: 'administrador' | 'maestro'; nombre: string; idMaestros: number | null }

@Injectable({ providedIn: 'root' })
export class AuthService {
  private api = inject(ApiService);
  private router = inject(Router);

  usuario = signal<UsuarioSesion | null>(null);
  cargado = signal(false);
  esAdmin = computed(() => this.usuario()?.rol === 'administrador');

  /** Consulta la sesión; además la respuesta (aun 401) entrega la cookie XSRF-TOKEN necesaria para el login. */
  async cargar(): Promise<void> {
    try {
      this.usuario.set(await firstValueFrom(this.api.datos<UsuarioSesion>('usuario-actual')));
    } catch {
      this.usuario.set(null);
    }
    this.cargado.set(true);
  }

  async login(Usuario: string, password: string): Promise<void> {
    const r = await firstValueFrom(this.api.post<UsuarioSesion>('login', { Usuario, password }));
    this.usuario.set(r.datos);
  }

  async logout(): Promise<void> {
    try { await firstValueFrom(this.api.post('logout', {})); } catch { /* la sesión ya no existe */ }
    this.sesionTerminada();
  }

  sesionTerminada() {
    this.usuario.set(null);
    this.router.navigate(['/login']);
  }
}
