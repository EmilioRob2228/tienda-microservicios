import { Component } from '@angular/core';
import { Router, RouterLink, RouterOutlet } from '@angular/router';
import { SesionService } from './sesion.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, RouterLink],
  template: `
    <nav class="navbar navbar-expand navbar-dark bg-dark mb-4">
      <div class="container">
        <a class="navbar-brand" routerLink="/">Ciclismo Store</a>
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link" routerLink="/">Catálogo</a></li>
          @if (sesion.usuario) {
            <li class="nav-item"><a class="nav-link" routerLink="/carrito">Carrito</a></li>
            <li class="nav-item"><a class="nav-link" routerLink="/pedidos">Mis pedidos</a></li>
          }
        </ul>
        @if (sesion.usuario) {
          <span class="navbar-text me-3">{{ sesion.usuario.nombre }}</span>
          <button class="btn btn-outline-light btn-sm" (click)="salir()">Cerrar sesión</button>
        } @else {
          <a class="btn btn-outline-light btn-sm" routerLink="/login">Iniciar sesión</a>
        }
      </div>
    </nav>
    <main class="container pb-5">
      <router-outlet />
    </main>
  `
})
export class AppComponent {
  constructor(public sesion: SesionService, private router: Router) {}

  salir() {
    this.sesion.cerrar();
    this.router.navigate(['/login']);
  }
}
