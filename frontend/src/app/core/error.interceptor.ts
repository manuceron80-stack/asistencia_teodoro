import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { catchError, throwError } from 'rxjs';
import { AuthService } from './auth.service';
import { AvisoService } from './aviso.service';

/** 401: sesión vencida → login. 419: token CSRF vencido. 403/500: aviso. 422/409 los muestra cada formulario. */
export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const aviso = inject(AvisoService);

  return next(req).pipe(
    catchError((e: HttpErrorResponse) => {
      const esSesion = req.url.endsWith('/usuario-actual') || req.url.endsWith('/login');
      if (e.status === 401 && !esSesion && auth.usuario()) {
        aviso.alerta('Su sesión terminó. Inicie sesión de nuevo.');
        auth.sesionTerminada();
      } else if (e.status === 419) {
        aviso.alerta('La página caducó (token CSRF). Recargue la página e inténtelo de nuevo.');
      } else if (e.status === 403) {
        aviso.error(e.error?.mensaje || 'No tiene permiso para esta acción.');
      } else if (e.status >= 500) {
        aviso.error('Error del servidor. Intente más tarde.');
      }
      return throwError(() => e);
    }),
  );
};
