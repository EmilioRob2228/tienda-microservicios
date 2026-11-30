import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { ApiService, mensajeError } from '../../api.service';
import { SesionService } from '../../sesion.service';

@Component({
  selector: 'app-login',
  imports: [FormsModule],
  templateUrl: './login.component.html'
})
export class LoginComponent {
  modoRegistro = false;
  nombre = '';
  correo = '';
  contrasena = '';
  error = '';
  mensaje = '';

  constructor(private api: ApiService, private sesion: SesionService, private router: Router) {}

  enviar() {
    this.error = '';
    this.mensaje = '';

    if (this.modoRegistro) {
      this.api.registrar({ nombre: this.nombre, correo: this.correo, contrasena: this.contrasena }).subscribe({
        next: () => {
          this.mensaje = 'Cuenta creada, ahora inicia sesión';
          this.modoRegistro = false;
        },
        error: (err) => (this.error = mensajeError(err))
      });
      return;
    }

    this.api.login({ correo: this.correo, contrasena: this.contrasena }).subscribe({
      next: (res) => {
        this.sesion.guardar(res.token, res.usuario);
        this.router.navigate(['/']);
      },
      error: (err) => (this.error = mensajeError(err))
    });
  }
}
