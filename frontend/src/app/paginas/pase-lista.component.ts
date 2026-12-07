import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService, mensajeError, nombreCompleto } from '../core/api.service';
import { AvisoService } from '../core/aviso.service';

interface Fila {
  idInscripciones: number; numero_lista: number; alumno: any; captura_permitida: boolean;
  estado: 'Presente' | 'Ausente' | 'Retardo' | null; observacion: string; justificada: boolean; corrigiendo: boolean;
}

export function hoyLocal(): string {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

@Component({
  selector: 'app-pase-lista',
  imports: [FormsModule],
  template: `
    <h1 class="h4 mb-3">Pase de lista</h1>
    <div class="card mb-3"><div class="card-body row g-2 align-items-end">
      <div class="col-12 col-md-5">
        <label class="form-label small mb-1" for="grupo">Grupo</label>
        <select id="grupo" class="form-select" [ngModel]="idGrupos()" (ngModelChange)="idGrupos.set($event); cargar()">
          <option [ngValue]="null">— Seleccione un grupo —</option>
          @for (g of grupos(); track g.idGrupos) { <option [ngValue]="g.idGrupos">{{ etiquetaGrupo(g) }}</option> }
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label small mb-1" for="fecha">Fecha</label>
        <input id="fecha" type="date" class="form-control" [max]="hoy" [ngModel]="fecha()" (ngModelChange)="fecha.set($event); cargar()">
      </div>
    </div></div>

    @if (cargando()) { <div class="text-center py-4"><span class="spinner-border"></span></div> }
    @if (error()) { <div class="alert alert-danger">{{ error() }}</div> }
    @if (bloqueo()) { <div class="alert alert-warning">🚫 Captura bloqueada: {{ bloqueo() }}</div> }

    @if (!cargando() && idGrupos() && !error()) {
      @if (filas().length === 0) { <div class="alert alert-info">Este grupo no tiene alumnos inscritos.</div> }
      @else {
        <div class="card"><div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
          <strong>{{ filas().length }} alumno(s) · {{ seleccionados() }} con estado marcado</strong>
          @if (!bloqueo()) {
            <div>
              <button class="btn btn-sm btn-outline-success me-1" (click)="marcarTodos()">Marcar todos presentes</button>
              <button class="btn btn-sm btn-outline-secondary" (click)="limpiar()">Limpiar selección</button>
            </div>
          }
        </div>
        <div class="table-responsive"><table class="table align-middle mb-0">
          <thead class="table-light"><tr><th>#</th><th>Alumno</th><th>Asistencia</th><th>Observación</th></tr></thead>
          <tbody>
            @for (f of filas(); track f.idInscripciones) {
              <tr [class.table-secondary]="!f.captura_permitida">
                <td>{{ f.numero_lista }}</td>
                <td>{{ nombre(f.alumno) }}@if (!f.alumno.activo) { <span class="badge bg-secondary ms-1">Inactivo</span> }</td>
                <td class="text-nowrap">
                  @if (f.justificada && !f.corrigiendo) {
                    <span class="badge bg-info text-dark">Justificada</span>
                    @if (!bloqueo()) { <button class="btn btn-link btn-sm" (click)="f.corrigiendo = true; refrescar()">Corregir</button> }
                  } @else {
                    @for (e of estados; track e.valor) {
                      <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" [name]="'r' + f.idInscripciones" [id]="'r' + f.idInscripciones + e.valor"
                          [checked]="f.estado === e.valor" [disabled]="!!bloqueo() || !f.captura_permitida" (change)="f.estado = e.valor; refrescar()">
                        <label class="form-check-label" [for]="'r' + f.idInscripciones + e.valor">{{ e.valor }}</label>
                      </div>
                    }
                  }
                </td>
                <td><input class="form-control form-control-sm" maxlength="500" placeholder="Opcional" [(ngModel)]="f.observacion" [disabled]="!!bloqueo() || !f.captura_permitida"></td>
              </tr>
            }
          </tbody>
        </table></div>
        @if (!bloqueo()) {
          <div class="card-footer text-end"><button class="btn btn-primary" [disabled]="guardando() || seleccionados() === 0" (click)="guardar(false)">
            @if (guardando()) { <span class="spinner-border spinner-border-sm me-1"></span> }Guardar pase de lista</button></div>
        }</div>
      }
    }

    @if (confirmar()) {
      <div class="modal d-block" style="background:#0006"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title h5">Corregir asistencia justificada</h2></div>
        <div class="modal-body">Una o más asistencias ya están justificadas. Cambiar su estado <strong>eliminará la justificación</strong> (y su comprobante). ¿Desea continuar?</div>
        <div class="modal-footer"><button class="btn btn-secondary" (click)="confirmar.set(false)">Cancelar</button><button class="btn btn-danger" (click)="guardar(true)">Sí, corregir</button></div>
      </div></div></div>
    }
  `,
})
export class PaseListaComponent implements OnInit {
  private api = inject(ApiService);
  private aviso = inject(AvisoService);

  hoy = hoyLocal();
  estados = [{ valor: 'Presente' as const }, { valor: 'Ausente' as const }, { valor: 'Retardo' as const }];
  grupos = signal<any[]>([]);
  idGrupos = signal<number | null>(null);
  fecha = signal(hoyLocal());
  filas = signal<Fila[]>([]);
  bloqueo = signal<string | null>(null);
  cargando = signal(false);
  guardando = signal(false);
  error = signal('');
  confirmar = signal(false);
  tick = signal(0);
  seleccionados = computed(() => { this.tick(); return this.filas().filter(f => f.estado && (!f.justificada || f.corrigiendo)).length; });

  ngOnInit() {
    this.api.todos('grupos').subscribe({
      next: g => { this.grupos.set(g); if (g.length === 1) { this.idGrupos.set(g[0].idGrupos); this.cargar(); } },
      error: e => this.error.set(mensajeError(e)),
    });
  }

  etiquetaGrupo(g: any) { return `${g.grado?.Numero ?? ''}° ${g.nombre_Grupo} · ${g.ciclo?.Nombre ?? ''}`; }
  nombre(a: any) { return nombreCompleto(a); }
  refrescar() { this.tick.update(n => n + 1); }

  cargar() {
    if (!this.idGrupos() || !this.fecha()) return;
    this.cargando.set(true);
    this.error.set('');
    this.api.datos('asistencias/pase', { idGrupos: this.idGrupos(), fecha: this.fecha() }).subscribe({
      next: d => {
        this.bloqueo.set(d.bloqueo);
        this.filas.set(d.items.map((i: any): Fila => ({
          idInscripciones: i.idInscripciones, numero_lista: i.numero_lista, alumno: i.alumno, captura_permitida: i.captura_permitida,
          estado: i.asistencia && i.asistencia.estado !== 'Justificada' ? i.asistencia.estado : null,
          observacion: i.asistencia?.observacion ?? '', justificada: i.asistencia?.estado === 'Justificada', corrigiendo: false,
        })));
        this.cargando.set(false);
      },
      error: e => { this.error.set(mensajeError(e)); this.filas.set([]); this.cargando.set(false); },
    });
  }

  marcarTodos() { this.filas().forEach(f => { if (f.captura_permitida && (!f.justificada || f.corrigiendo)) f.estado = 'Presente'; }); this.refrescar(); }
  limpiar() { this.filas().forEach(f => (f.estado = null)); this.refrescar(); }

  guardar(confirmado: boolean) {
    const registros = this.filas().filter(f => f.estado && (!f.justificada || f.corrigiendo))
      .map(f => ({ idInscripciones: f.idInscripciones, estado: f.estado, observacion: f.observacion || null }));
    if (!registros.length) return;
    this.guardando.set(true);
    this.confirmar.set(false);
    const cuerpo: any = { idGrupos: this.idGrupos(), fecha: this.fecha(), registros };
    if (confirmado) cuerpo.confirmar_cambio_justificada = true;
    this.api.post('asistencias/lote', cuerpo).subscribe({
      next: r => { this.guardando.set(false); this.aviso.ok(r.mensaje || 'Asistencia guardada'); this.cargar(); },
      error: e => {
        this.guardando.set(false);
        if (e.status === 409 && e.error?.errores?.requiere_confirmacion) this.confirmar.set(true);
        else this.aviso.error(mensajeError(e));
      },
    });
  }
}
