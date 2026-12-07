import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService, Pagina, guardarBlob, mensajeError, nombreCompleto } from '../core/api.service';
import { AvisoService } from '../core/aviso.service';
import { JustModalComponent } from './just-modal.component';

/** RF-12/13: consulta y corrección de justificaciones; descarga autorizada del comprobante. */
@Component({
  selector: 'app-justificaciones',
  imports: [FormsModule, JustModalComponent],
  template: `
    <h1 class="h4 mb-3">Justificaciones</h1>
    <div class="card mb-3"><div class="card-body row g-2 align-items-end">
      <div class="col-12 col-md-4"><label class="form-label small mb-1" for="jg">Grupo</label>
        <select id="jg" class="form-select" [(ngModel)]="f.idGrupos" (ngModelChange)="buscar()">
          <option [ngValue]="''">Todos</option>
          @for (g of grupos(); track g.idGrupos) { <option [ngValue]="g.idGrupos">{{ g.grado?.Numero }}° {{ g.nombre_Grupo }} · {{ g.ciclo?.Nombre }}</option> }
        </select></div>
      <div class="col-6 col-md-2"><label class="form-label small mb-1" for="jdd">Desde</label><input id="jdd" type="date" class="form-control" [(ngModel)]="f.desde" (ngModelChange)="buscar()"></div>
      <div class="col-6 col-md-2"><label class="form-label small mb-1" for="jhh">Hasta</label><input id="jhh" type="date" class="form-control" [(ngModel)]="f.hasta" (ngModelChange)="buscar()"></div>
    </div></div>
    @if (error()) { <div class="alert alert-danger">{{ error() }}</div> }
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Fecha de la falta</th><th>Alumno</th><th>Motivo</th><th>Detalle</th><th>Registrada</th><th>Comprobante</th><th></th></tr></thead>
      <tbody>
        @if (cargando()) { <tr><td colspan="7" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Cargando…</td></tr> }
        @else if (filas().length === 0) { <tr><td colspan="7" class="text-center text-muted py-4">No hay justificaciones. Se registran desde el Historial, sobre una ausencia.</td></tr> }
        @for (j of filas(); track j.idJustificaciones) {
          <tr><td>{{ j.asistencia?.fecha }}</td><td>{{ nombre(j.asistencia?.inscripcion?.alumno) }}</td><td>{{ j.motivo_catalogo?.nombre ?? j.motivoCatalogo?.nombre }}</td>
            <td>{{ j.motivo }}</td><td>{{ j.fecha_registro }}</td>
            <td>@if (j.tiene_documento) { <button class="btn btn-sm btn-outline-secondary" (click)="descargar(j)">Descargar</button> } @else { <span class="text-muted">—</span> }</td>
            <td class="text-end"><button class="btn btn-sm btn-outline-primary" (click)="editando.set(j)">Corregir</button></td></tr>
        }
      </tbody></table></div>
      @if (meta(); as m) {
        <div class="card-footer d-flex justify-content-between align-items-center"><small class="text-muted">{{ m.total }} registro(s) · página {{ m.pagina }} de {{ m.ultima_pagina }}</small>
          <div class="btn-group"><button class="btn btn-sm btn-outline-secondary" [disabled]="m.pagina <= 1" (click)="irA(m.pagina - 1)">Anterior</button>
          <button class="btn btn-sm btn-outline-secondary" [disabled]="m.pagina >= m.ultima_pagina" (click)="irA(m.pagina + 1)">Siguiente</button></div></div>
      }
    </div>
    @if (editando(); as j) {
      <app-just-modal [idAsistencias]="j.idAsistencias" [justificacion]="j" [titulo]="nombre(j.asistencia?.inscripcion?.alumno) + ' · ' + j.asistencia?.fecha" (cerrado)="alCerrar($event)" />
    }
  `,
})
export class JustificacionesComponent implements OnInit {
  private api = inject(ApiService);
  private aviso = inject(AvisoService);
  grupos = signal<any[]>([]);
  filas = signal<any[]>([]);
  meta = signal<Pagina['meta']>(undefined);
  cargando = signal(false);
  error = signal('');
  editando = signal<any>(null);
  pagina = 1;
  f: any = { idGrupos: '', desde: '', hasta: '' };

  ngOnInit() { this.api.todos('grupos').subscribe(g => this.grupos.set(g)); this.cargar(); }
  nombre(p: any) { return nombreCompleto(p); }
  buscar() { this.pagina = 1; this.cargar(); }
  irA(p: number) { this.pagina = p; this.cargar(); }
  alCerrar(cambio: boolean) { this.editando.set(null); if (cambio) this.cargar(); }

  cargar() {
    this.cargando.set(true);
    this.error.set('');
    this.api.datos<Pagina>('justificaciones', { ...this.f, page: this.pagina }).subscribe({
      next: d => { this.filas.set(d.items); this.meta.set(d.meta); this.cargando.set(false); },
      error: e => { this.error.set(mensajeError(e)); this.cargando.set(false); },
    });
  }

  descargar(j: any) {
    this.api.blob(`justificaciones/${j.idJustificaciones}/documento`).subscribe({
      next: r => {
        const cd = r.headers.get('content-disposition') ?? '';
        const nombre = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(cd)?.[1] ?? `comprobante-${j.idJustificaciones}`;
        guardarBlob(r.body as Blob, decodeURIComponent(nombre));
      },
      error: () => this.aviso.error('No se pudo descargar el comprobante.'),
    });
  }
}
