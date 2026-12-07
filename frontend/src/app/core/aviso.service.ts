import { Injectable, signal } from '@angular/core';

export interface Aviso { tipo: 'success' | 'danger' | 'warning'; texto: string; id: number }

/** Mensajes breves (toasts) para éxito y error. */
@Injectable({ providedIn: 'root' })
export class AvisoService {
  avisos = signal<Aviso[]>([]);
  private n = 0;

  ok(texto: string) { this.poner('success', texto); }
  error(texto: string) { this.poner('danger', texto); }
  alerta(texto: string) { this.poner('warning', texto); }

  quitar(id: number) { this.avisos.update(a => a.filter(x => x.id !== id)); }

  private poner(tipo: Aviso['tipo'], texto: string) {
    const id = ++this.n;
    this.avisos.update(a => [...a, { tipo, texto, id }]);
    setTimeout(() => this.quitar(id), 5000);
  }
}
