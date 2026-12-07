import { Component, OnInit, inject, signal } from '@angular/core';
import { ApiService, mensajeError } from '../core/api.service';
import { AuthService } from '../core/auth.service';

@Component({
  selector: 'app-dashboard',
  template: `
    <h1 class="h4 mb-3">Panel @if (d()?.ciclo) { <small class="text-muted">· ciclo {{ d().ciclo.Nombre }}</small> }</h1>
    <p class="text-muted">Bienvenido(a), {{ auth.usuario()?.nombre }}.</p>
    @if (cargando()) { <div class="text-center py-4"><span class="spinner-border"></span></div> }
    @if (error()) { <div class="alert alert-danger">{{ error() }}</div> }
    @if (d(); as x) {
      @if (!x.ciclo) { <div class="alert alert-warning">No hay un ciclo escolar activo.</div> }
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Alumnos</div><div class="fs-2">{{ x.alumnos }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Grupos</div><div class="fs-2">{{ x.grupos }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted small">Maestros</div><div class="fs-2">{{ x.maestros }}</div></div></div></div>
      </div>
      @for (bloque of bloques(); track bloque.titulo) {
        <h2 class="h6 text-uppercase text-muted">{{ bloque.titulo }}</h2>
        <div class="row g-3 mb-4">
          <div class="col-6 col-md-3"><div class="card text-bg-success"><div class="card-body"><div class="small">Presentes</div><div class="fs-3">{{ bloque.t.presentes }}</div></div></div></div>
          <div class="col-6 col-md-3"><div class="card text-bg-danger"><div class="card-body"><div class="small">Ausentes</div><div class="fs-3">{{ bloque.t.ausentes }}</div></div></div></div>
          <div class="col-6 col-md-3"><div class="card text-bg-warning"><div class="card-body"><div class="small">Retardos</div><div class="fs-3">{{ bloque.t.retardos }}</div></div></div></div>
          <div class="col-6 col-md-3"><div class="card text-bg-info"><div class="card-body"><div class="small">Justificadas</div><div class="fs-3">{{ bloque.t.justificadas }}</div></div></div></div>
          <div class="col-12 small text-muted">% de presentes: {{ bloque.t.porcentaje_presentes === null ? 'Sin datos' : bloque.t.porcentaje_presentes + '%' }}</div>
        </div>
      }
    }
  `,
})
export class DashboardComponent implements OnInit {
  private api = inject(ApiService);
  auth = inject(AuthService);
  d = signal<any>(null);
  cargando = signal(true);
  error = signal('');

  ngOnInit() {
    this.api.datos('dashboard').subscribe({
      next: d => { this.d.set(d); this.cargando.set(false); },
      error: e => { this.error.set(mensajeError(e)); this.cargando.set(false); },
    });
  }
  bloques() { const d = this.d(); return d ? [{ titulo: 'Hoy', t: d.hoy }, { titulo: 'Mes en curso', t: d.mes }] : []; }
}
