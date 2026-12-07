import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService, Pagina, mensajeError, nombreCompleto } from '../core/api.service';
import { JustModalComponent } from './just-modal.component';

const COLOR: Record<string, string> = { Presente: 'success', Ausente: 'danger', Retardo: 'warning text-dark', Justificada: 'info text-dark' };

/** RF-11: historial filtrable (solo lectura) con acceso a justificar ausencias. */
@Component({
  selector: 'app-historial',
  imports: [FormsModule, JustModalComponent],
  template: `
    <h1 class="h4 mb-3">Historial de asistencias</h1>
    <div class="card mb-3"><div class="card-body row g-2 align-items-end">
      <div class="col-12 col-md-3"><label class="form-label small mb-1" for="hg">Grupo</label>
        <select id="hg" class="form-select" [(ngModel)]="f.idGrupos" (ngModelChange)="buscar()">
          <option [ngValue]="''">Todos</option>
          @for (g of grupos(); track g.idGrupos) { <option [ngValue]="g.idGrupos">{{ g.grado?.Numero }}° {{ g.nombre_Grupo }} · {{ g.ciclo?.Nombre }}</option> }
        </select></div>
      <div class="col-12 col-md-3"><label class="form-label small mb-1" for="ha">Alumno</label>
        <select id="ha" class="form-select" [(ngModel)]="f.idAlumnos" (ngModelChange)="buscar()">
          <option [ngValue]="''">Todos</option>
          @for (a of alumnos(); track a.idAlumnos) { <option [ngValue]="a.idAlumnos">{{ nombre(a) }}</option> }
        </select></div>
      <div class="col-6 col-md-2"><label class="form-label small mb-1" for="hd">Desde</label><input id="hd" type="date" class="form-control" [(ngModel)]="f.desde" (ngModelChange)="buscar()"></div>
      <div class="col-6 col-md-2"><label class="form-label small mb-1" for="hh">Hasta</label><input id="hh" type="date" class="form-control" [(ngModel)]="f.hasta" (ngModelChange)="buscar()"></div>
      <div class="col-12 col-md-2"><label class="form-label small mb-1" for="he">Estado</label>
        <select id="he" class="form-select" [(ngModel)]="f.estado" (ngModelChange)="buscar()">
          <option value="">Todos</option><option>Presente</option><option>Ausente</option><option>Retardo</option><option>Justificada</option></select></div>
    </div></div>

    @if (error()) { <div class="alert alert-danger">{{ error() }}</div> }
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Fecha</th><th>Alumno</th><th>Grupo</th><th>Estado</th><th>Observación</th><th></th></tr></thead>
      <tbody>
        @if (cargando()) { <tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Cargando…</td></tr> }
        @else if (filas().length === 0) { <tr><td colspan="6" class="text-center text-muted py-4">No hay asistencias con estos filtros.</td></tr> }
        @for (a of filas(); track a.idAsistencias) {
          <tr><td>{{ a.fecha }}</td><td>{{ nombre(a.inscripcion?.alumno) }}</td><td>{{ a.inscripcion?.grupo?.nombre_Grupo }}</td>
            <td><span class="badge bg-{{ color(a.estado?.nombre) }}">{{ a.estado?.nombre }}</span></td>
            <td>{{ a.observacion }}</td>
            <td class="text-end">@if (a.estado?.nombre === 'Ausente' && !a.justificacion) { <button class="btn btn-sm btn-outline-primary" (click)="justificar(a)">Justificar</button> }</td></tr>
        }
      </tbody></table></div>
      @if (meta(); as m) {
        <div class="card-footer d-flex justify-content-between align-items-center"><small class="text-muted">{{ m.total }} registro(s) · página {{ m.pagina }} de {{ m.ultima_pagina }}</small>
          <div class="btn-group"><button class="btn btn-sm btn-outline-secondary" [disabled]="m.pagina <= 1" (click)="irA(m.pagina - 1)">Anterior</button>
          <button class="btn btn-sm btn-outline-secondary" [disabled]="m.pagina >= m.ultima_pagina" (click)="irA(m.pagina + 1)">Siguiente</button></div></div>
      }
    </div>

    @if (justificando(); as a) {
      <app-just-modal [idAsistencias]="a.idAsistencias" [titulo]="nombre(a.inscripcion?.alumno) + ' · ' + a.fecha" (cerrado)="alCerrar($event)" />
    }
  `,
})
export class HistorialComponent implements OnInit {
  private api = inject(ApiService);
  grupos = signal<any[]>([]);
  alumnos = signal<any[]>([]);
  filas = signal<any[]>([]);
  meta = signal<Pagina['meta']>(undefined);
  cargando = signal(false);
  error = signal('');
  justificando = signal<any>(null);
  pagina = 1;
  f: any = { idGrupos: '', idAlumnos: '', desde: '', hasta: '', estado: '' };

  ngOnInit() {
    this.api.todos('grupos').subscribe(g => this.grupos.set(g));
    this.api.todos('alumnos').subscribe(a => this.alumnos.set(a));
    this.cargar();
  }
  nombre(p: any) { return nombreCompleto(p); }
  color(e: string) { return COLOR[e] ?? 'secondary'; }
  buscar() { this.pagina = 1; this.cargar(); }
  irA(p: number) { this.pagina = p; this.cargar(); }
  justificar(a: any) { this.justificando.set(a); }
  alCerrar(huboCambio: boolean) { this.justificando.set(null); if (huboCambio) this.cargar(); }

  cargar() {
    this.cargando.set(true);
    this.error.set('');
    this.api.datos<Pagina>('asistencias', { ...this.f, page: this.pagina }).subscribe({
      next: d => { this.filas.set(d.items); this.meta.set(d.meta); this.cargando.set(false); },
      error: e => { this.error.set(mensajeError(e)); this.filas.set([]); this.cargando.set(false); },
    });
  }
}
