import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../core/auth.service';
import { mensajeError } from '../core/api.service';

@Component({
  selector: 'app-login',
  imports: [ReactiveFormsModule],
  template: `
    <div class="login-fondo d-flex align-items-center justify-content-center min-vh-100 p-3">
      <div class="card shadow-lg border-0" style="max-width:420px;width:100%">
        <div class="card-body p-4">
          <div class="text-center mb-4">
            <div class="display-5">🏫</div>
            <h1 class="h4 mb-0">Control de asistencia</h1>
            <small class="text-muted">Escuela Primaria Teodoro R. Guerrero</small>
          </div>
          @if (error()) { <div class="alert alert-danger py-2" role="alert">{{ error() }}</div> }
          <form [formGroup]="form" (ngSubmit)="entrar()" novalidate>
            <div class="mb-3">
              <label class="form-label" for="usuario">Usuario</label>
              <input id="usuario" class="form-control" formControlName="Usuario" autocomplete="username" autofocus
                [class.is-invalid]="form.controls.Usuario.touched && form.controls.Usuario.invalid">
              <div class="invalid-feedback">Escriba su usuario.</div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="password">Contraseña</label>
              <input id="password" type="password" class="form-control" formControlName="password" autocomplete="current-password"
                [class.is-invalid]="form.controls.password.touched && form.controls.password.invalid">
              <div class="invalid-feedback">Escriba su contraseña.</div>
            </div>
            <button class="btn btn-primary w-100" [disabled]="cargando()">
              @if (cargando()) { <span class="spinner-border spinner-border-sm me-2"></span> } Iniciar sesión
            </button>
          </form>
        </div>
      </div>
    </div>
  `,
  styles: `.login-fondo{background:linear-gradient(135deg,#0d6efd22,#19875422)}`,
})
export class LoginComponent {
  private fb = inject(FormBuilder);
  private auth = inject(AuthService);
  private router = inject(Router);

  error = signal('');
  cargando = signal(false);
  form = this.fb.nonNullable.group({ Usuario: ['', Validators.required], password: ['', Validators.required] });

  async entrar() {
    this.form.markAllAsTouched();
    if (this.form.invalid) return;
    this.cargando.set(true);
    this.error.set('');
    try {
      const v = this.form.getRawValue();
      await this.auth.login(v.Usuario, v.password);
      this.router.navigate(['/panel']);
    } catch (e) {
      this.error.set(mensajeError(e));
    } finally {
      this.cargando.set(false);
    }
  }
}
