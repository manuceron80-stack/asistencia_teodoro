import { Component, OnInit, computed, inject, input, signal } from '@angular/core';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators, FormsModule } from '@angular/forms';
import { ApiService, mensajeError, Pagina } from '../core/api.service';
import { AvisoService } from '../core/aviso.service';
import { Campo, CONFIGS, ConfigCrud, Opcion } from './crud.config';

/** Pantalla CRUD genérica: tabla con búsqueda, filtros y paginación + formulario de alta/edición, todo por AJAX. */
@Component({
  selector: 'app-crud',
  imports: [ReactiveFormsModule, FormsModule],
  template: `
    @if (config(); as c) {
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">{{ c.titulo }}</h1>
        <button class="btn btn-primary" (click)="nuevo()">+ Nuevo {{ c.singular }}</button>
      </div>

      <div class="card mb-3"><div class="card-body row g-2 align-items-end">
        @if (c.buscar) {
          <div class="col-12 col-md-4">
            <label class="form-label small mb-1" for="buscar">Buscar</label>
            <input id="buscar" class="form-control" placeholder="Escriba para buscar…" [ngModel]="buscar()" (ngModelChange)="alBuscar($event)">
          </div>
        }
        @for (f of c.filtros ?? []; track f.nombre) {
          <div class="col-6 col-md-3">
            <label class="form-label small mb-1" [for]="'f-' + f.nombre">{{ f.etiqueta }}</label>
            <select class="form-select" [id]="'f-' + f.nombre" [ngModel]="filtros()[f.nombre] ?? ''" (ngModelChange)="alFiltrar(f.nombre, $event)">
              <option value="">Todos</option>
              @for (o of opcionesDe(f); track o.valor) { <option [value]="o.valor">{{ o.texto }}</option> }
            </select>
          </div>
        }
      </div></div>

      @if (error()) { <div class="alert alert-danger">{{ error() }} <button class="btn btn-sm btn-outline-danger ms-2" (click)="cargar()">Reintentar</button></div> }

      <div class="card"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light"><tr>
            @for (col of c.columnas; track col.texto) { <th>{{ col.texto }}</th> }
            <th class="text-end">Acciones</th>
          </tr></thead>
          <tbody>
            @if (cargando()) {
              <tr><td [attr.colspan]="c.columnas.length + 1" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Cargando…</td></tr>
            } @else if (filas().length === 0 && !error()) {
              <tr><td [attr.colspan]="c.columnas.length + 1" class="text-center text-muted py-4">No hay registros.</td></tr>
            }
            @for (r of filas(); track $index) {
              <tr>
                @for (col of c.columnas; track col.texto) {
                  <td>
                    @if (col.badge) { <span class="badge" [class.bg-success]="r.activo" [class.bg-secondary]="!r.activo">{{ col.valor(r) }}</span> }
                    @else { {{ col.valor(r) }} }
                  </td>
                }
                <td class="text-end text-nowrap">
                  <button class="btn btn-sm btn-outline-primary me-1" (click)="editar(r)">Editar</button>
                  @if (c.restablecer) { <button class="btn btn-sm btn-outline-secondary me-1" (click)="abrirClave(r)">Contraseña</button> }
                  @if (c.baja === 'activo') {
                    <button class="btn btn-sm" [class.btn-outline-danger]="r.activo" [class.btn-outline-success]="!r.activo" (click)="pedirCambioActivo(r)">
                      {{ r.activo ? 'Desactivar' : 'Reactivar' }}</button>
                  } @else if (c.baja === 'eliminar') {
                    <button class="btn btn-sm btn-outline-danger" (click)="pedirEliminar(r)">Eliminar</button>
                  }
                </td>
              </tr>
            }
          </tbody>
        </table>
      </div>
      @if (meta(); as m) {
        <div class="card-footer d-flex justify-content-between align-items-center">
          <small class="text-muted">{{ m.total }} registro(s) · página {{ m.pagina }} de {{ m.ultima_pagina }}</small>
          <div class="btn-group">
            <button class="btn btn-sm btn-outline-secondary" [disabled]="m.pagina <= 1" (click)="irA(m.pagina - 1)">Anterior</button>
            <button class="btn btn-sm btn-outline-secondary" [disabled]="m.pagina >= m.ultima_pagina" (click)="irA(m.pagina + 1)">Siguiente</button>
          </div>
        </div>
      }</div>

      @if (formAbierto()) {
        <div class="modal d-block" style="background:#0006" tabindex="-1" role="dialog">
          <div class="modal-dialog modal-dialog-scrollable"><form class="modal-content" [formGroup]="form" (ngSubmit)="guardar()" novalidate>
            <div class="modal-header"><h2 class="modal-title h5">{{ editando() ? 'Editar' : 'Nuevo' }} {{ c.singular }}</h2>
              <button type="button" class="btn-close" aria-label="Cerrar" (click)="formAbierto.set(false)"></button></div>
            <div class="modal-body">
              @if (errorForm()) { <div class="alert alert-danger py-2">{{ errorForm() }}</div> }
              @for (f of camposForm(); track f.nombre) {
                <div class="mb-3">
                  @if (f.tipo === 'checkbox') {
                    <div class="form-check"><input type="checkbox" class="form-check-input" [id]="'c-' + f.nombre" [formControlName]="f.nombre">
                      <label class="form-check-label" [for]="'c-' + f.nombre">{{ f.etiqueta }}</label></div>
                  } @else {
                    <label class="form-label" [for]="'c-' + f.nombre">{{ f.etiqueta }}@if (f.requerido) { <span class="text-danger">*</span> }</label>
                    @if (f.tipo === 'select') {
                      <select class="form-select" [id]="'c-' + f.nombre" [formControlName]="f.nombre" [class.is-invalid]="invalido(f)">
                        <option [ngValue]="null">— Seleccione —</option>
                        @for (o of opcionesDe(f); track o.valor) { <option [ngValue]="o.valor">{{ o.texto }}</option> }
                      </select>
                    } @else if (f.tipo === 'textarea') {
                      <textarea class="form-control" rows="3" [id]="'c-' + f.nombre" [formControlName]="f.nombre"></textarea>
                    } @else {
                      <input class="form-control" [type]="f.tipo" [id]="'c-' + f.nombre" [formControlName]="f.nombre" [class.is-invalid]="invalido(f)"
                        [attr.maxlength]="f.tipo === 'text' || f.tipo === 'password' ? f.max : null" [attr.min]="f.tipo === 'number' ? f.min : null" [attr.max]="f.tipo === 'number' ? f.max : null"
                        [attr.autocomplete]="f.tipo === 'password' ? 'new-password' : null">
                    }
                    @if (f.ayuda) { <div class="form-text">{{ f.ayuda }}</div> }
                    @if (invalido(f)) { <div class="invalid-feedback d-block">{{ f.requerido && !form.get(f.nombre)?.value ? 'Este campo es obligatorio.' : 'Valor no válido.' }}</div> }
                    @if (erroresServidor()[f.nombre]; as msg) { <div class="text-danger small">{{ msg }}</div> }
                  }
                </div>
              }
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" (click)="formAbierto.set(false)">Cancelar</button>
              <button class="btn btn-primary" [disabled]="guardando()">@if (guardando()) { <span class="spinner-border spinner-border-sm me-1"></span> }Guardar</button>
            </div>
          </form></div>
        </div>
      }

      @if (claveDe(); as u) {
        <div class="modal d-block" style="background:#0006" tabindex="-1" role="dialog"><div class="modal-dialog"><div class="modal-content">
          <div class="modal-header"><h2 class="modal-title h5">Restablecer contraseña de {{ u.Usuario }}</h2><button class="btn-close" aria-label="Cerrar" (click)="claveDe.set(null)"></button></div>
          <div class="modal-body">
            <label class="form-label" for="nueva">Nueva contraseña (mínimo 8 caracteres)</label>
            <input id="nueva" type="password" class="form-control" autocomplete="new-password" [(ngModel)]="claveNueva">
            @if (errorForm()) { <div class="text-danger small mt-2">{{ errorForm() }}</div> }
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" (click)="claveDe.set(null)">Cancelar</button><button class="btn btn-primary" (click)="restablecer()">Guardar</button></div>
        </div></div></div>
      }

      @if (confirmacion(); as k) {
        <div class="modal d-block" style="background:#0006" tabindex="-1" role="alertdialog"><div class="modal-dialog"><div class="modal-content">
          <div class="modal-header"><h2 class="modal-title h5">Confirmar</h2></div>
          <div class="modal-body">{{ k.texto }}</div>
          <div class="modal-footer"><button class="btn btn-secondary" (click)="confirmacion.set(null)">Cancelar</button><button class="btn btn-danger" (click)="k.accion()">Confirmar</button></div>
        </div></div></div>
      }
    }
  `,
})
export class CrudComponent implements OnInit {
  clave = input.required<string>();
  private api = inject(ApiService);
  private aviso = inject(AvisoService);
  private fb = inject(FormBuilder);

  config = computed<ConfigCrud | undefined>(() => CONFIGS[this.clave()]);
  filas = signal<any[]>([]);
  meta = signal<Pagina['meta'] | undefined>(undefined);
  cargando = signal(false);
  error = signal('');
  buscar = signal('');
  filtros = signal<Record<string, any>>({});
  pagina = signal(1);
  catalogos = signal<Record<string, Opcion[]>>({});

  form: FormGroup = this.fb.group({});
  formAbierto = signal(false);
  editando = signal<any>(null);
  guardando = signal(false);
  errorForm = signal('');
  erroresServidor = signal<Record<string, string>>({});
  confirmacion = signal<{ texto: string; accion: () => void } | null>(null);
  claveDe = signal<any>(null);
  claveNueva = '';
  private temporizador: any;

  ngOnInit() {
    const c = this.config()!;
    for (const f of [...c.campos, ...(c.filtros ?? [])]) {
      if (f.origen) {
        const o = f.origen;
        this.api.todos(o.url, o.params).subscribe({
          next: items => this.catalogos.update(x => ({ ...x, [f.nombre]: items.map(r => ({ valor: r[o.valor], texto: o.texto(r) })) })),
          error: e => this.aviso.error(mensajeError(e)),
        });
      }
    }
    this.cargar();
  }

  opcionesDe(f: Campo): Opcion[] { return f.opciones ?? this.catalogos()[f.nombre] ?? []; }
  camposForm() { return this.config()!.campos.filter(f => (this.editando() ? !f.soloCrear : !f.soloEditar)); }
  invalido(f: Campo) { const c = this.form.get(f.nombre); return !!c && c.invalid && (c.touched || c.dirty); }

  cargar() {
    const c = this.config()!;
    this.cargando.set(true);
    this.error.set('');
    this.api.datos<Pagina>(c.url, { ...this.filtros(), buscar: this.buscar(), page: this.pagina() }).subscribe({
      next: d => { this.filas.set(d.items); this.meta.set(d.meta); this.cargando.set(false); },
      error: e => { this.error.set(mensajeError(e)); this.cargando.set(false); },
    });
  }

  alBuscar(v: string) {
    this.buscar.set(v);
    clearTimeout(this.temporizador);
    this.temporizador = setTimeout(() => { this.pagina.set(1); this.cargar(); }, 300);
  }
  alFiltrar(nombre: string, v: any) { this.filtros.update(f => ({ ...f, [nombre]: v })); this.pagina.set(1); this.cargar(); }
  irA(p: number) { this.pagina.set(p); this.cargar(); }

  private construirForm(r: any | null) {
    const grupo: Record<string, any> = {};
    for (const f of this.config()!.campos.filter(x => (r ? !x.soloCrear : !x.soloEditar))) {
      let v: any = r ? r[f.nombre] : (f.tipo === 'checkbox' ? true : (f.tipo === 'select' ? null : ''));
      if (f.tipo === 'time' && v) v = String(v).slice(0, 5);
      if (f.tipo === 'checkbox') v = !!v;
      if (v === undefined) v = f.tipo === 'select' ? null : '';
      const val = [];
      if (f.requerido && f.tipo !== 'checkbox') val.push(Validators.required);
      if (f.min && f.tipo === 'password') val.push(Validators.minLength(f.min));
      grupo[f.nombre] = [v, val];
    }
    this.form = this.fb.group(grupo);
    this.errorForm.set('');
    this.erroresServidor.set({});
  }

  nuevo() { this.editando.set(null); this.construirForm(null); this.formAbierto.set(true); }
  editar(r: any) { this.editando.set(r); this.construirForm(r); this.formAbierto.set(true); }

  guardar() {
    this.form.markAllAsTouched();
    if (this.form.invalid) return;
    const c = this.config()!;
    const r = this.editando();
    const cuerpo = this.limpiar(this.form.getRawValue());
    this.enviar(r ? this.api.put(`${c.url}/${r[c.id]}`, cuerpo) : this.api.post(c.url, cuerpo), r ? 'Registro actualizado' : 'Registro creado');
  }

  private limpiar(v: Record<string, any>) {
    return Object.fromEntries(Object.entries(v).map(([k, x]) => [k, x === '' ? null : x]));
  }

  private enviar(peticion: any, mensajeOk: string, alTerminar?: () => void) {
    this.guardando.set(true);
    this.errorForm.set('');
    peticion.subscribe({
      next: (resp: any) => {
        this.guardando.set(false);
        this.formAbierto.set(false);
        this.confirmacion.set(null);
        this.aviso.ok(resp?.mensaje || mensajeOk);
        alTerminar?.();
        this.cargar();
      },
      error: (e: any) => {
        this.guardando.set(false);
        this.confirmacion.set(null);
        const errs: Record<string, string> = {};
        for (const [k, v] of Object.entries((e.error?.errores ?? {}) as Record<string, string[]>)) errs[k] = Array.isArray(v) ? v.join(' ') : String(v);
        this.erroresServidor.set(errs);
        const msg = mensajeError(e);
        if (this.formAbierto() || this.claveDe()) this.errorForm.set(msg); else this.aviso.error(msg);
      },
    });
  }

  pedirEliminar(r: any) {
    const c = this.config()!;
    this.confirmacion.set({
      texto: `¿Eliminar este ${c.singular}? Si tiene registros relacionados, el sistema lo impedirá para conservar el historial.`,
      accion: () => this.enviar(this.api.delete(`${c.url}/${r[c.id]}`), 'Registro eliminado'),
    });
  }

  pedirCambioActivo(r: any) {
    const c = this.config()!;
    const nuevoEstado = !r.activo;
    const cuerpo: Record<string, any> = {};
    for (const f of c.campos.filter(x => !x.soloCrear)) cuerpo[f.nombre] = f.tipo === 'time' && r[f.nombre] ? String(r[f.nombre]).slice(0, 5) : r[f.nombre];
    cuerpo['activo'] = nuevoEstado;
    const ejecutar = () => this.enviar(this.api.put(`${c.url}/${r[c.id]}`, this.limpiar(cuerpo)), nuevoEstado ? 'Registro reactivado' : 'Registro desactivado');
    if (nuevoEstado) { ejecutar(); return; }
    this.confirmacion.set({ texto: `¿Desactivar este ${c.singular}? El historial se conserva.`, accion: ejecutar });
  }

  abrirClave(u: any) { this.claveNueva = ''; this.errorForm.set(''); this.claveDe.set(u); }
  restablecer() {
    const u = this.claveDe();
    this.enviar(this.api.put(`usuarios/${u.idUsuarios}/contrasena`, { password: this.claveNueva }), 'Contraseña restablecida', () => this.claveDe.set(null));
  }
}
