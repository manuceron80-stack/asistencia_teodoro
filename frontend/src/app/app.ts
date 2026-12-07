import { Component, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { AvisoService } from './core/aviso.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet],
  template: `
    <router-outlet />
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:2000">
      @for (a of avisos.avisos(); track a.id) {
        <div class="alert alert-{{ a.tipo }} shadow d-flex justify-content-between align-items-start gap-3 mb-2" role="alert">
          <span>{{ a.texto }}</span>
          <button type="button" class="btn-close" aria-label="Cerrar" (click)="avisos.quitar(a.id)"></button>
        </div>
      }
    </div>
  `,
})
export class App {
  avisos = inject(AvisoService);
}
