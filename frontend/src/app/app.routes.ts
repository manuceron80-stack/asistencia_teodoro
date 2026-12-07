import { Routes } from '@angular/router';
import { autenticado, invitado, soloAdmin } from './core/guards';
import { LoginComponent } from './paginas/login.component';
import { LayoutComponent } from './layout/layout.component';
import { DashboardComponent } from './paginas/dashboard.component';
import { PaseListaComponent } from './paginas/pase-lista.component';
import { HistorialComponent } from './paginas/historial.component';
import { JustificacionesComponent } from './paginas/justificaciones.component';
import { ReportesComponent } from './paginas/reportes.component';
import { MiGrupoComponent } from './paginas/mi-grupo.component';
import { CrudComponent } from './paginas/crud.component';
import { CONFIGS } from './paginas/crud.config';

export const routes: Routes = [
  { path: 'login', component: LoginComponent, canActivate: [invitado] },
  {
    path: '',
    component: LayoutComponent,
    canActivate: [autenticado],
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'panel' },
      { path: 'panel', component: DashboardComponent },
      { path: 'pase-lista', component: PaseListaComponent },
      { path: 'historial', component: HistorialComponent },
      { path: 'justificaciones', component: JustificacionesComponent },
      { path: 'reportes', component: ReportesComponent },
      { path: 'mi-grupo', component: MiGrupoComponent },
      {
        path: 'admin',
        canActivate: [soloAdmin],
        children: Object.keys(CONFIGS).map(clave => ({ path: clave, component: CrudComponent, data: { clave } })),
      },
    ],
  },
  { path: '**', redirectTo: 'panel' },
];
