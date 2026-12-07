import { Component, OnInit, inject, input, output, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService, mensajeError } from '../core/api.service';
import { AvisoService } from '../core/aviso.service';

/** Alta o corrección de una justificación (RF-12 / RF-13). Se envía multipart por AJAX para admitir el comprobante. */
@Component({
  selector: 'app-just-modal',
  imports: [FormsModule],
  template: `
    <div class="modal d-block" style="background:#0006"><div class="modal-dialog"><form class="modal-content" (ngSubmit)="guardar()">
      <div class="modal-header"><h2 class="modal-title h5">{{ justificacion() ? 'Corregir' : 'Registrar' }} justificación</h2>
        <button type="button" class="btn-close" aria-label="Cerrar" (click)="cerrado.emit(false)"></button></div>
      <div class="modal-body">
        <p class="text-muted small mb-3">{{ titulo() }}</p>
        @if (error()) { <div class="alert alert-danger py-2">{{ error() }}</div> }
        <div class="mb-3"><label class="form-label" for="jm">Motivo (catálogo) *</label>
          <select id="jm" name="jm" class="form-select" required [(ngModel)]="idMotivo">
            <option [ngValue]="null">— Seleccione —</option>
            @for (m of motivos(); track m.idMotivos_justificacion) { <option [ngValue]="m.idMotivos_justificacion">{{ m.nombre }}</option> }
          </select></div>
        <div class="mb-3"><label class="form-label" for="jd">Detalle de la falta *</label>
          <textarea id="jd" name="jd" class="form-control" rows="3" maxlength="1000" required [(ngModel)]="detalle"></textarea></div>
        <div class="mb-3"><label class="form-label" for="jf">Comprobante (opcional; PDF, JPG o PNG, máx. 5 MB)</label>
          <input id="jf" type="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" (change)="alElegir($event)"></div>
        @if (justificacion()?.tiene_documento) {
          <div class="form-check"><input id="jq" name="jq" type="checkbox" class="form-check-input" [(ngModel)]="quitar"><label class="form-check-label" for="jq">Quitar el comprobante actual</label></div>
        }
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" (click)="cerrado.emit(false)">Cancelar</button>
        <button class="btn btn-primary" [disabled]="guardando()">@if (guardando()) { <span class="spinner-border spinner-border-sm me-1"></span> }Guardar</button></div>
    </form></div></div>
  `,
})
export class JustModalComponent implements OnInit {
  private api = inject(ApiService);
  private aviso = inject(AvisoService);

  idAsistencias = input.required<number>();
  titulo = input('');
  justificacion = input<any>(null);
  cerrado = output<boolean>();

  motivos = signal<any[]>([]);
  idMotivo: number | null = null;
  detalle = '';
  quitar = false;
  archivo: File | null = null;
  guardando = signal(false);
  error = signal('');

  ngOnInit() {
    const j = this.justificacion();
    if (j) { this.idMotivo = j.idMotivos_justificacion; this.detalle = j.motivo; }
    this.api.todos('motivos-justificacion').subscribe(m => this.motivos.set(m));
  }

  alElegir(ev: Event) { this.archivo = (ev.target as HTMLInputElement).files?.[0] ?? null; }

  guardar() {
    if (!this.idMotivo || !this.detalle.trim()) { this.error.set('Seleccione el motivo y escriba el detalle.'); return; }
    const fd = new FormData();
    fd.append('idMotivos_justificacion', String(this.idMotivo));
    fd.append('motivo', this.detalle.trim());
    if (this.archivo) fd.append('documento', this.archivo);
    const j = this.justificacion();
    let peticion;
    if (j) {
      if (this.quitar) fd.append('quitar_documento', '1');
      fd.append('_method', 'PUT');
      peticion = this.api.post(`justificaciones/${j.idJustificaciones}`, fd);
    } else {
      fd.append('idAsistencias', String(this.idAsistencias()));
      peticion = this.api.post('justificaciones', fd);
    }
    this.guardando.set(true);
    peticion.subscribe({
      next: r => { this.guardando.set(false); this.aviso.ok(r.mensaje || 'Justificación guardada'); this.cerrado.emit(true); },
      error: e => { this.guardando.set(false); this.error.set(mensajeError(e)); },
    });
  }
}
