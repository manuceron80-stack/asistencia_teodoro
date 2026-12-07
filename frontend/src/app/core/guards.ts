import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from './auth.service';

export const autenticado: CanActivateFn = async () => {
  const auth = inject(AuthService);
  const router = inject(Router);
  if (!auth.cargado()) await auth.cargar();
  return auth.usuario() ? true : router.createUrlTree(['/login']);
};

export const soloAdmin: CanActivateFn = () => inject(AuthService).esAdmin() ? true : inject(Router).createUrlTree(['/panel']);

export const invitado: CanActivateFn = async () => {
  const auth = inject(AuthService);
  const router = inject(Router);
  if (!auth.cargado()) await auth.cargar();
  return auth.usuario() ? router.createUrlTree(['/panel']) : true;
};
