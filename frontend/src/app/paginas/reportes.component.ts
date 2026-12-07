import { Component, OnInit, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService, guardarBlob, mensajeError, nombreCompleto } from '../core/api.service';
import { AvisoService } from '../core/aviso.service';
import { hoyLocal } from './pase-lista.component';

/** RF-19: reportes con los mismos filtros en pantalla, impresión, PDF y Excel. */
@Component({
  selector: 'app-reportes',
  imports: [FormsModule],
  template: `
    <h1 class="h4 mb-3 d-print-none">Reportes de asistencia</h1>
    <div class="card mb-3 d-print-none"><div class="card-body row g-2 align-items-end">
      <div class="col-6 col-md-2"><label class="form-label small mb-1" for="rp">Periodo</label>
        <select id="rp" class="form-select" [(ngModel)]="f.periodo">
          <option value="dia">Día</option><option value="semana">Semana</option><option value="quincena">Quincena (1–15 / 16–fin)</option>
          <option value="mes">Mes</option><option value="rango">Rango personalizado</option><option value="ciclo">Ciclo escolar</option></select></div>
      @if (f.periodo === 'rango') {
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="rd">Desde</label><input id="rd" type="date" class="form-control" [(ngModel)]="f.desde"></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="rh">Hasta</label><input id="rh" type="date" class="form-control" [(ngModel)]="f.hasta"></div>
      } @else if (f.periodo !== 'ciclo') {
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="rf">Fecha de referencia</label><input id="rf" type="date" class="form-control" [(ngModel)]="f.fecha"></div>
      }
      <div class="col-6 col-md-2"><label class="form-label small mb-1" for="rc">Ciclo</label>
        <select id="rc" class="form-select" [(ngModel)]="f.idCiclos_escolares"><option [ngValue]="''">{{ f.periodo === 'ciclo' ? '— Seleccione —' : 'Todos' }}</option>
          @for (c of ciclos(); track c.idCiclos_escolares) { <option [ngValue]="c.idCiclos_escolares">{{ c.Nombre }}</option> }</select></div>
      <div class="col-6 col-md-3"><label class="form-label small mb-1" for="rg">Grupo</label>
        <select id="rg" class="form-select" [(ngModel)]="f.idGrupos"><option [ngValue]="''">Todos</option>
          @for (g of grupos(); track g.idGrupos) { <option [ngValue]="g.idGrupos">{{ g.grado?.Numero }}° {{ g.nombre_Grupo }} · {{ g.ciclo?.Nombre }}</option> }</select></div>
      <div class="col-6 col-md-3"><label class="form-label small mb-1" for="ra">Alumno</label>
        <select id="ra" class="form-select" [(ngModel)]="f.idAlumnos"><option [ngValue]="''">Todos</option>
          @for (a of alumnos(); track a.idAlumnos) { <option [ngValue]="a.idAlumnos">{{ nombre(a) }}</option> }</select></div>
      <div class="col-12 d-flex flex-wrap gap-2">
        <button class="btn btn-primary" (click)="consultar()" [disabled]="cargando()">Consultar</button>
        <button class="btn btn-outline-secondary" (click)="imprimir()" [disabled]="!r()">🖨️ Imprimir</button>
        <button class="btn btn-outline-danger" (click)="exportar('pdf')" [disabled]="!r()">PDF</button>
        <button class="btn btn-outline-success" (click)="exportar('xlsx')" [disabled]="!r()">Excel</button>
      </div>
    </div></div>

    @if (cargando()) { <div class="text-center py-4"><span class="spinner-border"></span></div> }
    @if (error()) { <div class="alert alert-danger">{{ error() }}</div> }

    @if (r(); as d) {
      <h2 class="h5">Periodo: {{ d.rango.desde }} a {{ d.rango.hasta }}</h2>
      <p class="text-muted small">Se excluyen fines de semana y días no laborables. Los días sin captura no cuentan como faltas.</p>
      <div class="row g-3 mb-3">
        <div class="col-6 col-md-2"><div class="card text-bg-success"><div class="card-body py-2"><div class="small">Presentes</div><div class="fs-3">{{ d.totales.presentes }}</div></div></div></div>
        <div class="col-6 col-md-2"><div class="card text-bg-danger"><div class="card-body py-2"><div class="small">Ausentes</div><div class="fs-3">{{ d.totales.ausentes }}</div></div></div></div>
        <div class="col-6 col-md-2"><div class="card text-bg-warning"><div class="card-body py-2"><div class="small">Retardos</div><div class="fs-3">{{ d.totales.retardos }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card text-bg-info"><div class="card-body py-2"><div class="small">Justificadas</div><div class="fs-3">{{ d.totales.justificadas }}</div></div></div></div>
        <div class="col-12 col-md-3"><div class="card"><div class="card-body py-2"><div class="small">% de presentes ({{ d.totales.registros_validos }} registros válidos)</div>
          <div class="fs-3">{{ d.totales.porcentaje_presentes === null ? 'Sin datos' : d.totales.porcentaje_presentes + '%' }}</div></div></div></div>
      </div>

      <div class="card mb-3"><div class="card-header">Por alumno <small class="text-muted">(alerta ⚠ con {{ d.umbral_faltas }} o más ausencias)</small></div>
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>Grupo</th><th>#</th><th>Alumno</th><th>Pres.</th><th>Aus.</th><th>Ret.</th><th>Just.</th><th>% presentes</th></tr></thead>
          <tbody>
            @if (d.alumnos.length === 0) { <tr><td colspan="8" class="text-center text-muted py-3">Sin datos para estos filtros.</td></tr> }
            @for (a of d.alumnos; track a.idAlumnos) {
              <tr [class.table-danger]="a.alerta_faltas"><td>{{ a.grupo }}</td><td>{{ a.numero_lista }}</td>
                <td>@if (a.alerta_faltas) { <span title="Faltas recurrentes">⚠ </span> }{{ a.alumno }}</td>
                <td>{{ a.presentes }}</td><td>{{ a.ausentes }}</td><td>{{ a.retardos }}</td><td>{{ a.justificadas }}</td>
                <td>{{ a.porcentaje_presentes === null ? 'Sin datos' : a.porcentaje_presentes + '%' }}</td></tr>
            }
          </tbody></table></div></div>

      <div class="card"><div class="card-header">Por día</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>Fecha</th><th>Pres.</th><th>Aus.</th><th>Ret.</th><th>Just.</th><th>% presentes</th></tr></thead>
          <tbody>
            @if (d.dias.length === 0) { <tr><td colspan="6" class="text-center text-muted py-3">Sin datos.</td></tr> }
            @for (x of d.dias; track x.fecha) {
              <tr><td>{{ x.fecha }}</td><td>{{ x.presentes }}</td><td>{{ x.ausentes }}</td><td>{{ x.retardos }}</td><td>{{ x.justificadas }}</td>
                <td>{{ x.porcentaje_presentes === null ? 'Sin datos' : x.porcentaje_presentes + '%' }}</td></tr>
            }
          </tbody></table></div></div>
    }
  `,
})
export class ReportesComponent implements OnInit {
  private api = inject(ApiService);
  private aviso = inject(AvisoService);
  ciclos = signal<any[]>([]);
  grupos = signal<any[]>([]);
  alumnos = signal<any[]>([]);
  r = signal<any>(null);
  cargando = signal(false);
  error = signal('');
  f: any = { periodo: 'mes', fecha: hoyLocal(), desde: '', hasta: '', idCiclos_escolares: '', idGrupos: '', idAlumnos: '' };

  ngOnInit() {
    this.api.todos('ciclos').subscribe(c => this.ciclos.set(c));
    this.api.todos('grupos').subscribe(g => this.grupos.set(g));
    this.api.todos('alumnos').subscribe(a => this.alumnos.set(a));
  }
  nombre(p: any) { return nombreCompleto(p); }

  consultar() {
    this.cargando.set(true);
    this.error.set('');
    this.api.datos('reportes', this.f).subscribe({
      next: d => { this.r.set(d); this.cargando.set(false); },
      error: e => { this.r.set(null); this.error.set(mensajeError(e)); this.cargando.set(false); },
    });
  }

  imprimir() { window.print(); }

  exportar(formato: 'pdf' | 'xlsx') {
    this.api.blob('reportes/exportar', { ...this.f, formato }).subscribe({
      next: resp => guardarBlob(resp.body as Blob, `reporte-asistencia.${formato}`),
      error: () => this.aviso.error('No se pudo generar el archivo. Revise los filtros.'),
    });
  }
}
