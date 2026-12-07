import { Component, OnInit, inject, signal } from '@angular/core';
import { ApiService, mensajeError, nombreCompleto } from '../core/api.service';

/** Maestro: su grupo, sus alumnos y los tutores vinculados (el servidor ya filtra por grupo asignado). */
@Component({
  selector: 'app-mi-grupo',
  template: `
    <h1 class="h4 mb-3">Mi grupo</h1>
    @if (cargando()) { <div class="text-center py-4"><span class="spinner-border"></span></div> }
    @if (error()) { <div class="alert alert-danger">{{ error() }}</div> }
    @if (!cargando() && grupos().length === 0 && !error()) { <div class="alert alert-info">No tiene un grupo asignado.</div> }
    @for (g of grupos(); track g.grupo.idGrupos) {
      <div class="card mb-3"><div class="card-header">{{ g.grupo.grado?.Numero }}° {{ g.grupo.nombre_Grupo }} · {{ g.grupo.ciclo?.Nombre }} · {{ g.grupo.turno?.nombre }} · {{ g.grupo.aula?.nombre }}</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
          <thead class="table-light"><tr><th>#</th><th>Alumno</th><th>Estado</th><th>Tutor</th><th>Teléfono</th></tr></thead>
          <tbody>@for (i of g.items; track i.idInscripciones) {
            <tr><td>{{ i.numero_lista }}</td><td>{{ nombre(i.alumno) }}</td><td>{{ i.alumno?.activo ? 'Activo' : 'Inactivo' }}</td>
              <td>{{ nombre(tutorDe(i.alumno?.idAlumnos)) }}</td><td>{{ tutorDe(i.alumno?.idAlumnos)?.telefono }}</td></tr>
          }</tbody></table></div></div>
    }
  `,
})
export class MiGrupoComponent implements OnInit {
  private api = inject(ApiService);
  grupos = signal<{ grupo: any; items: any[] }[]>([]);
  cargando = signal(true);
  error = signal('');
  private tutores = signal(new Map<number, any>());

  ngOnInit() {
    this.api.todos('alumnos').subscribe(a => this.tutores.set(new Map(a.map(x => [x.idAlumnos, x.tutor] as [number, any]))));
    this.api.todos('grupos').subscribe({
      next: async gs => {
        const res: { grupo: any; items: any[] }[] = [];
        for (const g of gs) {
          const d: any = await new Promise(ok => this.api.datos(`grupos/${g.idGrupos}/alumnos`).subscribe({ next: ok, error: () => ok(null) }));
          res.push({ grupo: g, items: Array.isArray(d) ? d : (d?.items ?? []) });
        }
        this.grupos.set(res);
        this.cargando.set(false);
      },
      error: e => { this.error.set(mensajeError(e)); this.cargando.set(false); },
    });
  }
  nombre(p: any) { return nombreCompleto(p); }
  tutorDe(id: number) { return this.tutores().get(id); }
}
