import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable, map } from 'rxjs';

export interface Respuesta<T = any> { correcto: boolean; mensaje?: string; datos: T; errores?: Record<string, string[]> }
export interface Pagina<T = any> { items: T[]; meta?: { pagina: number; por_pagina: number; total: number; ultima_pagina: number } }

/** Cliente AJAX: todas las llamadas son relativas (/api/...) para usar cookies de sesión y XSRF del mismo origen. */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private http = inject(HttpClient);

  private params(p?: Record<string, any>): HttpParams {
    let hp = new HttpParams();
    for (const [k, v] of Object.entries(p ?? {})) {
      if (v !== null && v !== undefined && v !== '') hp = hp.set(k, String(v));
    }
    return hp;
  }

  get<T = any>(url: string, p?: Record<string, any>): Observable<Respuesta<T>> {
    return this.http.get<Respuesta<T>>('/api/' + url, { params: this.params(p) });
  }
  /** Devuelve solo "datos". */
  datos<T = any>(url: string, p?: Record<string, any>): Observable<T> {
    return this.get<T>(url, p).pipe(map(r => r.datos));
  }
  todos<T = any>(url: string, p: Record<string, any> = {}): Observable<T[]> {
    return this.datos<Pagina<T>>(url, { ...p, todos: 1 }).pipe(map(d => d.items));
  }
  post<T = any>(url: string, cuerpo: any): Observable<Respuesta<T>> { return this.http.post<Respuesta<T>>('/api/' + url, cuerpo); }
  put<T = any>(url: string, cuerpo: any): Observable<Respuesta<T>> { return this.http.put<Respuesta<T>>('/api/' + url, cuerpo); }
  delete<T = any>(url: string): Observable<Respuesta<T>> { return this.http.delete<Respuesta<T>>('/api/' + url); }
  blob(url: string, p?: Record<string, any>) {
    return this.http.get('/api/' + url, { params: this.params(p), responseType: 'blob', observe: 'response' });
  }
}

/** Texto legible a partir de un error HTTP de Laravel ({correcto:false, mensaje, errores}). */
export function mensajeError(e: any): string {
  const b = e?.error;
  if (b?.errores && typeof b.errores === 'object') {
    const primeros = Object.values(b.errores as Record<string, string[]>).flat().filter(x => typeof x === 'string');
    if (primeros.length) return primeros.join(' ');
  }
  return b?.mensaje || (e?.status === 0 ? 'No hay conexión con el servidor.' : 'Ocurrió un error inesperado.');
}

export function nombreCompleto(p: any): string {
  return p ? [p.nombre ?? p.Nombre, p.ap_paterno, p.ap_materno].filter(Boolean).join(' ') : '';
}

/** Descarga un Blob recibido por AJAX (comprobantes y reportes). */
export function guardarBlob(blob: Blob, nombre: string) {
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url; a.download = nombre; a.click();
  URL.revokeObjectURL(url);
}
